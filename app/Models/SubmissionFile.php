<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class SubmissionFile extends Model
{
    protected $fillable = ['assignment_submission_id', 'path', 'name', 'mime', 'size', 'position'];

    protected static function booted(): void
    {
        static::deleting(fn (SubmissionFile $f) => Storage::disk('local')->delete($f->path));
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(AssignmentSubmission::class, 'assignment_submission_id');
    }

    /** L'élève, ses parents et ceux qui gèrent le cours. */
    public function canBeSeenBy(User $user): bool
    {
        $submission = $this->submission;

        return $submission->user_id === $user->id
            || $user->canManageCourse($submission->assignment->course)
            || $user->children()->whereKey($submission->user_id)->exists();
    }

    /** @return array<string, mixed> */
    public function toView(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'url' => route('submissions.file', $this),
            'image' => in_array($this->mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true),
            'size' => max(1, (int) round($this->size / 1024)).' Ko',
        ];
    }
}
