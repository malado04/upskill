<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use App\Support\CourseProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LearnController extends Controller
{
    public function show(Request $request, Course $course, ?Lesson $lesson = null): Response|RedirectResponse
    {
        $user = $request->user();
        $enrollment = $user->enrollments()->where('course_id', $course->id)->first();

        if (! $enrollment) {
            return redirect()->route('courses.show', $course)->with('error', 'Inscrivez-vous pour accéder aux leçons.');
        }

        $course->load('modules.lessons');
        $lessons = $course->modules->flatMap->lessons->values();

        $lesson ??= CourseProgress::resumeLesson($user, $course, $enrollment);
        abort_unless($lesson && $lessons->contains('id', $lesson->id), 404);

        if ($enrollment->last_lesson_id !== $lesson->id) {
            $enrollment->update(['last_lesson_id' => $lesson->id]);
        }

        $done = CourseProgress::completedLessonIds($user, $course);
        $index = $lessons->search(fn ($l) => $l->id === $lesson->id);
        $module = $course->modules->firstWhere('id', $lesson->course_module_id);

        return Inertia::render('Learn/Lesson', [
            'course' => [
                'slug' => $course->slug,
                'title' => $course->title,
                'has_certificate' => $course->has_certificate,
                'pass_mark' => $course->pass_mark,
                'total' => $lessons->count(),
                'done' => $done->count(),
                'percent' => $lessons->count() ? (int) round($done->count() / $lessons->count() * 100) : 0,
                'modules' => $course->modules->map(fn ($m, $i) => [
                    'id' => $m->id,
                    'title' => ($i + 1).' · '.$m->title,
                    'done' => $m->lessons->whereIn('id', $done)->count(),
                    'count' => $m->lessons->count(),
                    'lessons' => $m->lessons->map(fn ($l) => [
                        'id' => $l->id,
                        'title' => $l->title,
                        'duration' => $l->duration_minutes.' min',
                        'done' => $done->contains($l->id),
                        'current' => $l->id === $lesson->id,
                    ]),
                ]),
            ],
            'lesson' => [
                'id' => $lesson->id,
                'number' => $index + 1,
                'title' => $lesson->title,
                'type' => $lesson->type,
                'module' => $module?->title,
                'module_number' => $course->modules->search(fn ($m) => $m->id === $module?->id) + 1,
                'video_url' => $lesson->video_url,
                'content' => $lesson->content,
                'objectives' => $lesson->objectives ?? [],
                'resources' => $lesson->resources ?? [],
                'duration' => $lesson->duration_minutes.' min',
                'done' => $done->contains($lesson->id),
            ],
            'quizzes' => $lessons->where('type', 'quiz')->values()->map(fn ($l) => [
                'id' => $l->id,
                'title' => $l->title,
                'module' => $course->modules->firstWhere('id', $l->course_module_id)?->title,
                'duration' => $l->duration_minutes.' min',
                'done' => $done->contains($l->id),
            ]),
            'comments' => $lesson->comments()->with('user:id,name,role')->take(50)->get()->map(fn ($c) => [
                'id' => $c->id,
                'body' => $c->body,
                'author' => $c->user->name,
                'initials' => $c->user->initials(),
                'is_staff' => $c->user->isStaff(),
                'when' => $c->created_at->locale('fr')->diffForHumans(),
            ]),
            'previousId' => $index > 0 ? $lessons[$index - 1]->id : null,
            'nextId' => $lessons[$index + 1]->id ?? null,
        ]);
    }

    public function complete(Request $request, Lesson $lesson): RedirectResponse
    {
        $user = $request->user();
        $course = $lesson->module->course;

        abort_unless($user->enrollments()->where('course_id', $course->id)->exists(), 403);

        $certificate = CourseProgress::completeLesson($user, $lesson);

        if ($certificate) {
            return redirect()->route('dashboard')->with('success', 'Bravo ! Cours terminé, votre certificat est disponible.');
        }

        $next = $course->lessons()->get()->skipUntil(fn ($l) => $l->id === $lesson->id)->skip(1)->first();

        return $next
            ? redirect()->route('learn', [$course, $next])
            : redirect()->route('learn', [$course, $lesson])->with('success', 'Leçon terminée.');
    }

    public function comment(Request $request, Lesson $lesson): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canManageCourse($lesson->module->course) || $user->enrollments()->where('course_id', $lesson->module->course_id)->exists(), 403);

        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $lesson->comments()->create([...$data, 'user_id' => $user->id]);

        return back()->with('success', 'Message publié.');
    }
}
