<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Event;
use App\Support\CourseProgress;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $enrollments = $user->enrollments()->with(['course.category', 'lastLesson'])->latest('updated_at')->get();

        $courses = $enrollments->map(function ($enrollment) use ($user) {
            $course = $enrollment->course;
            $total = $course->lessons()->count();
            $done = CourseProgress::completedLessonIds($user, $course)->count();
            $resume = CourseProgress::resumeLesson($user, $course, $enrollment);

            return [
                'slug' => $course->slug,
                'title' => $course->title,
                'color' => $course->category?->color,
                'percent' => $total ? (int) round($done / $total * 100) : 0,
                'meta' => $enrollment->completed_at ? 'Terminé' : 'Leçon '.min($done + 1, $total).' sur '.$total,
                'completed' => (bool) $enrollment->completed_at,
                'resume' => $resume ? ['id' => $resume->id, 'title' => $resume->title, 'duration' => $resume->duration_minutes.' min'] : null,
            ];
        });

        $current = $courses->firstWhere('completed', false);
        $courseIds = $enrollments->pluck('course_id');
        $minutes = (int) $user->completedLessons()->sum('duration_minutes');

        $assignments = Assignment::with('course:id,title')
            ->whereIn('course_id', $courseIds)
            ->where('due_at', '>=', now())
            ->whereDoesntHave('submissions', fn ($q) => $q->where('user_id', $user->id))
            ->orderBy('due_at')
            ->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'title' => $a->title,
                'course' => $a->course->title,
                'day' => $a->due_at->format('d'),
                'month' => mb_strtoupper($a->due_at->locale('fr')->translatedFormat('M')),
            ]);

        return Inertia::render('Dashboard', [
            'stats' => [
                'in_progress' => $courses->where('completed', false)->count(),
                'completed' => $courses->where('completed', true)->count(),
                'hours' => Course::formatDuration($minutes),
                'certificates' => $user->certificates()->count(),
            ],
            'current' => $current,
            'courses' => $courses->values(),
            'assignments' => $assignments,
            'certificates' => $user->certificates()->with('course:id,title')->latest('issued_at')->get()->map(fn ($c) => [
                'code' => $c->code,
                'course' => $c->course->title,
                'issued_at' => $c->issued_at->locale('fr')->translatedFormat('j F Y'),
            ]),
            'events' => Event::where('starts_at', '>=', now())->orderBy('starts_at')->take(3)->get()->map(fn ($e) => [
                'title' => $e->title,
                'kind' => $e->kind,
                'when' => $e->starts_at->locale('fr')->translatedFormat('l H \h'),
            ]),
        ]);
    }
}
