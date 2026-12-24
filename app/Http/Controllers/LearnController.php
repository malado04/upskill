<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use App\Support\Assessment;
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
        $quizLessonIds = $lessons->whereIn('type', ['quiz', 'exam'])->pluck('id');
        $bestScores = $user->quizAttempts()->whereIn('lesson_id', $quizLessonIds)
            ->selectRaw('lesson_id, max(score) as best')->groupBy('lesson_id')->pluck('best', 'lesson_id');

        return Inertia::render('Learn/Lesson', [
            'course' => [
                'slug' => $course->slug,
                'title' => $course->title,
                'has_certificate' => $course->has_certificate,
                'is_classroom' => $course->isClassroom(),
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
                        'type' => $l->type,
                        'kind' => $l->kind,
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
                'summary' => $lesson->summary,
                'kind' => $lesson->kind,
                'due' => $lesson->due_at?->locale('fr')->translatedFormat('l j F à H\\hi'),
                'late' => (bool) $lesson->due_at?->isPast(),
                'documents' => $lesson->documents()->get()->map->toView(),
                'objectives' => $lesson->objectives ?? [],
                'duration' => $lesson->duration_minutes.' min',
                'done' => $done->contains($lesson->id),
            ],
            'quiz' => $lesson->isAssessment() ? $this->quizFor($request, $lesson) : null,
            'quizzes' => $lessons->whereIn('type', ['quiz', 'exam'])->values()->map(fn ($l) => [
                'id' => $l->id,
                'title' => $l->title,
                'type' => $l->type,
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

        // Un QCM ou un examen se valide en le réussissant, pas avec le bouton « Terminer ».
        if ($lesson->isAssessment() && $lesson->questions()->exists()) {
            return back()->with('error', 'Répondez aux questions pour valider cette leçon.');
        }

        return $this->afterCompletion($user, $lesson, $course);
    }

    /**
     * Démarre le chrono d'un examen.
     */
    public function startExam(Request $request, Lesson $lesson): RedirectResponse
    {
        $user = $request->user();
        abort_unless($lesson->type === 'exam' && $user->enrollments()->where('course_id', $lesson->module->course_id)->exists(), 403);

        if ($user->quizAttempts()->where('lesson_id', $lesson->id)->where('status', 'pending')->exists()) {
            return back()->with('error', 'Votre copie est en cours de correction.');
        }

        $request->session()->put(Assessment::examSessionKey($lesson), now()->timestamp);

        return back();
    }

    /**
     * Corrige un QCM ou une copie d'examen. Réussi si la note atteint le seuil du cours ;
     * un examen avec questions ouvertes attend la correction du formateur.
     */
    public function submitQuiz(Request $request, Lesson $lesson): RedirectResponse
    {
        $user = $request->user();
        $course = $lesson->module->course;

        abort_unless($lesson->isAssessment() && $user->enrollments()->where('course_id', $course->id)->exists(), 403);
        abort_unless($lesson->questions()->exists(), 404);

        $data = $request->validate(['answers' => ['required', 'array']]);

        if ($lesson->type === 'exam') {
            $key = Assessment::examSessionKey($lesson);
            $started = $request->session()->pull($key);
            if (! $started) {
                return back()->with('error', 'Commencez l’examen avant d’envoyer votre copie.');
            }
            if (now()->timestamp - $started > $lesson->duration_minutes * 60 + Assessment::GRACE_SECONDS) {
                return back()->with('error', 'Le temps de l’examen est écoulé : la copie n’a pas été acceptée. Vous pouvez recommencer.');
            }
            if ($user->quizAttempts()->where('lesson_id', $lesson->id)->where('status', 'pending')->exists()) {
                return back()->with('error', 'Votre copie précédente est en cours de correction.');
            }
        }

        $attempt = Assessment::submit($user, $lesson, $data['answers']);
        $label = $lesson->type === 'exam' ? 'Examen' : 'Quiz';

        if ($attempt->status === 'pending') {
            return back()->with('success', 'Copie envoyée. Votre formateur corrige les questions ouvertes, la note apparaîtra ici.');
        }

        if (! $attempt->passed) {
            return back()->with('error', "Note : {$attempt->score} %. Il faut {$course->pass_mark} % pour valider. Relisez la leçon et réessayez.");
        }

        if ($user->completedLessons()->where('lessons.id', $lesson->id)->exists()) {
            return back()->with('success', "{$label} réussi : {$attempt->score} %.");
        }

        session()->flash('success', "{$label} réussi : {$attempt->score} % !");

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

    private function quizFor(Request $request, Lesson $lesson): array
    {
        $user = $request->user();
        $attempts = $user->quizAttempts()->where('lesson_id', $lesson->id);
        $last = (clone $attempts)->latest('id')->first();
        $started = $request->session()->get(Assessment::examSessionKey($lesson));
        $remaining = $started ? max(0, $lesson->duration_minutes * 60 - (now()->timestamp - $started)) : null;

        return [
            'is_exam' => $lesson->type === 'exam',
            'duration' => $lesson->duration_minutes,
            // Pour un examen, les questions ne s'affichent qu'une fois le chrono lancé.
            'started' => $lesson->type !== 'exam' || $started !== null,
            'remaining' => $remaining,
            'questions' => $lesson->type !== 'exam' || $started ? Assessment::questionsFor($lesson) : [],
            'count' => $lesson->questions()->count(),
            'attempts' => (clone $attempts)->count(),
            'best' => (clone $attempts)->max('score'),
            'last' => $last ? [
                'score' => $last->score,
                'passed' => $last->passed,
                'pending' => $last->status === 'pending',
                'feedback' => $last->feedback,
                'results' => $last->answers,
                'correction' => $last->status === 'graded' ? Assessment::correction($last) : null,
                'full_correction' => $lesson->type !== 'exam' || $last->passed,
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
