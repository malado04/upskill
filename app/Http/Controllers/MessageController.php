<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\User;
use App\Support\WhatsApp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Messagerie privée : les élèves (et leurs parents) écrivent au maître, le maître leur répond.
 */
class MessageController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $messages = Message::where('sender_id', $user->id)->orWhere('recipient_id', $user->id)->latest('id')->get();
        $partnerIds = $messages->map(fn ($m) => $m->sender_id === $user->id ? $m->recipient_id : $m->sender_id)->unique()->values();
        $partners = User::whereIn('id', $partnerIds)->get()->keyBy('id');

        $conversations = $partnerIds->map(function ($id) use ($messages, $partners, $user) {
            $last = $messages->first(fn ($m) => $m->sender_id === $id || $m->recipient_id === $id);
            $p = $partners->get($id);

            return $p ? [
                'id' => $p->id,
                'name' => $p->name,
                'initials' => $p->initials(),
                'role' => self::roleLabel($p),
                'last' => mb_strimwidth($last->body, 0, 70, '…'),
                'when' => $last->created_at->locale('fr')->diffForHumans(short: true),
                'unread' => $messages->where('sender_id', $id)->where('recipient_id', $user->id)->whereNull('read_at')->count(),
            ] : null;
        })->filter()->values();

        $partner = null;
        $thread = [];
        if ($request->filled('avec')) {
            $partner = User::find($request->integer('avec'));
            abort_unless($partner && ($user->canMessage($partner) || $partnerIds->contains($partner->id)), 403);

            Message::where('sender_id', $partner->id)->where('recipient_id', $user->id)->whereNull('read_at')->update(['read_at' => now()]);
            $thread = Message::between($user, $partner)->with('course:id,title')->oldest('id')->take(200)->get()->map(fn ($m) => [
                'id' => $m->id,
                'mine' => $m->sender_id === $user->id,
                'body' => $m->body,
                'course' => $m->course?->title,
                'when' => $m->created_at->locale('fr')->translatedFormat('j M, H\hi'),
            ]);
        }

        return Inertia::render('Messages', [
            'layout' => $user->isStaff() ? 'admin' : 'learner',
            'conversations' => $conversations,
            'contacts' => $user->messageContacts()->orderBy('name')->take(200)->get()
                ->reject(fn ($c) => $partnerIds->contains($c->id))
                ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'role' => self::roleLabel($c)])->values(),
            'partner' => $partner ? ['id' => $partner->id, 'name' => $partner->name, 'initials' => $partner->initials(), 'role' => self::roleLabel($partner), 'can_reply' => $user->canMessage($partner), 'whatsapp' => $this->whatsappFor($user, $partner)] : null,
            'thread' => $thread,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'recipient_id' => ['required', 'integer', 'exists:users,id'],
            'body' => ['required', 'string', 'max:4000'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
        ]);

        $recipient = User::findOrFail($data['recipient_id']);
        abort_unless($user->canMessage($recipient), 403, 'Vous ne pouvez pas écrire à cette personne.');

        Message::create(['sender_id' => $user->id, 'recipient_id' => $recipient->id, 'course_id' => $data['course_id'] ?? null, 'body' => trim($data['body'])]);

        return redirect()->to(($user->isStaff() ? '/admin/messages' : '/espace/messages').'?avec='.$recipient->id);
    }

    private static function roleLabel(User $u): string
    {
        return match ($u->role) {
            User::ROLE_ADMIN => 'Administration',
            User::ROLE_INSTRUCTOR => 'Maître ou formateur',
            User::ROLE_PARENT => 'Parent',
            default => collect(['Élève', $u->educationLevel?->name])->filter()->join(' · '),
        };
    }

    /**
     * Le maître (ou l'administration) peut aussi joindre l'élève ou le parent sur WhatsApp.
     * Le numéro d'un élève ou d'un parent n'est jamais montré aux autres élèves.
     */
    private function whatsappFor(User $user, User $partner): ?string
    {
        if (! $user->isStaff() || ! $user->canMessage($partner)) {
            return null;
        }
        $phone = WhatsApp::normalize($partner->phone);

        return $phone ? WhatsApp::link($phone, "Bonjour {$partner->name}, ") : null;
    }
}
