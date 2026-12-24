<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Message;
use App\Models\User;
use App\Support\WhatsApp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Messagerie façon WhatsApp : conversations privées (élèves, parents, maître, administration)
 * et groupe de chaque classe, avec photos et fichiers, « vu » et non-lus.
 */
class MessageController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        // La conversation ouverte est lue : on la marque avant de compter les non-lus.
        if ($request->filled('classe')) {
            $opened = Course::where('slug', $request->string('classe')->toString())->first();
            abort_unless($opened && Message::canUseGroup($user, $opened), 403);
            Message::markGroupRead($user, $opened);
        } elseif ($request->filled('avec')) {
            Message::where('sender_id', $request->integer('avec'))->where('recipient_id', $user->id)->where('is_group', false)->whereNull('read_at')->update(['read_at' => now()]);
        }

        $messages = Message::where('is_group', false)
            ->where(fn ($q) => $q->where('sender_id', $user->id)->orWhere('recipient_id', $user->id))
            ->latest('id')->get();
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
                'last' => self::preview($last, $user),
                'when' => $last->created_at->locale('fr')->diffForHumans(short: true),
                'unread' => $messages->where('sender_id', $id)->where('recipient_id', $user->id)->whereNull('read_at')->count(),
            ] : null;
        })->filter()->values();

        // Groupes de classe
        $groupCourses = Message::groupsFor($user);
        $reads = DB::table('group_reads')->where('user_id', $user->id)->pluck('last_read_id', 'course_id');
        $groupMessages = Message::where('is_group', true)->whereIn('course_id', $groupCourses->pluck('id'))->latest('id')->get();
        $groups = $groupCourses->map(function (Course $c) use ($groupMessages, $reads, $user) {
            $mine = $groupMessages->where('course_id', $c->id);
            $last = $mine->first();

            return [
                'slug' => $c->slug,
                'name' => $c->title,
                'members' => $c->enrollments()->count() + 1,
                'last' => $last ? self::preview($last, $user, true) : 'Groupe de la classe',
                'when' => $last?->created_at->locale('fr')->diffForHumans(short: true),
                'unread' => $mine->where('sender_id', '!=', $user->id)->filter(fn ($m) => $m->id > ($reads[$c->id] ?? 0))->count(),
                'sort' => $last?->id ?? 0,
            ];
        })->sortByDesc('sort')->values();

        $partner = null;
        $group = null;
        $thread = [];
        if ($request->filled('classe')) {
            $course = $groupCourses->firstWhere('slug', $request->string('classe')->toString());
            abort_unless($course, 403);
            $memberReads = DB::table('group_reads')->where('course_id', $course->id)->where('user_id', '!=', $user->id)->pluck('last_read_id');
            $thread = Message::where('is_group', true)->where('course_id', $course->id)->with(['sender:id,name', 'course:id,instructor_id'])
                ->latest('id')->take(200)->get()->reverse()->values()
                ->map(fn (Message $m) => $m->toBubble($user, $m->sender_id === $user->id ? $memberReads->filter(fn ($r) => $r >= $m->id)->count() : null));
            $group = ['slug' => $course->slug, 'name' => $course->title, 'members' => $course->enrollments()->count() + 1, 'teacher' => $course->instructor?->name];
        } elseif ($request->filled('avec')) {
            $partner = User::find($request->integer('avec'));
            abort_unless($partner && ($user->canMessage($partner) || $partnerIds->contains($partner->id)), 403);

            Message::where('sender_id', $partner->id)->where('recipient_id', $user->id)->where('is_group', false)->whereNull('read_at')->update(['read_at' => now()]);
            $thread = Message::between($user, $partner)->latest('id')->take(200)->get()->reverse()->values()->map(fn (Message $m) => $m->toBubble($user));
        }

        return Inertia::render('Messages', [
            'layout' => $user->isStaff() ? 'admin' : 'learner',
            'conversations' => $conversations,
            'groups' => $groups,
            'contacts' => $user->messageContacts()->orderBy('name')->take(200)->get()
                ->reject(fn ($c) => $partnerIds->contains($c->id))
                ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'role' => self::roleLabel($c)])->values(),
            'partner' => $partner ? ['id' => $partner->id, 'name' => $partner->name, 'initials' => $partner->initials(), 'role' => self::roleLabel($partner), 'can_reply' => $user->canMessage($partner), 'whatsapp' => $this->whatsappFor($user, $partner)] : null,
            'group' => $group,
            'thread' => $thread,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'recipient_id' => ['nullable', 'required_without:group', 'integer', 'exists:users,id'],
            'group' => ['nullable', 'string'],
            'body' => ['nullable', 'required_without:file', 'string', 'max:4000'],
            'file' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,mp3,m4a,ogg,wav,aac'],
        ]);

        $attrs = ['sender_id' => $user->id, 'body' => filled($data['body'] ?? null) ? trim($data['body']) : null];
        if ($file = $request->file('file')) {
            $attrs += [
                'attachment_path' => $file->store('messages', 'local'),
                'attachment_name' => mb_substr($file->getClientOriginalName(), 0, 200),
                'attachment_mime' => $file->getMimeType(),
                'attachment_size' => $file->getSize(),
            ];
        }

        if (filled($data['group'] ?? null)) {
            $course = Course::where('slug', $data['group'])->firstOrFail();
            abort_unless(Message::canUseGroup($user, $course), 403, 'Vous ne faites pas partie de cette classe.');
            Message::create([...$attrs, 'course_id' => $course->id, 'is_group' => true]);
            Message::markGroupRead($user, $course);

            return redirect()->to(($user->isStaff() ? '/admin/messages' : '/espace/messages').'?classe='.$course->slug);
        }

        $recipient = User::findOrFail($data['recipient_id']);
        abort_unless($user->canMessage($recipient), 403, 'Vous ne pouvez pas écrire à cette personne.');
        Message::create([...$attrs, 'recipient_id' => $recipient->id]);

        return redirect()->to(($user->isStaff() ? '/admin/messages' : '/espace/messages').'?avec='.$recipient->id);
    }

    /** Pièce jointe : seulement pour l'expéditeur, le destinataire ou les membres du groupe. */
    public function file(Request $request, Message $message): StreamedResponse
    {
        $user = $request->user();
        abort_unless($message->attachment_path, 404);
        $allowed = $message->is_group
            ? Message::canUseGroup($user, $message->course)
            : in_array($user->id, [$message->sender_id, $message->recipient_id], true);
        abort_unless($allowed, 403);

        $disposition = $message->isImage() || str_starts_with((string) $message->attachment_mime, 'audio/') || $message->attachment_mime === 'application/pdf' ? 'inline' : 'attachment';

        return Storage::disk('local')->response($message->attachment_path, $message->attachment_name, [
            'Content-Type' => $message->attachment_mime,
            'X-Content-Type-Options' => 'nosniff',
        ], $disposition);
    }

    private static function preview(Message $m, User $viewer, bool $group = false): string
    {
        $who = $m->sender_id === $viewer->id ? 'Vous : ' : ($group ? (explode(' ', (string) $m->sender?->name)[0]).' : ' : '');
        $text = $m->body ?: ($m->isImage() ? 'Photo' : 'Fichier : '.$m->attachment_name);

        return $who.mb_strimwidth($text, 0, 70, '…');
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
