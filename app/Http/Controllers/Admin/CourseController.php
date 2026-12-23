<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use App\Models\EducationLevel;
use App\Models\LessonDocument;
use Illuminate\Validation\ValidationException;
use App\Models\Lesson;
use App\Models\User;
use App\Support\Alerts;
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
        $courses = Course::with(['category:id,name,color', 'instructor:id,name', 'educationLevel:id,name'])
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
                    'level' => $c->educationLevel?->name,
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
        $data = $this->classroomFields($data);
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
        Alerts::newCourse($course);

        return redirect()->route('admin.courses.edit', $course)->with('success', $this->savedMessage($course, 'Cours créé.'));
    }

    public function edit(Request $request, Course $course): Response
    {
        abort_unless($request->user()->canManageCourse($course), 403);

        $course->load('modules.lessons.questions.options', 'modules.lessons.documents');

        return Inertia::render('Admin/Courses/Form', [
            ...$this->formOptions(),
            'course' => [
                ...$course->only(['slug', 'title', 'summary', 'description', 'category_id', 'education_level_id', 'instructor_id', 'level', 'price', 'status', 'has_certificate', 'has_live_sessions', 'pass_mark', 'visibility', 'program', 'join_code']),
                'starts_on' => $course->starts_on?->format('Y-m-d'),
                'ends_on' => $course->ends_on?->format('Y-m-d'),
                'cover_url' => $course->coverUrl(),
                'modules' => $course->modules->map(fn ($m) => [
                    'id' => $m->id,
                    'title' => $m->title,
                    'lessons' => $m->lessons->map(fn ($l) => [
                        'id' => $l->id,
                        'title' => $l->title,
                        'type' => $l->type,
                        'kind' => $l->kind,
                        'duration' => $l->duration_minutes,
                        'video_url' => $l->video_url,
                        'content' => $l->content,
                        'summary' => $l->summary,
                        'documents' => $l->documents->map->toView(),
                        'uploads' => [],
                        'links' => [],
                        'questions' => $l->questions->map(fn ($q) => [
                            'question' => $q->question,
                            'explanation' => $q->explanation,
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
        $data = $this->classroomFields($data, $course);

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
        $wasPublished = $course->status === 'published';
        $wasListed = $wasPublished && $course->visibility === 'public';
        $created = DB::transaction(function () use ($course, $data, $modules, $syncModules) {
            $course->update($data);

            return $syncModules ? $this->syncModules($course, $modules) : [];
        });

        // Alertes : nouveau cours dans le catalogue pour ceux qui suivent le domaine,
        // nouvelles leçons pour les élèves déjà inscrits (s'il était déjà publié).
        if (! $wasListed) {
            Alerts::newCourse($course);
        }
        if ($wasPublished && $created) {
            Alerts::newLessons($course, Lesson::whereIn('id', $created)->orderBy('id')->get());
        }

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
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'summary' => ['required', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:5000'],
            'category_id' => ['required', 'exists:categories,id'],
            'education_level_id' => ['nullable', 'exists:education_levels,id'],
            'instructor_id' => ['nullable', Rule::exists('users', 'id')->whereIn('role', [User::ROLE_ADMIN, User::ROLE_INSTRUCTOR])],
            'level' => ['required', Rule::in(array_keys(Course::LEVELS))],
            'price' => ['required', 'integer', 'min:0', 'max:10000000'],
            'status' => ['required', Rule::in(array_keys(Course::STATUSES))],
            'visibility' => ['nullable', Rule::in(array_keys(Course::VISIBILITIES))],
            'program' => ['nullable', Rule::in(array_keys(Course::PROGRAMS))],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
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
            'modules.*.lessons.*.summary' => ['nullable', 'string', 'max:5000'],
            'modules.*.lessons.*.kind' => ['nullable', Rule::in(array_keys(Lesson::KINDS))],
            'modules.*.lessons.*.questions_sync' => ['nullable', 'boolean'],
            'modules.*.lessons.*.questions' => ['array', 'max:50'],
            'modules.*.lessons.*.questions.*.question' => ['required', 'string', 'max:1000'],
            'modules.*.lessons.*.questions.*.explanation' => ['nullable', 'string', 'max:2000'],
            'modules.*.lessons.*.questions.*.type' => ['required', 'in:single,multiple,open'],
            'modules.*.lessons.*.questions.*.points' => ['required', 'integer', 'between:1,20'],
            'modules.*.lessons.*.questions.*.options' => ['array', 'max:8'],
            'modules.*.lessons.*.questions.*.options.*.label' => ['required', 'string', 'max:300'],
            'modules.*.lessons.*.questions.*.options.*.is_correct' => ['boolean'],
            'modules.*.lessons.*.docs_sync' => ['nullable', 'boolean'],
            'modules.*.lessons.*.documents' => ['array', 'max:30'],
            'modules.*.lessons.*.documents.*.id' => ['required', 'integer'],
            'modules.*.lessons.*.documents.*.title' => ['required', 'string', 'max:160'],
            'modules.*.lessons.*.uploads' => ['array', 'max:10'],
            'modules.*.lessons.*.uploads.*' => ['file', 'max:20480', 'mimes:pdf,mp4,webm,jpg,jpeg,png,webp,doc,docx,ppt,pptx,xls,xlsx,odt,txt'],
            'modules.*.lessons.*.links' => ['array', 'max:10'],
            'modules.*.lessons.*.links.*.title' => ['required', 'string', 'max:160'],
            'modules.*.lessons.*.links.*.url' => ['required', 'url:https', 'max:500'],
        ], [
            'modules.*.lessons.*.uploads.*.max' => 'Chaque fichier doit faire 20 Mo au maximum.',
            'modules.*.lessons.*.uploads.*.mimes' => 'Formats acceptés : PDF, vidéo MP4 ou WebM, image, Word, PowerPoint, Excel, texte.',
        ]);

        // Une question à choix doit proposer au moins deux réponses, dont au moins une bonne.
        $errors = [];
        foreach ($data['modules'] ?? [] as $mi => $module) {
            foreach ($module['lessons'] ?? [] as $li => $lesson) {
                foreach ($lesson['questions'] ?? [] as $qi => $question) {
                    if ($question['type'] === 'open') {
                        continue;
                    }
                    $options = $question['options'] ?? [];
                    if (count($options) < 2 || ! collect($options)->contains(fn ($o) => (bool) ($o['is_correct'] ?? false))) {
                        $errors["modules.{$mi}.lessons.{$li}.questions.{$qi}.options"] = 'Proposez au moins deux réponses et cochez la ou les bonnes.';
                    }
                }
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $data;
    }

    /**
     * Enregistre le plan du cours : met à jour les modules et leçons existants
     * (identifiés par leur id), crée les nouveaux et supprime ceux retirés.
     */
    /** @return array<int, int> identifiants des leçons créées */
    private function syncModules(Course $course, array $modules): array
    {
        $created = [];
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
                $isNew = ! $lesson->exists;
                $lesson->fill([
                    'course_module_id' => $module->id,
                    'title' => $lessonData['title'],
                    'type' => $lessonData['type'],
                    'kind' => $lessonData['kind'] ?? 'cours',
                    'duration_minutes' => $lessonData['duration'],
                    'video_url' => $lessonData['video_url'] ?? null,
                    'content' => $lessonData['content'] ?? null,
                    'summary' => $lessonData['summary'] ?? null,
                    'position' => $l + 1,
                ])->save();
                $keptLessons[] = $lesson->id;
                if ($isNew) {
                    $created[] = $lesson->id;
                }

                if ($lesson->isAssessment() && (array_key_exists('questions', $lessonData) || ! empty($lessonData['questions_sync']))) {
                    $this->syncQuestions($lesson, $lessonData['questions'] ?? []);
                } elseif (! $lesson->isAssessment()) {
                    $lesson->questions()->delete();
                }
                $this->syncDocuments($lesson, $lessonData);
            }
        }

        Lesson::whereIn('course_module_id', $course->modules()->select('id'))->whereNotIn('id', $keptLessons)->delete();
        $course->modules()->whereNotIn('id', $keptModules)->delete();

        return $created;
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
                'explanation' => $data['explanation'] ?? null,
                'type' => $data['type'],
                'points' => $data['points'],
                'position' => $q + 1,
            ]);
            $options = $data['type'] === 'open' ? [] : ($data['options'] ?? []);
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
     * Documents de la leçon : garde ceux conservés dans le formulaire, enregistre
     * les nouveaux fichiers (PDF, vidéo, photo…) et les nouveaux liens.
     */
    private function syncDocuments(Lesson $lesson, array $lessonData): void
    {
        $position = 0;
        if (! empty($lessonData['docs_sync']) || array_key_exists('documents', $lessonData)) {
            $kept = collect($lessonData['documents'] ?? []);
            $lesson->documents()->whereNotIn('id', $kept->pluck('id'))->get()->each->delete();
            foreach ($kept->values() as $i => $doc) {
                $lesson->documents()->whereKey($doc['id'])->update(['title' => $doc['title'], 'position' => $i + 1]);
            }
            $position = $kept->count();
        } else {
            $position = $lesson->documents()->count();
        }

        foreach ($lessonData['uploads'] ?? [] as $file) {
            $lesson->documents()->create([
                'title' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) ?: 'Document',
                'type' => LessonDocument::typeForMime((string) $file->getMimeType()),
                'path' => $file->store('documents', 'public'),
                'size' => $file->getSize(),
                'position' => ++$position,
            ]);
        }

        foreach ($lessonData['links'] ?? [] as $link) {
            $isVideo = (bool) preg_match('#(youtube\.com|youtu\.be|vimeo\.com)#i', $link['url']);
            $lesson->documents()->create([
                'title' => $link['title'],
                'type' => $isVideo ? 'video' : 'link',
                'url' => $link['url'],
                'position' => ++$position,
            ]);
        }
    }

    /**
     * Un formateur ne publie pas lui-même : sa demande de publication passe
     * « en attente de validation ». Un cours déjà publié le reste.
     */
    /**
     * Valeurs par défaut du type de cours et de la visibilité ; code de classe pour une classe privée.
     */
    private function classroomFields(array $data, ?Course $course = null): array
    {
        $data['visibility'] = $data['visibility'] ?? $course?->visibility ?? 'public';
        $data['program'] = $data['program'] ?? $course?->program ?? 'cours';
        if ($data['visibility'] === 'classe' && ! $course?->join_code) {
            $data['join_code'] = Course::newJoinCode();
        }

        return $data;
    }

    private function allowedStatus(Request $request, string $status, ?Course $course = null): string
    {
        // Une classe privée ne concerne que les élèves invités : le maître la publie lui-même.
        if ($request->user()->isAdmin() || $status !== 'published' || $request->input('visibility') === 'classe') {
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
            'programs' => Course::PROGRAMS,
            'visibilities' => Course::VISIBILITIES,
            'educationLevels' => EducationLevel::ordered(),
            'kinds' => Lesson::KINDS,
            'aiEnabled' => \App\Services\AiAssistant::enabled(),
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
