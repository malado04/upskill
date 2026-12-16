<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Course;
use App\Models\Enrollment;
use App\Support\CourseProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CourseController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['string', 'max:100'],
            'niveau' => ['nullable', 'in:debutant,intermediaire,avance,tous'],
            'prix' => ['nullable', 'in:gratuit,payant'],
            'tri' => ['nullable', 'in:populaires,recents,duree'],
        ]);

        $query = Course::published()
            ->with(['category', 'instructor'])
            ->withCount(['lessons', 'enrollments'])
            ->withSum('lessons', 'duration_minutes')
            ->when($filters['q'] ?? null, function ($q, $term) {
                $q->where(fn ($w) => $w->where('title', 'like', "%{$term}%")
                    ->orWhere('summary', 'like', "%{$term}%")
                    ->orWhereHas('instructor', fn ($i) => $i->where('name', 'like', "%{$term}%")));
            })
            ->when($filters['categories'] ?? null, fn ($q, $slugs) => $q->whereHas('category', fn ($c) => $c->whereIn('slug', $slugs)))
            ->when($filters['niveau'] ?? null, fn ($q, $level) => $q->where('level', $level))
            ->when(($filters['prix'] ?? null) === 'gratuit', fn ($q) => $q->where('price', 0))
            ->when(($filters['prix'] ?? null) === 'payant', fn ($q) => $q->where('price', '>', 0));

        match ($filters['tri'] ?? 'populaires') {
            'recents' => $query->latest('published_at'),
            'duree' => $query->orderBy('lessons_sum_duration_minutes'),
            default => $query->orderByDesc('enrollments_count'),
        };

        $courses = $query->paginate(9)->withQueryString();

        return Inertia::render('Courses/Index', [
            'courses' => [
                'data' => collect($courses->items())->map->toCard(),
                'total' => $courses->total(),
                'current_page' => $courses->currentPage(),
                'last_page' => $courses->lastPage(),
                'links' => $courses->linkCollection()->toArray(),
            ],
            'categories' => Category::orderBy('id')->get(['name', 'slug']),
            'levels' => Course::LEVELS,
            'filters' => (object) $filters,
        ]);
    }

    public function show(Request $request, Course $course): Response
    {
        abort_unless($course->status === 'published' || $request->user()?->isAdmin(), 404);

        $course->load(['category', 'instructor', 'modules.lessons:id,course_module_id,title,type,duration_minutes,position'])
            ->loadCount(['lessons', 'enrollments'])
            ->loadSum('lessons', 'duration_minutes');

        $user = $request->user();
        $enrolled = $user && $user->enrollments()->where('course_id', $course->id)->exists();

        return Inertia::render('Courses/Show', [
            'course' => [
                ...$course->toCard(),
                'description' => $course->description,
                'has_certificate' => $course->has_certificate,
                'pass_mark' => $course->pass_mark,
                'students' => $course->enrollments_count,
                'modules' => $course->modules->map(fn ($m) => [
                    'id' => $m->id,
                    'title' => $m->title,
                    'lessons' => $m->lessons->map(fn ($l) => [
                        'id' => $l->id,
                        'title' => $l->title,
                        'type' => $l->type,
                        'duration' => $l->duration_minutes.' min',
                    ]),
                ]),
            ],
            'enrolled' => $enrolled,
            'progress' => $enrolled ? CourseProgress::percent($user, $course) : null,
        ]);
    }

    public function enroll(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->status === 'published', 404);

        Enrollment::firstOrCreate(['user_id' => $request->user()->id, 'course_id' => $course->id]);

        return redirect()->route('learn', $course)->with('success', 'Inscription confirmée. Bonne formation !');
    }
}
