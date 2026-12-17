<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pages secondaires de l'espace apprenant (menu latéral).
 */
class LearnerController extends Controller
{
    public function courses(Request $request): Response
    {
        return Inertia::render('Learner/Courses', [
            'courses' => DashboardController::coursesFor($request->user())->values(),
        ]);
    }

    public function assignments(Request $request): Response
    {
        $user = $request->user();

        $assignments = Assignment::with(['course:id,title', 'submissions' => fn ($q) => $q->where('user_id', $user->id)])
            ->whereIn('course_id', $user->enrollments()->select('course_id'))
            ->orderByDesc('due_at')
            ->get()
            ->map(function (Assignment $a) {
                $submission = $a->submissions->first();

                return [
                    'id' => $a->id,
                    'title' => $a->title,
                    'instructions' => $a->instructions,
                    'course' => $a->course->title,
                    'due' => $a->due_at?->locale('fr')->translatedFormat('j F Y à H\hi'),
                    'late' => $a->due_at?->isPast() && ! $submission,
                    'status' => match (true) {
                        $submission?->grade !== null => 'graded',
                        (bool) $submission => 'submitted',
                        $a->due_at?->isPast() => 'late',
                        default => 'todo',
                    },
                    'answer' => $submission?->answer,
                    'grade' => $submission?->grade,
                ];
            });

        return Inertia::render('Learner/Assignments', ['assignments' => $assignments]);
    }

    public function submitAssignment(Request $request, Assignment $assignment): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->enrollments()->where('course_id', $assignment->course_id)->exists(), 403);

        $data = $request->validate(['answer' => ['required', 'string', 'max:10000']]);

        $submission = AssignmentSubmission::firstOrNew(['assignment_id' => $assignment->id, 'user_id' => $user->id]);
        abort_if($submission->grade !== null, 422, 'Ce devoir est déjà corrigé.');
        $submission->fill($data)->save();

        return back()->with('success', 'Devoir envoyé.');
    }

    public function certificates(Request $request): Response
    {
        return Inertia::render('Learner/Certificates', [
            'certificates' => DashboardController::certificatesFor($request->user()),
        ]);
    }

    public function profile(Request $request): Response
    {
        return Inertia::render('Learner/Profile', [
            'profile' => $request->user()->only(['name', 'email', 'phone', 'grade_id']),
            'isStudent' => $request->user()->role === \App\Models\User::ROLE_STUDENT,
            'cycles' => \App\Models\Cycle::with('grades:id,cycle_id,name')->orderBy('position')->get(['id', 'name']),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'grade_id' => ['nullable', 'exists:grades,id'],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        $user->fill(collect($data)->only(['name', 'email', 'phone'])->all());
        if ($user->role === \App\Models\User::ROLE_STUDENT && $request->has('grade_id')) {
            $user->grade_id = $data['grade_id'] ?? null;
        }
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();

        return back()->with('success', 'Profil mis à jour.');
    }

    public function comingSoon(string $section): Response
    {
        return Inertia::render('ComingSoon', [
            'layout' => 'learner',
            ...self::SECTIONS[$section],
        ]);
    }

    public const SECTIONS = [
        'livres' => ['title' => 'Livres numériques', 'text' => 'La bibliothèque de livres numériques arrive bientôt.'],
        'messages' => ['title' => 'Messages', 'text' => 'La messagerie avec vos formateurs arrive bientôt.'],
    ];
}
