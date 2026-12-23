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
            'history' => self::historyFor($request->user()),
        ]);
    }

    /**
     * Historique de l'élève : cours terminés, regroupés par niveau
     * (du préscolaire à l'université), avec la meilleure note obtenue.
     */
    public static function historyFor(\App\Models\User $user): array
    {
        $levels = \App\Models\EducationLevel::orderBy('position')->get();
        $done = $user->enrollments()->whereNotNull('completed_at')->with('course.educationLevel')->orderBy('completed_at')->get();
        $scores = $user->quizAttempts()->where('status', 'graded')->with('lesson.module:id,course_id')->get()
            ->groupBy(fn ($a) => $a->lesson?->module?->course_id)
            ->map(fn ($attempts) => (int) round($attempts->groupBy('lesson_id')->map->max('score')->avg()));

        return $levels->map(fn ($level) => [
            'level' => $level->name,
            'color' => $level->color,
            'courses' => $done->filter(fn ($e) => $e->course->education_level_id === $level->id)->map(fn ($e) => [
                'title' => $e->course->title,
                'slug' => $e->course->slug,
                'date' => $e->completed_at->locale('fr')->translatedFormat('F Y'),
                'score' => $scores[$e->course_id] ?? null,
            ])->values(),
        ])->filter(fn ($group) => $group['courses']->isNotEmpty())->values()->all();
    }

    public function assignments(Request $request): Response
    {
        $user = $request->user();

        $assignments = Assignment::with(['course:id,title', 'submissions' => fn ($q) => $q->where('user_id', $user->id)->with(['comments.author:id,name,role', 'files'])])
            ->whereIn('course_id', $user->enrollments()->select('course_id'))
            ->orderByDesc('due_at')
            ->get()
            ->map(function (Assignment $a) use ($user) {
                $submission = $a->submissions->first();

                return [
                    'id' => $a->id,
                    'title' => $a->title,
                    'instructions' => $a->instructions,
                    'course' => $a->course->title,
                    'kind' => \App\Models\Assignment::KINDS[$a->kind] ?? 'Devoir',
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
                    'submission_id' => $submission?->id,
                    'files' => $submission ? $submission->files->map->toView()->values() : [],
                    'comments' => $submission ? $submission->comments->map->toView($user)->values() : [],
                ];
            });

        return Inertia::render('Learner/Assignments', ['assignments' => $assignments]);
    }

    public function submitAssignment(Request $request, Assignment $assignment): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->enrollments()->where('course_id', $assignment->course_id)->exists(), 403);

        $submission = AssignmentSubmission::firstOrNew(['assignment_id' => $assignment->id, 'user_id' => $user->id]);
        abort_if($submission->grade !== null, 422, 'Ce devoir est déjà corrigé.');
        $already = $submission->exists ? $submission->files()->count() : 0;

        // Réponse écrite, ou photos des pages (prises au téléphone), ou PDF : au moins l'un des deux.
        $data = $request->validate([
            'answer' => [$already ? 'nullable' : 'required_without:files', 'nullable', 'string', 'max:10000'],
            'files' => ['nullable', 'array', 'max:'.max(0, 10 - $already)],
            'files.*' => ['file', 'max:10240', 'mimes:jpg,jpeg,png,webp,heic,heif,pdf'],
        ], [
            'answer.required_without' => 'Écrivez votre réponse ou ajoutez la photo de votre copie.',
            'files.max' => 'Dix fichiers au maximum par devoir.',
            'files.*.mimes' => 'Envoyez des photos (JPG, PNG, HEIC) ou un PDF.',
            'files.*.max' => 'Chaque fichier doit faire moins de 10 Mo.',
        ]);

        $submission->answer = $data['answer'] ?? $submission->answer;
        $submission->save();
        foreach ($request->file('files', []) as $i => $file) {
            $submission->files()->create([
                'path' => $file->store("devoirs/{$assignment->id}", 'local'),
                'name' => mb_substr($file->getClientOriginalName(), 0, 200),
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
                'position' => $already + $i + 1,
            ]);
        }

        return back()->with('success', 'Devoir envoyé au maître.');
    }

    /** Fichier d'un devoir : seulement l'élève, ses parents et le maître. */
    public function submissionFile(Request $request, \App\Models\SubmissionFile $file): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        abort_unless($file->canBeSeenBy($request->user()), 403);
        $inline = str_starts_with($file->mime, 'image/') || $file->mime === 'application/pdf';

        return \Illuminate\Support\Facades\Storage::disk('local')->response($file->path, $file->name, ['Content-Type' => $file->mime, 'X-Content-Type-Options' => 'nosniff'], $inline ? 'inline' : 'attachment');
    }

    /** L'élève retire une page avant la correction. */
    public function destroySubmissionFile(Request $request, \App\Models\SubmissionFile $file): RedirectResponse
    {
        abort_unless($file->submission->user_id === $request->user()->id && $file->submission->grade === null, 403);
        $file->delete();

        return back()->with('success', 'Fichier retiré.');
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
            'profile' => [
                ...$request->user()->only(['name', 'email', 'phone', 'education_level_id', 'goal_type', 'goal', 'notify_email', 'whatsapp_opt_in']),
                'interests' => $request->user()->interests ?? [],
            ],
            'isStudent' => $request->user()->role === \App\Models\User::ROLE_STUDENT,
            'whatsappActive' => \App\Support\WhatsApp::apiEnabled(),
            'educationLevels' => \App\Models\EducationLevel::ordered(),
            'goalTypes' => \App\Models\User::GOAL_TYPES,
            'categories' => \App\Models\Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'education_level_id' => ['nullable', 'exists:education_levels,id'],
            'goal_type' => ['nullable', Rule::in(array_keys(\App\Models\User::GOAL_TYPES))],
            'goal' => ['nullable', 'string', 'max:160'],
            'interests' => ['nullable', 'array', 'max:20'],
            'interests.*' => ['integer', 'exists:categories,id'],
            'notify_email' => ['boolean'],
            'whatsapp_opt_in' => ['boolean'],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        if (filled($data['phone'] ?? null) && ! \App\Support\WhatsApp::normalize($data['phone'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['phone' => 'Numéro invalide. Exemple : 77 123 45 67 ou +221 77 123 45 67.']);
        }
        if (! empty($data['whatsapp_opt_in']) && blank($data['phone'] ?? null)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['whatsapp_opt_in' => 'Indiquez d’abord votre numéro WhatsApp.']);
        }

        $user->fill(collect($data)->only(['name', 'email', 'phone'])->all());
        $user->notify_email = (bool) ($data['notify_email'] ?? $user->notify_email);
        $optIn = (bool) ($data['whatsapp_opt_in'] ?? false);
        if ($optIn && ! $user->whatsapp_opt_in) {
            $user->whatsapp_opt_in_at = now(); // date de l'accord, à garder comme preuve
        }
        $user->whatsapp_opt_in = $optIn;
        if ($user->role === \App\Models\User::ROLE_STUDENT) {
            $user->fill([
                'education_level_id' => $data['education_level_id'] ?? null,
                'goal_type' => $data['goal_type'] ?? null,
                'goal' => $data['goal'] ?? null,
                'interests' => array_values(array_map('intval', $data['interests'] ?? [])),
            ]);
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
    ];
}
