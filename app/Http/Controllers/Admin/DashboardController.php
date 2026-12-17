<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSubmission;
use App\Models\Category;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $days = $request->integer('jours', 30) === 365 ? 365 : 30;
        $since = now()->subDays($days);

        $weeks = collect(range(7, 0))->map(function ($ago) {
            $start = now()->startOfWeek()->subWeeks($ago);
            $end = $start->copy()->endOfWeek();

            return [
                'label' => 'S'.$start->isoWeek(),
                'enrollments' => Enrollment::whereBetween('created_at', [$start, $end])->count(),
                'completed' => Enrollment::whereBetween('completed_at', [$start, $end])->count(),
            ];
        });

        $totalEnrollments = max(Enrollment::count(), 1);

        return Inertia::render('Admin/Dashboard', [
            'period' => $days,
            'kpis' => [
                ['label' => 'Apprenants inscrits', 'value' => User::where('role', User::ROLE_STUDENT)->count(), 'sub' => '+'.User::where('role', User::ROLE_STUDENT)->where('created_at', '>=', $since)->count().' sur la période'],
                ['label' => 'Cours publiés', 'value' => Course::published()->count(), 'sub' => Course::where('status', 'pending')->count().' à valider · '.Course::where('status', 'draft')->count().' en brouillon'],
                ['label' => 'Certificats délivrés', 'value' => Certificate::count(), 'sub' => '+'.Certificate::where('issued_at', '>=', $since)->count().' sur la période'],
                ['label' => 'Devoirs à corriger', 'value' => AssignmentSubmission::whereNull('graded_at')->count(), 'sub' => 'À traiter'],
            ],
            'weeks' => $weeks,
            'categories' => Category::withCount(['courses as enrollments' => fn ($q) => $q->join('enrollments', 'enrollments.course_id', '=', 'courses.id')])
                ->get()
                ->map(fn ($c) => ['name' => $c->name, 'percent' => (int) round($c->enrollments / $totalEnrollments * 100)])
                ->sortByDesc('percent')
                ->values(),
            'courses' => Course::with('instructor:id,name')
                ->withCount(['enrollments', 'enrollments as completed_count' => fn ($q) => $q->whereNotNull('completed_at')])
                ->latest()
                ->take(6)
                ->get()
                ->map(fn ($c) => [
                    'slug' => $c->slug,
                    'title' => $c->title,
                    'instructor' => $c->instructor?->name,
                    'students' => $c->enrollments_count,
                    'success' => $c->enrollments_count ? (int) round($c->completed_count / $c->enrollments_count * 100).' %' : '–',
                    'status' => $c->status,
                ]),
        ]);
    }
}
