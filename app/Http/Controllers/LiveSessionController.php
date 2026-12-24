<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\LiveSession;
use App\Notifications\LmsAlert;
use App\Support\WhatsApp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

class LiveSessionController extends Controller
{
    /** Page de la visio : élèves de la classe et maîtres du cours seulement. */
    public function show(Request $request, LiveSession $live): Response
    {
        $user = $request->user();
        $live->load('course');
        abort_unless($live->canBeJoinedBy($user), 403);
        $manager = $user->canManageCourse($live->course);
        $open = $live->state() === 'ouverte' || ($manager && $live->state() !== 'terminee');

        return Inertia::render('Live/Show', [
            'live' => [
                ...$live->toCard($user),
                'course' => ['title' => $live->course->title, 'slug' => $live->course->slug],
                'meeting_url' => $open ? $live->meetingUrl($user) : null,
                'embed_url' => $open && LiveSession::embeddable() ? $live->meetingUrl($user) : null,
                'domain' => LiveSession::domain(),
            ],
            'manager' => $manager,
            'backUrl' => $manager ? route('admin.classroom', $live->course).'?onglet=visio' : route('classroom.show', $live->course),
        ]);
    }

    public function store(Request $request, Course $course): RedirectResponse
    {
        abort_unless($request->user()->canManageCourse($course), 403);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['required', 'date', 'after:-1 hour'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:240'],
        ]);
        $live = $course->liveSessions()->create([...$data, 'user_id' => $request->user()->id]);

        // Prévenir les élèves et leurs parents (dans l'espace et par e-mail ; gratuit).
        $students = $course->students()->with('guardians')->get();
        $members = $students->merge($students->flatMap->guardians)->unique('id');
        $when = $live->starts_at->locale('fr')->translatedFormat('l j F à H\hi');
        if ($members->isNotEmpty() && $course->status === 'published') {
            Notification::send($members, new LmsAlert('visio', "Classe en visio : {$live->title}",
                "Votre maître vous attend en visio pour « {$live->title} » ({$course->title}), {$when}. Le lien s’ouvre 15 minutes avant.",
                route('live.show', $live)));
        }

        return back()->with('success', 'Visio programmée. Les élèves sont prévenus.');
    }

    public function update(Request $request, LiveSession $live): RedirectResponse
    {
        abort_unless($request->user()->canManageCourse($live->course), 403);
        $live->update($request->validate([
            'title' => ['required', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['required', 'date'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:240'],
        ]));

        return back()->with('success', 'Visio modifiée.');
    }

    public function destroy(Request $request, LiveSession $live): RedirectResponse
    {
        abort_unless($request->user()->canManageCourse($live->course), 403);
        $live->delete();

        return back()->with('success', 'Visio supprimée.');
    }

    /** Texte prêt à partager sur WhatsApp (lien vers la page de la visio, pas vers la salle). */
    public static function shareLink(LiveSession $live): string
    {
        $when = $live->starts_at->locale('fr')->translatedFormat('l j F à H\hi');

        return WhatsApp::link(null, "Classe en visio « {$live->title} » {$when}. Rejoignez-nous ici : ".route('live.show', $live));
    }
}
