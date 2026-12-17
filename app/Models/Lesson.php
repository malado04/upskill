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
    ];

    protected $fillable = [
        'course_module_id', 'title', 'type', 'video_url', 'content', 'objectives',
        'resources', 'duration_minutes', 'position',
    ];

    protected function casts(): array
    {
        return [
            'objectives' => 'array',
            'resources' => 'array',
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

    public function comments(): HasMany
    {
        return $this->hasMany(LessonComment::class)->latest();
    }
}
