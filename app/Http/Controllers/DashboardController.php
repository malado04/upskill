<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Event;
use App\Models\User;
use App\Support\CourseProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $courses = self::coursesFor($user);
        $inProgress = $courses->where('completed', false)->values();
        $current = $inProgress->first();

        $minutes = (int) $user->completedLessons()->sum('duration_minutes');
        $weekMinutes = (int) $user->completedLessons()->wherePivot('created_at', '>=', now()->startOfWeek())->sum('duration_minutes');
        $average = $user->quizAttempts()->avg('score');
        $completedThisMonth = $user->enrollments()->where('completed_at', '>=', now()->startOfMonth())->count();
        $next = $inProgress->where('has_certificate', true)->sortByDesc('percent')->first();

        return Inertia::render('Dashboard', [
            'stats' => [
                ['label' => 'Cours en cours', 'value' => (string) $inProgress->count(), 'sub' => $completedThisMonth.' terminé'.($completedThisMonth > 1 ? 's' : '').' ce mois'],
                ['label' => 'Heures de formation', 'value' => Course::formatDuration($minutes), 'sub' => '+'.Course::formatDuration($weekMinutes).' cette semaine'],
                ['label' => 'Moyenne aux quiz', 'value' => $average === null ? '–' : round($average).' %', 'sub' => self::appreciation($average)],
                ['label' => 'Certificats', 'value' => (string) $user->certificates()->count(), 'sub' => $next ? 'Prochain : '.$next['title'] : 'Continuez vos cours'],
            ],
            'current' => $current,
            'invitations' => \App\Http\Controllers\ClassroomController::invitationsFor($user),
            'classes' => $user->courses()->where('visibility', 'classe')->with('instructor:id,name', 'category:id,color')->get()->map(fn ($c) => [
                'slug' => $c->slug,
                'title' => $c->title,
                'program' => $c->programLabel(),
                'teacher' => $c->instructor?->name,
                'color' => $c->category?->color ?? '#8FC7AE',
            ]),
            'profile' => [
                'complete' => $user->hasLearningProfile(),
                'goal' => $user->goal,
                'level' => $user->educationLevel?->name,
            ],
            'recommended' => \App\Support\Recommendations::courses($user),
            'paths' => \App\Support\Recommendations::followed($user),
            'suggestedPaths' => \App\Support\Recommendations::paths($user, 2),
            'courses' => $inProgress->take(4),
            'assignments' => CourseProgress::pendingAssignmentsQuery($user)->with('course:id,title')->orderBy('due_at')->take(3)->get()->map(fn ($a) => [
                'id' => $a->id,
                'title' => $a->title,
                'course' => $a->course->title,
                'day' => $a->due_at->format('d'),
                'month' => mb_strtoupper(rtrim($a->due_at->locale('fr')->translatedFormat('M'), '.')),
                'this_week' => $a->due_at->lte(now()->endOfWeek()),
            ]),
            'certificates' => self::certificatesFor($user)->take(2),
            'events' => Event::where('starts_at', '>=', now())->orderBy('starts_at')->take(3)->get()->map(fn ($e) => [
                'title' => $e->title,
                'kind' => $e->kind,
                'when' => $e->starts_at->locale('fr')->translatedFormat('l H \h'),
            ]),
        ]);
    }

    /**
     * Cours suivis par l'apprenant, avec progression et leçon à reprendre.
     */
    public static function coursesFor(User $user): Collection
    {
        return $user->enrollments()->with(['course.category', 'course.instructor'])->latest('updated_at')->get()
            ->map(function ($enrollment) use ($user) {
                $course = $enrollment->course;
                $lessons = $course->lessons()->get();
                $done = CourseProgress::completedLessonIds($user, $course)->count();
                $resume = CourseProgress::resumeLesson($user, $course, $enrollment);
                $total = $lessons->count();

                return [
                    'slug' => $course->slug,
                    'title' => $course->title,
                    'category' => $course->category?->name,
                    'color' => $course->category?->color,
                    'cover_url' => $course->coverUrl(),
                    'instructor' => $course->instructor?->name,
                    'has_certificate' => $course->has_certificate,
                    'percent' => $total ? (int) round($done / $total * 100) : 0,
                    'meta' => $enrollment->completed_at ? 'Terminé' : 'Leçon '.min($done + 1, $total).' sur '.$total,
                    'completed' => (bool) $enrollment->completed_at,
                    'resume' => $resume ? [
                        'id' => $resume->id,
                        'number' => $lessons->search(fn ($l) => $l->id === $resume->id) + 1,
                        'title' => $resume->title,
                        'duration' => $resume->duration_minutes.' min',
                    ] : null,
                ];
            });
    }

    public static function certificatesFor(User $user): Collection
    {
        return $user->certificates()->with('course:id,title')->latest('issued_at')->get()->map(fn ($c) => [
            'code' => $c->code,
            'course' => $c->course->title,
            'issued_at' => $c->issued_at->locale('fr')->translatedFormat('j F Y'),
        ]);
    }

    private static function appreciation(?float $average): string
    {
        return match (true) {
            $average === null => 'Aucun devoir corrigé',
            $average >= 80 => 'Très bien',
            $average >= 60 => 'Bien',
            $average >= 50 => 'Passable',
            default => 'À améliorer',
        };
    }
}
