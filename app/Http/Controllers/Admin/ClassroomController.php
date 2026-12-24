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
use App\Support\Alerts;
use App\Support\CourseProgress;
use App\Support\WhatsApp;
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

        $students = $course->students()->with('guardians:id,name,phone')->orderBy('name')->get();
        $assignments = $course->assignments()->withCount(['submissions', 'submissions as graded_count' => fn ($q) => $q->whereNotNull('grade')])
            ->orderByRaw('due_at is null')->orderBy('due_at')->get();

        $lives = $course->liveSessions()->with('host:id,name')->get()->map(fn (\App\Models\LiveSession $l) => [
            ...$l->toCard($request->user()),
            'share_whatsapp' => \App\Http\Controllers\LiveSessionController::shareLink($l),
        ]);

        return Inertia::render('Admin/Classroom', [
            'lives' => $lives,
            'visioDomain' => \App\Models\LiveSession::domain(),
            'course' => [
                'slug' => $course->slug,
                'title' => $course->title,
                'status' => $course->status,
                'visibility' => $course->visibility,
                'program' => $course->programLabel(),
                'join_code' => $course->join_code,
                'share_whatsapp' => $course->join_code ? WhatsApp::link(null, self::shareText($course)) : null,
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
                'whatsapp' => $this->contactLink($u->phone, $u->name, $course),
                'guardians' => $u->guardians->map(fn (User $g) => [
                    'name' => $g->name,
                    'whatsapp' => $this->contactLink($g->phone, $g->name, $course),
                ])->values(),
                'joined' => $u->pivot->created_at?->locale('fr')->translatedFormat('j M Y'),
            ]),
            'invitations' => $course->invitations()->with(['course.instructor', 'inviter'])->where('status', '!=', 'accepted')->latest()->get()->map(fn (CourseInvitation $i) => [
                'id' => $i->id,
                'email' => $i->recipient(),
                'whatsapp' => $i->phone && $i->status === 'pending' ? $i->whatsappLink() : null,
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
            'stats' => \App\Support\ClassStats::for($course),
        ]);
    }

    public function invite(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeCourse($request, $course);

        $data = $request->validate(['emails' => ['required', 'string', 'max:5000']]);
        [$emails, $phones, $invalid] = $this->parseRecipients($data['emails']);

        if ($invalid->isNotEmpty()) {
            throw ValidationException::withMessages(['emails' => 'Adresse ou numéro invalide : '.$invalid->take(3)->join(', ')]);
        }
        if ($emails->count() + $phones->count() > 100) {
            throw ValidationException::withMessages(['emails' => '100 invitations au maximum à la fois.']);
        }

        $course->join_code ??= Course::newJoinCode();
        $course->save();

        $mailed = 0;
        foreach ($emails as $email) {
            $invitation = $this->prepareInvitation($request, $course, 'email', $email, User::where('email', $email)->first());
            if ($invitation) {
                Notification::route('mail', $email)->notify(new CourseInvitationNotification($invitation));
                $mailed++;
            }
        }

        $whatsapp = 0;
        foreach ($phones as $phone) {
            if ($this->prepareInvitation($request, $course, 'phone', $phone, $this->userByPhone($phone))) {
                $whatsapp++;
            }
        }

        $parts = array_filter([
            $mailed ? "{$mailed} invitation(s) envoyée(s) par e-mail" : null,
            $whatsapp ? "{$whatsapp} invitation(s) à envoyer sur WhatsApp : cliquez sur « WhatsApp » à côté de chaque numéro" : null,
        ]);

        return back()->with('success', $parts ? implode('. ', $parts).'.' : 'Ces élèves sont déjà invités ou inscrits.');
    }

    /**
     * Sépare les adresses e-mail et les numéros WhatsApp saisis par le maître.
     * Un numéro peut contenir des espaces (77 123 45 67) : on coupe donc aux retours à la ligne, virgules et points-virgules.
     *
     * @return array{0: \Illuminate\Support\Collection, 1: \Illuminate\Support\Collection, 2: \Illuminate\Support\Collection}
     */
    private function parseRecipients(string $raw): array
    {
        $entries = collect(preg_split('/[\r\n,;]+/', $raw))
            ->flatMap(fn ($e) => str_contains($e, '@') ? preg_split('/\s+/', $e) : [$e])
            ->map(fn ($e) => trim($e))->filter();

        $emails = collect();
        $phones = collect();
        $invalid = collect();
        foreach ($entries as $entry) {
            if (str_contains($entry, '@')) {
                filter_var($entry, FILTER_VALIDATE_EMAIL) ? $emails->push(mb_strtolower($entry)) : $invalid->push($entry);
            } elseif ($phone = WhatsApp::normalize($entry)) {
                $phones->push($phone);
            } else {
                $invalid->push($entry);
            }
        }

        return [$emails->unique()->values(), $phones->unique()->values(), $invalid];
    }

    /** Crée ou relance l'invitation ; null si l'élève est déjà inscrit ou déjà invité. */
    private function prepareInvitation(Request $request, Course $course, string $field, string $value, ?User $user): ?CourseInvitation
    {
        if ($user && $course->enrollments()->where('user_id', $user->id)->exists()) {
            return null;
        }
        $invitation = CourseInvitation::firstOrNew(['course_id' => $course->id, $field => $value]);
        if ($invitation->exists && $invitation->status === 'pending') {
            return null;
        }
        $invitation->fill(['user_id' => $user?->id, 'invited_by' => $request->user()->id, 'status' => 'pending', 'responded_at' => null])->save();

        return $invitation;
    }

    /** Compte dont le numéro (saisi librement dans le profil) correspond. */
    private function userByPhone(string $phone): ?User
    {
        return User::whereNotNull('phone')->where('phone', 'like', '%'.substr($phone, -6).'%')->get()
            ->first(fn (User $u) => WhatsApp::normalize($u->phone) === $phone);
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
        $course->invitations()->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('email', mb_strtolower($user->email)))->delete();

        return back()->with('success', "{$user->name} ne fait plus partie de la classe.");
    }

    public function storeAssignment(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeCourse($request, $course);
        $assignment = $course->assignments()->create([...$this->validatedAssignment($request), 'user_id' => $request->user()->id]);
        Alerts::newWork($course, Assignment::KINDS[$assignment->kind] ?? 'Travail', $assignment->title,
            $assignment->due_at?->locale('fr')->translatedFormat('j M Y à H\\hi'), route('learner.assignments').'#devoir-'.$assignment->id);

        return back()->with('success', $course->status === 'published' ? 'Travail publié : les élèves et leurs parents sont prévenus.' : 'Travail enregistré.');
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

    /** Message de partage de la classe (lien et code), à envoyer à un groupe WhatsApp par exemple. */
    public static function shareText(Course $course): string
    {
        return "Rejoignez la classe « {$course->title} » sur LMS Pikine Nord.\n"
            .'Ouvrez ce lien : '.route('classroom.join.link', $course->join_code)."\n"
            ."ou entrez le code {$course->join_code} dans votre espace.";
    }

    private function contactLink(?string $phone, string $name, Course $course): ?string
    {
        $phone = WhatsApp::normalize($phone);

        return $phone ? WhatsApp::link($phone, "Bonjour {$name}, au sujet de la classe « {$course->title} » : ") : null;
    }
}
