<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrollment extends Model
{
    protected $fillable = ['user_id', 'course_id', 'academic_year_id', 'last_lesson_id', 'completed_at'];

    protected static function booted(): void
    {
        // Chaque inscription est rattachée à l'année scolaire en cours.
        static::creating(function (Enrollment $enrollment) {
            $enrollment->academic_year_id ??= AcademicYear::current()?->id;
        });
    }

    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function lastLesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class, 'last_lesson_id');
    }
}
