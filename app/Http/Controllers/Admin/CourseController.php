<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use App\Models\Cycle;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CourseController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $courses = Course::with(['category:id,name,color', 'instructor:id,name', 'grade:id,name', 'cycle:id,name'])
            ->when(! $user->isAdmin(), fn ($q) => $q->where('instructor_id', $user->id))
            ->withCount(['lessons', 'enrollments'])
            ->when($request->string('q')->toString(), fn ($q, $term) => $q->where('title', 'like', "%{$term}%"))
            ->when($request->string('statut')->toString(), fn ($q, $status) => $q->where('status', $status))
            ->orderByRaw("case when status = 'pending' then 0 else 1 end")
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Admin/Courses/Index', [
            'courses' => [
                'data' => collect($courses->items())->map(fn (Course $c) => [
                    'slug' => $c->slug,
                    'title' => $c->title,
                    'category' => $c->category?->name,
                    'color' => $c->category?->color,
                    'instructor' => $c->instructor?->name,
                    'level' => $c->grade?->name ?? $c->cycle?->name,
                    'lessons' => $c->lessons_count,
                    'students' => $c->enrollments_count,
                    'price' => $c->priceLabel(),
                    'cover_url' => $c->coverUrl(),
                    'status' => $c->status,
                ]),
                'total' => $courses->total(),
                'links' => $courses->linkCollection()->toArray(),
            ],
            'filters' => ['q' => $request->query('q'), 'statut' => $request->query('statut')],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Courses/Form', $this->formOptions());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        if (! $request->user()->isAdmin()) {
            $data['instructor_id'] = $request->user()->id;
        }
        $data['slug'] = $this->uniqueSlug($data['title']);
        $data['status'] = $this->allowedStatus($request, $data['status']);
        $data['published_at'] = $data['status'] === 'published' ? now() : null;
        $cover = $data['cover'] ?? null;
        unset($data['cover'], $data['remove_cover']);
        if ($cover) {
            $data['cover_path'] = $cover->store('covers', 'public');
        }

        $modules = $data['modules'] ?? [];
        unset($data['modules']);

        $course = DB::transaction(function () use ($data, $modules) {
            $course = Course::create($data);
            $this->syncModules($course, $modules);

            return $course;
        });

        return redirect()->route('admin.courses.edit', $course)->with('success', $this->savedMessage($course, 'Cours créé.'));
    }

    public function edit(Request $request, Course $course): Response
    {
        abort_unless($request->user()->canManageCourse($course), 403);

        $course->load('modules.lessons.questions.options');

        return Inertia::render('Admin/Courses/Form', [
            ...$this->formOptions(),
            'course' => [
                ...$course->only(['slug', 'title', 'summary', 'description', 'category_id', 'cycle_id', 'grade_id', 'instructor_id', 'level', 'price', 'status', 'has_certificate', 'has_live_sessions', 'pass_mark']),
                'cover_url' => $course->coverUrl(),
                'modules' => $course->modules->map(fn ($m) => [
                    'id' => $m->id,
                    'title' => $m->title,
                    'lessons' => $m->lessons->map(fn ($l) => [
                        'id' => $l->id,
                        'title' => $l->title,
                        'type' => $l->type,
                        'duration' => $l->duration_minutes,
                        'video_url' => $l->video_url,
                        'content' => $l->content,
                        'questions' => $l->questions->map(fn ($q) => [
                            'question' => $q->question,
                            'type' => $q->type,
                            'points' => $q->points,
                            'options' => $q->options->map(fn ($o) => ['label' => $o->label, 'is_correct' => $o->is_correct]),
                        ]),
                    ]),
                ]),
            ],
        ]);
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        abort_unless($request->user()->canManageCourse($course), 403);
        $data = $this->validated($request);
        if (! $request->user()->isAdmin()) {
            $data['instructor_id'] = $course->instructor_id;
        }

        $data['status'] = $this->allowedStatus($request, $data['status'], $course);
        if ($data['status'] === 'published' && ! $course->published_at) {
            $data['published_at'] = now();
        }

        $cover = $data['cover'] ?? null;
        $removeCover = (bool) ($data['remove_cover'] ?? false);
        unset($data['cover'], $data['remove_cover']);
        if (($cover || $removeCover) && $course->cover_path) {
            Storage::disk('public')->delete($course->cover_path);
            $data['cover_path'] = null;
        }
        if ($cover) {
            $data['cover_path'] = $cover->store('covers', 'public');
        }

        $modules = $data['modules'] ?? [];
        unset($data['modules']);

        // Le programme n'est remplacé que s'il est envoyé avec le formulaire.
        $syncModules = $request->has('modules');
        DB::transaction(function () use ($course, $data, $modules, $syncModules) {
            $course->update($data);
            if ($syncModules) {
                $this->syncModules($course, $modules);
            }
        });

        return back()->with('success', $this->savedMessage($course, 'Cours enregistré.'));
    }

    public function destroy(Request $request, Course $course): RedirectResponse
    {
        abort_unless($request->user()->canManageCourse($course), 403);

        if ($course->cover_path) {
            Storage::disk('public')->delete($course->cover_path);
        }
        $course->delete();

        return redirect()->route('admin.courses.index')->with('success', 'Cours supprimé.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'summary' => ['required', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:5000'],
            'category_id' => ['required', 'exists:categories,id'],
            'cycle_id' => ['nullable', 'exists:cycles,id'],
            'grade_id' => ['nullable', Rule::exists('grades', 'id')->where('cycle_id', $request->input('cycle_id'))],
            'instructor_id' => ['nullable', Rule::exists('users', 'id')->whereIn('role', [User::ROLE_ADMIN, User::ROLE_INSTRUCTOR])],
            'level' => ['required', Rule::in(array_keys(Course::LEVELS))],
            'price' => ['required', 'integer', 'min:0', 'max:10000000'],
            'status' => ['required', Rule::in(array_keys(Course::STATUSES))],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_cover' => ['boolean'],
            'has_certificate' => ['boolean'],
            'has_live_sessions' => ['boolean'],
            'pass_mark' => ['required', 'integer', 'between:0,100'],
            'modules' => ['array', 'max:50'],
            'modules.*.id' => ['nullable', 'integer'],
            'modules.*.title' => ['required', 'string', 'max:160'],
            'modules.*.lessons' => ['array', 'max:100'],
            'modules.*.lessons.*.id' => ['nullable', 'integer'],
            'modules.*.lessons.*.title' => ['required', 'string', 'max:160'],
            'modules.*.lessons.*.type' => ['required', Rule::in(array_keys(Lesson::TYPES))],
            'modules.*.lessons.*.duration' => ['required', 'integer', 'between:1,600'],
            'modules.*.lessons.*.video_url' => ['nullable', 'url:https', 'max:500'],
            'modules.*.lessons.*.content' => ['nullable', 'string', 'max:20000'],
            'modules.*.lessons.*.questions' => ['array', 'max:50'],
            'modules.*.lessons.*.questions.*.question' => ['required', 'string', 'max:500'],
            'modules.*.lessons.*.questions.*.type' => ['required', 'in:single,multiple'],
            'modules.*.lessons.*.questions.*.points' => ['required', 'integer', 'between:1,20'],
            'modules.*.lessons.*.questions.*.options' => ['required', 'array', 'min:2', 'max:8'],
            'modules.*.lessons.*.questions.*.options.*.label' => ['required', 'string', 'max:300'],
            'modules.*.lessons.*.questions.*.options.*.is_correct' => ['boolean'],
        ]);
    }

    /**
     * Enregistre le plan du cours : met à jour les modules et leçons existants
     * (identifiés par leur id), crée les nouveaux et supprime ceux retirés.
     */
    private function syncModules(Course $course, array $modules): void
    {
        $keptModules = [];
        $keptLessons = [];

        // validated() peut renvoyer les éléments dans le désordre : on retrie par index.
        ksort($modules);

        foreach (array_values($modules) as $m => $moduleData) {
            $module = $course->modules()->find($moduleData['id'] ?? 0) ?? $course->modules()->make();
            $module->fill(['title' => $moduleData['title'], 'position' => $m + 1])->save();
            $keptModules[] = $module->id;

            $lessons = $moduleData['lessons'] ?? [];
            ksort($lessons);

            foreach (array_values($lessons) as $l => $lessonData) {
                $lesson = Lesson::whereIn('course_module_id', $course->modules()->select('id'))->find($lessonData['id'] ?? 0)
                    ?? new Lesson;
                $lesson->fill([
                    'course_module_id' => $module->id,
                    'title' => $lessonData['title'],
                    'type' => $lessonData['type'],
                    'duration_minutes' => $lessonData['duration'],
                    'video_url' => $lessonData['video_url'] ?? null,
                    'content' => $lessonData['content'] ?? null,
                    'position' => $l + 1,
                ])->save();
                $keptLessons[] = $lesson->id;

                if ($lesson->type === 'quiz' && array_key_exists('questions', $lessonData)) {
                    $this->syncQuestions($lesson, $lessonData['questions'] ?? []);
                } elseif ($lesson->type !== 'quiz') {
                    $lesson->questions()->delete();
                }
            }
        }

        Lesson::whereIn('course_module_id', $course->modules()->select('id'))->whereNotIn('id', $keptLessons)->delete();
        $course->modules()->whereNotIn('id', $keptModules)->delete();
    }

    /**
     * Remplace les questions du QCM d'une leçon quiz.
     */
    private function syncQuestions(Lesson $lesson, array $questions): void
    {
        $lesson->questions()->delete();
        ksort($questions);

        foreach (array_values($questions) as $q => $data) {
            $question = $lesson->questions()->create([
                'question' => $data['question'],
                'type' => $data['type'],
                'points' => $data['points'],
                'position' => $q + 1,
            ]);
            $options = $data['options'];
            ksort($options);
            foreach (array_values($options) as $o => $option) {
                $question->options()->create([
                    'label' => $option['label'],
                    'is_correct' => (bool) ($option['is_correct'] ?? false),
                    'position' => $o + 1,
                ]);
            }
        }
    }

    /**
     * Un formateur ne publie pas lui-même : sa demande de publication passe
     * « en attente de validation ». Un cours déjà publié le reste.
     */
    private function allowedStatus(Request $request, string $status, ?Course $course = null): string
    {
        if ($request->user()->isAdmin() || $status !== 'published') {
            return $status;
        }

        return $course?->status === 'published' ? 'published' : 'pending';
    }

    private function savedMessage(Course $course, string $message): string
    {
        return $course->status === 'pending'
            ? $message.' Il sera visible après validation par l’administrateur.'
            : $message;
    }

    private function formOptions(): array
    {
        return [
            'canChooseInstructor' => request()->user()->isAdmin(),
            'canPublish' => request()->user()->isAdmin(),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'instructors' => User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_INSTRUCTOR])->orderBy('name')->get(['id', 'name']),
            'levels' => Course::LEVELS,
            'cycles' => Cycle::with('grades:id,cycle_id,name')->orderBy('position')->get(['id', 'name']),
        ];
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'cours';
        $slug = $base;
        $i = 2;

        while (Course::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
