<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizAttempt extends Model
{
    protected $fillable = ['user_id', 'lesson_id', 'score', 'passed', 'status', 'answers', 'feedback', 'graded_by', 'graded_at'];

    protected function casts(): array
    {
        return ['passed' => 'boolean', 'answers' => 'array', 'graded_at' => 'datetime'];
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
