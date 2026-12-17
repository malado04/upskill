<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Services\AiAssistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

/**
 * Génère un brouillon (QCM, sujet d'examen, TD, résumé) pour le formulaire de cours.
 * Rien n'est enregistré ici : le formateur relit puis enregistre le cours.
 */
class AiController extends Controller
{
    public function generate(Request $request, AiAssistant $ai): JsonResponse
    {
        $data = $request->validate([
            'mode' => ['required', Rule::in(AiAssistant::MODES)],
            'course' => ['nullable', 'string', 'exists:courses,slug'],
            'course_title' => ['required', 'string', 'max:160'],
            'level' => ['nullable', 'string', 'max:60'],
            'lesson_id' => ['nullable', 'integer'],
            'lesson_title' => ['required', 'string', 'max:160'],
            'content' => ['nullable', 'string', 'max:20000'],
            'goal' => ['nullable', 'string', 'max:160'],
            'difficulty' => ['nullable', 'string', 'max:40'],
            'count' => ['nullable', 'integer', 'between:1,20'],
        ]);

        // Les PDF de la leçon déjà enregistrés servent de source, si le cours appartient au formateur.
        $documents = [];
        if (! empty($data['course']) && ! empty($data['lesson_id'])) {
            $course = Course::where('slug', $data['course'])->firstOrFail();
            abort_unless($request->user()->canManageCourse($course), 403);
            $lesson = Lesson::whereIn('course_module_id', $course->modules()->select('id'))->find($data['lesson_id']);
            $documents = $lesson?->documents()->where('type', 'pdf')->whereNotNull('path')->pluck('path')->all() ?? [];
        }

        try {
            $result = $ai->generate($data['mode'], [
                'course' => $data['course_title'],
                'level' => $data['level'] ?? null,
                'lesson' => $data['lesson_title'],
                'content' => $data['content'] ?? null,
                'goal' => $data['goal'] ?? null,
                'difficulty' => $data['difficulty'] ?? null,
                'count' => $data['count'] ?? 5,
                'documents' => $documents,
            ], $request->user());
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'L’assistant IA ne répond pas pour le moment. Réessayez dans quelques minutes.'], 503);
        }

        return response()->json(['result' => $result]);
    }
}
