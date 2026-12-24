<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'phone', 'birth_date', 'password', 'role', 'education_level_id', 'goal_type', 'goal', 'interests', 'notify_email', 'whatsapp_opt_in', 'whatsapp_opt_in_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_INSTRUCTOR = 'instructor';

    public const ROLE_STUDENT = 'student';

    public const ROLE_PARENT = 'parent';

    /** Ce que l'élève souhaite : un métier, ou préparer une formation (concours, licence…). */
    public const GOAL_TYPES = [
        'metier' => 'Devenir…',
        'formation' => 'Préparer une formation',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'birth_date' => 'date',
            'interests' => 'array',
            'notify_email' => 'boolean',
            'whatsapp_opt_in' => 'boolean',
            'whatsapp_opt_in_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Administrateur ou formateur : accès à l'espace de gestion des cours.
     */
    public function isStaff(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_INSTRUCTOR], true);
    }

    public function canManageCourse(Course $course): bool
    {
        return $this->isAdmin() || ($this->role === self::ROLE_INSTRUCTOR && $course->instructor_id === $this->id);
    }

    public function homeRoute(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => route('admin.dashboard'),
            self::ROLE_INSTRUCTOR => route('admin.courses.index'),
            self::ROLE_PARENT => route('parent.dashboard'),
            default => route('dashboard'),
        };
    }

    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim($this->name)))
            ->filter()
            ->take(2)
            ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
    }

    public function firstName(): string
    {
        return explode(' ', trim($this->name))[0];
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'enrollments')->withPivot('completed_at', 'last_lesson_id')->withTimestamps();
    }

    public function completedLessons(): BelongsToMany
    {
        return $this->belongsToMany(Lesson::class, 'lesson_completions')->withTimestamps();
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(EducationLevel::class);
    }

    public function learningPaths(): BelongsToMany
    {
        return $this->belongsToMany(LearningPath::class)->withTimestamps();
    }

    /** Profil d'objectif renseigné (niveau et objectif). */
    public function hasLearningProfile(): bool
    {
        return $this->education_level_id !== null && filled($this->goal);
    }

    /** E-mail « Mot de passe oublié » en français, avec le lien de la plateforme. */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\ResetPasswordNotification($token));
    }

    /** Enfants suivis par ce parent. */
    public function children(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'guardianships', 'parent_id', 'student_id')->withPivot('relationship')->withTimestamps();
    }

    /** Parents de cet apprenant. */
    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'guardianships', 'student_id', 'parent_id')->withPivot('relationship')->withTimestamps();
    }

    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    /**
     * Peut écrire à cette personne : l'administration écrit à tous et tous lui écrivent ;
     * un maître et un élève de l'une de ses classes ; un parent et le maître de son enfant.
     */
    public function canMessage(User $other): bool
    {
        if ($other->id === $this->id) {
            return false;
        }
        if ($this->isAdmin() || $other->isAdmin()) {
            return true;
        }
        [$teacher, $other2] = $this->role === self::ROLE_INSTRUCTOR ? [$this, $other] : [$other, $this];
        if ($teacher->role !== self::ROLE_INSTRUCTOR || $other2->role === self::ROLE_INSTRUCTOR) {
            return false;
        }
        $learners = $other2->role === self::ROLE_PARENT ? $other2->children()->pluck('users.id')->all() : [$other2->id];

        return Enrollment::whereIn('user_id', $learners)
            ->whereIn('course_id', $teacher->taughtCourses()->select('id'))
            ->exists();
    }

    /**
     * Personnes à qui l'on peut écrire, pour démarrer une conversation.
     */
    public function messageContacts()
    {
        $query = User::query()->whereKeyNot($this->id);

        return match ($this->role) {
            self::ROLE_ADMIN => $query->whereIn('role', [self::ROLE_INSTRUCTOR, self::ROLE_ADMIN]),
            self::ROLE_INSTRUCTOR => $query->where(fn ($q) => $q->where('role', self::ROLE_ADMIN)
                ->orWhereIn('id', Enrollment::whereIn('course_id', $this->taughtCourses()->select('id'))->select('user_id'))),
            self::ROLE_PARENT => $query->where(fn ($q) => $q->where('role', self::ROLE_ADMIN)
                ->orWhereIn('id', Course::whereIn('id', Enrollment::whereIn('user_id', $this->children()->select('users.id'))->select('course_id'))->select('instructor_id'))),
            default => $query->where(fn ($q) => $q->where('role', self::ROLE_ADMIN)
                ->orWhereIn('id', Course::whereIn('id', $this->enrollments()->select('course_id'))->select('instructor_id'))),
        };
    }

    public function taughtCourses(): HasMany
    {
        return $this->hasMany(Course::class, 'instructor_id');
    }
}
