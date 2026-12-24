<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\ClassroomController as AdminClassroom;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\CourseInvitation;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\CourseProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Côté élève : invitations, code de classe et page de la classe
 * (annonces, travaux à rendre avec leur date limite, contact du maître).
 */
class ClassroomController extends Controller
{
    public function showInvitation(Request $request, string $token): Response|RedirectResponse
    {
        $invitation = CourseInvitation::where('token', $token)->with(['course.instructor', 'inviter'])->firstOrFail();
        $user = $request->user();

        if ($invitation->status === 'accepted' && $invitation->belongsToUser($user)) {
            return redirect()->route('classroom.show', $invitation->course);
        }

        return Inertia::render('Classroom/Invitation', [
            'invitation' => [
                'token' => $invitation->token,
                'status' => $invitation->status,
                'email' => $invitation->recipient(),
                'mine' => $invitation->belongsToUser($user),
                'teacher' => $invitation->inviter?->name ?? $invitation->course->instructor?->name,
                'course' => [
                    'title' => $invitation->course->title,
                    'summary' => $invitation->course->summary,
                    'program' => $invitation->course->programLabel(),
                    'period' => AdminClassroom::period($invitation->course),
                ],
            ],
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $invitation = $this->pendingInvitation($request, $token);
        if ($redirect = CourseController::requirePayment($request, $invitation->course)) {
            return $redirect; // l'invitation reste en attente jusqu'au paiement
        }
        Enrollment::firstOrCreate(['user_id' => $request->user()->id, 'course_id' => $invitation->course_id]);
        $invitation->update(['status' => 'accepted', 'user_id' => $request->user()->id, 'responded_at' => now()]);
        if ($invitation->phone && blank($request->user()->phone)) {
            $request->user()->update(['phone' => '+'.$invitation->phone]);
        }

        return redirect()->route('classroom.show', $invitation->course)->with('success', 'Bienvenue dans la classe « '.$invitation->course->title.' » !');
    }

    public function decline(Request $request, string $token): RedirectResponse
    {
        $invitation = $this->pendingInvitation($request, $token);
        $invitation->update(['status' => 'declined', 'user_id' => $request->user()->id, 'responded_at' => now()]);

        return redirect($request->user()->homeRoute())->with('success', 'Invitation refusée.');
    }

    /** Lien de la classe partagé (sur WhatsApp par exemple) : l'élève confirme puis rejoint. */
    public function joinLink(Request $request, string $code): Response|RedirectResponse
    {
        $course = Course::where('join_code', strtoupper($code))->published()->with('instructor')->first();
        if (! $course) {
            return redirect($request->user()->homeRoute())->with('error', 'Ce lien de classe n’est plus valable. Demandez un nouveau lien à votre maître.');
        }
        if ($course->enrollments()->where('user_id', $request->user()->id)->exists()) {
            return redirect()->route('classroom.show', $course);
        }

        return Inertia::render('Classroom/Join', [
            'course' => [
                'title' => $course->title,
                'summary' => $course->summary,
                'program' => $course->programLabel(),
                'period' => AdminClassroom::period($course),
                'teacher' => $course->instructor?->name,
                'code' => $course->join_code,
            ],
        ]);
    }

    public function join(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:12']]);
        $course = Course::where('join_code', strtoupper(trim($data['code'])))->published()->first();

        if (! $course) {
            return back()->withErrors(['code' => 'Aucune classe ne correspond à ce code. Vérifiez-le auprès de votre maître.']);
        }

        if ($redirect = CourseController::requirePayment($request, $course)) {
            return $redirect;
        }
        Enrollment::firstOrCreate(['user_id' => $request->user()->id, 'course_id' => $course->id]);
        $course->invitations()->pendingFor($request->user())->update(['status' => 'accepted', 'user_id' => $request->user()->id, 'responded_at' => now()]);

        return redirect()->route('classroom.show', $course)->with('success', 'Vous avez rejoint la classe « '.$course->title.' ».');
    }

    public function show(Request $request, Course $course): Response
    {
        $user = $request->user();
        abort_unless($user->enrollments()->where('course_id', $course->id)->exists() || $user->canManageCourse($course), 403);

        $course->load(['instructor', 'category']);
        $submissions = $user->submissions()->whereIn('assignment_id', $course->assignments()->select('id'))->get()->keyBy('assignment_id');
        $done = CourseProgress::completedLessonIds($user, $course);

        $work = $course->assignments()->get()->map(function (Assignment $a) use ($submissions) {
            $s = $submissions->get($a->id);

            return [
                'key' => 'a'.$a->id,
                'title' => $a->title,
                'label' => Assignment::KINDS[$a->kind] ?? 'Devoir',
                'due_at' => $a->due_at,
                'href' => '/espace/devoirs#devoir-'.$a->id,
                'status' => match (true) {
                    $s?->grade !== null => 'Noté : '.$s->grade.' %',
                    (bool) $s => 'Rendu',
                    $a->due_at?->isPast() => 'En retard',
                    default => 'À faire',
                },
                'done' => (bool) $s,
            ];
        })->concat(
            $course->lessons()->get()->filter(fn ($l) => $l->due_at)->map(fn ($l) => [
                'key' => 'l'.$l->id,
                'title' => $l->title,
                'label' => match (true) {
                    $l->type === 'exam' => 'Examen',
                    $l->type === 'quiz' => 'QCM',
                    $l->kind !== 'cours' => strtoupper($l->kind),
                    default => 'Leçon',
                },
                'due_at' => $l->due_at,
                'href' => route('learn', [$course->slug, $l->id]),
                'status' => $done->contains($l->id) ? 'Terminé' : ($l->due_at->isPast() ? 'En retard' : 'À faire'),
                'done' => $done->contains($l->id),
            ])
        )->sortBy(fn ($w) => [$w['done'], $w['due_at']?->timestamp ?? PHP_INT_MAX])->values()->map(fn ($w) => [
            ...$w,
            'due' => $w['due_at']?->locale('fr')->translatedFormat('l j F à H\hi'),
            'due_at' => null,
        ]);

        return Inertia::render('Classroom/Show', [
            'course' => [
                'slug' => $course->slug,
                'title' => $course->title,
                'summary' => $course->summary,
                'program' => $course->programLabel(),
                'period' => AdminClassroom::period($course),
                'color' => $course->category?->color ?? '#8FC7AE',
                'cover_url' => $course->coverUrl(),
                'percent' => CourseProgress::percent($user, $course),
                'teacher' => $course->instructor ? ['id' => $course->instructor->id, 'name' => $course->instructor->name, 'initials' => $course->instructor->initials()] : null,
                'classmates' => $course->enrollments()->count(),
            ],
            'work' => $work,
            'lives' => $course->liveSessions()->with('host:id,name')->get()
                ->filter(fn ($l) => $l->state() !== 'terminee')->values()->map(fn ($l) => $l->toCard($user)),
            'announcements' => $course->announcements()->with('author:id,name')->latest()->take(20)->get()->map(fn ($a) => [
                'id' => $a->id,
                'body' => $a->body,
                'author' => $a->author->name,
                'when' => $a->created_at->locale('fr')->diffForHumans(),
            ]),
        ]);
    }

    /**
     * Invitations en attente et classes de l'élève, pour son tableau de bord.
     */
    public static function invitationsFor(User $user): array
    {
        return CourseInvitation::pendingFor($user)->with(['course:id,title,slug,program,status', 'inviter:id,name'])->latest()->get()
            ->filter(fn ($i) => $i->course?->status === 'published')
            ->map(fn ($i) => [
                'token' => $i->token,
                'course' => $i->course->title,
                'program' => $i->course->programLabel(),
                'teacher' => $i->inviter?->name,
            ])->values()->all();
    }

    private function pendingInvitation(Request $request, string $token): CourseInvitation
    {
        $invitation = CourseInvitation::where('token', $token)->with('course')->firstOrFail();
        abort_unless($invitation->belongsToUser($request->user()), 403, 'Cette invitation est adressée à une autre personne.');
        abort_unless($invitation->status === 'pending' && $invitation->course->status === 'published', 410, 'Cette invitation n’est plus valable.');

        return $invitation;
    }
}
