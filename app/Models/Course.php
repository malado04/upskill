<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Storage;

class Course extends Model
{
    use HasFactory;

    public const LEVELS = [
        'debutant' => 'Débutant',
        'intermediaire' => 'Intermédiaire',
        'avance' => 'Avancé',
        'tous' => 'Pour tous',
    ];

    public const STATUSES = [
        'draft' => 'Brouillon',
        'pending' => 'En attente de validation',
        'published' => 'Publié',
    ];

    /** Types de cours proposés par le maître ou la Mairie. */
    public const PROGRAMS = [
        'cours' => 'Cours',
        'revision' => 'Révision en ligne',
        'rattrapage' => 'Rattrapage',
        'vacances' => 'Cours de vacances',
        'fetes' => 'Cours pendant les fêtes',
        'examen' => 'Préparation d’examen',
        'examen_blanc' => 'Examen blanc',
        'concours' => 'Préparation de concours',
    ];

    public const VISIBILITIES = [
        'public' => 'Catalogue public',
        'classe' => 'Classe privée (sur invitation)',
    ];

    protected $fillable = [
        'visibility', 'program', 'join_code', 'starts_on', 'ends_on',
        'category_id', 'education_level_id', 'instructor_id', 'title', 'slug', 'summary', 'description', 'level',
        'price', 'status', 'has_certificate', 'has_live_sessions', 'pass_mark', 'rating', 'cover_path', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'has_certificate' => 'boolean',
            'has_live_sessions' => 'boolean',
            'price' => 'integer',
            'rating' => 'float',
            'published_at' => 'datetime',
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    /**
     * Cours visibles de tous : publiés et non réservés à une classe.
     */
    public function scopeListed(Builder $query): Builder
    {
        return $query->published()->where('visibility', 'public');
    }

    public function isClassroom(): bool
    {
        return $this->visibility === 'classe';
    }

    public function programLabel(): string
    {
        return self::PROGRAMS[$this->program] ?? self::PROGRAMS['cours'];
    }

    public static function newJoinCode(): string
    {
        do {
            $code = strtoupper(\Illuminate\Support\Str::random(6));
        } while (preg_match('/[0O1IL]/', $code) || static::where('join_code', $code)->exists());

        return $code;
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(CourseInvitation::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->latest();
    }

    /** La note affichée est la moyenne des avis visibles des élèves. */
    public function refreshRating(): void
    {
        $avg = $this->reviews()->visible()->avg('rating');
        $this->forceFill(['rating' => $avg ? round($avg, 1) : null])->saveQuietly();
    }

    public function liveSessions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LiveSession::class)->orderBy('starts_at');
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(EducationLevel::class);
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function modules(): HasMany
    {
        return $this->hasMany(CourseModule::class)->orderBy('position');
    }

    public function lessons(): HasManyThrough
    {
        return $this->hasManyThrough(Lesson::class, CourseModule::class)
            ->orderBy('course_modules.position')
            ->orderBy('lessons.position');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'enrollments')->withTimestamps();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null;
    }

    public function levelLabel(): string
    {
        return self::LEVELS[$this->level] ?? $this->level;
    }

    public function isPaid(): bool
    {
        return $this->price > 0;
    }

    /** Le cours payant est-il réglé par cet utilisateur ? */
    public function isPaidBy(User $user): bool
    {
        return ! $this->isPaid() || Payment::where('user_id', $user->id)->where('course_id', $this->id)->where('status', 'paid')->exists();
    }

    /** Ouvre (ou reprend) la demande de paiement en attente de cet utilisateur. */
    public function pendingPaymentFor(User $user): Payment
    {
        return Payment::firstOrCreate(
            ['user_id' => $user->id, 'course_id' => $this->id, 'status' => 'pending'],
            ['amount' => $this->price],
        );
    }

    public function priceLabel(): string
    {
        return $this->price > 0 ? number_format($this->price, 0, ',', ' ').' FCFA' : 'Gratuit';
    }

    /**
     * Données d'une carte de cours (catalogue, accueil).
     */
    public function toCard(): array
    {
        $minutes = (int) ($this->lessons_sum_duration_minutes ?? $this->lessons()->sum('duration_minutes'));

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'summary' => $this->summary,
            'category' => $this->category?->name,
            'color' => $this->category?->color ?? '#8FC7AE',
            'cover_url' => $this->coverUrl(),
            'education_level' => $this->educationLevel?->name,
            'program' => $this->program !== 'cours' ? $this->programLabel() : null,
            'instructor' => $this->instructor?->name,
            'instructor_initials' => $this->instructor?->initials(),
            'lessons_count' => (int) ($this->lessons_count ?? $this->lessons()->count()),
            'duration' => self::formatDuration($minutes),
            'level' => $this->levelLabel(),
            'rating' => $this->rating ? number_format($this->rating, 1, ',', '') : null,
            'price' => $this->priceLabel(),
            'is_free' => $this->price === 0,
        ];
    }

    public static function formatDuration(int $minutes): string
    {
        if ($minutes < 60) {
            return $minutes.' min';
        }

        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return $rest ? sprintf('%d h %02d', $hours, $rest) : $hours.' h';
    }
}
