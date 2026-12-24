<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    /** Types de travaux qu'un maître peut publier. */
    public const KINDS = [
        'devoir' => 'Devoir',
        'exercice' => 'Exercice',
        'td' => 'TD',
        'tp' => 'TP',
        'rattrapage' => 'Rattrapage',
    ];

    protected $fillable = ['course_id', 'user_id', 'title', 'kind', 'instructions', 'due_at'];

    protected function casts(): array
    {
        return ['due_at' => 'datetime'];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }
}
