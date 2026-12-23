<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssignmentSubmission extends Model
{
    protected $fillable = ['assignment_id', 'user_id', 'answer', 'grade', 'graded_at'];

    protected function casts(): array
    {
        return ['graded_at' => 'datetime'];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(SubmissionFile::class)->orderBy('position');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(SubmissionComment::class)->oldest('id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
