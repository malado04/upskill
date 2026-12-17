<?php

namespace App\Support;

use App\Models\Course;
use App\Models\LearningPath;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Propositions adaptées au profil de l'élève : son niveau, son objectif
 * (métier visé ou formation à préparer) et ses centres d'intérêt.
 */
class Recommendations
{
    /**
     * Parcours qui correspondent à l'objectif de l'élève, les mieux notés d'abord.
     */
    public static function paths(User $user, int $limit = 3): Collection
    {
        $followed = $user->learningPaths()->pluck('learning_paths.id');

        return LearningPath::published()->with('educationLevel:id,name')->withCount('steps')
            ->whereNotIn('id', $followed)
            ->get()
            ->map(fn (LearningPath $p) => [$p, $p->matchScore($user->goal, $user->education_level_id)])
            ->filter(fn ($pair) => $pair[1] > 0)
            ->sortByDesc(fn ($pair) => $pair[1])
            ->take($limit)
            ->map(fn ($pair) => self::pathCard($pair[0]))
            ->values();
    }

    /**
     * Cours à suivre ensuite : l'étape suivante des parcours suivis, puis les cours
     * du niveau de l'élève dans ses centres d'intérêt ou proches de son objectif.
     */
    public static function courses(User $user, int $limit = 4): Collection
    {
        $enrolled = $user->enrollments()->pluck('course_id');
        $interests = collect($user->interests ?? [])->map(fn ($id) => (int) $id);
        $words = LearningPath::words($user->goal);

        $nextSteps = $user->learningPaths()->with('steps')->get()
            ->flatMap(fn (LearningPath $p) => $p->steps->pluck('course_id')->diff($enrolled)->take(1));

        return Course::published()
            ->with(['category', 'instructor', 'educationLevel'])
            ->withCount(['lessons', 'enrollments'])
            ->withSum('lessons', 'duration_minutes')
            ->whereNotIn('id', $enrolled)
            ->get()
            ->map(function (Course $course) use ($user, $interests, $words, $nextSteps) {
                $score = 0;
                if ($nextSteps->contains($course->id)) {
                    $score += 10;
                }
                if ($user->education_level_id && $course->education_level_id === $user->education_level_id) {
                    $score += 3;
                }
                if ($interests->contains($course->category_id)) {
                    $score += 2;
                }
                $text = mb_strtolower($course->title.' '.$course->summary.' '.$course->category?->name);
                foreach ($words as $word) {
                    if (str_contains($text, $word)) {
                        $score += 2;
                    }
                }

                return [$course, $score];
            })
            ->filter(fn ($pair) => $pair[1] > 0)
            ->sortByDesc(fn ($pair) => $pair[1])
            ->take($limit)
            ->map(fn ($pair) => [...$pair[0]->toCard(), 'reason' => self::reason($pair[0], $user, $nextSteps, $interests)])
            ->values();
    }

    /**
     * Parcours suivis avec leur avancement (cours terminés sur le nombre d'étapes).
     */
    public static function followed(User $user): Collection
    {
        $completed = $user->enrollments()->whereNotNull('completed_at')->pluck('course_id');

        return $user->learningPaths()->with(['educationLevel:id,name', 'steps.course:id,title,slug'])->get()
            ->map(function (LearningPath $p) use ($completed, $user) {
                $done = $p->steps->whereIn('course_id', $completed)->count();
                $next = $p->steps->first(fn ($s) => ! $completed->contains($s->course_id));

                return [
                    ...self::pathCard($p),
                    'steps' => $p->steps->count(),
                    'done' => $done,
                    'percent' => $p->steps->count() ? (int) round($done / $p->steps->count() * 100) : 0,
                    'next' => $next ? ['title' => $next->course->title, 'slug' => $next->course->slug, 'enrolled' => $user->enrollments()->where('course_id', $next->course_id)->exists()] : null,
                ];
            });
    }

    public static function pathCard(LearningPath $p): array
    {
        return [
            'slug' => $p->slug,
            'title' => $p->title,
            'summary' => $p->summary,
            'color' => $p->color,
            'level' => $p->educationLevel?->name,
            'goal_type' => $p->goal_type,
            'steps' => $p->steps_count ?? $p->steps()->count(),
        ];
    }

    private static function reason(Course $course, User $user, Collection $nextSteps, Collection $interests): string
    {
        return match (true) {
            $nextSteps->contains($course->id) => 'Étape suivante de votre parcours',
            $user->education_level_id && $course->education_level_id === $user->education_level_id => 'Pour votre niveau',
            $interests->contains($course->category_id) => 'Dans vos centres d’intérêt',
            default => 'Proche de votre objectif',
        };
    }
}
