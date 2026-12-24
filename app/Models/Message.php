<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Message privé (élève ou parent et maître, administration) ou message du groupe d'une classe.
 * Il peut porter une pièce jointe, gardée sur le disque privé et servie après contrôle d'accès.
 */
class Message extends Model
{
    protected $fillable = ['sender_id', 'recipient_id', 'course_id', 'is_group', 'body', 'read_at',
        'attachment_path', 'attachment_name', 'attachment_mime', 'attachment_size'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime', 'is_group' => 'boolean'];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function scopeBetween(Builder $query, User $a, User $b): Builder
    {
        return $query->where('is_group', false)->where(fn ($w) => $w
            ->where(fn ($q) => $q->where('sender_id', $a->id)->where('recipient_id', $b->id))
            ->orWhere(fn ($q) => $q->where('sender_id', $b->id)->where('recipient_id', $a->id)));
    }

    /** Groupes de classe de cet utilisateur : les cours qu'il enseigne et ceux où il est élève. */
    public static function groupsFor(User $user): Collection
    {
        return Course::query()
            ->where(fn ($q) => $q->where('instructor_id', $user->id)
                ->orWhereIn('id', Enrollment::where('user_id', $user->id)->select('course_id')))
            ->where('status', 'published')
            ->orderBy('title')->get();
    }

    public static function canUseGroup(User $user, Course $course): bool
    {
        return $course->instructor_id === $user->id || $course->enrollments()->where('user_id', $user->id)->exists();
    }

    /** Messages non lus : conversations privées et groupes de classe. */
    public static function unreadCount(User $user): int
    {
        $direct = self::where('recipient_id', $user->id)->where('is_group', false)->whereNull('read_at')->count();
        $groups = self::groupsFor($user)->pluck('id');
        if ($groups->isEmpty()) {
            return $direct;
        }
        $reads = DB::table('group_reads')->where('user_id', $user->id)->pluck('last_read_id', 'course_id');
        $group = self::where('is_group', true)->whereIn('course_id', $groups)->where('sender_id', '!=', $user->id)->get(['id', 'course_id'])
            ->filter(fn ($m) => $m->id > ($reads[$m->course_id] ?? 0))->count();

        return $direct + $group;
    }

    public static function markGroupRead(User $user, Course $course): void
    {
        $last = (int) self::where('is_group', true)->where('course_id', $course->id)->max('id');
        DB::table('group_reads')->updateOrInsert(['user_id' => $user->id, 'course_id' => $course->id], ['last_read_id' => $last, 'updated_at' => now(), 'created_at' => now()]);
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->attachment_mime, 'image/');
    }

    /** @return array<string, mixed> */
    public function toBubble(User $viewer, ?int $groupReadBy = null): array
    {
        return [
            'id' => $this->id,
            'mine' => $this->sender_id === $viewer->id,
            'author' => $this->is_group ? $this->sender?->name : null,
            'teacher' => $this->is_group && $this->sender_id === $this->course?->instructor_id,
            'body' => $this->body,
            'day' => $this->created_at->locale('fr')->isToday() ? 'Aujourd’hui' : ($this->created_at->isYesterday() ? 'Hier' : $this->created_at->locale('fr')->translatedFormat('l j F')),
            'time' => $this->created_at->format('H\hi'),
            'read' => $this->is_group ? null : $this->read_at !== null,
            'seen_by' => $groupReadBy,
            'file' => $this->attachment_path ? [
                'url' => route('messages.file', $this),
                'name' => $this->attachment_name,
                'image' => $this->isImage(),
                'audio' => str_starts_with((string) $this->attachment_mime, 'audio/'),
                'size' => $this->attachment_size ? max(1, (int) round($this->attachment_size / 1024)).' Ko' : null,
            ] : null,
        ];
    }
}
