<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lesson extends Model
{
    public const TYPES = [
        'video' => 'Vidéo',
        'text' => 'Lecture',
        'quiz' => 'Quiz',
        'exam' => 'Examen',
    ];

    /** Nature pédagogique du contenu. */
    public const KINDS = [
        'cours' => 'Cours',
        'td' => 'TD',
        'tp' => 'TP',
    ];

    protected $fillable = [
        'course_module_id', 'title', 'type', 'kind', 'video_url', 'content', 'summary', 'objectives',
        'duration_minutes', 'due_at', 'position',
    ];

    protected function casts(): array
    {
        return [
            'objectives' => 'array',
            'due_at' => 'datetime',
        ];
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'course_module_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(QuizQuestion::class)->orderBy('position');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(LessonDocument::class)->orderBy('position');
    }

    /** Leçon évaluée par des questions (QCM ou examen). */
    /** Nom court affiché dans les alertes : QCM, examen, TD, TP ou leçon. */
    public function label(): string
    {
        return match (true) {
            $this->type === 'quiz' => 'QCM',
            $this->type === 'exam' => 'examen',
            in_array($this->kind, ['td', 'tp'], true) => strtoupper($this->kind),
            default => 'leçon',
        };
    }

    public function isAssessment(): bool
    {
        return in_array($this->type, ['quiz', 'exam'], true);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(LessonComment::class)->latest();
    }
}
