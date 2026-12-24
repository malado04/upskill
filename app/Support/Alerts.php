<?php

namespace App\Support;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Notifications\LmsAlert;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Qui prévenir, et de quoi.
 * - Nouveau travail (devoir, exercice, TD, TP, rattrapage) ou nouvelle leçon : les élèves du cours et leurs parents.
 * - Nouveau cours publié dans le catalogue : les personnes qui suivent ce domaine
 *   (centre d'intérêt du profil, ou déjà inscrites à un cours du même domaine).
 */
class Alerts
{
    public static function newWork(Course $course, string $label, string $title, ?string $due, string $url): void
    {
        if ($course->status !== 'published') {
            return;
        }

        $body = "Nouveau travail dans « {$course->title} » : {$label} « {$title} ».".($due ? " À rendre avant le {$due}." : '');
        self::send(self::classMembers($course), new LmsAlert('travail', "{$label} à faire : {$title}", $body, $url,
            [$course->title, "{$label} « {$title} »", $due ?? 'pas de date limite']));
    }

    /** @param  Collection<int, \App\Models\Lesson>  $lessons */
    public static function newLessons(Course $course, Collection $lessons): void
    {
        if ($course->status !== 'published' || $lessons->isEmpty()) {
            return;
        }

        $first = $lessons->first();
        $label = $first->label();
        $title = $lessons->count() > 1 ? "{$first->title} et ".($lessons->count() - 1).' autre(s)' : $first->title;
        $due = $first->due_at?->locale('fr')->translatedFormat('j M Y à H\hi');
        $url = route('learn', [$course, $first]);

        self::send(self::classMembers($course), new LmsAlert('lecon', "Nouveau dans « {$course->title} » : {$title}",
            "Ajouté dans « {$course->title} » : {$label} « {$title} ».".($due ? " À faire avant le {$due}." : ''), $url,
            [$course->title, "{$label} « {$title} »", $due ?? 'pas de date limite']));
    }

    public static function newCourse(Course $course): void
    {
        if ($course->status !== 'published' || $course->visibility !== 'public' || ! $course->category_id) {
            return;
        }

        $domain = $course->category?->name ?? 'votre domaine';
        $followers = User::query()
            ->whereIn('role', [User::ROLE_STUDENT, User::ROLE_PARENT])
            ->where(fn ($q) => $q->whereJsonContains('interests', $course->category_id)
                ->orWhereJsonContains('interests', (string) $course->category_id)
                ->orWhereIn('id', Enrollment::whereIn('course_id', Course::where('category_id', $course->category_id)->select('id'))->select('user_id')))
            ->whereNotIn('id', $course->enrollments()->select('user_id'))
            ->limit(5000)->get();

        self::send($followers, new LmsAlert('cours', "Nouveau cours en {$domain} : {$course->title}",
            "Un nouveau cours vient d’être publié dans le domaine « {$domain} » : {$course->title}. {$course->summary}",
            route('courses.show', $course), [$domain, $course->title]));
    }

    /** Élèves du cours et parents de ces élèves. */
    private static function classMembers(Course $course): Collection
    {
        $students = $course->students()->with('guardians')->get();

        return $students->merge($students->flatMap->guardians)->unique('id')->values();
    }

    private static function send(Collection $users, LmsAlert $alert): void
    {
        if ($users->isNotEmpty()) {
            Notification::send($users, $alert);
        }
    }
}
