<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\LearningPath;
use App\Support\Recommendations;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Parcours publics : liste, détail, et inscription de l'élève à un parcours.
 */
class PathController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $paths = LearningPath::published()->with('educationLevel:id,name')->withCount('steps')->orderBy('title')->get();

        if ($user?->goal) {
            $paths = $paths->sortByDesc(fn (LearningPath $p) => $p->matchScore($user->goal, $user->education_level_id))->values();
        }

        return Inertia::render('Paths/Index', [
            'paths' => $paths->map(fn (LearningPath $p) => [
                ...Recommendations::pathCard($p),
                'match' => $user?->goal ? $p->matchScore($user->goal, $user->education_level_id) > 0 : false,
            ]),
            'goal' => $user?->goal,
        ]);
    }

    public function show(Request $request, LearningPath $path): Response
    {
        abort_unless($path->status === 'published' || $request->user()?->isAdmin(), 404);

        $user = $request->user();
        $path->load(['educationLevel:id,name', 'steps.course' => fn ($q) => $q->with(['category', 'instructor', 'educationLevel'])->withCount(['lessons', 'enrollments'])->withSum('lessons', 'duration_minutes')]);
        $enrollments = $user ? $user->enrollments()->get()->keyBy('course_id') : collect();

        return Inertia::render('Paths/Show', [
            'path' => [
                ...Recommendations::pathCard($path),
                'description' => $path->description,
                'steps' => $path->steps->map(fn ($s) => [
                    'note' => $s->note,
                    'course' => $s->course->toCard(),
                    'state' => match (true) {
                        (bool) $enrollments->get($s->course_id)?->completed_at => 'done',
                        $enrollments->has($s->course_id) => 'started',
                        default => 'todo',
                    },
                ]),
            ],
            'following' => $user ? $user->learningPaths()->whereKey($path->id)->exists() : false,
        ]);
    }

    public function follow(Request $request, LearningPath $path): RedirectResponse
    {
        abort_unless($path->status === 'published', 404);
        $user = $request->user();
        $user->learningPaths()->syncWithoutDetaching([$path->id]);

        // Inscription directe au premier cours non terminé.
        $first = $path->steps()->with('course')->get()->first(fn ($s) => $s->course->status === 'published'
            && ! $user->enrollments()->where('course_id', $s->course_id)->whereNotNull('completed_at')->exists());
        if ($first) {
            Enrollment::firstOrCreate(['user_id' => $user->id, 'course_id' => $first->course_id]);
        }

        return back()->with('success', 'Parcours ajouté à votre espace. Bonne route !');
    }

    public function unfollow(Request $request, LearningPath $path): RedirectResponse
    {
        $request->user()->learningPaths()->detach($path->id);

        return back()->with('success', 'Vous ne suivez plus ce parcours.');
    }
}
