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
        'tous' => 'Tous niveaux',
    ];

    public const STATUSES = [
        'draft' => 'Brouillon',
        'pending' => 'En attente de validation',
        'published' => 'Publié',
    ];

    protected $fillable = [
        'category_id', 'cycle_id', 'grade_id', 'instructor_id', 'title', 'slug', 'summary', 'description', 'level',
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

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(Cycle::class);
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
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
            'cycle' => $this->cycle?->name,
            'grade' => $this->grade?->name,
            // Badge de niveau scolaire : la classe, sinon le cycle (pas pour la formation pro).
            'badge' => $this->grade?->name ?? ($this->cycle?->slug !== 'formation-professionnelle' ? $this->cycle?->name : null),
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
