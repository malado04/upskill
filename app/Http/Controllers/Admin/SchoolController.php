<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Cycle;
use App\Models\Grade;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Niveaux scolaires : cycles, classes et années scolaires.
 */
class SchoolController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/School', [
            'cycles' => Cycle::withCount('courses')
                ->with(['grades' => fn ($q) => $q->withCount(['courses', 'students'])])
                ->orderBy('position')
                ->get()
                ->map(fn (Cycle $c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'short' => $c->short,
                    'ages' => $c->ages,
                    'color' => $c->color,
                    'courses' => $c->courses_count,
                    'grades' => $c->grades->map(fn (Grade $g) => [
                        'id' => $g->id,
                        'name' => $g->name,
                        'courses' => $g->courses_count,
                        'students' => $g->students_count,
                    ]),
                ]),
            'years' => AcademicYear::orderByDesc('starts_on')->get()->map(fn (AcademicYear $y) => [
                'id' => $y->id,
                'name' => $y->name,
                'starts_on' => $y->starts_on->format('d/m/Y'),
                'ends_on' => $y->ends_on->format('d/m/Y'),
                'is_current' => $y->is_current,
            ]),
        ]);
    }

    public function storeGrade(Request $request, Cycle $cycle): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:60', Rule::unique('grades')->where('cycle_id', $cycle->id)]]);

        $base = Str::slug($data['name']) ?: 'classe';
        $slug = $base;
        for ($i = 2; Grade::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        $cycle->grades()->create([
            'name' => $data['name'],
            'slug' => $slug,
            'position' => (int) $cycle->grades()->max('position') + 1,
        ]);

        return back()->with('success', 'Classe ajoutée.');
    }

    public function destroyGrade(Grade $grade): RedirectResponse
    {
        if ($grade->courses()->exists() || $grade->students()->exists()) {
            return back()->with('error', 'Cette classe a des cours ou des élèves : elle ne peut pas être supprimée.');
        }
        $grade->delete();

        return back()->with('success', 'Classe supprimée.');
    }

    public function storeYear(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:20', 'unique:academic_years,name'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
        ]);

        AcademicYear::create([...$data, 'is_current' => ! AcademicYear::where('is_current', true)->exists()]);

        return back()->with('success', 'Année scolaire ajoutée.');
    }

    public function makeCurrent(AcademicYear $year): RedirectResponse
    {
        DB::transaction(function () use ($year) {
            AcademicYear::where('is_current', true)->update(['is_current' => false]);
            $year->update(['is_current' => true]);
        });

        return back()->with('success', "L’année {$year->name} est maintenant l’année en cours.");
    }
}
