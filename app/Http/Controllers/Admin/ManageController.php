<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Category;
use App\Models\Certificate;
use App\Models\Event;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pages de gestion du menu d'administration (hors cours).
 */
class ManageController extends Controller
{
    public function students(Request $request): Response
    {
        return $this->people($request, [User::ROLE_STUDENT, User::ROLE_PARENT], 'Apprenants et parents', 'Personnes');
    }

    public function staff(Request $request): Response
    {
        return $this->people($request, [User::ROLE_ADMIN, User::ROLE_INSTRUCTOR], 'Formateurs et staff', 'Personnes');
    }

    private function people(Request $request, array $roles, string $title, string $group): Response
    {
        $users = User::whereIn('role', $roles)
            ->with(['educationLevel:id,name', 'children:id,name'])
            ->withCount(['enrollments', 'certificates', 'taughtCourses'])
            ->when($request->string('q')->toString(), fn ($q, $term) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/People', [
            'title' => $title,
            'group' => $group,
            'staff' => ! in_array(User::ROLE_STUDENT, $roles, true),
            'filters' => ['q' => $request->query('q')],
            'users' => [
                'data' => collect($users->items())->map(fn (User $u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'initials' => $u->initials(),
                    'email' => $u->email,
                    'phone' => $u->phone,
                    'role' => ['admin' => 'Administrateur', 'instructor' => 'Formateur', 'student' => 'Apprenant', 'parent' => 'Parent'][$u->role] ?? $u->role,
                    'detail' => $u->role === User::ROLE_PARENT
                        ? ($u->children->isNotEmpty() ? 'Parent de '.$u->children->pluck('name')->join(', ') : 'Parent')
                        : collect([$u->educationLevel?->name, $u->goal])->filter()->join(' · '),
                    'courses' => $u->enrollments_count,
                    'taught' => $u->taught_courses_count,
                    'certificates' => $u->certificates_count,
                    'joined' => $u->created_at->locale('fr')->translatedFormat('j M Y'),
                ]),
                'total' => $users->total(),
                'links' => $users->linkCollection()->toArray(),
            ],
        ]);
    }

    public function categories(): Response
    {
        return Inertia::render('Admin/Categories', [
            'categories' => Category::withCount('courses')->orderBy('name')->get(['id', 'name', 'color']),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $this->validateCategory($request);
        Category::create([...$data, 'slug' => $this->categorySlug($data['name'])]);

        return back()->with('success', 'Catégorie ajoutée.');
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $category->update($this->validateCategory($request, $category));

        return back()->with('success', 'Catégorie enregistrée.');
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        if ($category->courses()->exists()) {
            return back()->with('error', 'Cette catégorie contient des cours : déplacez-les avant de la supprimer.');
        }

        $category->delete();

        return back()->with('success', 'Catégorie supprimée.');
    }

    private function validateCategory(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('categories')->ignore($category?->id)],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);
    }

    private function categorySlug(string $name): string
    {
        $base = Str::slug($name) ?: 'categorie';
        $slug = $base;
        $i = 2;
        while (Category::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function assignments(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Admin/Assignments', [
            'assignments' => Assignment::with(['course:id,title', 'submissions.user:id,name', 'submissions.comments.author:id,name,role', 'submissions.files'])
                ->when(! $user->isAdmin(), fn ($q) => $q->whereHas('course', fn ($c) => $c->where('instructor_id', $user->id)))
                ->orderByDesc('due_at')
                ->get()
                ->map(fn (Assignment $a) => [
                    'id' => $a->id,
                    'title' => $a->title,
                    'course' => $a->course->title,
                    'due' => $a->due_at?->locale('fr')->translatedFormat('j M Y'),
                    'submissions' => $a->submissions->sortBy('graded_at')->values()->map(fn (AssignmentSubmission $s) => [
                        'id' => $s->id,
                        'student' => $s->user->name,
                        'answer' => $s->answer,
                        'grade' => $s->grade,
                        'sent' => $s->created_at->locale('fr')->diffForHumans(),
                        'comments' => $s->comments->map->toView($user)->values(),
                        'files' => $s->files->map->toView()->values(),
                    ]),
                ]),
        ]);
    }

    public function grade(Request $request, AssignmentSubmission $submission): RedirectResponse
    {
        abort_unless($request->user()->canManageCourse($submission->assignment->course), 403);

        $data = $request->validate([
            'grade' => ['required', 'integer', 'between:0,100'],
            'comment' => ['nullable', 'string', 'max:3000'],
        ]);
        $submission->update(['grade' => $data['grade'], 'graded_at' => now()]);
        if (filled($data['comment'] ?? null)) {
            $submission->comments()->create(['user_id' => $request->user()->id, 'body' => $data['comment']]);
        }

        $assignment = $submission->assignment;
        $submission->user->notify(new \App\Notifications\LmsAlert('commentaire', "Devoir corrigé : {$assignment->title}",
            "Note : {$data['grade']} %.".(filled($data['comment'] ?? null) ? ' Commentaire du maître : '.mb_strimwidth($data['comment'], 0, 200, '…') : ''),
            route('learner.assignments').'#devoir-'.$assignment->id));

        return back()->with('success', 'Note enregistrée, l’élève est prévenu.');
    }

    /** Commentaire du maître ou de l'élève sur un devoir rendu. */
    public function comment(Request $request, AssignmentSubmission $submission): RedirectResponse
    {
        $user = $request->user();
        $isTeacher = $user->canManageCourse($submission->assignment->course);
        abort_unless($isTeacher || $submission->user_id === $user->id, 403);

        $data = $request->validate(['body' => ['required', 'string', 'max:3000']]);
        $submission->comments()->create(['user_id' => $user->id, 'body' => $data['body']]);

        $assignment = $submission->assignment;
        $to = $isTeacher ? collect([$submission->user]) : collect([$assignment->course->instructor])->filter();
        $url = $isTeacher ? route('learner.assignments').'#devoir-'.$assignment->id : route('admin.assignments').'#rendu-'.$submission->id;
        foreach ($to as $recipient) {
            if ($recipient->id !== $user->id) {
                $recipient->notify(new \App\Notifications\LmsAlert('commentaire', "Nouveau commentaire : {$assignment->title}",
                    "{$user->name} : ".mb_strimwidth($data['body'], 0, 200, '…'), $url));
            }
        }

        return back()->with('success', 'Commentaire envoyé.');
    }

    public function certificates(): Response
    {
        return Inertia::render('Admin/Certificates', [
            'certificates' => Certificate::with(['user:id,name', 'course:id,title'])->latest('issued_at')->take(100)->get()->map(fn ($c) => [
                'code' => $c->code,
                'student' => $c->user->name,
                'course' => $c->course->title,
                'issued_at' => $c->issued_at->locale('fr')->translatedFormat('j M Y'),
            ]),
        ]);
    }

    public function calendar(): Response
    {
        return Inertia::render('Admin/Calendar', [
            'events' => Event::orderBy('starts_at')->where('starts_at', '>=', now()->subMonth())->get()->map(fn ($e) => [
                'id' => $e->id,
                'title' => $e->title,
                'kind' => $e->kind,
                'location' => $e->location,
                'when' => $e->starts_at->locale('fr')->translatedFormat('l j F Y à H\hi'),
                'past' => $e->starts_at->isPast(),
            ]),
        ]);
    }

    public function storeEvent(Request $request): RedirectResponse
    {
        Event::create($request->validate([
            'title' => ['required', 'string', 'max:160'],
            'kind' => ['required', 'in:live,workshop'],
            'location' => ['nullable', 'string', 'max:160'],
            'starts_at' => ['required', 'date'],
        ]));

        return back()->with('success', 'Événement ajouté.');
    }

    public function destroyEvent(Event $event): RedirectResponse
    {
        $event->delete();

        return back()->with('success', 'Événement supprimé.');
    }

    public function comingSoon(string $section): Response
    {
        return Inertia::render('ComingSoon', ['layout' => 'admin', ...self::SECTIONS[$section]]);
    }

    public const SECTIONS = [
        'livres' => ['title' => 'Livres numériques', 'group' => 'Formation', 'text' => 'La gestion des livres numériques sera ajoutée dans une prochaine version.'],
        'pages' => ['title' => 'Actualités et pages', 'group' => 'Gestion', 'text' => 'L’édition des actualités et des pages légales sera ajoutée dans une prochaine version.'],
        'parametres' => ['title' => 'Paramètres', 'group' => 'Gestion', 'text' => 'Les paramètres de la plateforme se règlent pour l’instant dans le fichier .env.'],
    ];
}
