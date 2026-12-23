<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Invitation d'un élève dans la classe d'un maître.
 * L'élève l'accepte (il est alors inscrit au cours) ou la refuse.
 */
class CourseInvitation extends Model
{
    protected $fillable = ['course_id', 'email', 'user_id', 'invited_by', 'token', 'status', 'responded_at'];

    protected function casts(): array
    {
        return ['responded_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (CourseInvitation $invitation) {
            $invitation->token ??= Str::random(48);
            $invitation->email = mb_strtolower(trim($invitation->email));
        });
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    /** Invitations en attente adressées à cet utilisateur (par compte ou par e-mail). */
    public function scopePendingFor(Builder $query, User $user): Builder
    {
        return $query->where('status', 'pending')
            ->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('email', mb_strtolower($user->email)));
    }

    public function belongsToUser(User $user): bool
    {
        return $this->user_id === $user->id || $this->email === mb_strtolower($user->email);
    }
}
