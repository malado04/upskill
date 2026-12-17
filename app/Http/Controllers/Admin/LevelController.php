<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EducationLevel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Niveaux : Préscolaire, Primaire, Collège, Lycée, Université, Formation professionnelle…
 */
class LevelController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Levels', [
            'levels' => EducationLevel::withCount(['courses', 'students'])->orderBy('position')->get(['id', 'name', 'ages', 'color']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        EducationLevel::create([...$data, 'slug' => $this->slug($data['name']), 'position' => (int) EducationLevel::max('position') + 1]);

        return back()->with('success', 'Niveau ajouté.');
    }

    public function update(Request $request, EducationLevel $level): RedirectResponse
    {
        $level->update($this->validated($request, $level));

        return back()->with('success', 'Niveau enregistré.');
    }

    public function destroy(EducationLevel $level): RedirectResponse
    {
        if ($level->courses()->exists()) {
            return back()->with('error', 'Ce niveau a des cours : rattachez-les à un autre niveau avant de le supprimer.');
        }
        $level->delete();

        return back()->with('success', 'Niveau supprimé.');
    }

    private function validated(Request $request, ?EducationLevel $level = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('education_levels')->ignore($level?->id)],
            'ages' => ['nullable', 'string', 'max:40'],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);
    }

    private function slug(string $name): string
    {
        $base = Str::slug($name) ?: 'niveau';
        $slug = $base;
        for ($i = 2; EducationLevel::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
