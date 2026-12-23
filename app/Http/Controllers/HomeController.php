<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\EducationLevel;
use App\Models\LearningPath;
use App\Models\Event;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $featured = Course::listed()
            ->with(['category', 'instructor', 'educationLevel'])
            ->withCount(['lessons', 'enrollments'])
            ->withSum('lessons', 'duration_minutes')
            ->orderByDesc('enrollments_count')
            ->take(4)
            ->get();

        return Inertia::render('Home', [
            'testimonials' => \App\Models\Review::site()->visible()->where('rating', '>=', 4)->whereNotNull('body')->with('user:id,name,role')->latest()->take(3)->get()->map->toPublic(),
            'siteRating' => \App\Models\Review::summary(\App\Models\Review::query()->site()),
            'news' => \App\Models\News::visible()->latest('published_at')->take(3)->get()->map->toCard(),
            'stats' => [
                'students' => User::where('role', User::ROLE_STUDENT)->count(),
                'courses' => Course::listed()->count(),
                'certificates' => Certificate::count(),
            ],
            'categories' => Category::withCount(['courses' => fn ($q) => $q->listed()])
                ->orderBy('id')
                ->get(['id', 'name', 'slug', 'color']),
            'educationLevels' => EducationLevel::withCount(['courses' => fn ($q) => $q->listed()])
                ->orderBy('position')
                ->get(['id', 'name', 'slug', 'ages', 'color']),
            'paths' => LearningPath::published()->withCount('steps')->with('educationLevel:id,name')->latest('id')->take(4)->get()
                ->map(fn (LearningPath $p) => [
                    'slug' => $p->slug,
                    'title' => $p->title,
                    'summary' => $p->summary,
                    'color' => $p->color,
                    'level' => $p->educationLevel?->name,
                    'steps' => $p->steps_count,
                ]),
            'featured' => $featured->map->toCard(),
            'nextEvent' => Event::where('kind', 'workshop')->where('starts_at', '>=', now())->orderBy('starts_at')->first(['title', 'location', 'starts_at']),
        ]);
    }
}
