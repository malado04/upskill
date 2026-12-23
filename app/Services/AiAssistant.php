<?php

namespace App\Services;

use Anthropic\Client;
use App\Models\AiGeneration;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Génération de contenus pédagogiques avec Claude (Anthropic) :
 * QCM, questions d'examen, énoncés de TD/TP et résumés.
 *
 * Rien n'est publié directement : le résultat remplit le formulaire du cours,
 * et le formateur relit, corrige puis enregistre.
 */
class AiAssistant
{
    public const MODES = ['qcm', 'exam', 'td', 'resume'];

    /** Taille maximale d'un PDF joint à la demande (au-delà, seul le texte de la leçon est utilisé). */
    private const MAX_PDF_BYTES = 8 * 1024 * 1024;

    public static function enabled(): bool
    {
        return (bool) config('lms.ai.enabled') && filled(config('lms.ai.api_key'));
    }

    public static function spentThisMonth(): float
    {
        return AiGeneration::spentThisMonth();
    }

    /**
     * @param  array{course: string, level?: ?string, lesson: string, content?: ?string, goal?: ?string, count?: int, difficulty?: ?string, documents?: list<string>}  $context
     * @return array<string, mixed> le contenu généré, au format du formulaire
     */
    public function generate(string $mode, array $context, User $user): array
    {
        if (! self::enabled()) {
            throw new RuntimeException('L’assistant IA n’est pas configuré (clé ANTHROPIC_API_KEY manquante).');
        }
        if (self::spentThisMonth() >= (float) config('lms.ai.monthly_budget_usd')) {
            throw new RuntimeException('Le budget IA du mois est atteint. Il sera de nouveau disponible le mois prochain.');
        }

        $content = [];
        foreach (array_slice($context['documents'] ?? [], 0, 3) as $path) {
            if (Storage::disk('public')->exists($path) && Storage::disk('public')->size($path) <= self::MAX_PDF_BYTES) {
                $content[] = [
                    'type' => 'document',
                    'source' => ['type' => 'base64', 'mediaType' => 'application/pdf', 'data' => base64_encode(Storage::disk('public')->get($path))],
                ];
            }
        }
        $content[] = ['type' => 'text', 'text' => $this->prompt($mode, $context)];

        $result = $this->call($this->system(), $content, $this->schema($mode));

        AiGeneration::create([
            'user_id' => $user->id,
            'mode' => $mode,
            'model' => config('lms.ai.model'),
            'input_tokens' => $result['input_tokens'],
            'output_tokens' => $result['output_tokens'],
            'cost_usd' => $result['input_tokens'] / 1_000_000 * (float) config('lms.ai.price_input')
                + $result['output_tokens'] / 1_000_000 * (float) config('lms.ai.price_output'),
        ]);

        $data = json_decode($result['text'], true);
        if (! is_array($data)) {
            throw new RuntimeException('La réponse de l’IA est illisible. Réessayez.');
        }

        return $data;
    }

    /**
     * Appel à l'API Claude (sortie JSON structurée). Isolé pour pouvoir être remplacé dans les tests.
     *
     * @return array{text: string, input_tokens: int, output_tokens: int}
     */
    protected function call(string $system, array $content, array $schema): array
    {
        $client = new Client(apiKey: config('lms.ai.api_key'));

        $message = $client->beta->messages->create(
            model: config('lms.ai.model'),
            maxTokens: 16000,
            system: $system,
            messages: [['role' => 'user', 'content' => $content]],
            outputConfig: ['effort' => 'medium', 'format' => ['type' => 'json_schema', 'schema' => $schema]],
            // Si le modèle décline une demande, l'API la relance sur le modèle de secours prévu.
            betas: ['server-side-fallback-2026-07-01'],
            fallbacks: 'default',
        );

        if ($message->stopReason === 'refusal') {
            throw new RuntimeException('L’IA a refusé cette demande. Reformulez le contenu de la leçon.');
        }
        if ($message->stopReason === 'max_tokens') {
            throw new RuntimeException('La réponse de l’IA est trop longue. Demandez moins de questions.');
        }

        $text = '';
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $text .= $block->text;
            }
        }

        return [
            'text' => $text,
            'input_tokens' => (int) $message->usage->inputTokens,
            'output_tokens' => (int) $message->usage->outputTokens,
        ];
    }

    private function system(): string
    {
        return 'Tu es un concepteur pédagogique pour une plateforme d’apprentissage en ligne au Sénégal, '
            .'du préscolaire à l’université et en formation professionnelle. Tu écris en français clair, '
            .'adapté au niveau indiqué, avec des exemples du quotidien sénégalais quand c’est utile. '
            .'Tu t’appuies uniquement sur le contenu de la leçon et des documents fournis ; si une information manque, '
            .'tu restes sur les notions générales du sujet plutôt que d’inventer des faits précis. '
            .'Tes contenus seront relus par un formateur avant publication.';
    }

    private function prompt(string $mode, array $context): string
    {
        $count = max(1, min(20, (int) ($context['count'] ?? 5)));
        $lines = [
            'Cours : '.$context['course'],
            'Niveau : '.($context['level'] ?: 'non précisé'),
            'Leçon : '.$context['lesson'],
        ];
        if (filled($context['goal'] ?? null)) {
            $lines[] = 'Objectif des élèves visés : '.$context['goal'];
        }
        if (filled($context['difficulty'] ?? null)) {
            $lines[] = 'Difficulté souhaitée : '.$context['difficulty'];
        }
        $lines[] = "Contenu de la leçon :\n".(trim((string) ($context['content'] ?? '')) ?: '(pas de texte, utilise les documents joints ou les notions générales du titre)');

        $task = match ($mode) {
            'qcm' => "Rédige un QCM de {$count} questions pour vérifier la compréhension de cette leçon. "
                .'Chaque question a 3 ou 4 réponses plausibles ; type « single » s’il y a une seule bonne réponse, « multiple » s’il y en a plusieurs. '
                .'Varie les notions testées et évite les pièges sur la formulation. '
                .'Pour chaque question, « explanation » explique en une ou deux phrases simples pourquoi la bonne réponse est juste et quelle erreur fait choisir les autres.',
            'exam' => "Rédige un sujet d’examen de {$count} questions sur ce cours : environ deux tiers de questions à choix (types « single » ou « multiple », 3 ou 4 réponses) "
                .'et un tiers de questions ouvertes (type « open », sans réponses proposées, 2 à 5 points) qui demandent d’expliquer ou d’appliquer. '
                .'Pour chaque question, « explanation » donne la correction : pourquoi la bonne réponse est juste, ou les éléments attendus pour une question ouverte.',
            'td' => 'Rédige une fiche de TD (ou de TP si le sujet s’y prête) pour s’entraîner sur cette leçon : '
                .'une consigne générale, puis 3 à 5 exercices progressifs numérotés, puis un corrigé détaillé à la fin, séparé par la ligne « Corrigé ».',
            'resume' => 'Rédige un résumé de révision de cette leçon : 5 à 8 points essentiels, courts, à retenir, puis une phrase de conclusion.',
        };

        return implode("\n", $lines)."\n\nTâche : ".$task;
    }

    private function schema(string $mode): array
    {
        $option = [
            'type' => 'object',
            'properties' => ['label' => ['type' => 'string'], 'is_correct' => ['type' => 'boolean']],
            'required' => ['label', 'is_correct'],
            'additionalProperties' => false,
        ];
        $question = [
            'type' => 'object',
            'properties' => [
                'question' => ['type' => 'string'],
                'explanation' => ['type' => 'string'],
                'type' => ['type' => 'string', 'enum' => $mode === 'exam' ? ['single', 'multiple', 'open'] : ['single', 'multiple']],
                'points' => ['type' => 'integer'],
                'options' => ['type' => 'array', 'items' => $option],
            ],
            'required' => ['question', 'explanation', 'type', 'points', 'options'],
            'additionalProperties' => false,
        ];

        return match ($mode) {
            'qcm', 'exam' => [
                'type' => 'object',
                'properties' => ['questions' => ['type' => 'array', 'items' => $question]],
                'required' => ['questions'],
                'additionalProperties' => false,
            ],
            'td' => [
                'type' => 'object',
                'properties' => ['title' => ['type' => 'string'], 'content' => ['type' => 'string']],
                'required' => ['title', 'content'],
                'additionalProperties' => false,
            ],
            'resume' => [
                'type' => 'object',
                'properties' => ['summary' => ['type' => 'string']],
                'required' => ['summary'],
                'additionalProperties' => false,
            ],
        };
    }
}
