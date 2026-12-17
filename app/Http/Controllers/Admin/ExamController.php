<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuizAttempt;
use App\Support\Assessment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Copies d'examen à corriger (questions ouvertes), pour les cours du formateur.
 */
class ExamController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $attempts = QuizAttempt::query()
            ->whereHas('lesson', fn ($l) => $l->where('type', 'exam'))
            ->when(! $user->isAdmin(), fn ($q) => $q->whereHas('lesson.module.course', fn ($c) => $c->where('instructor_id', $user->id)))
            ->with(['user:id,name', 'lesson.module.course:id,title,slug,pass_mark', 'lesson.questions.options'])
            ->orderByRaw("case when status = 'pending' then 0 else 1 end")
            ->latest('id')
            ->take(50)
            ->get();

        return Inertia::render('Admin/Exams', [
            'attempts' => $attempts->map(fn (QuizAttempt $a) => [
                'id' => $a->id,
                'student' => $a->user->name,
                'initials' => $a->user->initials(),
                'course' => $a->lesson->module->course->title,
                'exam' => $a->lesson->title,
                'pass_mark' => $a->lesson->module->course->pass_mark,
                'status' => $a->status,
                'score' => $a->score,
                'passed' => $a->passed,
                'feedback' => $a->feedback,
                'when' => $a->created_at->locale('fr')->diffForHumans(),
                'questions' => $a->lesson->questions->map(fn ($q) => [
                    'id' => $q->id,
                    'question' => $q->question,
                    'type' => $q->type,
                    'points' => $q->points,
                    'answer' => $q->type === 'open'
                        ? ($a->answers[$q->id]['text'] ?? '')
                        : $q->options->whereIn('id', $a->answers[$q->id]['chosen'] ?? [])->pluck('label')->join(', '),
                    'correct' => $a->answers[$q->id]['correct'] ?? null,
                    'awarded' => $a->answers[$q->id]['points'] ?? null,
                ]),
            ]),
            'pendingCount' => $attempts->where('status', 'pending')->count(),
        ]);
    }

    public function grade(Request $request, QuizAttempt $attempt): RedirectResponse
    {
        $lesson = $attempt->lesson;
        abort_unless($lesson->type === 'exam' && $request->user()->canManageCourse($lesson->module->course), 403);

        $data = $request->validate([
            'points' => ['array'],
            'points.*' => ['integer', 'min:0', 'max:20'],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $attempt = Assessment::grade($attempt, $data['points'] ?? [], $data['feedback'] ?? null, $request->user());

        return back()->with('success', "Copie corrigée : {$attempt->score} % (".($attempt->passed ? 'réussi' : 'non réussi').').');
    }
}
