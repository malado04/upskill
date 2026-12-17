<?php

namespace Database\Seeders;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Category;
use App\Models\Course;
use App\Models\Event;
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
        ]);

        $categories = collect([
            ['Numérique', '#F2C46D'],
            ['Entrepreneuriat', '#8FC7AE'],
            ['Couture et mode', '#E9A08A'],
            ['Langues', '#9DB8E6'],
            ['Agents municipaux', '#B9A6DB'],
            ['Santé et bien-être', '#A9D27C'],
        ])->mapWithKeys(fn ($c) => [$c[0] => Category::create(['name' => $c[0], 'slug' => Str::slug($c[0]), 'color' => $c[1]])]);

        $instructors = collect(['Awa Diop', 'Moussa Faye', 'Fatou Sarr', 'Ibrahima Ndiaye', 'Aminata Ba', 'Khady Sow', 'Cheikh Gueye', 'Mariama Diallo', 'Ousmane Kane'])
            ->mapWithKeys(fn ($name) => [$name => User::factory()->create([
                'name' => $name,
                'role' => 'instructor',
                'email' => Str::slug($name, '.').'@example.com',
            ])]);

        $courses = [];
        foreach ($this->catalogue() as $data) {
            $course = Course::create([
                'category_id' => $categories[$data['category']]->id,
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
                    $isQuiz = str_starts_with($lessonTitle, 'Quiz');
                    $module->lessons()->create([
                        'title' => $lessonTitle,
                        'type' => $isQuiz ? 'quiz' : 'video',
                        'duration_minutes' => $minutes,
                        'position' => $l + 1,
                        'content' => $isQuiz
                            ? 'Répondez aux questions pour valider le module.'
                            : "Dans cette leçon « {$lessonTitle} », vous découvrez les notions essentielles avec des exemples concrets du quotidien.",
                        'objectives' => $isQuiz ? null : ['Comprendre les notions clés', 'S’exercer sur un cas pratique', 'Vérifier ses acquis'],
                        'resources' => $isQuiz ? null : [
                            ['name' => 'Fiche récapitulative', 'type' => 'PDF', 'size' => '320 Ko'],
                        ],
                    ]);
                }
            }

            $courses[$data['title']] = $course;
        }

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

        // Autres apprenants pour remplir le tableau de bord admin.
        User::factory(40)->create()->each(function (User $user) use ($courses) {
            foreach (collect($courses)->where('status', 'published')->random(rand(1, 3)) as $course) {
                $user->courses()->attach($course->id, ['created_at' => now()->subDays(rand(0, 55))]);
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
}
