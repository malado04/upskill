<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Support\WhatsApp;
use Illuminate\Support\Str;

/**
 * Invitation d'un élève dans la classe d'un maître.
 * L'élève l'accepte (il est alors inscrit au cours) ou la refuse.
 */
class CourseInvitation extends Model
{
    protected $fillable = ['course_id', 'email', 'phone', 'user_id', 'invited_by', 'token', 'status', 'responded_at'];

    protected function casts(): array
    {
        return ['responded_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (CourseInvitation $invitation) {
            $invitation->token ??= Str::random(48);
            $invitation->email = $invitation->email ? mb_strtolower(trim($invitation->email)) : null;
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

    /** Invitations en attente adressées à cet utilisateur (par compte, par e-mail ou par numéro WhatsApp). */
    public function scopePendingFor(Builder $query, User $user): Builder
    {
        $phone = WhatsApp::normalize($user->phone);

        return $query->where('status', 'pending')
            ->where(function ($q) use ($user, $phone) {
                $q->where('user_id', $user->id)->orWhere('email', mb_strtolower($user->email));
                if ($phone) {
                    $q->orWhere('phone', $phone);
                }
            });
    }

    /** Invitation envoyée sur WhatsApp : le lien reçu suffit pour l'accepter. */
    public function isWhatsApp(): bool
    {
        return $this->email === null && $this->phone !== null;
    }

    public function belongsToUser(User $user): bool
    {
        if ($this->user_id !== null) {
            return $this->user_id === $user->id;
        }

        return ($this->email !== null && $this->email === mb_strtolower($user->email))
            || ($this->phone !== null && $this->phone === WhatsApp::normalize($user->phone))
            || $this->isWhatsApp();
    }

    /** Destinataire lisible : l'adresse e-mail ou le numéro. */
    public function recipient(): string
    {
        return $this->email ?? WhatsApp::display($this->phone) ?? '';
    }

    /** Message prêt à envoyer sur WhatsApp, avec le lien de l'invitation. */
    public function whatsappText(): string
    {
        $course = $this->course;
        $teacher = $this->inviter?->name ?? $course->instructor?->name ?? 'Votre maître';

        return "Bonjour, {$teacher} vous invite à rejoindre la classe « {$course->title} » sur LMS Pikine Nord.\n"
            ."Ouvrez ce lien pour accepter : ".route('invitations.show', $this->token)."\n"
            ."Code de la classe : {$course->join_code}";
    }

    public function whatsappLink(): string
    {
        return WhatsApp::link($this->phone, $this->whatsappText());
    }
}
