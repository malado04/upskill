<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\CourseInvitation;
use App\Models\Enrollment;
use App\Models\User;
use App\Notifications\CourseInvitationNotification;
use App\Support\CourseProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * La classe du maître, sur le modèle de Google Classroom :
 * élèves et invitations, travaux avec date limite, annonces.
 */
class ClassroomController extends Controller
{
    public function show(Request $request, Course $course): Response
    {
        $this->authorizeCourse($request, $course);

        $students = $course->students()->orderBy('name')->get();
        $assignments = $course->assignments()->withCount(['submissions', 'submissions as graded_count' => fn ($q) => $q->whereNotNull('grade')])
            ->orderByRaw('due_at is null')->orderBy('due_at')->get();

        return Inertia::render('Admin/Classroom', [
            'course' => [
                'slug' => $course->slug,
                'title' => $course->title,
                'status' => $course->status,
                'visibility' => $course->visibility,
                'program' => $course->programLabel(),
                'join_code' => $course->join_code,
                'period' => $this->period($course),
                'cover_url' => $course->coverUrl(),
                'color' => $course->category?->color ?? '#8FC7AE',
            ],
            'students' => $students->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'initials' => $u->initials(),
                'email' => $u->email,
                'percent' => CourseProgress::percent($u, $course),
                'joined' => $u->pivot->created_at?->locale('fr')->translatedFormat('j M Y'),
            ]),
            'invitations' => $course->invitations()->where('status', '!=', 'accepted')->latest()->get()->map(fn ($i) => [
                'id' => $i->id,
                'email' => $i->email,
                'status' => $i->status,
                'when' => $i->created_at->locale('fr')->diffForHumans(),
            ]),
            'assignments' => $assignments->map(fn (Assignment $a) => [
                'id' => $a->id,
                'title' => $a->title,
                'kind' => $a->kind,
                'kind_label' => Assignment::KINDS[$a->kind] ?? $a->kind,
                'instructions' => $a->instructions,
                'due_at' => $a->due_at?->format('Y-m-d\TH:i'),
                'due' => $a->due_at?->locale('fr')->translatedFormat('j M Y à H\hi'),
                'late' => $a->due_at?->isPast(),
                'submitted' => $a->submissions_count,
                'graded' => $a->graded_count,
            ]),
            'lessons' => $course->lessons()->get()->filter(fn ($l) => in_array($l->type, ['quiz', 'exam'], true) || in_array($l->kind, ['td', 'tp'], true))
                ->values()->map(fn ($l) => [
                    'id' => $l->id,
                    'title' => $l->title,
                    'label' => match (true) {
                        $l->type === 'exam' => 'Examen',
                        $l->type === 'quiz' => 'QCM',
                        default => strtoupper($l->kind),
                    },
                    'due_at' => $l->due_at?->format('Y-m-d\TH:i'),
                ]),
            'announcements' => $course->announcements()->with('author:id,name')->latest()->take(30)->get()->map(fn ($a) => [
                'id' => $a->id,
                'body' => $a->body,
                'author' => $a->author->name,
                'when' => $a->created_at->locale('fr')->diffForHumans(),
            ]),
            'kinds' => Assignment::KINDS,
        ]);
    }

    public function invite(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeCourse($request, $course);

        $data = $request->validate(['emails' => ['required', 'string', 'max:5000']]);
        $emails = collect(preg_split('/[\s,;]+/', mb_strtolower($data['emails'])))->filter()->unique()->values();

        $invalid = $emails->reject(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL));
        if ($invalid->isNotEmpty()) {
            throw ValidationException::withMessages(['emails' => 'Adresse invalide : '.$invalid->take(3)->join(', ')]);
        }
        if ($emails->count() > 100) {
            throw ValidationException::withMessages(['emails' => '100 invitations au maximum à la fois.']);
        }

        $course->join_code ??= Course::newJoinCode();
        $course->save();

        $sent = 0;
        foreach ($emails as $email) {
            $user = User::where('email', $email)->first();
            if ($user && $course->enrollments()->where('user_id', $user->id)->exists()) {
                continue;
            }
            $invitation = CourseInvitation::firstOrNew(['course_id' => $course->id, 'email' => $email]);
            if ($invitation->exists && $invitation->status === 'pending') {
                continue;
            }
            $invitation->fill(['user_id' => $user?->id, 'invited_by' => $request->user()->id, 'status' => 'pending', 'responded_at' => null])->save();
            Notification::route('mail', $email)->notify(new CourseInvitationNotification($invitation));
            $sent++;
        }

        return back()->with('success', $sent ? "{$sent} invitation(s) envoyée(s)." : 'Ces élèves sont déjà invités ou inscrits.');
    }

    public function cancelInvitation(Request $request, CourseInvitation $invitation): RedirectResponse
    {
        $this->authorizeCourse($request, $invitation->course);
        $invitation->delete();

        return back()->with('success', 'Invitation retirée.');
    }

    public function regenerateCode(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeCourse($request, $course);
        $course->update(['join_code' => Course::newJoinCode()]);

        return back()->with('success', 'Nouveau code de classe : '.$course->join_code);
    }

    public function removeStudent(Request $request, Course $course, User $user): RedirectResponse
    {
        $this->authorizeCourse($request, $course);
        Enrollment::where('course_id', $course->id)->where('user_id', $user->id)->delete();
        $course->invitations()->where('email', mb_strtolower($user->email))->delete();

        return back()->with('success', "{$user->name} ne fait plus partie de la classe.");
    }

    public function storeAssignment(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeCourse($request, $course);
        $course->assignments()->create([...$this->validatedAssignment($request), 'user_id' => $request->user()->id]);

        return back()->with('success', 'Travail publié pour la classe.');
    }

    public function updateAssignment(Request $request, Assignment $assignment): RedirectResponse
    {
        $this->authorizeCourse($request, $assignment->course);
        $assignment->update($this->validatedAssignment($request));

        return back()->with('success', 'Travail mis à jour.');
    }

    public function destroyAssignment(Request $request, Assignment $assignment): RedirectResponse
    {
        $this->authorizeCourse($request, $assignment->course);
        $assignment->delete();

        return back()->with('success', 'Travail supprimé.');
    }

    public function deadlines(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeCourse($request, $course);
        $data = $request->validate([
            'deadlines' => ['array'],
            'deadlines.*' => ['nullable', 'date'],
        ]);

        $lessons = $course->lessons()->get()->keyBy('id');
        foreach ($data['deadlines'] ?? [] as $id => $due) {
            $lessons->get((int) $id)?->update(['due_at' => $due ?: null]);
        }

        return back()->with('success', 'Dates limites enregistrées.');
    }

    public function storeAnnouncement(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeCourse($request, $course);
        $data = $request->validate(['body' => ['required', 'string', 'max:3000']]);
        $course->announcements()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);

        return back()->with('success', 'Annonce publiée.');
    }

    public function destroyAnnouncement(Request $request, Announcement $announcement): RedirectResponse
    {
        $this->authorizeCourse($request, $announcement->course);
        $announcement->delete();

        return back()->with('success', 'Annonce supprimée.');
    }

    private function validatedAssignment(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'kind' => ['required', Rule::in(array_keys(Assignment::KINDS))],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'due_at' => ['nullable', 'date'],
        ]);
    }

    private function authorizeCourse(Request $request, Course $course): void
    {
        abort_unless($request->user()->canManageCourse($course), 403);
    }

    public static function period(Course $course): ?string
    {
        if (! $course->starts_on && ! $course->ends_on) {
            return null;
        }
        $fmt = fn ($d) => $d->locale('fr')->translatedFormat('j M Y');

        return match (true) {
            $course->starts_on && $course->ends_on => 'Du '.$fmt($course->starts_on).' au '.$fmt($course->ends_on),
            (bool) $course->starts_on => 'À partir du '.$fmt($course->starts_on),
            default => 'Jusqu’au '.$fmt($course->ends_on),
        };
    }
}
