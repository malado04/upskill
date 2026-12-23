<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Classe en visio : le maître programme une séance, les élèves de la classe la rejoignent.
 * La visio passe par Jitsi Meet (logiciel libre) : le serveur public meet.jit.si par défaut,
 * ou le serveur de la mairie si LMS_VISIO_DOMAIN est rempli.
 */
class LiveSession extends Model
{
    protected $fillable = ['course_id', 'user_id', 'title', 'notes', 'starts_at', 'duration_minutes', 'room'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (LiveSession $s) {
            // Nom de salle long et imprévisible : on ne peut pas tomber dessus par hasard.
            $s->room ??= 'PikineNord-'.Str::studly(Str::slug(Str::limit($s->title, 30, ''))).'-'.Str::lower(Str::random(16));
        });
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function endsAt(): Carbon
    {
        return $this->starts_at->copy()->addMinutes($this->duration_minutes);
    }

    /** a_venir | ouverte | terminee. La salle ouvre 15 minutes avant le début. */
    public function state(): string
    {
        return match (true) {
            now()->greaterThan($this->endsAt()) => 'terminee',
            now()->greaterThanOrEqualTo($this->starts_at->copy()->subMinutes(15)) => 'ouverte',
            default => 'a_venir',
        };
    }

    public function canBeJoinedBy(User $user): bool
    {
        return $user->canManageCourse($this->course)
            || $user->enrollments()->where('course_id', $this->course_id)->exists();
    }

    public static function domain(): string
    {
        return config('lms.visio.domain') ?: 'meet.jit.si';
    }

    /** Sur meet.jit.si, une visio intégrée dans une page est coupée au bout de 5 minutes : on l'ouvre dans un onglet. */
    public static function embeddable(): bool
    {
        return self::domain() !== 'meet.jit.si';
    }

    public function meetingUrl(?User $user = null): string
    {
        $url = 'https://'.self::domain().'/'.$this->room;
        if ($user) {
            $url .= '#userInfo.displayName='.rawurlencode('"'.$user->name.'"').'&config.prejoinConfig.enabled=true';
        }

        return $url;
    }

    public function toCard(User $viewer): array
    {
        $state = $this->state();

        return [
            'id' => $this->id,
            'title' => $this->title,
            'notes' => $this->notes,
            'when' => $this->starts_at->locale('fr')->translatedFormat('l j F à H\hi'),
            'starts_at' => $this->starts_at->format('Y-m-d\TH:i'),
            'duration' => $this->duration_minutes,
            'state' => $state,
            'state_label' => ['a_venir' => 'À venir', 'ouverte' => 'En cours', 'terminee' => 'Terminée'][$state],
            'join_url' => route('live.show', $this),
            'host' => $this->host?->name,
        ];
    }
}
