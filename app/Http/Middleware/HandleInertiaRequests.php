<?php

namespace App\Http\Middleware;

use App\Support\CourseProgress;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'contact' => config('lms.contact'),
            'banner' => fn () => \App\Models\Setting::get('banner'),
            'registrationOpen' => fn () => \App\Models\Setting::get('registration_open', '1') === '1',
            'pendingAssignments' => fn () => $request->user() ? CourseProgress::pendingAssignmentsCount($request->user()) : 0,
            'unreadNotifications' => fn () => $request->user()?->unreadNotifications()->count() ?? 0,
            'unreadMessages' => fn () => $request->user() ? \App\Models\Message::unreadCount($request->user()) : 0,
            'newTutoring' => function () use ($request) {
                $user = $request->user();
                if (! $user?->isStaff()) {
                    return 0;
                }

                return \App\Models\TutoringRequest::query()
                    ->when($user->isAdmin(), fn ($q) => $q->where('status', 'nouvelle'), fn ($q) => $q->where('tutor_id', $user->id)->where('status', 'evaluation'))
                    ->count();
            },
            'pendingExams' => function () use ($request) {
                $user = $request->user();
                if (! $user?->isStaff()) {
                    return 0;
                }

                return \App\Models\QuizAttempt::where('status', 'pending')
                    ->when(! $user->isAdmin(), fn ($q) => $q->whereHas('lesson.module.course', fn ($c) => $c->where('instructor_id', $user->id)))
                    ->count();
            },
            'auth' => [
                'user' => $request->user() ? [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'first_name' => $request->user()->firstName(),
                    'initials' => $request->user()->initials(),
                    'email' => $request->user()->email,
                    'role' => $request->user()->role,
                    'is_admin' => $request->user()->isAdmin(),
                    'is_staff' => $request->user()->isStaff(),
                    'home' => $request->user()->homeRoute(),
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
