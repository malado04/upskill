<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Parcours : une suite ordonnée de cours, TD et TP pour atteindre un objectif
 * (« Préparer une licence d'informatique », « Devenir infirmier »…).
 */
class LearningPath extends Model
{
    protected $fillable = ['title', 'slug', 'summary', 'description', 'goal_type', 'keywords', 'education_level_id', 'color', 'status'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(EducationLevel::class);
    }

    public function steps(): HasMany
    {
        return $this->hasMany(LearningPathStep::class)->orderBy('position');
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /**
     * Note de correspondance entre le parcours et l'objectif de l'élève :
     * mots de l'objectif retrouvés dans le titre, le résumé ou les mots-clés.
     */
    public function matchScore(?string $goal, ?int $levelId = null): int
    {
        $haystack = mb_strtolower($this->title.' '.$this->summary.' '.$this->keywords);
        $score = 0;
        foreach (self::words($goal) as $word) {
            if (str_contains($haystack, $word)) {
                $score += 2;
            }
        }
        if ($levelId && $this->education_level_id === $levelId) {
            $score += 1;
        }

        return $score;
    }

    /** @return list<string> */
    public static function words(?string $text): array
    {
        $stop = ['les', 'des', 'une', 'pour', 'dans', 'avec', 'devenir', 'preparer', 'préparer', 'faire', 'etre', 'être'];

        return collect(preg_split('/[^\pL\pN]+/u', mb_strtolower((string) $text)))
            ->filter(fn ($w) => mb_strlen($w) >= 4 && ! in_array($w, $stop, true))
            ->values()
            ->all();
    }
}
