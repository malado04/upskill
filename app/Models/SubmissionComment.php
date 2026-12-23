<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionComment extends Model
{
    protected $fillable = ['assignment_submission_id', 'user_id', 'body'];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(AssignmentSubmission::class, 'assignment_submission_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return array<string, mixed> */
    public function toView(User $viewer): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'author' => $this->author->name,
            'mine' => $this->user_id === $viewer->id,
            'teacher' => $this->author->isStaff(),
            'when' => $this->created_at->locale('fr')->diffForHumans(),
        ];
    }
}
