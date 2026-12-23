<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Book extends Model
{
    protected $fillable = ['title', 'slug', 'author', 'summary', 'category_id', 'education_level_id', 'course_id', 'cover_path',
        'file_path', 'file_size', 'pages', 'license', 'downloadable', 'is_published', 'reads'];

    protected function casts(): array
    {
        return ['downloadable' => 'boolean', 'is_published' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::deleting(function (Book $book) {
            if ($book->file_path) {
                Storage::disk('local')->delete($book->file_path);
            }
            if ($book->cover_path) {
                Storage::disk('public')->delete($book->cover_path);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(EducationLevel::class, 'education_level_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /** Lecture : un compte suffit, sauf pour un livre réservé aux inscrits d'un cours. */
    public function canBeReadBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        if ($user->isStaff()) {
            return true;
        }
        if (! $this->is_published) {
            return false;
        }

        return ! $this->course_id
            || $user->enrollments()->where('course_id', $this->course_id)->exists()
            || $user->children()->whereIn('users.id', Enrollment::where('course_id', $this->course_id)->select('user_id'))->exists();
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null;
    }

    /** @return array<string, mixed> */
    public function toCard(): array
    {
        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'author' => $this->author,
            'category' => $this->category?->name,
            'level' => $this->level?->name,
            'color' => $this->category?->color ?? '#8FC7AE',
            'cover_url' => $this->coverUrl(),
            'pages' => $this->pages,
            'course' => $this->course?->title,
        ];
    }
}
