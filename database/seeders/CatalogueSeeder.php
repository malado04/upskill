<?php

namespace Database\Seeders;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Category;
use App\Models\Course;
use App\Models\CourseInvitation;
use App\Models\Message;
use App\Models\EducationLevel;
use App\Models\Event;
use App\Models\LearningPath;
use App\Models\LessonDocument;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\Lesson;
use App\Models\LessonComment;
use App\Models\User;
use App\Support\CourseProgress;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Données de démonstration : catégories, cours, leçons, comptes de test.
 * Les comptes utilisent le mot de passe « password ».
 */
class CatalogueSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Administrateur Mairie',
            'email' => 'admin@example.com',
        ]);

        $learner = User::factory()->create([
            'name' => 'Awa Diallo',
            'email' => 'apprenant@example.com',
            'goal_type' => 'metier',
            'goal' => 'Devenir entrepreneure dans le commerce',
        ]);

        $categories = collect([
            ['Numérique', '#F2C46D'],
            ['Entrepreneuriat', '#8FC7AE'],
            ['Couture et mode', '#E9A08A'],
            ['Langues', '#9DB8E6'],
            ['Agents municipaux', '#B9A6DB'],
            ['Santé et bien-être', '#A9D27C'],
            ['Éveil', '#F7D488'],
            ['Français', '#9DB8E6'],
            ['Mathématiques', '#8FC7AE'],
            ['Sciences', '#A9D27C'],
            ['Histoire-Géographie', '#E9A08A'],
            ['Anglais', '#B9A6DB'],
            ['Physique-Chimie', '#F2C46D'],
            ['Informatique', '#9DB8E6'],
            ['Programmation', '#7FB7A0'],
            ['Design', '#F0A6B9'],
            ['Marketing', '#F5B971'],
            ['Business', '#A7B7D9'],
        ])->mapWithKeys(fn ($c) => [$c[0] => Category::create(['name' => $c[0], 'slug' => Str::slug($c[0]), 'color' => $c[1]])]);

        $instructors = collect(['Awa Diop', 'Moussa Faye', 'Fatou Sarr', 'Ibrahima Ndiaye', 'Aminata Ba', 'Khady Sow', 'Cheikh Gueye', 'Mariama Diallo', 'Ousmane Kane', 'Ndeye Fall', 'Pape Sy', 'Dr Aissatou Mbaye'])
            ->mapWithKeys(fn ($name) => [$name => User::factory()->create([
                'name' => $name,
                'role' => 'instructor',
                'email' => Str::slug($name, '.').'@example.com',
            ])]);

        $levels = EducationLevel::all()->keyBy('name');
        $pdf = $this->demoPdf();

        $courses = [];
        foreach ([...$this->catalogue(), ...$this->schoolCourses(), ...$this->upskillCourses()] as $data) {
            $course = Course::create([
                'category_id' => $categories[$data['category']]->id,
                'education_level_id' => $levels[$data['stage'] ?? 'Formation professionnelle']->id,
                'instructor_id' => $instructors[$data['instructor']]->id,
                'title' => $data['title'],
                'slug' => Str::slug($data['title']),
                'summary' => $data['summary'],
                'description' => $data['summary'].' Les leçons sont courtes, accessibles sur téléphone, et se terminent par un quiz.',
                'level' => $data['level'],
                'price' => $data['price'] ?? 0,
                'status' => $data['status'] ?? 'published',
                'rating' => $data['rating'],
                'has_live_sessions' => $data['live'] ?? false,
                'published_at' => ($data['status'] ?? 'published') === 'published' ? now()->subDays(rand(5, 90)) : null,
            ]);

            foreach ($data['modules'] as $m => [$moduleTitle, $lessons]) {
                $module = $course->modules()->create(['title' => $moduleTitle, 'position' => $m + 1]);
                foreach ($lessons as $l => [$lessonTitle, $minutes]) {
                    $type = match (true) {
                        str_starts_with($lessonTitle, 'Quiz') => 'quiz',
                        str_starts_with($lessonTitle, 'Examen') => 'exam',
                        str_starts_with($lessonTitle, 'TD') || str_starts_with($lessonTitle, 'TP') => 'text',
                        default => 'video',
                    };
                    $kind = match (true) {
                        str_starts_with($lessonTitle, 'TD') => 'td',
                        str_starts_with($lessonTitle, 'TP') => 'tp',
                        default => 'cours',
                    };
                    $assessment = in_array($type, ['quiz', 'exam'], true);
                    $lesson = $module->lessons()->create([
                        'title' => $lessonTitle,
                        'type' => $type,
                        'kind' => $kind,
                        'duration_minutes' => $minutes,
                        'position' => $l + 1,
                        'content' => match (true) {
                            $type === 'exam' => 'Examen final chronométré : répondez à toutes les questions avant la fin du temps. Les questions ouvertes sont corrigées par le formateur.',
                            $assessment => 'Répondez aux questions pour valider le module.',
                            $kind !== 'cours' => "Exercices pratiques « {$lessonTitle} ». Faites chaque exercice, puis comparez avec le corrigé en PDF.",
                            default => "Dans cette leçon « {$lessonTitle} », vous découvrez les notions essentielles avec des exemples concrets du quotidien.",
                        },
                        'summary' => $assessment ? null : "À retenir : les notions clés de « {$lessonTitle} », en quelques lignes, pour réviser rapidement.",
                        'objectives' => $assessment ? null : ['Comprendre les notions clés', 'S’exercer sur un cas pratique', 'Vérifier ses acquis'],
                    ]);

                    if (! $assessment && $l === 0) {
                        $lesson->documents()->create(['title' => 'Fiche récapitulative', 'type' => 'pdf', 'path' => $pdf, 'size' => 1200, 'position' => 1]);
                    }
                    if ($kind !== 'cours') {
                        $lesson->documents()->create(['title' => 'Énoncé et corrigé', 'type' => 'pdf', 'path' => $pdf, 'size' => 1200, 'position' => 1]);
                    }

                    if ($type === 'quiz') {
                        $this->seedQuestions($lesson, $data['quiz'] ?? null);
                    }
                    if ($type === 'exam') {
                        $this->seedQuestions($lesson, $data['exam'] ?? null);
                        $lesson->questions()->create([
                            'question' => 'Expliquez en quelques lignes ce que vous avez retenu de ce cours et comment vous allez l’utiliser.',
                            'type' => 'open',
                            'points' => 4,
                            'position' => 10,
                        ]);
                    }
                }
            }

            $courses[$data['title']] = $course;
        }

        $learner->update([
            'education_level_id' => $levels['Formation professionnelle']->id,
            'interests' => $categories->only(['Entrepreneuriat', 'Numérique', 'Marketing'])->pluck('id')->values()->all(),
        ]);
        $paths = $this->seedPaths($courses, $levels);
        $learner->learningPaths()->attach($paths['Devenir entrepreneur']->id);

        // Parcours de l'apprenante de démonstration.
        $progress = [
            'Initiation à l’informatique' => 6,
            'Gérer une petite entreprise' => 3,
            'Français écrit au travail' => 1,
            'Bien utiliser son smartphone' => 'all',
        ];

        foreach ($progress as $title => $count) {
            $course = $courses[$title];
            $learner->courses()->attach($course->id);
            $lessons = $course->lessons()->get();
            $lessons = $count === 'all' ? $lessons : $lessons->take($count);
            foreach ($lessons as $lesson) {
                CourseProgress::completeLesson($learner, $lesson);
            }
        }

        // Un parent qui suit son enfant (élève de CM1).
        $child = User::factory()->create([
            'name' => 'Moussa Diallo',
            'email' => 'eleve@example.com',
            'education_level_id' => $levels['Primaire']->id,
            'goal_type' => 'metier',
            'goal' => 'Devenir médecin',
            'birth_date' => now()->subYears(10)->startOfYear(),
        ]);
        $parent = User::factory()->create(['name' => 'Fatou Diallo', 'email' => 'parent@example.com', 'role' => User::ROLE_PARENT]);
        $parent->children()->attach($child->id, ['relationship' => 'mere']);
        foreach (['Lecture et compréhension CM1' => 4, 'Mathématiques CM1 : les fractions' => 2] as $title => $count) {
            $child->courses()->attach($courses[$title]->id);
            $courses[$title]->lessons()->take($count)->get()->each(fn (Lesson $lesson) => CourseProgress::completeLesson($child, $lesson));
        }
        $fractionsQuiz = $courses['Mathématiques CM1 : les fractions']->lessons()->where('type', 'quiz')->first();
        // Premier essai raté (une question sur deux), que le parent voit dans son espace.
        QuizAttempt::create(['user_id' => $child->id, 'lesson_id' => $fractionsQuiz->id, 'score' => 50, 'passed' => false]);
        $learnerQuiz = $courses['Initiation à l’informatique']->lessons()->where('type', 'quiz')->first();
        QuizAttempt::create(['user_id' => $learner->id, 'lesson_id' => $learnerQuiz->id, 'score' => 100, 'passed' => true]);
        CourseProgress::completeLesson($learner, $learnerQuiz);
        $child->learningPaths()->attach($paths['Bien réussir au primaire']->id);

        // Un examen avec une question ouverte, en attente de correction par le formateur.
        $python = $courses['Programmer en Python pas à pas'];
        $exam = $python->lessons()->where('type', 'exam')->first();
        $student = User::factory()->create(['name' => 'Ibou Seck', 'email' => 'ibou.seck@example.com', 'education_level_id' => $levels['Lycée']->id, 'goal_type' => 'formation', 'goal' => 'Préparer une licence d’informatique']);
        $student->courses()->attach($python->id);
        $python->lessons()->where('type', '!=', 'exam')->get()->each(fn (Lesson $lesson) => CourseProgress::completeLesson($student, $lesson));
        $answers = [];
        foreach ($exam->questions()->with('options')->get() as $question) {
            $answers[$question->id] = $question->type === 'open'
                ? ['text' => 'J’ai appris les variables, les conditions et les boucles. Je vais écrire un petit programme pour gérer les notes de ma classe.', 'correct' => null]
                : ['chosen' => $question->options->where('is_correct', true)->pluck('id')->values()->all(), 'correct' => true];
        }
        QuizAttempt::create(['user_id' => $student->id, 'lesson_id' => $exam->id, 'score' => null, 'passed' => false, 'status' => 'pending', 'answers' => $answers]);

        // Autres apprenants pour remplir le tableau de bord admin.
        User::factory(40)->create()->each(function (User $user) use ($courses) {
            foreach (collect($courses)->where('status', 'published')->random(rand(1, 3)) as $course) {
                $user->courses()->attach($course->id, ['created_at' => now()->subDays(rand(0, 55))]);
                if ($course->price > 0) {
                    $when = now()->subDays(rand(0, 55));
                    \App\Models\Payment::create(['user_id' => $user->id, 'course_id' => $course->id, 'amount' => $course->price, 'status' => 'paid',
                        'method' => collect(['especes', 'wave', 'orange_money'])->random(), 'paid_at' => $when, 'created_at' => $when]);
                }
                $course->lessons()->take(rand(0, 6))->get()
                    ->each(fn (Lesson $lesson) => $user->completedLessons()->syncWithoutDetaching([$lesson->id]));
            }
        });

        $letter = Assignment::create([
            'course_id' => $courses['Initiation à l’informatique']->id,
            'title' => 'Lettre de motivation',
            'instructions' => 'Rédigez une lettre de motivation d’une page dans Word, puis exportez-la en PDF.',
            'due_at' => now()->addDays(2)->setTime(23, 59),
        ]);
        Assignment::create([
            'course_id' => $courses['Gérer une petite entreprise']->id,
            'title' => 'Plan de trésorerie',
            'instructions' => 'Complétez le tableau de trésorerie sur trois mois pour votre activité.',
            'due_at' => now()->addDays(4)->setTime(23, 59),
        ]);
        User::where('role', 'student')->where('id', '!=', $learner->id)->take(6)->get()
            ->each(fn (User $u) => AssignmentSubmission::create(['assignment_id' => $letter->id, 'user_id' => $u->id, 'answer' => 'Voir pièce jointe.']));

        // Devoir déjà corrigé, pour la moyenne du tableau de bord.
        $reading = Assignment::create([
            'course_id' => $courses['Initiation à l’informatique']->id,
            'title' => 'Organiser ses dossiers',
            'instructions' => 'Créez une arborescence de dossiers pour vos documents administratifs.',
            'due_at' => now()->subDays(6)->setTime(23, 59),
        ]);
        AssignmentSubmission::create(['assignment_id' => $reading->id, 'user_id' => $learner->id, 'answer' => 'Capture jointe.', 'grade' => 82, 'graded_at' => now()->subDays(3)]);

        // Fil de discussion sur la leçon en cours.
        $wordLesson = Lesson::where('title', 'Word et mise en page')->first();
        $others = User::where('role', 'student')->where('id', '!=', $learner->id)->take(2)->get();
        LessonComment::create(['lesson_id' => $wordLesson->id, 'user_id' => $others[0]->id, 'body' => 'Comment changer l’interligne de tout le document d’un coup ?', 'created_at' => now()->subDays(2)]);
        LessonComment::create(['lesson_id' => $wordLesson->id, 'user_id' => $instructors['Awa Diop']->id, 'body' => 'Sélectionnez tout avec Ctrl + A, puis Accueil › Paragraphe › Interligne.', 'created_at' => now()->subDay()]);

        $this->seedClassrooms($instructors, $categories, $levels, $child, $parent, $learner);
        // Soutien scolaire : une demande du parent de démonstration, attribuée au maître, et une nouvelle demande à traiter.
        \App\Models\TutoringRequest::create(['user_id' => $parent->id, 'tutor_id' => User::where('email', 'pape.sy@example.com')->value('id'), 'contact_name' => $parent->name, 'phone' => '+221 77 000 00 02',
            'email' => $parent->email, 'child_name' => 'Awa Diallo', 'school_class' => '5e', 'school' => 'CEM de Pikine Nord', 'subjects' => ['Mathématiques', 'Anglais'],
            'offer' => 'repetition', 'format' => 'en_ligne', 'availability' => 'Mercredi 16 h et samedi 10 h', 'status' => 'evaluation', 'notes' => 'Évaluation prévue mercredi.']);
        \App\Models\TutoringRequest::create(['contact_name' => 'Mamadou Sarr', 'phone' => '77 123 45 67', 'child_name' => 'Binta Sarr', 'school_class' => '3e',
            'subjects' => ['Français', 'Sciences physiques'], 'offer' => 'remise', 'format' => 'centre', 'availability' => 'Après 17 h',
            'message' => 'Binta prépare le BFEM et a des difficultés en physique.']);
        $this->seedReviews();
        // Code fixe pour essayer la vérification publique : /verifier-certificat/PN-DEMO2026
        \App\Models\Certificate::whereHas('user', fn ($q) => $q->where('email', 'apprenant@example.com'))->oldest('id')->first()?->update(['code' => 'PN-DEMO2026']);

        $this->seedBooks($categories, $levels);
        if ($noel = Course::where('join_code', 'NOEL25')->first()) {
            $noel->liveSessions()->create(['user_id' => $noel->instructor_id, 'title' => 'Correction du TD de partage', 'notes' => 'Ayez votre cahier et le TD sous les yeux.', 'starts_at' => now()->addMinutes(5)->startOfMinute(), 'duration_minutes' => 60]);
            $noel->liveSessions()->create(['user_id' => $noel->instructor_id, 'title' => 'Révision des fractions', 'starts_at' => now()->addDays(2)->setTime(10, 0), 'duration_minutes' => 45]);
        }
        foreach ([
            ['Les révisions de Noël sont ouvertes', 'Les maîtres peuvent créer leur classe en ligne et inviter leurs élèves par e-mail, par code ou sur WhatsApp.', "Pendant les vacances, les maîtres de Pikine Nord proposent des révisions en ligne.\n\nChaque classe a son groupe de discussion, ses QCM corrigés et ses devoirs à rendre, même en photo.", 1],
            ['Nouveaux livres dans la bibliothèque', 'Fables, cahier de calcul mental et guide de création d’entreprise à lire en ligne.', "Trois nouveaux livres sont disponibles dans la bibliothèque numérique. Ils se lisent gratuitement avec votre compte.", 4],
        ] as [$title, $summary, $body, $days]) {
            \App\Models\News::create(['title' => $title, 'slug' => \Illuminate\Support\Str::slug($title), 'summary' => $summary, 'body' => $body, 'is_published' => true, 'published_at' => now()->subDays($days)]);
        }

        // Une demande de paiement en attente, à confirmer dans « Revenus et paiements ».
        \App\Models\Payment::create(['user_id' => $learner->id, 'course_id' => $courses['Couture : patrons et finitions']->id, 'amount' => 5000, 'reference' => 'PN-DEMO25']);

        Event::create(['title' => 'Classe en direct : Excel', 'kind' => 'live', 'location' => 'En ligne', 'starts_at' => now()->next('Thursday')->setTime(15, 0)]);
        Event::create(['title' => 'Atelier au centre multimédia', 'kind' => 'workshop', 'location' => 'Centre multimédia', 'starts_at' => now()->next('Saturday')->setTime(10, 0)]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function catalogue(): array
    {
        return [
            [
                'title' => 'Initiation à l’informatique', 'category' => 'Numérique', 'instructor' => 'Awa Diop', 'level' => 'debutant', 'rating' => 4.8,
                'summary' => 'Prenez en main un ordinateur, rédigez vos documents et communiquez par e-mail en toute confiance.',
                'modules' => [
                    ['Prise en main', [['Allumer et découvrir l’ordinateur', 8], ['Clavier et souris', 10], ['Fichiers et dossiers', 12], ['Quiz du module 1', 5]]],
                    ['Traitement de texte', [['Écrire un premier document', 9], ['Enregistrer et imprimer', 7], ['Word et mise en page', 12], ['Quiz du module 2', 5]]],
                    ['Internet et e-mail', [['Naviguer en sécurité', 10], ['Créer une adresse e-mail', 8], ['Envoyer une pièce jointe', 9], ['Quiz final', 15]]],
                ],
            ],
            [
                'title' => 'Bien utiliser son smartphone', 'category' => 'Numérique', 'instructor' => 'Moussa Faye', 'level' => 'debutant', 'rating' => 4.9,
                'summary' => 'Réglages, applications utiles, sécurité et démarches en ligne depuis votre téléphone.',
                'modules' => [
                    ['Les bases', [['Réglages essentiels', 15], ['Installer une application', 12], ['Quiz du module 1', 5]]],
                    ['Au quotidien', [['Démarches en ligne', 20], ['Se protéger des arnaques', 18], ['Quiz final', 10]]],
                ],
            ],
            [
                'title' => 'Créer sa page Facebook pro', 'category' => 'Numérique', 'instructor' => 'Fatou Sarr', 'level' => 'debutant', 'rating' => 4.7,
                'summary' => 'Faites connaître votre activité : page professionnelle, photos de produits et messages clients.',
                'modules' => [
                    ['Créer la page', [['Pourquoi une page pro', 10], ['Paramétrer la page', 18], ['Quiz du module 1', 5]]],
                    ['Animer la page', [['Photographier ses produits', 22], ['Publier régulièrement', 15], ['Répondre aux clients', 14], ['Quiz final', 10]]],
                ],
            ],
            [
                'title' => 'Gérer une petite entreprise', 'category' => 'Entrepreneuriat', 'instructor' => 'Ibrahima Ndiaye', 'level' => 'debutant', 'rating' => 4.7,
                'summary' => 'Les bases pour lancer et tenir une activité : clients, prix, trésorerie et formalisation.',
                'modules' => [
                    ['Lancer son activité', [['Trouver son idée', 25], ['Connaître ses clients', 30], ['Fixer ses prix', 30], ['Quiz du module 1', 10]]],
                    ['Gérer au quotidien', [['Tenir un cahier de caisse', 35], ['Suivre sa trésorerie', 35], ['Formaliser son entreprise', 30], ['Quiz du module 2', 10]]],
                    ['Se développer', [['Trouver un financement', 35], ['Quiz final', 15]]],
                ],
            ],
            [
                'title' => 'Mobile money et comptabilité', 'category' => 'Entrepreneuriat', 'instructor' => 'Aminata Ba', 'level' => 'intermediaire', 'rating' => 4.6,
                'summary' => 'Encaissez par mobile money et gardez une comptabilité simple et fiable.',
                'modules' => [
                    ['Encaisser', [['Ouvrir un compte marchand', 20], ['Suivre ses encaissements', 25], ['Quiz du module 1', 10]]],
                    ['Compter', [['Recettes et dépenses', 30], ['Bilan du mois', 30], ['Quiz final', 15]]],
                ],
            ],
            [
                'title' => 'Couture : patrons et finitions', 'category' => 'Couture et mode', 'instructor' => 'Khady Sow', 'level' => 'intermediaire', 'rating' => 4.9, 'price' => 5000,
                'summary' => 'Tracez vos patrons, ajustez les tailles et soignez les finitions de vos modèles.',
                'modules' => [
                    ['Patrons', [['Prendre les mesures', 30], ['Tracer un patron de base', 45], ['Adapter les tailles', 40], ['Quiz du module 1', 10]]],
                    ['Finitions', [['Coutures et ourlets', 45], ['Boutonnières', 40], ['Repassage et présentation', 30], ['Quiz final', 15]]],
                ],
            ],
            [
                'title' => 'Excel pour l’administration', 'category' => 'Agents municipaux', 'instructor' => 'Cheikh Gueye', 'level' => 'intermediaire', 'rating' => 4.6, 'live' => true,
                'summary' => 'Tableaux, formules et suivis pour les services de la commune.',
                'modules' => [
                    ['Tableaux', [['Saisir et mettre en forme', 25], ['Trier et filtrer', 25], ['Quiz du module 1', 10]]],
                    ['Formules', [['Sommes et moyennes', 30], ['RECHERCHEV et SI', 35], ['Graphiques de suivi', 30], ['Quiz final', 15]]],
                ],
            ],
            [
                'title' => 'Français écrit au travail', 'category' => 'Langues', 'instructor' => 'Mariama Diallo', 'level' => 'debutant', 'rating' => 4.8,
                'summary' => 'Courriers, comptes rendus et messages professionnels clairs et sans fautes.',
                'modules' => [
                    ['Écrire clairement', [['Construire une phrase simple', 25], ['Les accords essentiels', 30], ['Quiz du module 1', 10]]],
                    ['Documents pro', [['Le courrier administratif', 30], ['Le compte rendu', 30], ['L’e-mail professionnel', 25], ['Quiz final', 15]]],
                ],
            ],
            [
                'title' => 'Premiers secours', 'category' => 'Santé et bien-être', 'instructor' => 'Ousmane Kane', 'level' => 'tous', 'rating' => 4.9, 'status' => 'draft',
                'summary' => 'Les bons gestes face à un malaise, une brûlure ou une blessure.',
                'modules' => [
                    ['Réagir', [['Protéger, alerter, secourir', 20], ['Malaise et perte de connaissance', 25], ['Brûlures et plaies', 25], ['Quiz final', 15]]],
                ],
            ],
        ];
    }

    /**
     * QCM de démonstration : questions propres au cours si fournies, sinon génériques.
     */
    /**
     * Parcours de démonstration, du primaire à la préparation d'une formation.
     *
     * @return array<string, LearningPath>
     */
    private function seedPaths(array $courses, $levels): array
    {
        $paths = [
            ['Préparer une licence d’informatique', 'formation', 'Lycée', '#9DB8E6', 'informatique programmation licence développeur développeuse algorithmique',
                'Les bases de l’informatique et de la programmation pour entrer en licence avec de l’avance.',
                ['Initiation à l’informatique', 'Programmer en Python pas à pas', 'Algorithmique et programmation', 'Créer un site web avec HTML et CSS']],
            ['Devenir entrepreneur', 'metier', 'Formation professionnelle', '#8FC7AE', 'entrepreneur entrepreneure entreprise commerce commerçant business vendre',
                'Lancer et faire grandir son activité : gestion, comptabilité, marketing et business plan.',
                ['Gérer une petite entreprise', 'Mobile money et comptabilité', 'Marketing digital pour petits commerces', 'Business plan : de l’idée au projet']],
            ['Réussir le BFEM', 'formation', 'Collège', '#B9A6DB', 'bfem brevet collège examen troisième',
                'Réviser les matières clés du BFEM avec des cours, des TD et des QCM d’entraînement.',
                ['Sciences de la vie : le corps humain', 'Préparer le BFEM : histoire-géographie']],
            ['Bien réussir au primaire', 'formation', 'Primaire', '#A9D27C', 'primaire lecture calcul médecin médecine sciences',
                'Lire, compter et comprendre : les bases solides pour toute la suite de la scolarité.',
                ['Les couleurs et les formes', 'Lecture et compréhension CM1', 'Mathématiques CM1 : les fractions']],
        ];

        $created = [];
        foreach ($paths as [$title, $goalType, $level, $color, $keywords, $summary, $steps]) {
            $path = LearningPath::create([
                'title' => $title,
                'slug' => Str::slug($title),
                'summary' => $summary,
                'description' => $summary.' Suivez les étapes dans l’ordre : chaque cours se termine par un QCM ou un examen.',
                'goal_type' => $goalType,
                'keywords' => $keywords,
                'education_level_id' => $levels[$level]->id,
                'color' => $color,
                'status' => 'published',
            ]);
            foreach ($steps as $i => $courseTitle) {
                $path->steps()->create(['course_id' => $courses[$courseTitle]->id, 'position' => $i + 1]);
            }
            $created[$title] = $path;
        }

        return $created;
    }

    /**
     * Petit PDF de démonstration, enregistré une fois sur le disque public.
     */
    /**
     * Deux classes privées de démonstration : des révisions de Noël où l'élève est inscrit,
     * et une préparation de concours où l'apprenante a une invitation en attente.
     */
    private function seedClassrooms($instructors, $categories, $levels, User $child, User $parent, User $learner): void
    {
        $teacher = $instructors['Pape Sy'];
        $noel = Course::create([
            'category_id' => $categories['Mathématiques']->id,
            'education_level_id' => $levels['Primaire']->id,
            'instructor_id' => $teacher->id,
            'title' => 'Révisions de Noël : maths CM1',
            'slug' => 'revisions-de-noel-maths-cm1',
            'summary' => 'Deux semaines de révisions en ligne pendant les vacances : fractions, problèmes et calcul mental.',
            'level' => 'debutant',
            'status' => 'published',
            'published_at' => now()->subDays(3),
            'visibility' => 'classe',
            'program' => 'fetes',
            'join_code' => 'NOEL25',
            'starts_on' => now()->subDays(2),
            'ends_on' => now()->addDays(12),
        ]);
        $module = $noel->modules()->create(['title' => 'Semaine 1', 'position' => 1]);
        $module->lessons()->create(['title' => 'Rappel : les fractions', 'type' => 'text', 'kind' => 'cours', 'duration_minutes' => 15, 'position' => 1,
            'content' => 'Une fraction partage une unité en parts égales. Le dénominateur dit en combien de parts, le numérateur combien on en prend.',
            'summary' => 'Numérateur en haut, dénominateur en bas.']);
        $module->lessons()->create(['title' => 'TD : problèmes de partage', 'type' => 'text', 'kind' => 'td', 'duration_minutes' => 25, 'position' => 2,
            'content' => 'Résolvez les cinq problèmes de partage, puis vérifiez avec le corrigé.', 'due_at' => now()->addDays(4)->setTime(18, 0)]);
        $quiz = $module->lessons()->create(['title' => 'QCM de la semaine', 'type' => 'quiz', 'kind' => 'cours', 'duration_minutes' => 10, 'position' => 3, 'due_at' => now()->addDays(6)->setTime(18, 0)]);
        $this->seedQuestions($quiz, [
            ['Quelle fraction représente la moitié ?', ['1/2', '1/3', '2/3'], [0], 'La moitié, c’est une part sur deux parts égales : 1/2.'],
            ['Combien vaut 3/4 de 8 ?', ['4', '6', '2'], [1], 'On partage 8 en 4 parts (8 ÷ 4 = 2), puis on prend 3 parts : 3 × 2 = 6.'],
        ]);
        $mental = Assignment::create(['course_id' => $noel->id, 'user_id' => $teacher->id, 'kind' => 'exercice', 'title' => 'Calcul mental : 20 opérations',
            'instructions' => 'Faites les 20 opérations sans calculatrice et notez votre temps.', 'due_at' => now()->addDays(3)->setTime(20, 0)]);
        $noel->announcements()->create(['user_id' => $teacher->id, 'body' => "Bienvenue dans les révisions de Noël ! Chaque jour, 20 minutes suffisent. Le TD est à rendre avant samedi.", 'created_at' => now()->subDay()]);
        $child->courses()->attach($noel->id);
        CourseInvitation::create(['course_id' => $noel->id, 'email' => $child->email, 'user_id' => $child->id, 'invited_by' => $teacher->id, 'status' => 'accepted', 'responded_at' => now()->subDays(2)]);
        // Un essai de QCM, un devoir rendu et corrigé avec un échange, pour les statistiques de la classe.
        $q = $quiz->questions()->with('options')->get();
        \App\Models\QuizAttempt::create(['user_id' => $child->id, 'lesson_id' => $quiz->id, 'score' => 50, 'passed' => false, 'status' => 'graded', 'answers' => [
            $q[0]->id => ['chosen' => [$q[0]->options[0]->id], 'correct' => true, 'points' => 1],
            $q[1]->id => ['chosen' => [$q[1]->options[0]->id], 'correct' => false, 'points' => 0],
        ], 'created_at' => now()->subHours(20)]);
        $sub = \App\Models\AssignmentSubmission::create(['assignment_id' => $mental->id, 'user_id' => $child->id, 'answer' => '20 opérations faites en 6 minutes. J’ai hésité sur 7 × 8.', 'grade' => 80, 'graded_at' => now()->subHours(5)]);
        $sub->comments()->create(['user_id' => $teacher->id, 'body' => 'Très bien Moussa ! Révise la table de 7 et de 8, puis refais les opérations 12 à 15.', 'created_at' => now()->subHours(5)]);
        $sub->comments()->create(['user_id' => $child->id, 'body' => 'D’accord Monsieur, je refais ce soir.', 'created_at' => now()->subHours(4)]);
        // Un TD rendu en photos du cahier, à corriger par le maître.
        $td = Assignment::create(['course_id' => $noel->id, 'user_id' => $teacher->id, 'kind' => 'td', 'title' => 'Problèmes de partage',
            'instructions' => 'Résolvez les 3 problèmes dans votre cahier, puis envoyez une photo de chaque page.', 'due_at' => now()->addDays(4)->setTime(18, 0)]);
        $tdSub = \App\Models\AssignmentSubmission::create(['assignment_id' => $td->id, 'user_id' => $child->id, 'answer' => 'Voici mes deux pages. Je ne suis pas sûr du problème 3.']);
        foreach (['Page 1 : problèmes 1 et 2', 'Page 2 : problème 3'] as $i => $label) {
            $path = "devoirs/{$td->id}/cahier-page-".($i + 1).'.png';
            \Illuminate\Support\Facades\Storage::disk('local')->put($path, $this->notebookPhoto($label));
            $tdSub->files()->create(['path' => $path, 'name' => 'cahier-page-'.($i + 1).'.png', 'mime' => 'image/png', 'size' => \Illuminate\Support\Facades\Storage::disk('local')->size($path), 'position' => $i]);
        }
        // Groupe de la classe
        foreach ([[$teacher, 'Bonjour à tous ! Le QCM de la semaine est en ligne. Bon courage.', 26], [$child, 'Merci Monsieur, je l’ai fait ce matin.', 22], [$teacher, 'Bravo Moussa. Regarde bien la correction de la question 2.', 21]] as [$who, $body, $h]) {
            Message::create(['sender_id' => $who->id, 'course_id' => $noel->id, 'is_group' => true, 'body' => $body, 'created_at' => now()->subHours($h)]);
        }
        // Numéros fictifs pour la démonstration de WhatsApp
        $child->update(['phone' => '+221 77 000 00 01']);
        $parent->update(['phone' => '+221 77 000 00 02', 'whatsapp_opt_in' => true, 'whatsapp_opt_in_at' => now()->subDays(3)]);
        foreach ([
            ['travail', 'Exercice à faire : fractions de Noël', "Nouveau travail dans « {$noel->title} » : Exercice « fractions de Noël ».", route('learner.assignments')],
            ['cours', 'Nouveau cours en Mathématiques : Calcul mental au quotidien', 'Un nouveau cours vient d’être publié dans le domaine « Mathématiques ».', route('courses.index')],
        ] as $i => [$type, $title, $body, $url]) {
            $child->notifications()->create([
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'type' => \App\Notifications\LmsAlert::class,
                'data' => compact('type', 'title', 'body', 'url'),
                'created_at' => now()->subHours(2 + $i * 20),
            ]);
        }
        CourseInvitation::create(['course_id' => $noel->id, 'phone' => '221770000003', 'invited_by' => $teacher->id]);

        Message::create(['sender_id' => $parent->id, 'recipient_id' => $teacher->id, 'course_id' => $noel->id, 'body' => 'Bonjour Monsieur Sy, Moussa a du mal avec les fractions. Que me conseillez-vous ?', 'created_at' => now()->subDays(1)->setTime(19, 5)]);
        Message::create(['sender_id' => $teacher->id, 'recipient_id' => $parent->id, 'course_id' => $noel->id, 'body' => 'Bonjour Madame, faites-lui refaire le TD de partage avec des objets de la maison. Je reprendrai avec lui en classe.', 'read_at' => null, 'created_at' => now()->subHours(3)]);
        Message::create(['sender_id' => $child->id, 'recipient_id' => $teacher->id, 'course_id' => $noel->id, 'body' => 'Monsieur, est-ce que le QCM compte pour la note ?', 'created_at' => now()->subHours(2)]);

        $concours = Course::create([
            'category_id' => $categories['Français']->id,
            'education_level_id' => $levels['Formation professionnelle']->id,
            'instructor_id' => $instructors['Mariama Diallo']->id,
            'title' => 'Préparation de concours : culture générale et pédagogie',
            'slug' => 'preparation-de-concours-culture-generale-et-pedagogie',
            'summary' => 'Fiches de révision, QCM chronométrés et sujets corrigés pour préparer un concours administratif ou de l’enseignement.',
            'level' => 'intermediaire',
            'status' => 'published',
            'published_at' => now()->subDays(5),
            'visibility' => 'classe',
            'program' => 'concours',
            'join_code' => 'CONC26',
        ]);
        $concours->modules()->create(['title' => 'Méthode', 'position' => 1])->lessons()->create(['title' => 'Réussir la dissertation', 'type' => 'text', 'kind' => 'cours', 'duration_minutes' => 20, 'position' => 1,
            'content' => 'Introduction, deux ou trois parties, conclusion : la méthode pas à pas.']);
        CourseInvitation::create(['course_id' => $concours->id, 'email' => $learner->email, 'user_id' => $learner->id, 'invited_by' => $instructors['Mariama Diallo']->id]);
    }

    private function demoPdf(): string
    {
        $path = 'documents/fiche-demo.pdf';
        $text = 'Fiche de revision - LMS Pikine Nord';
        $stream = "BT /F1 18 Tf 72 720 Td ({$text}) Tj ET";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$object}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= 'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";

        \Illuminate\Support\Facades\Storage::disk('public')->put($path, $pdf);

        return $path;
    }

    /** Quelques livres de démonstration (PDF générés d'une page, à remplacer par les vrais livres). */
    private function seedBooks($categories, $levels): void
    {
        $cat = fn (string $name) => collect($categories)->first(fn ($c) => $c->name === $name)?->id;
        $level = fn (string $slug) => \App\Models\EducationLevel::where('slug', $slug)->value('id');
        foreach ([
            ['Fables choisies de La Fontaine', 'Jean de La Fontaine', 'Douze fables à lire et à apprendre : Le Corbeau et le Renard, La Cigale et la Fourmi, Le Lièvre et la Tortue…', 'Domaine public', 'primaire', 24, 'Français'],
            ['Cahier de calcul mental CM1', 'Équipe pédagogique de Pikine Nord', 'Trente fiches d’entraînement au calcul mental, avec les corrigés.', 'Document de la mairie', 'primaire', 32, 'Mathématiques'],
            ['Créer sa petite entreprise : le guide pratique', 'Centre multimédia de Pikine Nord', 'Les étapes pour lancer une activité : idée, budget, NINEA, premiers clients.', 'Document de la mairie', null, 48, 'Entrepreneuriat'],
        ] as [$title, $author, $summary, $license, $lvl, $pages, $domain]) {
            $slug = \Illuminate\Support\Str::slug($title);
            $path = "livres/{$slug}.pdf";
            \Illuminate\Support\Facades\Storage::disk('local')->put($path, self::bookPdf($title, $author));
            \App\Models\Book::create([
                'title' => $title, 'slug' => $slug, 'author' => $author, 'summary' => $summary, 'license' => $license,
                'education_level_id' => $lvl ? $level($lvl) : null, 'pages' => $pages, 'is_published' => true,
                'file_path' => $path, 'file_size' => \Illuminate\Support\Facades\Storage::disk('local')->size($path),
                'category_id' => $cat($domain),
            ]);
        }
    }

    /** PDF minimal d'une page avec le titre : juste pour la démonstration. */
    private static function bookPdf(string $title, string $author): string
    {
        $esc = fn ($t) => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], iconv('UTF-8', 'Windows-1252//TRANSLIT', $t));
        $stream = "BT /F1 22 Tf 60 760 Td ({$esc($title)}) Tj ET\nBT /F1 14 Tf 60 730 Td ({$esc($author)}) Tj ET\nBT /F1 12 Tf 60 690 Td ({$esc('Livre de démonstration : remplacez ce fichier par le vrai PDF.')}) Tj ET";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            "<< /Length ".strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$obj}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $o) {
            $pdf .= sprintf("%010d 00000 n \n", $o);
        }

        return $pdf."trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }

    private function seedQuestions(Lesson $lesson, ?array $questions): void
    {
        $questions ??= [
            ['As-tu bien suivi les leçons de ce module ?', ['Oui, toutes', 'Non, pas encore'], [0], 'Le quiz vérifie ce que vous avez vu : si vous avez sauté une leçon, revenez-y avant de continuer.'],
            ['Que faire si une notion n’est pas claire ?', ['Revoir la leçon', 'Poser une question dans la discussion', 'Abandonner le cours'], [0, 1], 'Revoir la leçon et poser une question sont les deux bons réflexes. Abandonner n’est pas la solution : le formateur et les autres apprenants sont là pour aider.'],
        ];

        foreach ($questions as $q => $row) {
            [$text, $options, $correct] = $row;
            $question = QuizQuestion::create([
                'lesson_id' => $lesson->id,
                'question' => $text,
                'explanation' => $row[3] ?? null,
                'type' => count($correct) > 1 ? 'multiple' : 'single',
                'points' => 1,
                'position' => $q + 1,
            ]);
            foreach ($options as $o => $label) {
                $question->options()->create(['label' => $label, 'is_correct' => in_array($o, $correct, true), 'position' => $o + 1]);
            }
        }
    }

    /**
     * Cours scolaires, du préscolaire à l'université.
     *
     * @return array<int, array<string, mixed>>
     */
    /**
     * Les catégories du projet upskill d'origine : programmation, design, marketing, business.
     */
    private function upskillCourses(): array
    {
        return [
            [
                'title' => 'Programmer en Python pas à pas', 'stage' => 'Université', 'category' => 'Programmation', 'instructor' => 'Cheikh Gueye', 'level' => 'debutant', 'rating' => 4.8,
                'summary' => 'Variables, conditions, boucles et fonctions : écrivez vos premiers programmes utiles.',
                'modules' => [
                    ['Les bases', [['Installer Python', 8], ['Variables et types', 14], ['Quiz : les bases', 8]]],
                    ['Logique', [['Conditions', 14], ['Boucles', 16], ['TD : conditions et boucles', 25], ['TP : un jeu de devinettes', 40], ['Quiz final', 10]]],
                    ['Évaluation', [['Examen final', 30]]],
                ],
                'exam' => [
                    ['Que renvoie len("Pikine") ?', ['5', '6', '7'], [1]],
                    ['Quelles boucles existent en Python ?', ['for', 'while', 'repeat'], [0, 1]],
                ],
                'quiz' => [
                    ['Quelle instruction affiche un texte en Python ?', ['print()', 'echo', 'console.log()'], [0]],
                    ['Lesquels sont des types de Python ?', ['int', 'str', 'varchar'], [0, 1]],
                ],
            ],
            [
                'title' => 'Créer un site web avec HTML et CSS', 'category' => 'Programmation', 'instructor' => 'Cheikh Gueye', 'level' => 'debutant', 'rating' => 4.7,
                'summary' => 'Construisez une page web propre et adaptée au téléphone, de la structure à la mise en forme.',
                'modules' => [['Votre première page', [['Les balises HTML', 12], ['Mettre en forme avec CSS', 14], ['Quiz du module 1', 8]]]],
            ],
            [
                'title' => 'Design graphique avec Canva', 'category' => 'Design', 'instructor' => 'Khady Sow', 'level' => 'debutant', 'rating' => 4.8,
                'summary' => 'Affiches, logos et visuels pour les réseaux sociaux : les règles de base du design.',
                'modules' => [['Les bases du design', [['Couleurs et contrastes', 10], ['Choisir ses polices', 10], ['Quiz du design', 6]]]],
            ],
            [
                'title' => 'Marketing digital pour petits commerces', 'category' => 'Marketing', 'instructor' => 'Aminata Ba', 'level' => 'intermediaire', 'rating' => 4.6, 'price' => 5000,
                'summary' => 'Faites connaître votre activité sur WhatsApp, Facebook et Google Maps.',
                'modules' => [['Être visible', [['Sa fiche Google Maps', 10], ['Le statut WhatsApp Business', 10], ['Quiz du marketing', 6]]]],
            ],
            [
                'title' => 'Business plan : de l’idée au projet', 'stage' => 'Université', 'category' => 'Business', 'instructor' => 'Ibrahima Ndiaye', 'level' => 'intermediaire', 'rating' => 4.7,
                'summary' => 'Étude de marché, prévisions et présentation : rédigez un business plan convaincant.',
                'modules' => [['Construire son plan', [['L’étude de marché', 14], ['Le prévisionnel', 16], ['Quiz du business plan', 8]]]],
            ],
        ];
    }

    private function schoolCourses(): array
    {
        return [
            [
                'title' => 'Les couleurs et les formes', 'stage' => 'Préscolaire', 'category' => 'Éveil', 'instructor' => 'Ndeye Fall', 'level' => 'debutant', 'rating' => 4.9,
                'summary' => 'Chansons, images et petits jeux pour reconnaître les couleurs et les formes, à faire avec un parent.',
                'modules' => [['Découvrir', [['Le rond, le carré, le triangle', 6], ['Les couleurs autour de moi', 6], ['Quiz : je reconnais', 5]]]],
                'quiz' => [
                    ['Combien de côtés a un triangle ?', ['2', '3', '4'], [1]],
                    ['De quelle couleur est le ciel quand il fait beau ?', ['Bleu', 'Rouge', 'Vert'], [0]],
                ],
            ],
            [
                'title' => 'Lecture et compréhension CM1', 'stage' => 'Primaire', 'category' => 'Français', 'instructor' => 'Mariama Diallo', 'level' => 'debutant', 'rating' => 4.8,
                'summary' => 'Lire un texte, repérer les personnages et répondre aux questions de compréhension.',
                'modules' => [
                    ['Lire un récit', [['Le titre et les personnages', 12], ['Les étapes du récit', 12], ['Quiz du module 1', 8]]],
                    ['Comprendre', [['Trouver une information', 12], ['Les mots difficiles', 10], ['Quiz final', 10]]],
                ],
            ],
            [
                'title' => 'Mathématiques CM1 : les fractions', 'stage' => 'Primaire', 'category' => 'Mathématiques', 'instructor' => 'Pape Sy', 'level' => 'debutant', 'rating' => 4.7,
                'summary' => 'Comprendre les fractions avec des parts de gâteau, puis les comparer et les additionner.',
                'modules' => [['Les fractions', [['Partager en parts égales', 12], ['Lire et écrire une fraction', 12], ['TD : exercices sur les fractions', 15], ['Quiz des fractions', 8]]]],
                'quiz' => [
                    ['Un gâteau est coupé en 4 parts égales. Tu en manges 1. Quelle fraction as-tu mangée ?', ['1/2', '1/4', '4/1'], [1]],
                    ['Quelle fraction est égale à une moitié ?', ['2/4', '1/3', '3/6'], [0, 2]],
                ],
            ],
            [
                'title' => 'Sciences de la vie : le corps humain', 'stage' => 'Collège', 'category' => 'Sciences', 'instructor' => 'Ousmane Kane', 'level' => 'intermediaire', 'rating' => 4.6,
                'summary' => 'La digestion, la respiration et la circulation du sang expliquées avec des schémas simples.',
                'modules' => [['Les grandes fonctions', [['La digestion', 15], ['La respiration', 15], ['La circulation sanguine', 15], ['Quiz final', 10]]]],
                'quiz' => [
                    ['Quel organe pompe le sang dans le corps ?', ['Les poumons', 'Le cœur', 'L’estomac'], [1]],
                    ['Où se fait l’essentiel de la digestion ?', ['Dans l’intestin grêle', 'Dans les poumons'], [0]],
                ],
            ],
            [
                'title' => 'Préparer le BFEM : histoire-géographie', 'stage' => 'Collège', 'category' => 'Histoire-Géographie', 'instructor' => 'Ibrahima Ndiaye', 'level' => 'intermediaire', 'rating' => 4.7,
                'summary' => 'Révisions et méthodes pour réussir l’épreuve d’histoire-géographie du BFEM.',
                'modules' => [['Révisions', [['La colonisation et les indépendances', 20], ['Le Sénégal : relief et climat', 20], ['Méthode du commentaire', 15], ['Quiz final', 15]]]],
            ],
            [
                'title' => 'Physique-Chimie Terminale S : mécanique', 'stage' => 'Lycée', 'category' => 'Physique-Chimie', 'instructor' => 'Dr Aissatou Mbaye', 'level' => 'avance', 'rating' => 4.8,
                'summary' => 'Cinématique, lois de Newton et mouvements dans un champ, avec des exercices type bac.',
                'modules' => [
                    ['Cinématique', [['Vitesse et accélération', 25], ['Mouvements rectilignes', 25], ['Quiz du module 1', 10]]],
                    ['Dynamique', [['Les lois de Newton', 30], ['Mouvement dans un champ uniforme', 30], ['Quiz final', 15]]],
                ],
                'quiz' => [
                    ['Quelle est l’unité de l’accélération ?', ['m/s', 'm/s²', 'N'], [1]],
                    ['Selon la 2e loi de Newton, la somme des forces est égale à :', ['m × a', 'm × v', 'a / m'], [0]],
                ],
            ],
            [
                'title' => 'Anglais : réussir l’oral', 'stage' => 'Lycée', 'category' => 'Anglais', 'instructor' => 'Fatou Sarr', 'level' => 'intermediaire', 'rating' => 4.5,
                'summary' => 'Se présenter, décrire une image et défendre une opinion en anglais.',
                'modules' => [['Speaking', [['Introducing yourself', 15], ['Describing a picture', 15], ['Giving your opinion', 15], ['Quiz final', 10]]]],
            ],
            [
                'title' => 'Algorithmique et programmation', 'stage' => 'Université', 'category' => 'Informatique', 'instructor' => 'Cheikh Gueye', 'level' => 'intermediaire', 'rating' => 4.7,
                'summary' => 'Variables, conditions, boucles et fonctions, avec des exercices en Python.',
                'modules' => [
                    ['Bases', [['Variables et types', 30], ['Conditions', 30], ['Quiz du module 1', 10]]],
                    ['Structures', [['Boucles', 35], ['Fonctions', 35], ['Quiz final', 15]]],
                ],
                'quiz' => [
                    ['Quelle instruction répète un bloc tant qu’une condition est vraie ?', ['if', 'while', 'def'], [1]],
                    ['Lesquels sont des types de base en Python ?', ['int', 'str', 'loop'], [0, 1]],
                ],
            ],
            [
                'title' => 'Méthodologie du mémoire', 'stage' => 'Université', 'category' => 'Français', 'instructor' => 'Dr Aissatou Mbaye', 'level' => 'avance', 'rating' => 4.6,
                'summary' => 'Problématique, plan, recherche documentaire et soutenance de votre mémoire.',
                'modules' => [['Le mémoire', [['Construire sa problématique', 30], ['Bibliographie et citations', 30], ['Préparer la soutenance', 25], ['Quiz final', 10]]]],
            ],
        ];
    }

    /** Fausse photo de cahier (PNG) pour la démonstration des devoirs rendus en photo. */
    private function notebookPhoto(string $label): string
    {
        $img = imagecreatetruecolor(900, 1200);
        imagefill($img, 0, 0, imagecolorallocate($img, 252, 250, 242));
        $line = imagecolorallocate($img, 170, 200, 230);
        for ($y = 120; $y < 1200; $y += 48) {
            imageline($img, 0, $y, 900, $y, $line);
        }
        imageline($img, 110, 0, 110, 1200, imagecolorallocate($img, 230, 120, 120));
        $ink = imagecolorallocate($img, 30, 60, 140);
        imagestring($img, 5, 140, 80, $label, $ink);
        foreach (['24 bonbons pour 4 enfants : 24 / 4 = 6', 'Chacun a 6 bonbons.', '3/4 de 8 = 6', '1/2 de 30 = 15'] as $i => $t) {
            imagestring($img, 5, 140, 175 + $i * 96, $t, $ink);
        }
        ob_start();
        imagepng($img);
        imagedestroy($img);

        return (string) ob_get_clean();
    }

    /** Avis de démonstration : sur la plateforme et sur les cours suivis. La note des cours vient des avis. */
    private function seedReviews(): void
    {
        $site = [
            ['parent@example.com', 5, 'Je vois les devoirs de Moussa, ses notes et les messages du maître au même endroit. Ça change tout pour suivre sa scolarité.'],
            ['eleve@example.com', 5, 'Les QCM avec la correction expliquée m’aident beaucoup pour réviser.'],
            ['apprenant@example.com', 4, 'Des cours clairs et utiles. J’aimerais plus de vidéos en wolof.'],
            ['ibou.seck@example.com', 2, 'Le site est lent quand la connexion est mauvaise au quartier.'],
        ];
        foreach ($site as $i => [$email, $rating, $body]) {
            if ($user = User::where('email', $email)->first()) {
                \App\Models\Review::create(['user_id' => $user->id, 'rating' => $rating, 'body' => $body, 'created_at' => now()->subDays(10 - $i)]);
            }
        }

        $comments = [5 => 'Excellent cours, très bien expliqué.', 4 => 'Bon cours, les exercices sont utiles.', 3 => 'Correct, mais il faudrait plus d’exemples.'];
        $notes = [5, 4, 5, 3, 4, 5];
        \App\Models\Enrollment::with('user')->get()->each(function ($enrollment, $i) use ($comments, $notes) {
            if (! $enrollment->user || $enrollment->user->email === 'apprenant@example.com' && $i % 2) {
                return;
            }
            $rating = $notes[$i % count($notes)];
            \App\Models\Review::firstOrCreate(['user_id' => $enrollment->user_id, 'course_id' => $enrollment->course_id],
                ['rating' => $rating, 'body' => $comments[$rating] ?? null, 'created_at' => now()->subDays($i % 9)]);
        });
        // Un avis masqué par l'administration, pour la démonstration de la modération.
        \App\Models\Review::whereNotNull('course_id')->latest('id')->first()?->update(['body' => 'Message hors sujet avec un numéro de téléphone.', 'rating' => 1, 'is_hidden' => true]);
        // Les cours sans avis n'affichent pas de note.
        Course::whereDoesntHave('reviews')->update(['rating' => null]);
    }
}
