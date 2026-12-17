<?php

namespace App\Http\Controllers;

use App\Models\AssignmentSubmission;
use App\Models\Cycle;
use App\Models\User;
use App\Support\CourseProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Espace parent : suivi des enfants (cours, quiz, devoirs, certificats).
 */
class ParentController extends Controller
{
    public function dashboard(Request $request): Response
    {
        $parent = $request->user();
        abort_unless($parent->role === User::ROLE_PARENT, 403);

        $children = $parent->children()->with('grade.cycle')->orderBy('name')->get()->map(function (User $child) {
            $courses = DashboardController::coursesFor($child);
            $attempts = $child->quizAttempts()->with('lesson.module.course:id,title')->latest('id')->take(5)->get();

            return [
                'id' => $child->id,
                'name' => $child->name,
                'initials' => $child->initials(),
                'relationship' => $child->pivot->relationship,
                'grade' => $child->grade?->name,
                'cycle' => $child->grade?->cycle?->name,
                'grade_url' => $child->grade ? '/cours?cycle='.$child->grade->cycle->slug.'&classe='.$child->grade->slug : null,
                'stats' => [
                    'courses' => $courses->where('completed', false)->count(),
                    'completed' => $courses->where('completed', true)->count(),
                    'quiz_average' => ($avg = $child->quizAttempts()->avg('score')) === null ? null : (int) round($avg),
                    'assignments_average' => ($avg = AssignmentSubmission::where('user_id', $child->id)->whereNotNull('grade')->avg('grade')) === null ? null : (int) round($avg),
                    'pending_assignments' => CourseProgress::pendingAssignmentsCount($child),
                    'certificates' => $child->certificates()->count(),
                ],
                'courses' => $courses->take(6)->map(fn ($c) => [
                    'slug' => $c['slug'],
                    'title' => $c['title'],
                    'category' => $c['category'],
                    'color' => $c['color'],
                    'percent' => $c['percent'],
                    'meta' => $c['meta'],
                ])->values(),
                'quizzes' => $attempts->map(fn ($a) => [
                    'id' => $a->id,
                    'title' => $a->lesson?->title,
                    'course' => $a->lesson?->module?->course?->title,
                    'score' => $a->score,
                    'passed' => $a->passed,
                    'when' => $a->created_at->locale('fr')->diffForHumans(),
                ]),
            ];
        });

        return Inertia::render('Parent/Dashboard', [
            'children' => $children,
            'cycles' => Cycle::with('grades:id,cycle_id,name')->orderBy('position')->get(['id', 'name']),
        ]);
    }

    /**
     * Le parent crée le compte de son enfant, qui lui est aussitôt rattaché.
     */
    public function storeChild(Request $request): RedirectResponse
    {
        $parent = $request->user();
        abort_unless($parent->role === User::ROLE_PARENT, 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', Password::min(8)],
            'grade_id' => ['required', 'exists:grades,id'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'relationship' => ['required', 'in:mere,pere,tuteur'],
        ]);

        $child = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'grade_id' => $data['grade_id'],
            'birth_date' => $data['birth_date'] ?? null,
            'role' => User::ROLE_STUDENT,
        ]);
        $parent->children()->attach($child->id, ['relationship' => $data['relationship']]);

        return back()->with('success', "Compte de {$child->name} créé. Il ou elle se connecte avec son e-mail et son mot de passe.");
    }
}
