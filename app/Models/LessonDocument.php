<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Document d'une leçon : PDF, vidéo, photo, fichier téléversé ou lien externe.
 */
class LessonDocument extends Model
{
    public const TYPES = [
        'pdf' => 'PDF',
        'video' => 'Vidéo',
        'image' => 'Photo',
        'file' => 'Fichier',
        'link' => 'Lien',
    ];

    protected $fillable = ['lesson_id', 'title', 'type', 'path', 'url', 'size', 'position'];

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function href(): ?string
    {
        return $this->path ? Storage::disk('public')->url($this->path) : $this->url;
    }

    public function sizeLabel(): ?string
    {
        if (! $this->size) {
            return null;
        }

        return $this->size >= 1048576
            ? number_format($this->size / 1048576, 1, ',', '').' Mo'
            : max(1, (int) round($this->size / 1024)).' Ko';
    }

    public function toView(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'type' => $this->type,
            'type_label' => self::TYPES[$this->type] ?? $this->type,
            'href' => $this->href(),
            'size' => $this->sizeLabel(),
        ];
    }

    /** Type déduit du fichier téléversé. */
    public static function typeForMime(string $mime): string
    {
        return match (true) {
            $mime === 'application/pdf' => 'pdf',
            str_starts_with($mime, 'video/') => 'video',
            str_starts_with($mime, 'image/') => 'image',
            default => 'file',
        };
    }

    protected static function booted(): void
    {
        static::deleting(function (LessonDocument $document) {
            if ($document->path) {
                Storage::disk('public')->delete($document->path);
            }
        });
    }
}
