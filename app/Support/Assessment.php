<?php

namespace App\Support;

use App\Models\Lesson;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Correction des QCM et des examens.
 *
 * - Question à choix : ses points sont acquis si les réponses cochées sont exactement les bonnes.
 * - Question ouverte : notée par le formateur ; la tentative reste « à corriger » jusque-là.
 */
class Assessment
{
    /** Marge accordée après la fin du chrono d'un examen (envoi, connexion lente). */
    public const GRACE_SECONDS = 120;

    /**
     * @param  array<int|string, mixed>  $answers  id de question => ids d'options cochées, ou texte libre
     */
    public static function submit(User $user, Lesson $lesson, array $answers): QuizAttempt
    {
        $course = $lesson->module->course;
        $questions = $lesson->questions()->with('options')->get();

        $results = [];
        $earned = 0;
        $hasOpen = false;
        foreach ($questions as $question) {
            $given = $answers[$question->id] ?? null;

            if ($question->type === 'open') {
                $hasOpen = true;
                $results[$question->id] = ['text' => mb_substr(trim((string) (is_string($given) ? $given : '')), 0, 5000), 'correct' => null, 'points' => null];

                continue;
            }

            $chosen = collect(is_array($given) ? $given : [])->map(fn ($id) => (int) $id)->unique()->sort()->values();
            $correct = $question->options->where('is_correct', true)->pluck('id')->sort()->values();
            $ok = $chosen->isNotEmpty() && $chosen->all() === $correct->all();
            $earned += $ok ? $question->points : 0;
            $results[$question->id] = ['chosen' => $chosen->all(), 'correct' => $ok, 'points' => $ok ? $question->points : 0];
        }

        $total = (int) $questions->sum('points');
        $score = $total ? (int) round($earned / $total * 100) : 0;

        return QuizAttempt::create([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'score' => $hasOpen ? null : $score,
            'passed' => ! $hasOpen && $score >= $course->pass_mark,
            'status' => $hasOpen ? 'pending' : 'graded',
            'answers' => $results,
        ]);
    }

    /**
     * Le formateur note les questions ouvertes ; la note finale est alors calculée.
     *
     * @param  array<int|string, int>  $openPoints  id de question ouverte => points accordés
     */
    public static function grade(QuizAttempt $attempt, array $openPoints, ?string $feedback, User $grader): QuizAttempt
    {
        $lesson = $attempt->lesson;
        $questions = $lesson->questions()->get()->keyBy('id');
        $answers = $attempt->answers ?? [];

        $earned = 0;
        foreach ($questions as $id => $question) {
            if ($question->type === 'open') {
                $points = max(0, min($question->points, (int) ($openPoints[$id] ?? 0)));
                $answers[$id] = [...($answers[$id] ?? ['text' => '']), 'points' => $points, 'correct' => $points === $question->points];
                $earned += $points;
            } else {
                $earned += (int) ($answers[$id]['points'] ?? 0);
            }
        }

        $total = (int) $questions->sum('points');
        $score = $total ? (int) round($earned / $total * 100) : 0;
        $passed = $score >= $lesson->module->course->pass_mark;

        $attempt->update([
            'answers' => $answers,
            'score' => $score,
            'passed' => $passed,
            'status' => 'graded',
            'feedback' => $feedback,
            'graded_by' => $grader->id,
            'graded_at' => now(),
        ]);

        if ($passed) {
            CourseProgress::completeLesson($attempt->user, $lesson);
        }

        return $attempt;
    }

    /**
     * Questions telles que l'élève les voit : jamais les bonnes réponses.
     */
    public static function questionsFor(Lesson $lesson): Collection
    {
        return $lesson->questions()->with('options')->get()->map(fn ($q) => [
            'id' => $q->id,
            'question' => $q->question,
            'type' => $q->type,
            'points' => $q->points,
            'options' => $q->options->map(fn ($o) => ['id' => $o->id, 'label' => $o->label]),
        ]);
    }

    /**
     * Correction expliquée d'un essai : réponse de l'élève, bonne réponse, explication.
     * Pour un examen pas encore réussi, on dit seulement si chaque réponse est juste,
     * sans donner les bonnes réponses : l'élève pourra le repasser.
     */
    public static function correction(QuizAttempt $attempt): array
    {
        $lesson = $attempt->lesson;
        $full = $lesson->type !== 'exam' || $attempt->passed;
        $results = $attempt->answers ?? [];

        return $lesson->questions()->with('options')->get()->map(function ($q, $i) use ($results, $full) {
            $r = $results[$q->id] ?? [];
            $chosen = collect($r['chosen'] ?? []);

            return [
                'number' => $i + 1,
                'question' => $q->question,
                'type' => $q->type,
                'correct' => $r['correct'] ?? null,
                'points' => $r['points'] ?? null,
                'max' => $q->points,
                'given' => $q->type === 'open'
                    ? ($r['text'] ?? '')
                    : $q->options->filter(fn ($o) => $chosen->contains($o->id))->pluck('label')->values()->all(),
                'answer' => $full && $q->type !== 'open' ? $q->options->where('is_correct', true)->pluck('label')->values()->all() : null,
                'explanation' => $full ? $q->explanation : null,
            ];
        })->all();
    }

    public static function examSessionKey(Lesson $lesson): string
    {
        return "exam_started.{$lesson->id}";
    }
}
