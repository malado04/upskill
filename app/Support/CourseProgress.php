<?php

namespace App\Support;

use App\Models\Assignment;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Support\Collection;

class CourseProgress
{
    /**
     * Identifiants des leçons terminées par l'apprenant dans ce cours.
     *
     * @return Collection<int, int>
     */
    public static function completedLessonIds(User $user, Course $course): Collection
    {
        return $user->completedLessons()
            ->whereIn('lessons.id', $course->lessons()->select('lessons.id'))
            ->pluck('lessons.id');
    }

    public static function percent(User $user, Course $course): int
    {
        $total = $course->lessons()->count();

        if ($total === 0) {
            return 0;
        }

        return (int) round(self::completedLessonIds($user, $course)->count() / $total * 100);
    }

    /**
     * Leçon à reprendre : la dernière ouverte, sinon la première non terminée.
     */
    public static function resumeLesson(User $user, Course $course, ?Enrollment $enrollment = null): ?Lesson
    {
        $enrollment ??= $user->enrollments()->where('course_id', $course->id)->first();
        $done = self::completedLessonIds($user, $course);
        $lessons = $course->lessons()->get();

        $last = $enrollment?->last_lesson_id ? $lessons->firstWhere('id', $enrollment->last_lesson_id) : null;

        if ($last && ! $done->contains($last->id)) {
            return $last;
        }

        return $lessons->first(fn (Lesson $lesson) => ! $done->contains($lesson->id)) ?? $lessons->last();
    }

    /**
     * Marque une leçon comme terminée et délivre le certificat si le cours est fini.
     */
    public static function completeLesson(User $user, Lesson $lesson): ?Certificate
    {
        $course = $lesson->module->course;

        $user->completedLessons()->syncWithoutDetaching([$lesson->id]);

        $enrollment = Enrollment::firstOrCreate(['user_id' => $user->id, 'course_id' => $course->id]);
        $enrollment->update(['last_lesson_id' => $lesson->id]);

        if (self::percent($user, $course) < 100 || $enrollment->completed_at) {
            return null;
        }

        $enrollment->update(['completed_at' => now()]);

        if (! $course->has_certificate) {
            return null;
        }

        return Certificate::firstOrCreate(
            ['user_id' => $user->id, 'course_id' => $course->id],
            ['code' => Certificate::newCode(), 'issued_at' => now()],
        );
    }

    /**
     * Devoirs à venir, non rendus, des cours suivis par l'apprenant.
     */
    public static function pendingAssignmentsQuery(User $user)
    {
        return Assignment::query()
            ->whereIn('course_id', $user->enrollments()->select('course_id'))
            ->where('due_at', '>=', now())
            ->whereDoesntHave('submissions', fn ($q) => $q->where('user_id', $user->id));
    }

    public static function pendingAssignmentsCount(User $user): int
    {
        return self::pendingAssignmentsQuery($user)->count();
    }
}
