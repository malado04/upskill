<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Avis noté de 1 à 5 étoiles : sur un cours (élèves inscrits seulement) ou sur la plateforme (course_id vide).
 * L'administrateur peut masquer un avis ; la note du cours ne compte que les avis visibles.
 */
class Review extends Model
{
    protected $fillable = ['user_id', 'course_id', 'rating', 'body', 'is_hidden'];

    protected function casts(): array
    {
        return ['is_hidden' => 'boolean', 'rating' => 'integer'];
    }

    protected static function booted(): void
    {
        $sync = fn (Review $r) => $r->course_id && Course::find($r->course_id)?->refreshRating();
        static::saved($sync);
        static::deleted($sync);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function scopeVisible(Builder $q): void
    {
        $q->where('is_hidden', false);
    }

    public function scopeSite(Builder $q): void
    {
        $q->whereNull('course_id');
    }

    /** Ce que le public voit : prénom et initiale du nom, jamais l'e-mail. */
    public function toPublic(): array
    {
        $parts = preg_split('/\s+/', trim($this->user?->name ?? 'Anonyme'));
        $name = $parts[0].(count($parts) > 1 ? ' '.mb_substr(end($parts), 0, 1).'.' : '');

        return [
            'id' => $this->id,
            'rating' => $this->rating,
            'body' => $this->body,
            'author' => $name,
            'initials' => $this->user?->initials(),
            'role' => match ($this->user?->role) {
                User::ROLE_PARENT => 'Parent',
                User::ROLE_INSTRUCTOR => 'Formateur',
                User::ROLE_ADMIN => 'Équipe',
                default => 'Apprenant',
            },
            'date' => $this->created_at->locale('fr')->translatedFormat('j F Y'),
        ];
    }

    /** Moyenne et nombre d'avis visibles, avec la répartition par étoiles. */
    public static function summary(Builder $query): array
    {
        $counts = (clone $query)->visible()->selectRaw('rating, count(*) as n')->groupBy('rating')->pluck('n', 'rating');
        $total = (int) $counts->sum();

        return [
            'count' => $total,
            'average' => $total ? round($counts->map(fn ($n, $r) => $n * $r)->sum() / $total, 1) : null,
            'stars' => collect([5, 4, 3, 2, 1])->map(fn ($s) => ['stars' => $s, 'count' => (int) ($counts[$s] ?? 0), 'percent' => $total ? round(($counts[$s] ?? 0) * 100 / $total) : 0])->values(),
        ];
    }
}
