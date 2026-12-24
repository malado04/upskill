<?php

namespace App\Http\Controllers;

use App\Models\AssignmentSubmission;
use App\Models\EducationLevel;
use App\Support\Recommendations;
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

        $children = $parent->children()->with('educationLevel')->orderBy('name')->get()->map(function (User $child) {
            $courses = DashboardController::coursesFor($child);
            $attempts = $child->quizAttempts()->with('lesson.module.course:id,title')->latest('id')->take(5)->get();

            return [
                'id' => $child->id,
                'name' => $child->name,
                'initials' => $child->initials(),
                'relationship' => $child->pivot->relationship,
                'level' => $child->educationLevel?->name,
                'goal' => $child->goal,
                'level_url' => $child->educationLevel ? '/cours?niveau='.$child->educationLevel->slug : null,
                'paths' => Recommendations::followed($child)->map(fn ($p) => ['slug' => $p['slug'], 'title' => $p['title'], 'percent' => $p['percent'], 'done' => $p['done'], 'steps' => $p['steps']]),
                'history' => LearnerController::historyFor($child),
                'stats' => [
                    'courses' => $courses->where('completed', false)->count(),
                    'completed' => $courses->where('completed', true)->count(),
                    'quiz_average' => ($avg = $child->quizAttempts()->avg('score')) === null ? null : (int) round($avg),
                    'assignments_average' => ($avg = AssignmentSubmission::where('user_id', $child->id)->whereNotNull('grade')->avg('grade')) === null ? null : (int) round($avg),
                    'pending_assignments' => CourseProgress::pendingAssignmentsCount($child),
                    'certificates' => $child->certificates()->count(),
                ],
                // Devoirs rendus : copie (texte, photos, PDF), note et commentaires du maître.
                'works' => AssignmentSubmission::where('user_id', $child->id)->with(['assignment.course:id,title', 'files', 'comments.author:id,name,role'])
                    ->latest('updated_at')->take(5)->get()->map(fn (AssignmentSubmission $s) => [
                        'id' => $s->id,
                        'title' => $s->assignment->title,
                        'course' => $s->assignment->course->title,
                        'grade' => $s->grade,
                        'answer' => $s->answer,
                        'files' => $s->files->map->toView()->values(),
                        'comment' => $s->comments->filter(fn ($c) => $c->author->isStaff())->last()?->body,
                        'when' => $s->updated_at->locale('fr')->diffForHumans(),
                    ])->values(),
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
            'tutoring' => \App\Models\TutoringRequest::with('tutor:id,name')->where('user_id', $request->user()->id)->latest()->get()->map->toPublic(),
            'educationLevels' => EducationLevel::ordered(),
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
            'education_level_id' => ['required', 'exists:education_levels,id'],
            'goal' => ['nullable', 'string', 'max:160'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'relationship' => ['required', 'in:mere,pere,tuteur'],
        ]);

        $child = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'education_level_id' => $data['education_level_id'],
            'goal_type' => filled($data['goal'] ?? null) ? 'metier' : null,
            'goal' => $data['goal'] ?? null,
            'birth_date' => $data['birth_date'] ?? null,
            'role' => User::ROLE_STUDENT,
        ]);
        $parent->children()->attach($child->id, ['relationship' => $data['relationship']]);

        return back()->with('success', "Compte de {$child->name} créé. Il ou elle se connecte avec son e-mail et son mot de passe.");
    }
}
