<?php

namespace App\Support;

use App\Models\Course;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use Illuminate\Support\Collection;

/**
 * Statistiques de réussite d'une classe : QCM et examens, questions les plus ratées,
 * devoirs rendus et notés, et le bilan de chaque élève.
 */
class ClassStats
{
    public static function for(Course $course): array
    {
        $students = $course->students()->get();
        $ids = $students->pluck('id');
        $count = max(1, $students->count());

        $lessons = $course->lessons()->get()->filter(fn ($l) => $l->isAssessment())->values();
        $attempts = QuizAttempt::whereIn('lesson_id', $lessons->pluck('id'))->whereIn('user_id', $ids)->where('status', 'graded')->get();
        $best = $attempts->groupBy(fn ($a) => $a->lesson_id.'-'.$a->user_id)->map(fn (Collection $g) => $g->sortByDesc('score')->first());

        $assessments = $lessons->map(function ($lesson) use ($best, $students) {
            $rows = $best->filter(fn ($a) => $a->lesson_id === $lesson->id);

            return [
                'title' => $lesson->title,
                'label' => $lesson->label(),
                'done' => $rows->count(),
                'passed' => $rows->where('passed', true)->count(),
                'average' => $rows->count() ? (int) round($rows->avg('score')) : null,
                'missing' => $students->count() - $rows->count(),
            ];
        })->values();

        // Questions les plus ratées : part de réponses fausses parmi les essais des élèves.
        $tally = [];
        foreach ($attempts as $attempt) {
            foreach ($attempt->answers ?? [] as $qid => $result) {
                if (! array_key_exists('correct', $result) || $result['correct'] === null) {
                    continue;
                }
                $tally[$qid] ??= ['total' => 0, 'wrong' => 0];
                $tally[$qid]['total']++;
                $tally[$qid]['wrong'] += $result['correct'] ? 0 : 1;
            }
        }
        $questions = QuizQuestion::whereIn('id', array_keys($tally))->with('lesson:id,title')->get()->keyBy('id');
        $missed = collect($tally)
            ->filter(fn ($t, $qid) => $t['wrong'] > 0 && $questions->has($qid))
            ->map(fn ($t, $qid) => [
                'question' => $questions[$qid]->question,
                'lesson' => $questions[$qid]->lesson?->title,
                'rate' => (int) round($t['wrong'] / $t['total'] * 100),
                'wrong' => $t['wrong'],
                'total' => $t['total'],
            ])
            ->sortByDesc(fn ($q) => [$q['rate'], $q['total']])->take(5)->values();

        $assignments = $course->assignments()->with(['submissions' => fn ($q) => $q->whereIn('user_id', $ids)])->get();
        $works = $assignments->map(fn ($a) => [
            'title' => $a->title,
            'submitted' => $a->submissions->count(),
            'graded' => $a->submissions->whereNotNull('grade')->count(),
            'average' => $a->submissions->whereNotNull('grade')->count() ? (int) round($a->submissions->whereNotNull('grade')->avg('grade')) : null,
            'missing' => $students->count() - $a->submissions->count(),
        ]);

        $perStudent = $students->map(function ($s) use ($course, $best, $assignments) {
            $scores = $best->filter(fn ($a) => $a->user_id === $s->id)->pluck('score');
            $subs = $assignments->flatMap->submissions->where('user_id', $s->id);
            $late = $assignments->filter(fn ($a) => $a->due_at?->isPast() && ! $a->submissions->contains('user_id', $s->id))->count();

            return [
                'id' => $s->id,
                'name' => $s->name,
                'progress' => CourseProgress::percent($s, $course),
                'quiz' => $scores->count() ? (int) round($scores->avg()) : null,
                'works' => $subs->count().' / '.$assignments->count(),
                'grades' => $subs->whereNotNull('grade')->count() ? (int) round($subs->whereNotNull('grade')->avg('grade')) : null,
                'late' => $late,
            ];
        })->sortBy('progress')->values();

        $allBest = $best->pluck('score');

        return [
            'summary' => [
                'students' => $students->count(),
                'progress' => $students->count() ? (int) round($perStudent->avg('progress')) : 0,
                'quiz' => $allBest->count() ? (int) round($allBest->avg()) : null,
                'success' => $best->count() ? (int) round($best->where('passed', true)->count() / $best->count() * 100) : null,
                'works' => $assignments->count() ? (int) round($assignments->sum(fn ($a) => $a->submissions->count()) / ($assignments->count() * $count) * 100) : null,
            ],
            'assessments' => $assessments,
            'missed' => $missed,
            'works' => $works,
            'students' => $perStudent,
        ];
    }
}
