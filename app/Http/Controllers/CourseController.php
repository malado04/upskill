<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Course;
use App\Models\EducationLevel;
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
            'niveau' => ['nullable', 'string', 'max:60'],
            'nature' => ['nullable', 'in:td,tp'],
            'programme' => ['nullable', 'in:'.implode(',', array_keys(Course::PROGRAMS))],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['string', 'max:100'],
            'difficulte' => ['nullable', 'in:debutant,intermediaire,avance,tous'],
            'prix' => ['nullable', 'array'],
            'prix.*' => ['in:gratuit,payant'],
            'format' => ['nullable', 'array'],
            'format.*' => ['in:video,certificat,direct'],
            'tri' => ['nullable', 'in:populaires,recents,duree'],
        ]);

        $query = Course::listed()
            ->with(['category', 'instructor', 'educationLevel'])
            ->withCount(['lessons', 'enrollments'])
            ->withSum('lessons', 'duration_minutes')
            ->when($filters['niveau'] ?? null, fn ($q, $slug) => $q->whereHas('educationLevel', fn ($l) => $l->where('slug', $slug)))
            ->when($filters['programme'] ?? null, fn ($q, $program) => $q->where('program', $program))
            ->when($filters['nature'] ?? null, fn ($q, $kind) => $q->whereHas('lessons', fn ($l) => $l->where('kind', $kind)))
            ->when($filters['q'] ?? null, function ($q, $term) {
                $q->where(fn ($w) => $w->where('title', 'like', "%{$term}%")
                    ->orWhere('summary', 'like', "%{$term}%")
                    ->orWhereHas('category', fn ($c) => $c->where('name', 'like', "%{$term}%"))
                    ->orWhereHas('educationLevel', fn ($l) => $l->where('name', 'like', "%{$term}%"))
                    ->orWhereHas('instructor', fn ($i) => $i->where('name', 'like', "%{$term}%")));
            })
            ->when($filters['categories'] ?? null, fn ($q, $slugs) => $q->whereHas('category', fn ($c) => $c->whereIn('slug', $slugs)))
            ->when($filters['difficulte'] ?? null, fn ($q, $level) => $q->where('level', $level))
            ->when(count($filters['prix'] ?? []) === 1, fn ($q) => in_array('gratuit', $filters['prix'], true)
                ? $q->where('price', 0)
                : $q->where('price', '>', 0))
            ->when(in_array('video', $filters['format'] ?? [], true), fn ($q) => $q->whereHas('lessons', fn ($l) => $l->where('type', 'video')))
            ->when(in_array('certificat', $filters['format'] ?? [], true), fn ($q) => $q->where('has_certificate', true))
            ->when(in_array('direct', $filters['format'] ?? [], true), fn ($q) => $q->where('has_live_sessions', true));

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
            'categories' => Category::withCount(['courses' => fn ($q) => $q->listed()])
                ->orderBy('name')
                ->get(['id', 'name', 'slug'])
                ->filter(fn ($c) => $c->courses_count > 0 || in_array($c->slug, $filters['categories'] ?? [], true))
                ->values(),
            'levels' => Course::LEVELS,
            'programs' => Course::PROGRAMS,
            'educationLevels' => EducationLevel::withCount(['courses' => fn ($q) => $q->listed()])
                ->orderBy('position')
                ->get(['id', 'name', 'slug', 'color']),
            'filters' => (object) $filters,
        ]);
    }

    public function show(Request $request, Course $course): Response
    {
        abort_unless($course->status === 'published' || $request->user()?->canManageCourse($course), 404);
        $this->guardClassroom($request, $course);

        $course->load(['category', 'instructor', 'educationLevel', 'modules.lessons:id,course_module_id,title,type,kind,duration_minutes,position'])
            ->loadCount(['lessons', 'enrollments'])
            ->loadSum('lessons', 'duration_minutes');

        $user = $request->user();
        $enrolled = $user && $user->enrollments()->where('course_id', $course->id)->exists();

        return Inertia::render('Courses/Show', [
            'course' => [
                ...$course->toCard(),
                'description' => $course->description,
                'status' => $course->status,
                'has_certificate' => $course->has_certificate,
                'pass_mark' => $course->pass_mark,
                'is_classroom' => $course->isClassroom(),
                'period' => \App\Http\Controllers\Admin\ClassroomController::period($course),
                'students' => $course->enrollments_count,
                'modules' => $course->modules->map(fn ($m) => [
                    'id' => $m->id,
                    'title' => $m->title,
                    'lessons' => $m->lessons->map(fn ($l) => [
                        'id' => $l->id,
                        'title' => $l->title,
                        'type' => $l->type,
                        'kind' => $l->kind,
                        'duration' => $l->duration_minutes.' min',
                    ]),
                ]),
            ],
            'enrolled' => $enrolled,
            'reviews' => [
                'summary' => \App\Models\Review::summary($course->reviews()->getQuery()),
                'items' => $course->reviews()->visible()->with('user:id,name,role')->take(20)->get()->map->toPublic(),
                'mine' => $enrolled ? $course->reviews()->where('user_id', $user->id)->first()?->only(['id', 'rating', 'body', 'is_hidden']) : null,
            ],
            'pendingPayment' => $user && ! $enrolled ? \App\Models\Payment::where('user_id', $user->id)->where('course_id', $course->id)->where('status', 'pending')->value('reference') : null,
            'progress' => $enrolled ? CourseProgress::percent($user, $course) : null,
        ]);
    }

    public function enroll(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->status === 'published', 404);
        if ($course->isClassroom() && ! $request->user()->canManageCourse($course)) {
            $invitation = $course->invitations()->pendingFor($request->user())->first();
            abort_unless($invitation, 403, 'Cette classe est réservée aux élèves invités par le maître.');

            return redirect()->route('invitations.show', $invitation->token);
        }

        // Cours payant : il ne s'ouvre qu'une fois le paiement confirmé.
        if ($redirect = $this->requirePayment($request, $course)) {
            return $redirect;
        }

        Enrollment::firstOrCreate(['user_id' => $request->user()->id, 'course_id' => $course->id]);

        return redirect()->route('learn', $course)->with('success', 'Inscription confirmée. Bonne formation !');
    }

    /** Redirige vers la page de paiement si le cours est payant et pas encore réglé. */
    public static function requirePayment(Request $request, Course $course): ?RedirectResponse
    {
        $user = $request->user();
        if (! $course->isPaid() || $user->canManageCourse($course) || $course->isPaidBy($user)
            || $user->enrollments()->where('course_id', $course->id)->exists()) {
            return null;
        }

        return redirect()->route('payments.show', $course->pendingPaymentFor($user)->reference);
    }

    /**
     * Une classe privée n'est visible que du maître, de ses élèves et des élèves invités.
     */
    private function guardClassroom(Request $request, Course $course): void
    {
        if (! $course->isClassroom()) {
            return;
        }
        $user = $request->user();
        abort_unless($user && (
            $user->canManageCourse($course)
            || $user->enrollments()->where('course_id', $course->id)->exists()
            || $course->invitations()->pendingFor($user)->exists()
        ), 404);
    }
}
