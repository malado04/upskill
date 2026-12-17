<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\QuizAttempt;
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
        $quizLessonIds = $lessons->where('type', 'quiz')->pluck('id');
        $bestScores = $user->quizAttempts()->whereIn('lesson_id', $quizLessonIds)
            ->selectRaw('lesson_id, max(score) as best')->groupBy('lesson_id')->pluck('best', 'lesson_id');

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
            'quiz' => $lesson->type === 'quiz' ? $this->quizFor($user, $lesson) : null,
            'quizzes' => $lessons->where('type', 'quiz')->values()->map(fn ($l) => [
                'id' => $l->id,
                'title' => $l->title,
                'module' => $course->modules->firstWhere('id', $l->course_module_id)?->title,
                'duration' => $l->duration_minutes.' min',
                'done' => $done->contains($l->id),
                'best' => $bestScores[$l->id] ?? null,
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

        // Un QCM se valide en le réussissant, pas avec le bouton « Terminer ».
        if ($lesson->type === 'quiz' && $lesson->questions()->exists()) {
            return back()->with('error', 'Répondez au quiz pour valider cette leçon.');
        }

        return $this->afterCompletion($user, $lesson, $course);
    }

    /**
     * Corrige un QCM : chaque question rapporte ses points si les réponses
     * cochées sont exactement les bonnes. Réussi si la note atteint le seuil du cours.
     */
    public function submitQuiz(Request $request, Lesson $lesson): RedirectResponse
    {
        $user = $request->user();
        $course = $lesson->module->course;

        abort_unless($lesson->type === 'quiz' && $user->enrollments()->where('course_id', $course->id)->exists(), 403);

        $data = $request->validate([
            'answers' => ['required', 'array'],
            'answers.*' => ['array'],
            'answers.*.*' => ['integer'],
        ]);

        $questions = $lesson->questions()->with('options')->get();
        abort_if($questions->isEmpty(), 404);

        $total = 0;
        $earned = 0;
        $results = [];
        foreach ($questions as $question) {
            $chosen = collect($data['answers'][$question->id] ?? [])->map(fn ($id) => (int) $id)->unique()->sort()->values();
            $correct = $question->options->where('is_correct', true)->pluck('id')->sort()->values();
            $ok = $chosen->isNotEmpty() && $chosen->all() === $correct->all();
            $total += $question->points;
            $earned += $ok ? $question->points : 0;
            $results[$question->id] = ['chosen' => $chosen->all(), 'correct' => $ok];
        }

        $score = $total ? (int) round($earned / $total * 100) : 0;
        $passed = $score >= $course->pass_mark;

        QuizAttempt::create([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'score' => $score,
            'passed' => $passed,
            'answers' => $results,
        ]);

        if (! $passed) {
            return back()->with('error', "Note : {$score} %. Il faut {$course->pass_mark} % pour valider. Relisez la leçon et réessayez.");
        }

        if ($user->completedLessons()->where('lessons.id', $lesson->id)->exists()) {
            return back()->with('success', "Quiz réussi : {$score} %.");
        }

        session()->flash('success', "Quiz réussi : {$score} % !");

        return $this->afterCompletion($user, $lesson, $course);
    }

    private function afterCompletion($user, Lesson $lesson, Course $course): RedirectResponse
    {
        $certificate = CourseProgress::completeLesson($user, $lesson);

        if ($certificate) {
            return redirect()->route('dashboard')->with('success', 'Bravo ! Cours terminé, votre certificat est disponible.');
        }

        $next = $course->lessons()->get()->skipUntil(fn ($l) => $l->id === $lesson->id)->skip(1)->first();

        return $next
            ? redirect()->route('learn', [$course, $next])
            : redirect()->route('learn', [$course, $lesson])->with('success', 'Leçon terminée.');
    }

    private function quizFor($user, Lesson $lesson): array
    {
        $last = $user->quizAttempts()->where('lesson_id', $lesson->id)->latest('id')->first();

        return [
            'questions' => $lesson->questions()->with('options')->get()->map(fn ($q) => [
                'id' => $q->id,
                'question' => $q->question,
                'type' => $q->type,
                'points' => $q->points,
                'options' => $q->options->map(fn ($o) => ['id' => $o->id, 'label' => $o->label]),
            ]),
            'attempts' => $user->quizAttempts()->where('lesson_id', $lesson->id)->count(),
            'best' => $user->quizAttempts()->where('lesson_id', $lesson->id)->max('score'),
            'last' => $last ? [
                'score' => $last->score,
                'passed' => $last->passed,
                'results' => $last->answers,
                'when' => $last->created_at->locale('fr')->diffForHumans(),
            ] : null,
        ];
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
