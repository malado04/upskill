<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\EducationLevel;
use App\Models\LearningPath;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Parcours : une suite de cours, TD et TP pour atteindre un objectif.
 */
class PathController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Paths/Index', [
            'paths' => LearningPath::with('educationLevel:id,name')->withCount(['steps', 'followers'])->orderBy('title')->get()
                ->map(fn (LearningPath $p) => [
                    'slug' => $p->slug,
                    'title' => $p->title,
                    'summary' => $p->summary,
                    'goal_type' => User::GOAL_TYPES[$p->goal_type] ?? $p->goal_type,
                    'level' => $p->educationLevel?->name,
                    'color' => $p->color,
                    'steps' => $p->steps_count,
                    'followers' => $p->followers_count,
                    'status' => $p->status,
                ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Paths/Form', $this->options());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $path = DB::transaction(function () use ($data) {
            $path = LearningPath::create([...collect($data)->except('steps')->all(), 'slug' => $this->slug($data['title'])]);
            $this->syncSteps($path, $data['steps'] ?? []);

            return $path;
        });

        return redirect()->route('admin.paths.edit', $path)->with('success', 'Parcours créé.');
    }

    public function edit(LearningPath $path): Response
    {
        $path->load('steps');

        return Inertia::render('Admin/Paths/Form', [
            ...$this->options(),
            'path' => [
                ...$path->only(['slug', 'title', 'summary', 'description', 'goal_type', 'keywords', 'education_level_id', 'color', 'status']),
                'steps' => $path->steps->map(fn ($s) => ['course_id' => $s->course_id, 'note' => $s->note]),
            ],
        ]);
    }

    public function update(Request $request, LearningPath $path): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($path, $data) {
            $path->update(collect($data)->except('steps')->all());
            $this->syncSteps($path, $data['steps'] ?? []);
        });

        return back()->with('success', 'Parcours enregistré.');
    }

    public function destroy(LearningPath $path): RedirectResponse
    {
        $path->delete();

        return redirect()->route('admin.paths.index')->with('success', 'Parcours supprimé.');
    }

    private function syncSteps(LearningPath $path, array $steps): void
    {
        ksort($steps);
        $path->steps()->delete();
        foreach (array_values($steps) as $i => $step) {
            $path->steps()->create(['course_id' => $step['course_id'], 'note' => $step['note'] ?? null, 'position' => $i + 1]);
        }
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'summary' => ['required', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:5000'],
            'goal_type' => ['required', Rule::in(array_keys(User::GOAL_TYPES))],
            'keywords' => ['nullable', 'string', 'max:255'],
            'education_level_id' => ['nullable', 'exists:education_levels,id'],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'status' => ['required', 'in:draft,published'],
            'steps' => ['array', 'max:40'],
            'steps.*.course_id' => ['required', 'distinct', 'exists:courses,id'],
            'steps.*.note' => ['nullable', 'string', 'max:200'],
        ], ['steps.*.course_id.distinct' => 'Un cours ne peut figurer qu’une fois dans le parcours.']);
    }

    private function options(): array
    {
        return [
            'educationLevels' => EducationLevel::ordered(),
            'goalTypes' => User::GOAL_TYPES,
            'courses' => Course::with('educationLevel:id,name')->orderBy('title')->get(['id', 'title', 'status', 'education_level_id'])
                ->map(fn (Course $c) => ['id' => $c->id, 'title' => $c->title, 'level' => $c->educationLevel?->name, 'status' => $c->status]),
        ];
    }

    private function slug(string $title): string
    {
        $base = Str::slug($title) ?: 'parcours';
        $slug = $base;
        for ($i = 2; LearningPath::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
