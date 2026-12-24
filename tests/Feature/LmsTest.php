<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\AiGeneration;
use App\Models\Course;
use App\Models\EducationLevel;
use App\Models\LearningPath;
use App\Models\Lesson;
use App\Models\User;
use App\Services\AiAssistant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
    }

    private function learner(): User
    {
        return User::where('email', 'apprenant@example.com')->first();
    }

    private function correctAnswers(Lesson $lesson): array
    {
        return $lesson->questions()->with('options')->get()
            ->mapWithKeys(fn ($q) => [$q->id => $q->options->where('is_correct', true)->pluck('id')->all()])
            ->all();
    }

    public function test_public_pages_render(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Home')->has('featured', 4));
        $this->get('/cours/initiation-a-linformatique')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Courses/Show'));
        $this->get('/connexion')->assertOk();
        $this->get('/inscription')->assertOk();
    }

    public function test_catalogue_hides_drafts_and_filters(): void
    {
        $this->get('/cours')->assertInertia(fn (Assert $page) => $page->component('Courses/Index')->where('courses.total', 22));
        $this->get('/cours/premiers-secours')->assertNotFound();
        $this->get('/cours?categories[]=numerique')->assertInertia(fn (Assert $page) => $page->where('courses.total', 3));
        $this->get('/cours?prix[]=payant')->assertInertia(fn (Assert $page) => $page->where('courses.total', 2));
        $this->get('/cours?format[]=direct')->assertInertia(fn (Assert $page) => $page->where('courses.total', 1));
        $this->get('/cours?q=Excel')->assertInertia(fn (Assert $page) => $page->where('courses.total', 1));
    }

    public function test_registration_creates_a_student(): void
    {
        $this->post('/inscription', [
            'name' => 'Moussa Ndiaye',
            'email' => 'moussa@example.com',
            'password' => 'motdepasse',
            'password_confirmation' => 'motdepasse',
            'account' => 'student',
        ])->assertRedirect('/espace');

        $this->assertAuthenticated();
        $this->assertSame('student', User::where('email', 'moussa@example.com')->value('role'));
    }

    public function test_login_redirects_by_role(): void
    {
        $this->post('/connexion', ['email' => 'admin@example.com', 'password' => 'password'])->assertRedirect('/admin');
        $this->post('/deconnexion');
        $this->post('/connexion', ['email' => 'apprenant@example.com', 'password' => 'password'])->assertRedirect('/espace');
        $this->post('/deconnexion');
        $this->post('/connexion', ['email' => 'apprenant@example.com', 'password' => 'faux'])->assertSessionHasErrors('email');
    }

    public function test_dashboard_requires_login(): void
    {
        $this->get('/espace')->assertRedirect('/connexion');
        $this->actingAs($this->learner())->get('/espace')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Dashboard')->where('current.title', 'Initiation à l’informatique'));
    }

    public function test_enrolling_and_finishing_a_course_issues_a_certificate(): void
    {
        $user = User::factory()->create();
        $course = Course::where('slug', 'bien-utiliser-son-smartphone')->first();

        $this->actingAs($user)->get("/apprendre/{$course->slug}")->assertRedirect("/cours/{$course->slug}");
        $this->post("/cours/{$course->slug}/inscription")->assertRedirect("/apprendre/{$course->slug}");

        $lessons = $course->lessons()->get();
        $this->get("/apprendre/{$course->slug}")->assertInertia(fn (Assert $page) => $page->where('lesson.id', $lessons->first()->id));

        $this->post("/lecons/{$lessons[0]->id}/terminer")->assertRedirect("/apprendre/{$course->slug}/{$lessons[1]->id}");

        foreach ($lessons->skip(1) as $lesson) {
            $response = $lesson->questions()->exists()
                ? $this->post("/lecons/{$lesson->id}/quiz", ['answers' => $this->correctAnswers($lesson)])
                : $this->post("/lecons/{$lesson->id}/terminer");
        }

        $response->assertRedirect('/espace');
        $certificate = Certificate::where('user_id', $user->id)->where('course_id', $course->id)->firstOrFail();
        $this->get("/certificats/{$certificate->code}")->assertOk();
    }

    public function test_students_cannot_open_other_courses_or_certificates(): void
    {
        $user = User::factory()->create();
        $lesson = Lesson::first();

        $this->actingAs($user)->post("/lecons/{$lesson->id}/terminer")->assertForbidden();
        $this->get('/certificats/'.Certificate::first()->code)->assertForbidden();
        $this->get('/admin')->assertForbidden();
    }

    public function test_admin_can_create_and_edit_a_course_with_its_programme(): void
    {
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->get('/admin')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Admin/Dashboard')->has('weeks', 8));

        $this->post('/admin/cours', [
            'title' => 'Jardinage urbain',
            'summary' => 'Cultiver des légumes sur un toit.',
            'category_id' => 1,
            'level' => 'debutant',
            'price' => 0,
            'status' => 'published',
            'has_certificate' => true,
            'pass_mark' => 70,
            'modules' => [
                ['title' => 'Bases', 'lessons' => [
                    ['title' => 'Le sol', 'type' => 'video', 'duration' => 10],
                    ['title' => 'Les semis', 'type' => 'video', 'duration' => 12],
                ]],
            ],
        ])->assertRedirect('/admin/cours/jardinage-urbain/edit');

        $course = Course::where('slug', 'jardinage-urbain')->firstOrFail();
        $this->assertSame(2, $course->lessons()->count());
        $first = $course->lessons()->first();

        // Réordonne, renomme, retire une leçon et ajoute un module.
        $this->put('/admin/cours/jardinage-urbain', [
            ...$course->only(['title', 'summary', 'category_id', 'level', 'price', 'status', 'pass_mark']),
            'has_certificate' => true,
            'modules' => [
                ['title' => 'Introduction', 'lessons' => [['title' => 'Bienvenue', 'type' => 'text', 'duration' => 3]]],
                ['id' => $first->course_module_id, 'title' => 'Bases', 'lessons' => [
                    ['id' => $first->id, 'title' => 'Le sol vivant', 'type' => 'video', 'duration' => 15],
                ]],
            ],
        ])->assertRedirect();

        $titles = $course->lessons()->pluck('lessons.title')->all();
        $this->assertSame(['Bienvenue', 'Le sol vivant'], $titles);
        $this->assertSame($first->id, Lesson::where('title', 'Le sol vivant')->value('id'));

        $this->delete('/admin/cours/jardinage-urbain')->assertRedirect('/admin/cours');
        $this->assertDatabaseMissing('courses', ['slug' => 'jardinage-urbain']);
    }

    public function test_every_menu_page_renders(): void
    {
        foreach (['/livres', '/livres/fables-choisies-de-la-fontaine', '/verifier-certificat', '/actualites', '/actualites/les-revisions-de-noel-sont-ouvertes', '/soutien-scolaire', '/avis', '/conditions', '/confidentialite', '/cookies', '/parcours', '/parcours/devenir-entrepreneur'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->actingAs($this->learner());
        foreach (['/espace/cours', '/espace/devoirs', '/espace/certificats', '/espace/profil', '/livres', '/espace/notifications', '/espace/messages'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->actingAs(User::where('role', 'admin')->first());
        foreach (['/admin', '/admin/cours', '/admin/categories', '/admin/devoirs', '/admin/certificats', '/admin/apprenants', '/admin/staff', '/admin/niveaux', '/admin/parcours', '/admin/parcours/create', '/admin/examens', '/admin/calendrier', '/admin/livres', '/admin/livres/create', '/admin/messages', '/admin/revenus', '/admin/pages', '/admin/parametres', '/admin/soutien', '/admin/avis'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_learner_can_submit_an_assignment_and_comment_a_lesson(): void
    {
        $user = $this->learner();
        $assignment = \App\Models\Assignment::where('title', 'Lettre de motivation')->first();

        $this->actingAs($user)->post("/espace/devoirs/{$assignment->id}", ['answer' => 'Ma lettre'])->assertRedirect();
        $this->assertDatabaseHas('assignment_submissions', ['assignment_id' => $assignment->id, 'user_id' => $user->id]);

        $lesson = Lesson::where('title', 'Word et mise en page')->first();
        $this->post("/lecons/{$lesson->id}/commentaires", ['body' => 'Merci !'])->assertRedirect();
        $this->get("/apprendre/initiation-a-linformatique/{$lesson->id}")
            ->assertInertia(fn (Assert $page) => $page->has('comments', 3)->has('quizzes', 3));
    }

    public function test_instructor_only_manages_own_courses_and_needs_validation_to_publish(): void
    {
        Storage::fake('public');
        $instructor = User::where('email', 'cheikh.gueye@example.com')->first();
        $other = Course::where('slug', 'initiation-a-linformatique')->first();

        $this->actingAs($instructor)->get('/admin/cours')
            ->assertInertia(fn (Assert $page) => $page->where('courses.total', 4));
        $this->get("/admin/cours/{$other->slug}/edit")->assertForbidden();
        $this->get('/admin')->assertForbidden();
        $this->get('/admin/apprenants')->assertForbidden();

        $this->post('/admin/cours', [
            'title' => 'Tableaux croisés',
            'summary' => 'Analyser des données.',
            'category_id' => 1,
            'instructor_id' => 1,
            'level' => 'avance',
            'price' => 0,
            'status' => 'published',
            'pass_mark' => 70,
            'cover' => UploadedFile::fake()->image('cover.jpg', 800, 450),
            'modules' => [['title' => 'Bases', 'lessons' => [['title' => 'Premier tableau', 'type' => 'video', 'duration' => 10, 'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']]]],
        ])->assertRedirect();

        $course = Course::where('slug', 'tableaux-croises')->firstOrFail();
        $this->assertSame('pending', $course->status);
        $this->assertSame($instructor->id, $course->instructor_id);
        Storage::disk('public')->assertExists($course->cover_path);
        $this->assertSame('https://www.youtube.com/watch?v=dQw4w9WgXcQ', $course->lessons()->first()->video_url);
        $this->get('/cours/tableaux-croises')->assertOk();
        $this->post('/deconnexion');
        $this->get('/cours/tableaux-croises')->assertNotFound();

        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->put('/admin/cours/tableaux-croises', [
            ...$course->only(['title', 'summary', 'category_id', 'level', 'price', 'pass_mark']),
            'status' => 'published',
        ])->assertRedirect();
        $this->assertSame('published', $course->fresh()->status);
        $this->assertSame(1, $course->lessons()->count());
    }

    public function test_catalogue_is_organised_by_level_and_nature(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('educationLevels', 6)->has('paths', 4));

        $this->get('/cours?niveau=universite')->assertInertia(fn (Assert $page) => $page
            ->where('courses.total', 4)
            ->where('courses.data.0.education_level', 'Université')
            ->has('educationLevels', 6));
        $this->get('/cours?niveau=prescolaire')->assertInertia(fn (Assert $page) => $page->where('courses.total', 1));

        // Cours qui proposent des TD.
        $this->get('/cours?nature=td')->assertInertia(fn (Assert $page) => $page->where('courses.total', 2));

        // La recherche trouve la catégorie (reprise d'upskill) et le niveau.
        $this->get('/cours?q=Marketing')->assertInertia(fn (Assert $page) => $page->where('courses.data.0.category', 'Marketing'));
        $this->get('/cours?q=Lycée')->assertInertia(fn (Assert $page) => $page->where('courses.data.0.education_level', 'Lycée'));
    }

    public function test_quiz_is_graded_automatically(): void
    {
        $user = User::factory()->create();
        $course = Course::where('slug', 'mathematiques-cm1-les-fractions')->firstOrFail();
        $quiz = $course->lessons()->where('type', 'quiz')->firstOrFail();
        $this->actingAs($user)->post("/cours/{$course->slug}/inscription");

        $this->get("/apprendre/{$course->slug}/{$quiz->id}")->assertInertia(fn (Assert $page) => $page
            ->has('quiz.questions', 2)
            ->missing('quiz.questions.0.options.0.is_correct'));

        // Le bouton « Terminer » ne suffit pas pour un QCM.
        $this->post("/lecons/{$quiz->id}/terminer")->assertSessionHas('error');

        $wrong = collect($this->correctAnswers($quiz))->map(fn () => [0])->all();
        $this->post("/lecons/{$quiz->id}/quiz", ['answers' => $wrong])->assertSessionHas('error');
        $this->assertDatabaseHas('quiz_attempts', ['user_id' => $user->id, 'lesson_id' => $quiz->id, 'score' => 0, 'passed' => false]);
        $this->assertFalse($user->completedLessons()->where('lessons.id', $quiz->id)->exists());

        $this->post("/lecons/{$quiz->id}/quiz", ['answers' => $this->correctAnswers($quiz)]);
        $this->assertDatabaseHas('quiz_attempts', ['user_id' => $user->id, 'lesson_id' => $quiz->id, 'score' => 100, 'passed' => true]);
        $this->assertTrue($user->completedLessons()->where('lessons.id', $quiz->id)->exists());
    }

    public function test_quiz_shows_an_explained_correction(): void
    {
        $user = User::factory()->create();
        $course = Course::where('slug', 'mathematiques-cm1-les-fractions')->firstOrFail();
        $quiz = $course->lessons()->where('type', 'quiz')->firstOrFail();
        $question = $quiz->questions()->with('options')->first();
        $question->update(['explanation' => 'Le dénominateur dit en combien de parts on coupe.']);
        $this->actingAs($user)->post("/cours/{$course->slug}/inscription");

        // Avant tout essai : aucune correction, aucune bonne réponse dans la page.
        $this->get("/apprendre/{$course->slug}/{$quiz->id}")->assertInertia(fn (Assert $page) => $page->where('quiz.last', null));

        $wrongOption = $question->options->firstWhere('is_correct', false);
        $answers = $this->correctAnswers($quiz);
        $answers[$question->id] = [$wrongOption->id];
        $this->post("/lecons/{$quiz->id}/quiz", ['answers' => $answers]);

        $this->get("/apprendre/{$course->slug}/{$quiz->id}")->assertInertia(fn (Assert $page) => $page
            ->where('quiz.last.full_correction', true)
            ->where('quiz.last.correction.0.correct', false)
            ->where('quiz.last.correction.0.given', [$wrongOption->label])
            ->where('quiz.last.correction.0.answer', $question->options->where('is_correct', true)->pluck('label')->values()->all())
            ->where('quiz.last.correction.0.explanation', 'Le dénominateur dit en combien de parts on coupe.')
            ->where('quiz.last.correction.1.correct', true));

        // Pour un examen raté, ni les bonnes réponses ni les explications.
        $examAttempt = \App\Models\QuizAttempt::create(['user_id' => $user->id, 'lesson_id' => $quiz->id, 'score' => 0, 'passed' => false, 'status' => 'graded', 'answers' => []]);
        $quiz->update(['type' => 'exam']);
        $rows = \App\Support\Assessment::correction($examAttempt->fresh());
        $this->assertNull($rows[0]['answer']);
        $this->assertNull($rows[0]['explanation']);

        // Le formateur enregistre l'explication avec la question.
        $teacher = $course->instructor;
        $this->actingAs($teacher)->put("/admin/cours/{$course->slug}", [
            ...$course->only(['title', 'summary', 'category_id', 'education_level_id', 'level', 'price', 'status', 'pass_mark']),
            'modules' => [['title' => 'Bases', 'lessons' => [[
                'title' => 'QCM', 'type' => 'quiz', 'duration' => 5,
                'questions' => [['question' => '1/2 + 1/2 ?', 'explanation' => 'Deux moitiés font un entier.', 'type' => 'single', 'points' => 1, 'options' => [['label' => '1', 'is_correct' => true], ['label' => '2/4', 'is_correct' => false]]]],
            ]]]],
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('quiz_questions', ['question' => '1/2 + 1/2 ?', 'explanation' => 'Deux moitiés font un entier.']);
    }

    public function test_forgotten_password_sends_a_reset_link(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $user = User::where('email', 'eleve@example.com')->firstOrFail();

        $this->get('/connexion')->assertOk();
        $this->get('/mot-de-passe-oublie')->assertInertia(fn (Assert $page) => $page->component('Auth/ForgotPassword'));

        // Même message pour une adresse inconnue : on ne révèle pas qui a un compte.
        $this->post('/mot-de-passe-oublie', ['email' => 'inconnu@example.com'])->assertSessionHas('success');
        $this->post('/mot-de-passe-oublie', ['email' => 'ELEVE@example.com'])->assertSessionHas('success');

        $token = null;
        \Illuminate\Support\Facades\Notification::assertSentTo($user, \App\Notifications\ResetPasswordNotification::class, function ($n) use (&$token, $user) {
            $token = $n->token;

            return str_contains($n->toMail($user)->actionUrl, '/nouveau-mot-de-passe/'.$n->token);
        });

        $this->get("/nouveau-mot-de-passe/{$token}?email=eleve@example.com")->assertInertia(fn (Assert $page) => $page->component('Auth/ResetPassword')->where('email', 'eleve@example.com'));
        $this->post('/nouveau-mot-de-passe', ['token' => 'faux', 'email' => 'eleve@example.com', 'password' => 'nouveau-mdp-1', 'password_confirmation' => 'nouveau-mdp-1'])->assertSessionHasErrors('email');
        $this->post('/nouveau-mot-de-passe', ['token' => $token, 'email' => 'eleve@example.com', 'password' => 'nouveau-mdp-1', 'password_confirmation' => 'nouveau-mdp-1'])->assertRedirect('/connexion');

        $this->post('/connexion', ['email' => 'eleve@example.com', 'password' => 'nouveau-mdp-1'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_paid_course_opens_only_after_payment(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $course = Course::where('price', '>', 0)->where('status', 'published')->firstOrFail();
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();

        // S'inscrire à un cours payant ouvre une demande de paiement, pas le cours.
        $response = $this->actingAs($student)->post("/cours/{$course->slug}/inscription");
        $payment = \App\Models\Payment::where('user_id', $student->id)->where('course_id', $course->id)->firstOrFail();
        $response->assertRedirect("/paiements/{$payment->reference}");
        $this->assertSame('pending', $payment->status);
        $this->assertSame($course->price, $payment->amount);
        $this->assertFalse($student->enrollments()->where('course_id', $course->id)->exists());
        $this->get("/apprendre/{$course->slug}")->assertRedirect();
        $this->get("/paiements/{$payment->reference}")->assertInertia(fn (Assert $page) => $page->component('Payments/Show')->where('payment.reference', $payment->reference));
        $this->get("/cours/{$course->slug}")->assertInertia(fn (Assert $page) => $page->where('pendingPayment', $payment->reference));
        // Une deuxième tentative reprend la même demande.
        $this->post("/cours/{$course->slug}/inscription")->assertRedirect("/paiements/{$payment->reference}");
        $this->assertSame(1, \App\Models\Payment::where('user_id', $student->id)->count());

        // Un autre élève ne voit pas cette demande ; un élève ne peut pas la confirmer.
        $other = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $this->actingAs($other)->get("/paiements/{$payment->reference}")->assertNotFound();
        $this->actingAs($student)->post("/admin/paiements/{$payment->id}/confirmer", ['method' => 'especes'])->assertForbidden();

        // L'administration confirme le paiement reçu au centre : le cours s'ouvre.
        $this->actingAs($admin)->get('/admin/revenus')->assertInertia(fn (Assert $page) => $page->component('Admin/Payments')
            ->where('payments.data', fn ($list) => collect($list)->contains('reference', $payment->reference)));
        $this->actingAs($admin)->post("/admin/paiements/{$payment->id}/confirmer", ['method' => 'wave', 'provider_reference' => 'TX123'])->assertSessionHas('success');
        $payment->refresh();
        $this->assertSame('paid', $payment->status);
        $this->assertSame($admin->id, $payment->confirmed_by);
        $this->assertTrue($student->enrollments()->where('course_id', $course->id)->exists());
        \Illuminate\Support\Facades\Notification::assertSentTo($student, \App\Notifications\LmsAlert::class, fn ($n, $channels) => $n->type === 'paiement' && ! in_array(\App\Notifications\Channels\WhatsAppChannel::class, $channels, true));
        $this->actingAs($student)->get("/apprendre/{$course->slug}")->assertOk();

        // Débloquer directement pour quelqu'un qui a payé sans demande en ligne.
        $this->actingAs($admin)->post('/admin/revenus/debloquer', ['email' => $other->email, 'course_id' => $course->id, 'method' => 'especes'])->assertSessionHas('success');
        $this->assertTrue($other->enrollments()->where('course_id', $course->id)->exists());
        $this->actingAs($admin)->post('/admin/revenus/debloquer', ['email' => 'personne@example.com', 'course_id' => $course->id, 'method' => 'especes'])->assertSessionHasErrors('email');

        // Une classe privée payante : l'invitation attend le paiement.
        $teacher = User::where('email', 'pape.sy@example.com')->firstOrFail();
        $class = Course::where('join_code', 'NOEL25')->firstOrFail();
        $class->update(['price' => 2000]);
        $invited = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $this->actingAs($invited)->post('/rejoindre', ['code' => 'NOEL25'])->assertRedirect();
        $this->assertFalse($invited->enrollments()->where('course_id', $class->id)->exists());
        $this->assertDatabaseHas('payments', ['user_id' => $invited->id, 'course_id' => $class->id, 'status' => 'pending', 'amount' => 2000]);
        // Le maître garde l'accès à sa classe.
        $this->actingAs($teacher)->get("/admin/cours/{$class->slug}/classe")->assertOk();

        // Les cours gratuits restent ouverts tout de suite.
        $free = Course::where('price', 0)->where('visibility', 'public')->where('status', 'published')->firstOrFail();
        $this->actingAs($invited)->post("/cours/{$free->slug}/inscription")->assertRedirect("/apprendre/{$free->slug}");
    }

    public function test_teacher_comments_homework_and_sees_class_results(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $teacher = User::where('email', 'pape.sy@example.com')->firstOrFail();
        $child = User::where('email', 'eleve@example.com')->firstOrFail();
        $course = Course::where('join_code', 'NOEL25')->firstOrFail();
        $submission = \App\Models\AssignmentSubmission::where('user_id', $child->id)->whereIn('assignment_id', $course->assignments()->select('id'))->firstOrFail();

        // Le maître note avec un commentaire : l'élève est prévenu et le voit.
        $this->actingAs($teacher)->put("/admin/rendus/{$submission->id}", ['grade' => 90, 'comment' => 'Bien mieux pour la table de 7.'])->assertSessionHas('success');
        \Illuminate\Support\Facades\Notification::assertSentTo($child, \App\Notifications\LmsAlert::class, fn ($n) => $n->type === 'commentaire' && str_contains($n->body, '90 %'));
        $this->actingAs($child)->get('/espace/devoirs')->assertInertia(fn (Assert $page) => $page
            ->where('assignments', fn ($list) => collect($list)->contains(fn ($a) => $a['submission_id'] === $submission->id && collect($a['comments'])->contains('body', 'Bien mieux pour la table de 7.'))));

        // L'élève répond, le maître est prévenu ; un autre élève ne peut pas écrire sur ce devoir.
        $this->actingAs($child)->post("/rendus/{$submission->id}/commentaires", ['body' => 'Merci Monsieur !'])->assertSessionHas('success');
        \Illuminate\Support\Facades\Notification::assertSentTo($teacher, \App\Notifications\LmsAlert::class, fn ($n) => str_contains($n->body, 'Merci Monsieur'));
        $intruder = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $this->actingAs($intruder)->post("/rendus/{$submission->id}/commentaires", ['body' => 'Coucou'])->assertForbidden();
        $this->actingAs($teacher)->get('/admin/devoirs')->assertInertia(fn (Assert $page) => $page
            ->where('assignments', fn ($list) => collect($list)->flatMap(fn ($a) => $a['submissions'])->contains(fn ($s) => $s['id'] === $submission->id && collect($s['comments'])->contains('body', 'Merci Monsieur !'))));

        // Résultats de la classe : la question la plus ratée remonte.
        $this->actingAs($teacher)->get("/admin/cours/{$course->slug}/classe")->assertInertia(fn (Assert $page) => $page
            ->where('stats.summary.students', 1)
            ->where('stats.summary.quiz', 50)
            ->where('stats.missed.0.question', 'Combien vaut 3/4 de 8 ?')
            ->where('stats.missed.0.rate', 100)
            ->where('stats.assessments.0.passed', 0)
            ->where('stats.works.0.average', 90)
            ->where('stats.students.0.name', 'Moussa Diallo'));
    }

    public function test_homework_can_be_sent_as_photos_or_pdf(): void
    {
        Storage::fake('local');
        $teacher = User::where('email', 'pape.sy@example.com')->firstOrFail();
        $child = User::where('email', 'eleve@example.com')->firstOrFail();
        $parent = User::where('email', 'parent@example.com')->firstOrFail();
        $course = Course::where('join_code', 'NOEL25')->firstOrFail();
        $assignment = $course->assignments()->create(['user_id' => $teacher->id, 'title' => 'Problème sur papier', 'kind' => 'devoir']);

        // Rien envoyé : refusé. Photos de deux pages sans texte : accepté.
        $this->actingAs($child)->post("/espace/devoirs/{$assignment->id}", [])->assertSessionHasErrors('answer');
        $this->post("/espace/devoirs/{$assignment->id}", ['files' => [UploadedFile::fake()->image('page1.jpg'), UploadedFile::fake()->image('page2.jpg')]])->assertSessionHasNoErrors();
        $submission = \App\Models\AssignmentSubmission::where('assignment_id', $assignment->id)->where('user_id', $child->id)->firstOrFail();
        $this->assertSame(2, $submission->files()->count());
        // Ajouter un PDF ensuite ; un fichier interdit est refusé.
        $this->post("/espace/devoirs/{$assignment->id}", ['files' => [UploadedFile::fake()->create('suite.pdf', 200, 'application/pdf')]])->assertSessionHasNoErrors();
        $this->post("/espace/devoirs/{$assignment->id}", ['files' => [UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')]])->assertSessionHasErrors('files.0');
        $files = $submission->files()->get();
        $this->assertSame([1, 2, 3], $files->pluck('position')->all());

        // Visible de l'élève, de son parent et du maître ; pas d'un autre élève.
        $this->get("/rendus/fichiers/{$files[0]->id}")->assertOk();
        $this->actingAs($parent)->get("/rendus/fichiers/{$files[0]->id}")->assertOk();
        $this->actingAs($teacher)->get("/rendus/fichiers/{$files[2]->id}")->assertOk();
        $this->actingAs($this->learner())->get("/rendus/fichiers/{$files[0]->id}")->assertForbidden();
        $this->actingAs($teacher)->get('/admin/devoirs')->assertInertia(fn (Assert $page) => $page
            ->where('assignments', fn ($list) => collect($list)->flatMap(fn ($a) => $a['submissions'])->contains(fn ($s) => $s['id'] === $submission->id && count($s['files']) === 3)));
        $this->actingAs($parent)->get('/parent')->assertInertia(fn (Assert $page) => $page
            ->where('children.0.works', fn ($w) => collect($w)->contains(fn ($x) => $x['id'] === $submission->id && count($x['files']) === 3)));

        // L'élève retire une page avant la correction, plus après.
        $this->actingAs($child)->delete("/rendus/fichiers/{$files[1]->id}")->assertSessionHas('success');
        Storage::disk('local')->assertMissing($files[1]->path);
        $submission->update(['grade' => 70]);
        $this->delete("/rendus/fichiers/{$files[0]->id}")->assertForbidden();
    }

    public function test_digital_library_and_public_certificate_check(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $course = Course::where('slug', 'mathematiques-cm1-les-fractions')->firstOrFail();

        // L'administration dépose un PDF réservé aux inscrits d'un cours.
        $this->actingAs($admin)->post('/admin/livres', ['title' => 'Exercices de fractions', 'license' => 'Document de la mairie', 'is_published' => true, 'downloadable' => false, 'course_id' => $course->id])
            ->assertSessionHasErrors('file');
        $this->post('/admin/livres', [
            'title' => 'Exercices de fractions', 'author' => 'Équipe', 'license' => 'Document de la mairie', 'is_published' => true, 'downloadable' => false,
            'course_id' => $course->id, 'file' => UploadedFile::fake()->create('fractions.pdf', 300, 'application/pdf'), 'cover' => UploadedFile::fake()->image('c.jpg'),
        ])->assertRedirect('/admin/livres');
        $book = \App\Models\Book::where('title', 'Exercices de fractions')->firstOrFail();
        Storage::disk('local')->assertExists($book->file_path);
        $this->post('/admin/livres', ['title' => 'Virus', 'license' => 'x', 'file' => UploadedFile::fake()->create('v.exe', 10, 'application/x-msdownload')])->assertSessionHasErrors('file');

        // Le catalogue est public ; la lecture demande un compte, et ici l'inscription au cours.
        auth()->logout();
        $this->get('/livres')->assertInertia(fn (Assert $page) => $page->component('Books/Index')->where('books.data', fn ($b) => collect($b)->contains('slug', $book->slug)));
        $this->get("/livres/{$book->slug}")->assertInertia(fn (Assert $page) => $page->where('canRead', false));
        $this->get("/livres/{$book->slug}/fichier")->assertRedirect('/connexion');
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $this->actingAs($student)->get("/livres/{$book->slug}/fichier")->assertForbidden();
        $this->post("/cours/{$course->slug}/inscription");
        $this->get("/livres/{$book->slug}")->assertInertia(fn (Assert $page) => $page->where('canRead', true));
        $this->get("/livres/{$book->slug}/fichier")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get("/livres/{$book->slug}/fichier?telecharger=1")->assertForbidden(); // téléchargement non autorisé
        $this->assertSame(1, $book->fresh()->reads);
        $this->get('/espace/livres')->assertRedirect('/livres');
        $this->get('/admin/livres')->assertForbidden();

        // Vérification publique d'un certificat
        $certificate = \App\Models\Certificate::firstOrFail();
        auth()->logout();
        $this->get("/verifier-certificat/{$certificate->code}")->assertInertia(fn (Assert $page) => $page
            ->component('CertificateVerify')->where('result.valid', true)->where('result.name', $certificate->user->name)->missing('result.email'));
        $this->get('/verifier-certificat?code='.strtolower($certificate->code))->assertInertia(fn (Assert $page) => $page->where('result.valid', true));
        $this->get('/verifier-certificat/PN-FAUX0000')->assertInertia(fn (Assert $page) => $page->where('result.valid', false));
        $this->get('/verifier-certificat')->assertInertia(fn (Assert $page) => $page->where('result', null));
    }

    public function test_teacher_schedules_a_class_video_call(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $teacher = User::where('email', 'pape.sy@example.com')->firstOrFail();
        $course = Course::where('join_code', 'NOEL25')->firstOrFail();
        $student = User::where('email', 'eleve@example.com')->firstOrFail();

        $this->actingAs($teacher)->post("/admin/cours/{$course->slug}/visios", [
            'title' => 'Calcul mental en direct', 'starts_at' => now()->addDay()->format('Y-m-d H:i'), 'duration_minutes' => 45,
        ])->assertSessionHas('success');
        $live = \App\Models\LiveSession::where('title', 'Calcul mental en direct')->firstOrFail();
        $this->assertGreaterThan(30, strlen($live->room));
        \Illuminate\Support\Facades\Notification::assertSentTo($student, \App\Notifications\LmsAlert::class, fn ($n) => $n->type === 'visio');
        $this->get("/admin/cours/{$course->slug}/classe")->assertInertia(fn (Assert $page) => $page->where('lives', fn ($l) => collect($l)->contains('title', 'Calcul mental en direct')));

        // Le maître peut ouvrir la salle à l'avance, l'élève seulement 15 minutes avant.
        $this->get("/visio/{$live->id}")->assertInertia(fn (Assert $page) => $page->component('Live/Show')->where('live.meeting_url', fn ($u) => str_starts_with($u, 'https://meet.jit.si/'.$live->room))->where('live.embed_url', null));
        $this->actingAs($student)->get("/classe/{$course->slug}")->assertInertia(fn (Assert $page) => $page->where('lives', fn ($l) => collect($l)->contains('title', 'Calcul mental en direct')));
        $this->get("/visio/{$live->id}")->assertInertia(fn (Assert $page) => $page->where('live.meeting_url', null)->where('live.state', 'a_venir'));
        $live->update(['starts_at' => now()->addMinutes(10)]);
        $this->get("/visio/{$live->id}")->assertInertia(fn (Assert $page) => $page->where('live.state', 'ouverte')->where('live.meeting_url', fn ($u) => str_contains($u, $live->room)));

        // Serveur Jitsi de la mairie : la visio s'affiche dans la page.
        config(['lms.visio.domain' => 'visio.exemple.sn']);
        $this->get("/visio/{$live->id}")->assertInertia(fn (Assert $page) => $page->where('live.embed_url', fn ($u) => str_starts_with($u, 'https://visio.exemple.sn/')));

        // Hors de la classe : pas d'accès.
        $this->actingAs(User::where('email', 'apprenant@example.com')->first())->get("/visio/{$live->id}")->assertForbidden();
        $this->post("/admin/cours/{$course->slug}/visios", ['title' => 'x', 'starts_at' => now()->addDay(), 'duration_minutes' => 30])->assertForbidden();

        $this->actingAs($teacher)->delete("/admin/visios/{$live->id}")->assertSessionHas('success');
        $this->assertModelMissing($live);
    }

    public function test_school_support_request_is_followed_up(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $teacher = User::where('email', 'pape.sy@example.com')->firstOrFail();
        $parent = User::where('email', 'parent@example.com')->firstOrFail();

        $this->get('/soutien-scolaire')->assertInertia(fn (Assert $page) => $page->component('Tutoring/Show')->where('prefill', null));
        $this->post('/soutien-scolaire', ['contact_name' => 'X', 'phone' => 'abc', 'child_name' => 'Y', 'school_class' => '2nde', 'subjects' => [], 'offer' => 'repetition', 'format' => 'centre'])
            ->assertSessionHasErrors(['phone', 'school_class', 'subjects']);

        // Demande d'un parent connecté
        $this->actingAs($parent)->get('/soutien-scolaire')->assertInertia(fn (Assert $page) => $page->where('prefill.contact_name', $parent->name)->where('prefill.children.0', 'Moussa Diallo'));
        $this->post('/soutien-scolaire', ['contact_name' => $parent->name, 'phone' => '77 111 22 33', 'child_name' => 'Moussa Diallo', 'school_class' => '6e',
            'subjects' => ['Mathématiques'], 'offer' => 'devoirs', 'format' => 'en_ligne'])->assertRedirect('/soutien-scolaire');
        $req = \App\Models\TutoringRequest::where('child_name', 'Moussa Diallo')->firstOrFail();
        $this->assertSame($parent->id, $req->user_id);
        \Illuminate\Support\Facades\Notification::assertSentTo($admin, \App\Notifications\LmsAlert::class, fn ($n) => $n->type === 'soutien');
        $this->get('/parent')->assertInertia(fn (Assert $page) => $page->where('tutoring', fn ($t) => collect($t)->contains('reference', $req->reference)));

        // Le maître ne voit pas une demande qui ne lui est pas confiée
        $this->actingAs($teacher)->get('/admin/soutien')->assertInertia(fn (Assert $page) => $page->where('requests.data', fn ($d) => ! collect($d)->contains('id', $req->id)));
        $this->put("/admin/soutien/{$req->id}", ['status' => 'en_cours'])->assertForbidden();

        // L'administrateur attribue le maître : le maître et le parent sont prévenus
        $this->actingAs($admin)->get('/admin/soutien')->assertInertia(fn (Assert $page) => $page->component('Admin/Tutoring')->where('requests.data', fn ($d) => collect($d)->contains('id', $req->id)));
        $this->put("/admin/soutien/{$req->id}", ['status' => 'evaluation', 'tutor_id' => $teacher->id, 'notes' => 'Appeler mardi'])->assertSessionHas('success');
        \Illuminate\Support\Facades\Notification::assertSentTo($teacher, \App\Notifications\LmsAlert::class);
        \Illuminate\Support\Facades\Notification::assertSentTo($parent, \App\Notifications\LmsAlert::class, fn ($n) => $n->type === 'soutien');
        $this->put("/admin/soutien/{$req->id}", ['status' => 'evaluation', 'tutor_id' => User::where('email', 'eleve@example.com')->value('id')])->assertSessionHasErrors('tutor_id');

        // Le maître suit l'élève, sans pouvoir changer le maître ; le parent ne voit pas les notes internes
        $this->actingAs($teacher)->put("/admin/soutien/{$req->id}", ['status' => 'en_cours', 'tutor_id' => $admin->id, 'notes' => 'Séances le mercredi'])->assertSessionHas('success');
        $this->assertSame($teacher->id, $req->fresh()->tutor_id);
        $this->assertSame('en_cours', $req->fresh()->status);
        $this->actingAs($parent)->get('/parent')->assertInertia(fn (Assert $page) => $page->where('tutoring', fn ($t) => ! array_key_exists('notes', collect($t)->firstWhere('reference', $req->reference))));
        $this->get('/admin/soutien')->assertForbidden();
    }

    public function test_reviews_on_courses_and_platform_are_moderated(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $student = User::where('email', 'eleve@example.com')->firstOrFail();
        $course = $student->courses()->where('visibility', 'public')->firstOrFail();
        $other = Course::where('status', 'published')->where('visibility', 'public')->whereNotIn('id', $student->courses()->select('courses.id'))->firstOrFail();

        // Seuls les inscrits notent un cours ; un avis par personne, modifiable.
        $this->actingAs($student)->post("/cours/{$other->slug}/avis", ['rating' => 5])->assertForbidden();
        $this->post("/cours/{$course->slug}/avis", ['rating' => 6])->assertSessionHasErrors('rating');
        $this->post("/cours/{$course->slug}/avis", ['rating' => 2, 'body' => 'Trop rapide pour moi.'])->assertSessionHas('success');
        $this->post("/cours/{$course->slug}/avis", ['rating' => 4, 'body' => 'Finalement très bien.'])->assertSessionHas('success');
        $this->assertSame(1, \App\Models\Review::where('user_id', $student->id)->where('course_id', $course->id)->count());
        $review = \App\Models\Review::where('user_id', $student->id)->where('course_id', $course->id)->first();
        $this->assertSame(4, $review->rating);
        $expected = round(\App\Models\Review::where('course_id', $course->id)->where('is_hidden', false)->avg('rating'), 1);
        $this->assertEquals($expected, $course->fresh()->rating);
        $this->get("/cours/{$course->slug}")->assertInertia(fn (Assert $page) => $page->where('reviews.mine.rating', 4)
            ->where('reviews.items', fn ($items) => collect($items)->contains('body', 'Finalement très bien.') && ! collect($items)->contains(fn ($r) => isset($r['email']))));

        // Avis sur la plateforme
        $this->post('/avis', ['rating' => 5, 'body' => 'Super plateforme !'])->assertSessionHas('success');
        auth()->logout();
        $this->post('/avis', ['rating' => 5])->assertRedirect('/connexion');
        $this->get('/avis')->assertInertia(fn (Assert $page) => $page->component('Reviews/Index')->where('reviews.data', fn ($d) => collect($d)->contains('body', 'Super plateforme !')));
        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('testimonials')->where('siteRating.count', fn ($c) => $c >= 1));

        // L'administrateur masque : l'avis disparaît du site et de la note du cours.
        $this->actingAs($student)->get('/admin/avis')->assertForbidden();
        $this->actingAs($admin)->get('/admin/avis?filtre=cours')->assertInertia(fn (Assert $page) => $page->component('Admin/Reviews'));
        $this->put("/admin/avis/{$review->id}/visibilite")->assertSessionHas('success');
        $this->assertTrue($review->fresh()->is_hidden);
        $this->get("/cours/{$course->slug}")->assertInertia(fn (Assert $page) => $page->where('reviews.items', fn ($items) => ! collect($items)->contains('id', $review->id)));
        $avg = \App\Models\Review::where('course_id', $course->id)->where('is_hidden', false)->avg('rating');
        $this->assertEquals($avg ? round($avg, 1) : null, $course->fresh()->rating);
        $this->put("/admin/avis/{$review->id}/visibilite");
        $this->assertFalse($review->fresh()->is_hidden);

        // L'auteur peut supprimer son avis, personne d'autre.
        $this->actingAs(User::where('email', 'parent@example.com')->first())->delete("/avis/{$review->id}")->assertForbidden();
        $this->actingAs($student)->delete("/avis/{$review->id}")->assertSessionHas('success');
        $this->assertModelMissing($review);
    }

    public function test_admin_publishes_news_and_changes_settings(): void
    {
        Storage::fake('public');
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();

        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('news', 2));
        $this->actingAs($admin)->post('/admin/actualites', ['title' => 'Fermeture pour la Tabaski', 'body' => 'Le centre sera fermé.', 'is_published' => true, 'cover' => UploadedFile::fake()->image('a.jpg')])->assertSessionHas('success');
        $news = \App\Models\News::where('title', 'Fermeture pour la Tabaski')->firstOrFail();
        $this->post("/admin/actualites/{$news->slug}", ['_method' => 'put', 'title' => 'Fermeture pour la Tabaski', 'body' => 'Fermé lundi et mardi.', 'is_published' => true])->assertSessionHas('success');
        // Une actualité programmée plus tard n'apparaît pas encore.
        $this->post('/admin/actualites', ['title' => 'Plus tard', 'body' => 'x', 'is_published' => true, 'published_at' => now()->addWeek()->format('Y-m-d')]);
        auth()->logout();
        $this->get('/actualites')->assertInertia(fn (Assert $page) => $page->component('News/Index')->where('news.data.0.title', 'Fermeture pour la Tabaski')->where('news.data', fn ($d) => ! collect($d)->contains('title', 'Plus tard')));
        $this->get("/actualites/{$news->slug}")->assertInertia(fn (Assert $page) => $page->where('item.body', 'Fermé lundi et mardi.'));
        $this->get('/actualites/plus-tard')->assertNotFound();

        // Pages légales et réglages
        $this->actingAs($admin)->put('/admin/pages-legales', ['conditions' => 'Article 1 : respecter les autres.', 'confidentialite' => '', 'cookies' => ''])->assertSessionHas('success');
        $this->get('/conditions')->assertInertia(fn (Assert $page) => $page->where('body', 'Article 1 : respecter les autres.'));
        $this->put('/admin/parametres', [
            'contact_address' => 'Mairie de Pikine Nord, Dakar', 'contact_phone' => '33 800 00 00', 'contact_email' => 'contact@exemple.sn',
            'banner' => 'Centre fermé le 25 décembre.', 'registration_open' => false, 'whatsapp_country' => '221', 'ai_enabled' => false, 'ai_monthly_budget_usd' => 10,
        ])->assertSessionHas('success');
        $this->assertFalse(\App\Services\AiAssistant::enabled());
        auth()->logout();
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('banner', 'Centre fermé le 25 décembre.')->where('contact.phone', '33 800 00 00'));
        $this->get('/inscription')->assertInertia(fn (Assert $page) => $page->where('registrationOpen', false));
        $this->post('/inscription', ['account' => 'student', 'name' => 'X', 'email' => 'x@example.com', 'password' => 'motdepasse1', 'password_confirmation' => 'motdepasse1'])->assertForbidden();

        $this->actingAs(User::where('email', 'pape.sy@example.com')->first())->get('/admin/parametres')->assertForbidden();
    }

    public function test_parent_follows_children_and_creates_their_account(): void
    {
        $parent = User::where('email', 'parent@example.com')->firstOrFail();

        $this->post('/connexion', ['email' => 'parent@example.com', 'password' => 'password'])->assertRedirect('/parent');
        $this->get('/parent')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Parent/Dashboard')
            ->where('children.0.name', 'Moussa Diallo')
            ->where('children.0.level', 'Primaire')
            ->where('children.0.goal', 'Devenir médecin')
            ->where('children.0.level_url', '/cours?niveau=primaire')
            ->where('children.0.paths.0.title', 'Bien réussir au primaire'));

        $level = EducationLevel::where('slug', 'college')->firstOrFail();
        $this->post('/parent/enfants', [
            'name' => 'Awa Diallo Junior',
            'email' => 'awa.junior@example.com',
            'password' => 'motdepasse',
            'education_level_id' => $level->id,
            'goal' => 'Ingénieure',
            'relationship' => 'mere',
        ])->assertSessionHas('success');

        $child = User::where('email', 'awa.junior@example.com')->firstOrFail();
        $this->assertSame('student', $child->role);
        $this->assertSame($level->id, $child->education_level_id);
        $this->assertSame('metier', $child->goal_type);
        $this->assertTrue($parent->children()->whereKey($child->id)->exists());

        // Un apprenant n'a pas d'espace parent.
        $this->actingAs($this->learner())->get('/parent')->assertForbidden();
        $this->post('/parent/enfants', [])->assertForbidden();
    }

    public function test_parent_can_register(): void
    {
        $this->post('/inscription', [
            'name' => 'Aissatou Sow',
            'email' => 'aissatou@example.com',
            'password' => 'motdepasse',
            'password_confirmation' => 'motdepasse',
            'account' => 'parent',
        ])->assertRedirect('/parent');
        $this->assertSame('parent', User::where('email', 'aissatou@example.com')->value('role'));
    }

    public function test_student_registers_with_a_goal_and_gets_recommendations(): void
    {
        $lycee = EducationLevel::where('slug', 'lycee')->firstOrFail();
        $this->post('/inscription', [
            'name' => 'Fatou Ndiaye',
            'email' => 'fatou@example.com',
            'password' => 'motdepasse',
            'password_confirmation' => 'motdepasse',
            'account' => 'student',
            'education_level_id' => $lycee->id,
            'goal_type' => 'formation',
            'goal' => 'Préparer une licence d’informatique',
        ])->assertRedirect('/espace');

        $user = User::where('email', 'fatou@example.com')->firstOrFail();
        $this->assertTrue($user->hasLearningProfile());

        // Le parcours qui correspond à l'objectif est proposé en premier.
        $this->get('/espace')->assertInertia(fn (Assert $page) => $page
            ->where('profile.complete', true)
            ->where('suggestedPaths.0.slug', 'preparer-une-licence-dinformatique')
            ->has('recommended.0.reason'));
        $this->get('/parcours')->assertInertia(fn (Assert $page) => $page->where('paths.0.slug', 'preparer-une-licence-dinformatique'));

        // Suivre le parcours inscrit au premier cours non terminé, recommandé comme « étape suivante ».
        $path = LearningPath::where('slug', 'preparer-une-licence-dinformatique')->firstOrFail();
        $first = $path->steps()->orderBy('position')->first()->course;
        $this->post('/parcours/preparer-une-licence-dinformatique/suivre')->assertRedirect();
        $this->assertTrue($user->learningPaths()->whereKey($path->id)->exists());
        $this->assertTrue($user->enrollments()->where('course_id', $first->id)->exists());
        $this->get('/espace')->assertInertia(fn (Assert $page) => $page
            ->where('paths.0.slug', 'preparer-une-licence-dinformatique')
            ->where('paths.0.next.slug', $first->slug));

        $this->delete('/parcours/preparer-une-licence-dinformatique/suivre')->assertRedirect();
        $this->assertFalse($user->learningPaths()->whereKey($path->id)->exists());

        // Un parent n'a ni niveau ni objectif.
        $this->post('/deconnexion');
        $this->post('/inscription', [
            'name' => 'Mamadou Fall', 'email' => 'mamadou@example.com', 'password' => 'motdepasse', 'password_confirmation' => 'motdepasse',
            'account' => 'parent', 'education_level_id' => $lycee->id, 'goal' => 'x',
        ]);
        $this->assertNull(User::where('email', 'mamadou@example.com')->value('education_level_id'));
    }

    public function test_student_updates_profile_and_sees_history(): void
    {
        $user = $this->learner();
        $category = \App\Models\Category::first();
        $level = EducationLevel::where('slug', 'universite')->firstOrFail();

        $this->actingAs($user)->put('/espace/profil', [
            'name' => $user->name,
            'email' => $user->email,
            'education_level_id' => $level->id,
            'goal_type' => 'metier',
            'goal' => 'Devenir comptable',
            'interests' => [$category->id],
        ])->assertSessionHas('success');

        $user->refresh();
        $this->assertSame($level->id, $user->education_level_id);
        $this->assertSame('Devenir comptable', $user->goal);
        $this->assertSame([$category->id], $user->interests);

        $this->get('/espace/profil')->assertInertia(fn (Assert $page) => $page->where('profile.goal', 'Devenir comptable')->has('educationLevels', 6));
        $this->get('/espace/cours')->assertInertia(fn (Assert $page) => $page->has('history.0.courses.0.title'));
    }

    public function test_exam_is_timed_and_open_answers_are_graded_by_the_instructor(): void
    {
        $user = User::factory()->create();
        $course = Course::where('slug', 'programmer-en-python-pas-a-pas')->firstOrFail();
        $exam = $course->lessons()->where('type', 'exam')->firstOrFail();
        $this->actingAs($user)->post("/cours/{$course->slug}/inscription");

        // Les questions restent cachées tant que l'examen n'a pas commencé.
        $this->get("/apprendre/{$course->slug}/{$exam->id}")->assertInertia(fn (Assert $page) => $page
            ->where('quiz.is_exam', true)
            ->where('quiz.started', false)
            ->where('quiz.questions', []));
        $this->post("/lecons/{$exam->id}/quiz", ['answers' => [1 => [1]]])->assertSessionHas('error');
        $this->post("/lecons/{$exam->id}/terminer")->assertSessionHas('error');

        $this->post("/lecons/{$exam->id}/examen")->assertRedirect();
        $this->get("/apprendre/{$course->slug}/{$exam->id}")->assertInertia(fn (Assert $page) => $page
            ->where('quiz.started', true)
            ->where('quiz.duration', 30)
            ->missing('quiz.questions.0.options.0.is_correct'));

        $answers = $this->correctAnswers($exam);
        $open = $exam->questions()->where('type', 'open')->firstOrFail();
        $answers[$open->id] = 'Une boucle répète des instructions tant qu’une condition est vraie.';
        $this->post("/lecons/{$exam->id}/quiz", ['answers' => $answers])->assertSessionHas('success');

        $attempt = \App\Models\QuizAttempt::where('user_id', $user->id)->where('lesson_id', $exam->id)->firstOrFail();
        $this->assertSame('pending', $attempt->status);
        $this->assertNull($attempt->score);

        // Pas de nouvelle copie tant que la précédente n'est pas corrigée.
        $this->post("/lecons/{$exam->id}/examen");
        $this->post("/lecons/{$exam->id}/quiz", ['answers' => $answers])->assertSessionHas('error');

        // Le temps dépassé est refusé.
        $this->travel(40)->minutes();
        $this->post("/lecons/{$exam->id}/examen");
        $this->travel(35)->minutes();
        $attempt->update(['status' => 'graded', 'score' => 0]);
        $this->post("/lecons/{$exam->id}/quiz", ['answers' => $answers])->assertSessionHas('error');
        $attempt->update(['status' => 'pending', 'score' => null]);
        $this->travelBack();

        // Le formateur voit la copie et la corrige.
        $staff = $course->instructor ?? User::where('role', 'admin')->first();
        $this->actingAs($staff)->get('/admin/examens')->assertInertia(fn (Assert $page) => $page->component('Admin/Exams')->where('pendingCount', fn ($n) => $n >= 1));
        $this->put("/admin/examens/{$attempt->id}", ['points' => [$open->id => $open->points], 'feedback' => 'Très bien.'])->assertSessionHas('success');

        $attempt->refresh();
        $this->assertSame('graded', $attempt->status);
        $this->assertSame(100, $attempt->score);
        $this->assertTrue($attempt->passed);
        $this->assertTrue($user->completedLessons()->where('lessons.id', $exam->id)->exists());

        // Un autre apprenant ne peut pas corriger.
        $this->actingAs($this->learner())->put("/admin/examens/{$attempt->id}", ['points' => []])->assertForbidden();
    }

    public function test_instructor_publishes_documents_td_and_open_questions(): void
    {
        Storage::fake('public');
        $this->actingAs(User::where('role', 'admin')->first());
        $level = EducationLevel::where('slug', 'universite')->firstOrFail();

        $this->post('/admin/cours', [
            'title' => 'Méthodologie de la thèse',
            'summary' => 'Rédiger et soutenir sa thèse.',
            'category_id' => \App\Models\Category::first()->id,
            'education_level_id' => $level->id,
            'level' => 'avance',
            'price' => 0,
            'status' => 'published',
            'pass_mark' => 50,
            'modules' => [[
                'title' => 'Bases',
                'lessons' => [
                    [
                        'title' => 'Plan de la thèse', 'type' => 'text', 'kind' => 'cours', 'duration' => 10,
                        'summary' => 'Introduction, chapitres, conclusion.',
                        'uploads' => [UploadedFile::fake()->create('plan.pdf', 200, 'application/pdf'), UploadedFile::fake()->image('schema.png')],
                        'links' => [['title' => 'Vidéo d’introduction', 'url' => 'https://www.youtube.com/watch?v=abc123']],
                    ],
                    ['title' => 'TD : rédiger une problématique', 'type' => 'text', 'kind' => 'td', 'duration' => 20],
                    [
                        'title' => 'Examen final', 'type' => 'exam', 'duration' => 20,
                        'questions' => [
                            ['question' => 'Combien de chapitres au minimum ?', 'type' => 'single', 'points' => 2,
                                'options' => [['label' => 'Un', 'is_correct' => false], ['label' => 'Trois', 'is_correct' => true]]],
                            ['question' => 'Expliquez ce qu’est une problématique.', 'type' => 'open', 'points' => 4],
                        ],
                    ],
                ],
            ]],
        ])->assertSessionHasNoErrors();

        $course = Course::where('title', 'Méthodologie de la thèse')->firstOrFail();
        $this->assertSame($level->id, $course->education_level_id);
        [$first, $td, $exam] = $course->lessons()->get()->all();

        $this->assertSame('td', $td->kind);
        $this->assertSame('Introduction, chapitres, conclusion.', $first->summary);
        $docs = $first->documents()->orderBy('position')->get();
        $this->assertSame(['pdf', 'image', 'video'], $docs->pluck('type')->all());
        Storage::disk('public')->assertExists($docs[0]->path);
        $this->assertSame(['single', 'open'], $exam->questions()->pluck('type')->all());

        // Une question à choix sans bonne réponse est refusée.
        $this->put("/admin/cours/{$course->slug}", [
            ...$course->only(['title', 'summary', 'category_id', 'education_level_id', 'level', 'price', 'status', 'pass_mark']),
            'modules' => [['title' => 'Bases', 'lessons' => [[
                'title' => 'Quiz', 'type' => 'quiz', 'duration' => 5,
                'questions' => [['question' => 'Q ?', 'type' => 'single', 'points' => 1, 'options' => [['label' => 'A', 'is_correct' => false], ['label' => 'B', 'is_correct' => false]]]],
            ]]]],
        ])->assertSessionHasErrors();

        // Un fichier non autorisé est refusé.
        $this->put("/admin/cours/{$course->slug}", [
            ...$course->only(['title', 'summary', 'category_id', 'education_level_id', 'level', 'price', 'status', 'pass_mark']),
            'modules' => [['title' => 'Bases', 'lessons' => [[
                'title' => 'Leçon', 'type' => 'text', 'duration' => 5,
                'uploads' => [UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')],
            ]]]],
        ])->assertSessionHasErrors();

        // L'apprenant voit le résumé et les documents.
        $student = User::factory()->create();
        $this->actingAs($student)->post("/cours/{$course->slug}/inscription");
        $this->get("/apprendre/{$course->slug}/{$first->id}")->assertInertia(fn (Assert $page) => $page
            ->where('lesson.summary', 'Introduction, chapitres, conclusion.')
            ->has('lesson.documents', 3));
    }

    public function test_admin_manages_levels_and_paths(): void
    {
        $this->actingAs(User::where('role', 'admin')->first());

        $this->post('/admin/niveaux', ['name' => 'Doctorat', 'ages' => '25 ans et plus', 'color' => '#334455'])->assertSessionHas('success');
        $level = EducationLevel::where('name', 'Doctorat')->firstOrFail();
        $this->assertSame('doctorat', $level->slug);

        $courses = Course::published()->take(2)->pluck('id');
        $this->post('/admin/parcours', [
            'title' => 'Devenir chercheur',
            'summary' => 'Du master au doctorat.',
            'goal_type' => 'metier',
            'keywords' => 'recherche, thèse, doctorat',
            'education_level_id' => $level->id,
            'color' => '#1F6F4A',
            'status' => 'published',
            'steps' => [['course_id' => $courses[0]], ['course_id' => $courses[1], 'note' => 'Après le master']],
        ])->assertRedirect();

        $path = LearningPath::where('title', 'Devenir chercheur')->firstOrFail();
        $this->assertSame($courses->all(), $path->steps()->orderBy('position')->pluck('course_id')->all());
        $this->get("/parcours/{$path->slug}")->assertOk()->assertInertia(fn (Assert $page) => $page->component('Paths/Show'));

        $this->delete("/admin/niveaux/{$level->id}")->assertSessionHas('success');

        // Les parcours sont réservés à l'administration.
        $instructor = User::where('role', 'instructor')->first();
        $this->actingAs($instructor)->get('/admin/parcours')->assertForbidden();
    }

    public function test_ai_assistant_generates_content_for_review(): void
    {
        $instructor = User::where('role', 'instructor')->first();
        $payload = ['mode' => 'qcm', 'course_title' => 'Python', 'lesson_title' => 'Les boucles', 'content' => 'for et while', 'count' => 2];

        // Sans clé, l'assistant est désactivé.
        config(['lms.ai.enabled' => true, 'lms.ai.api_key' => null]);
        $this->actingAs($instructor)->postJson('/admin/ia/generer', $payload)->assertStatus(422);

        config(['lms.ai.api_key' => 'test-key', 'lms.ai.monthly_budget_usd' => 1]);
        $this->app->instance(AiAssistant::class, new class extends AiAssistant
        {
            protected function call(string $system, array $content, array $schema): array
            {
                return [
                    'text' => json_encode(['questions' => [
                        ['question' => 'Quelle boucle répète tant qu’une condition est vraie ?', 'type' => 'single', 'points' => 1, 'explanation' => '', 'options' => [
                            ['label' => 'while', 'is_correct' => true], ['label' => 'if', 'is_correct' => false],
                        ]],
                    ]]),
                    'input_tokens' => 100_000,
                    'output_tokens' => 50_000,
                ];
            }
        });

        $this->postJson('/admin/ia/generer', $payload)->assertOk()->assertJsonPath('result.questions.0.options.0.label', 'while');
        $generation = AiGeneration::firstOrFail();
        $this->assertSame($instructor->id, $generation->user_id);
        $this->assertEqualsWithDelta(1.4, (float) $generation->cost_usd, 0.001);

        // Budget du mois dépassé (1,40 $ > 1 $) : plus de génération.
        $this->postJson('/admin/ia/generer', $payload)->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'budget'));

        // Les apprenants n'y ont pas accès.
        $this->actingAs($this->learner())->postJson('/admin/ia/generer', $payload)->assertForbidden();
    }

    public function test_teacher_invites_by_whatsapp_and_shares_the_class_link(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $teacher = User::where('email', 'pape.sy@example.com')->firstOrFail();
        $course = \App\Models\Course::where('join_code', 'NOEL25')->firstOrFail();

        $this->assertSame('221771234567', \App\Support\WhatsApp::normalize('77 123 45 67'));
        $this->assertSame('33612345678', \App\Support\WhatsApp::normalize('+33 6 12 34 56 78'));
        $this->assertNull(\App\Support\WhatsApp::normalize('12'));

        // E-mails et numéros mélangés : l'e-mail part tout de suite, le numéro attend le clic du maître.
        $this->actingAs($teacher)->post("/admin/cours/{$course->slug}/invitations", ['emails' => "nouvel.eleve@example.com\n77 123 45 67"])
            ->assertSessionHasNoErrors();
        \Illuminate\Support\Facades\Notification::assertSentOnDemandTimes(\App\Notifications\CourseInvitationNotification::class, 1);
        $invitation = \App\Models\CourseInvitation::where('phone', '221771234567')->firstOrFail();
        $this->assertNull($invitation->email);

        $this->actingAs($teacher)->get("/admin/cours/{$course->slug}/classe")->assertInertia(fn ($page) => $page
            ->where('course.share_whatsapp', fn ($url) => str_starts_with($url, 'https://wa.me/?text=') && str_contains(urldecode($url), '/rejoindre/NOEL25'))
            ->where('invitations', fn ($list) => collect($list)->contains(fn ($i) => $i['email'] === '+221 77 123 45 67' && str_starts_with($i['whatsapp'], 'https://wa.me/221771234567?text=') && str_contains(urldecode($i['whatsapp']), $invitation->token)))
            ->where('students', fn ($list) => collect($list)->contains(fn ($s) => $s['whatsapp'] && str_starts_with($s['whatsapp'], 'https://wa.me/221770000001') && $s['guardians'][0]['whatsapp'] !== null)));

        // Un invalide est refusé.
        $this->actingAs($teacher)->post("/admin/cours/{$course->slug}/invitations", ['emails' => 'abc'])->assertSessionHasErrors('emails');

        // L'élève qui reçoit le lien sur WhatsApp crée son compte puis accepte ; son numéro est enregistré.
        $newcomer = User::factory()->create(['role' => User::ROLE_STUDENT, 'phone' => null]);
        $this->actingAs($newcomer)->get("/invitations/{$invitation->token}")->assertInertia(fn ($page) => $page->where('invitation.mine', true));
        $this->actingAs($newcomer)->post("/invitations/{$invitation->token}/accepter")->assertRedirect("/classe/{$course->slug}");
        $this->assertTrue($course->students()->whereKey($newcomer->id)->exists());
        $this->assertSame('+221771234567', $newcomer->fresh()->phone);
        // Le lien déjà utilisé ne sert pas à un autre.
        $other = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $this->actingAs($other)->post("/invitations/{$invitation->token}/accepter")->assertForbidden();

        // Le lien de la classe partagé dans un groupe : page de confirmation puis inscription.
        $this->actingAs($other)->get('/rejoindre/noel25')->assertInertia(fn ($page) => $page->component('Classroom/Join')->where('course.code', 'NOEL25'));
        $this->actingAs($other)->post('/rejoindre', ['code' => 'NOEL25'])->assertRedirect("/classe/{$course->slug}");
        $this->actingAs($other)->get('/rejoindre/NOEL25')->assertRedirect("/classe/{$course->slug}");

        // Un visiteur sans compte est renvoyé vers la connexion, puis revient sur le lien.
        auth()->logout();
        $this->get('/rejoindre/NOEL25')->assertRedirect('/connexion');

        // Le numéro d'un élève n'est pas montré à un autre élève dans les messages.
        $child = User::where('email', 'eleve@example.com')->firstOrFail();
        $this->actingAs($child)->get("/espace/messages?avec={$teacher->id}")->assertInertia(fn ($page) => $page->where('partner.whatsapp', null));
        $this->actingAs($teacher)->get("/admin/messages?avec={$child->id}")->assertInertia(fn ($page) => $page->where('partner.whatsapp', fn ($u) => str_starts_with($u, 'https://wa.me/221770000001')));
    }

    public function test_class_members_and_domain_followers_are_alerted(): void
    {
        \Illuminate\Support\Facades\Http::fake(['graph.facebook.com/*' => \Illuminate\Support\Facades\Http::response(['messages' => [['id' => 'wamid.1']]])]);
        $teacher = User::where('email', 'pape.sy@example.com')->firstOrFail();
        $course = \App\Models\Course::where('join_code', 'NOEL25')->firstOrFail();
        $child = User::where('email', 'eleve@example.com')->firstOrFail();
        $parent = User::where('email', 'parent@example.com')->firstOrFail();
        $child->notifications()->delete();

        // Sans clés Meta : alerte dans l'espace et par e-mail, rien sur WhatsApp.
        \Illuminate\Support\Facades\Notification::fake();
        $this->actingAs($teacher)->post("/admin/cours/{$course->slug}/travaux", ['title' => 'TD des fractions', 'kind' => 'td', 'due_at' => now()->addDays(3)->format('Y-m-d H:i')])->assertSessionHasNoErrors();
        \Illuminate\Support\Facades\Notification::assertSentTo($child, \App\Notifications\LmsAlert::class, fn ($n, $channels) => $n->type === 'travail' && $channels === ['database', 'mail'] && str_contains($n->title, 'TD'));
        \Illuminate\Support\Facades\Notification::assertSentTo($parent, \App\Notifications\LmsAlert::class, fn ($n, $channels) => ! in_array(\App\Notifications\Channels\WhatsAppChannel::class, $channels, true));
        \Illuminate\Support\Facades\Notification::assertNotSentTo($teacher, \App\Notifications\LmsAlert::class);

        // Avec les clés : WhatsApp seulement pour le parent, qui a donné son accord.
        config(['lms.whatsapp.token' => 'test-token', 'lms.whatsapp.phone_number_id' => '123']);
        $this->actingAs($teacher)->post("/admin/cours/{$course->slug}/travaux", ['title' => 'Exercice bonus', 'kind' => 'exercice'])->assertSessionHasNoErrors();
        \Illuminate\Support\Facades\Notification::assertSentTo($parent, \App\Notifications\LmsAlert::class, fn ($n, $channels) => $n->whatsappParams[1] === 'Exercice « Exercice bonus »' && in_array(\App\Notifications\Channels\WhatsAppChannel::class, $channels, true));
        \Illuminate\Support\Facades\Notification::assertSentTo($child, \App\Notifications\LmsAlert::class, fn ($n, $channels) => $n->whatsappParams[1] === 'Exercice « Exercice bonus »' && ! in_array(\App\Notifications\Channels\WhatsAppChannel::class, $channels, true));

        // Le canal appelle bien la Cloud API avec un modèle approuvé.
        (new \App\Notifications\Channels\WhatsAppChannel)->send($parent, new \App\Notifications\LmsAlert('travail', 't', 'b', 'https://exemple.sn/x', [$course->title, 'TD « A »', '3 janv.']));
        \Illuminate\Support\Facades\Http::assertSent(fn ($r) => str_contains($r->url(), '/123/messages') && $r['to'] === '221770000002'
            && $r['template']['name'] === 'nouveau_travail' && count($r['template']['components'][0]['parameters']) === 5);

        // Une nouvelle leçon ajoutée au cours déjà publié prévient aussi la classe.
        \Illuminate\Support\Facades\Notification::fake();
        $modules = $course->modules()->with('lessons')->get()->map(fn ($m) => ['id' => $m->id, 'title' => $m->title, 'lessons' => $m->lessons->map(fn ($l) => [
            'id' => $l->id, 'title' => $l->title, 'type' => $l->type, 'kind' => $l->kind, 'duration' => $l->duration_minutes, 'content' => $l->content ?? 'x', 'video_url' => $l->video_url,
        ])->all()])->all();
        $modules[0]['lessons'][] = ['title' => 'TP : la balance de Noël', 'type' => 'text', 'kind' => 'tp', 'duration' => 20, 'content' => 'Peser des objets.'];
        $this->actingAs($teacher)->put("/admin/cours/{$course->slug}", [
            ...$course->only(['title', 'summary', 'category_id', 'education_level_id', 'level', 'price', 'status', 'pass_mark', 'visibility', 'program']),
            'modules' => $modules,
        ])->assertSessionHasNoErrors();
        \Illuminate\Support\Facades\Notification::assertSentTo($child, \App\Notifications\LmsAlert::class, fn ($n) => $n->type === 'lecon' && str_contains($n->body, 'TP « TP : la balance de Noël »'));

        // Un nouveau cours publié dans le catalogue prévient ceux qui suivent ce domaine.
        $learner = User::where('email', 'apprenant@example.com')->firstOrFail();
        $category = \App\Models\Category::first();
        $learner->update(['interests' => [$category->id]]);
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $this->actingAs($admin)->post('/admin/cours', [
            'title' => 'Un cours tout neuf', 'summary' => 'Nouveau.', 'category_id' => $category->id,
            'level' => 'debutant', 'price' => 0, 'status' => 'published', 'pass_mark' => 50, 'visibility' => 'public', 'program' => 'cours',
            'modules' => [['title' => 'M1', 'lessons' => [['title' => 'L1', 'type' => 'text', 'duration' => 5, 'content' => 'x']]]],
        ])->assertSessionHasNoErrors();
        \Illuminate\Support\Facades\Notification::assertSentTo($learner, \App\Notifications\LmsAlert::class, fn ($n) => $n->type === 'cours' && str_contains($n->title, 'Un cours tout neuf'));

        // Page des notifications et accord WhatsApp dans le profil.
        $alert = new \App\Notifications\LmsAlert('travail', 'Devoir à faire : test', 'Corps', 'https://exemple.sn');
        $child->notifications()->create(['id' => (string) \Illuminate\Support\Str::uuid(), 'type' => $alert::class, 'data' => $alert->toArray($child)]);
        $this->actingAs($child)->get('/espace')->assertInertia(fn ($page) => $page->where('unreadNotifications', 1));
        $this->actingAs($child)->get('/espace/notifications')->assertInertia(fn ($page) => $page->component('Notifications')->where('items.0.title', 'Devoir à faire : test'));
        $this->assertSame(0, $child->unreadNotifications()->count());

        $this->actingAs($child)->put('/espace/profil', ['name' => $child->name, 'email' => $child->email, 'phone' => '', 'whatsapp_opt_in' => true])->assertSessionHasErrors('whatsapp_opt_in');
        $this->actingAs($child)->put('/espace/profil', ['name' => $child->name, 'email' => $child->email, 'phone' => '77 000 00 01', 'whatsapp_opt_in' => true, 'notify_email' => false])->assertSessionHasNoErrors();
        $child->refresh();
        $this->assertTrue($child->whatsapp_opt_in);
        $this->assertNotNull($child->whatsapp_opt_in_at);
        $this->assertFalse($child->notify_email);
    }

    public function test_teacher_runs_a_private_class_like_classroom(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $teacher = User::where('email', 'pape.sy@example.com')->firstOrFail();

        // Le maître crée une classe privée de préparation d'examen : il la publie lui-même.
        $this->actingAs($teacher)->post('/admin/cours', [
            'title' => 'Préparer l’examen de fin d’année',
            'summary' => 'Révisions et examens blancs en ligne.',
            'category_id' => \App\Models\Category::first()->id,
            'level' => 'debutant', 'price' => 0, 'status' => 'published', 'pass_mark' => 50,
            'visibility' => 'classe', 'program' => 'examen', 'starts_on' => '2027-05-01', 'ends_on' => '2027-06-15',
            'modules' => [['title' => 'Semaine 1', 'lessons' => [['title' => 'QCM 1', 'type' => 'quiz', 'duration' => 10,
                'questions' => [['question' => '2 + 2 ?', 'type' => 'single', 'points' => 1, 'options' => [['label' => '4', 'is_correct' => true], ['label' => '5', 'is_correct' => false]]]]]]]],
        ])->assertSessionHasNoErrors();
        $course = Course::where('title', 'Préparer l’examen de fin d’année')->firstOrFail();
        $this->assertSame('published', $course->status);
        $this->assertSame('examen', $course->program);
        $this->assertNotNull($course->join_code);

        // Invisible dans le catalogue et pour un inconnu.
        $this->get('/cours?q=examen de fin')->assertInertia(fn (Assert $page) => $page->where('courses.total', 0));
        $stranger = User::factory()->create();
        $this->actingAs($stranger)->get("/cours/{$course->slug}")->assertNotFound();
        $this->post("/cours/{$course->slug}/inscription")->assertForbidden();

        // Invitations par e-mail.
        $invited = User::factory()->create(['email' => 'binta@example.com']);
        $this->actingAs($teacher)->post("/admin/cours/{$course->slug}/invitations", ['emails' => "binta@example.com, nouveau@example.com\npas-un-mail"])->assertSessionHasErrors('emails');
        $this->post("/admin/cours/{$course->slug}/invitations", ['emails' => "binta@example.com, nouveau@example.com"])->assertSessionHas('success');
        \Illuminate\Support\Facades\Notification::assertSentOnDemandTimes(\App\Notifications\CourseInvitationNotification::class, 2);

        // Travaux avec date limite, dates limites du programme, annonce.
        $this->post("/admin/cours/{$course->slug}/travaux", ['title' => 'TD : sujets 2025', 'kind' => 'td', 'instructions' => 'Traitez le sujet 1.', 'due_at' => now()->addDays(3)->format('Y-m-d H:i')])->assertSessionHas('success');
        $quiz = $course->lessons()->first();
        $this->put("/admin/cours/{$course->slug}/dates-limites", ['deadlines' => [$quiz->id => now()->addDays(5)->format('Y-m-d H:i')]])->assertSessionHas('success');
        $this->assertNotNull($quiz->fresh()->due_at);
        $this->post("/admin/cours/{$course->slug}/annonces", ['body' => 'Examen blanc samedi à 9 h.'])->assertSessionHas('success');
        $this->get("/admin/cours/{$course->slug}/classe")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Classroom')
            ->has('invitations', 2)
            ->has('assignments', 1)
            ->where('assignments.0.kind_label', 'TD')
            ->has('lessons', 1));

        // L'élève voit l'invitation, l'accepte et entre dans la classe.
        $invitation = \App\Models\CourseInvitation::where('email', 'binta@example.com')->firstOrFail();
        $this->actingAs($invited)->get('/espace')->assertInertia(fn (Assert $page) => $page->where('invitations.0.course', $course->title));
        $this->actingAs($stranger)->post("/invitations/{$invitation->token}/accepter")->assertForbidden();
        $this->actingAs($invited)->get("/invitations/{$invitation->token}")->assertOk()->assertInertia(fn (Assert $page) => $page->component('Classroom/Invitation')->where('invitation.mine', true));
        $this->post("/invitations/{$invitation->token}/accepter")->assertRedirect("/classe/{$course->slug}");
        $this->assertTrue($invited->enrollments()->where('course_id', $course->id)->exists());
        $this->get("/classe/{$course->slug}")->assertInertia(fn (Assert $page) => $page
            ->component('Classroom/Show')
            ->where('announcements.0.body', 'Examen blanc samedi à 9 h.')
            ->has('work', 2)
            ->where('work.0.label', 'TD'));
        $this->get("/apprendre/{$course->slug}/{$quiz->id}")->assertInertia(fn (Assert $page) => $page->where('lesson.due', fn ($d) => filled($d)));

        // Rejoindre avec le code de la classe.
        $this->actingAs($stranger)->post('/rejoindre', ['code' => 'MAUVAIS'])->assertSessionHasErrors('code');
        $this->post('/rejoindre', ['code' => strtolower($course->join_code)])->assertRedirect("/classe/{$course->slug}");
        $this->assertTrue($stranger->enrollments()->where('course_id', $course->id)->exists());

        // Un autre formateur n'a pas accès à la classe.
        $this->actingAs(User::where('email', 'awa.diop@example.com')->first())->get("/admin/cours/{$course->slug}/classe")->assertForbidden();

        // Le maître retire un élève.
        $this->actingAs($teacher)->delete("/admin/cours/{$course->slug}/eleves/{$stranger->id}")->assertSessionHas('success');
        $this->assertFalse($stranger->enrollments()->where('course_id', $course->id)->exists());
    }

    public function test_students_and_parents_write_to_the_teacher(): void
    {
        $teacher = User::where('email', 'pape.sy@example.com')->firstOrFail();
        $child = User::where('email', 'eleve@example.com')->firstOrFail();
        $parent = User::where('email', 'parent@example.com')->firstOrFail();
        $other = User::where('email', 'awa.diop@example.com')->firstOrFail();

        // La classe de démonstration : l'élève y est inscrit, l'apprenante a une invitation en attente.
        $this->actingAs($this->learner())->get('/espace')->assertInertia(fn (Assert $page) => $page->has('invitations', 1));
        $this->actingAs($child)->get('/espace')->assertInertia(fn (Assert $page) => $page->where('classes.0.title', 'Révisions de Noël : maths CM1'));

        $this->actingAs($child)->post('/messages', ['recipient_id' => $teacher->id, 'body' => 'Merci pour le TD !'])->assertRedirect("/espace/messages?avec={$teacher->id}");
        $this->post('/messages', ['recipient_id' => $other->id, 'body' => 'Bonjour'])->assertForbidden();

        $this->actingAs($parent)->get("/espace/messages?avec={$teacher->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Messages')
            ->where('partner.can_reply', true)
            ->has('thread', 2));
        $this->assertSame(0, \App\Models\Message::where('recipient_id', $parent->id)->whereNull('read_at')->count());

        $this->actingAs($teacher)->get('/admin/messages')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('layout', 'admin')
            ->where('unreadMessages', 4) // 3 messages privés + 1 dans le groupe de la classe
            ->has('conversations', 2)
            ->where('groups.0.unread', 1));
        $this->post('/messages', ['recipient_id' => $child->id, 'body' => 'Oui, le QCM compte.'])->assertRedirect("/admin/messages?avec={$child->id}");
        $this->post('/messages', ['recipient_id' => $this->learner()->id, 'body' => 'Bonjour'])->assertForbidden();

        // Groupe de la classe : le maître et ses élèves, avec photos et fichiers, « vu par ».
        Storage::fake('local');
        $course = Course::where('join_code', 'NOEL25')->firstOrFail();
        $this->get("/admin/messages?classe={$course->slug}")->assertInertia(fn (Assert $page) => $page
            ->where('group.slug', $course->slug)->has('thread', 3)->where('thread.1.author', 'Moussa Diallo')->where('unreadMessages', 3));
        $this->post('/messages', ['group' => $course->slug, 'body' => 'Voici la fiche.', 'file' => UploadedFile::fake()->image('fiche.jpg')])
            ->assertRedirect("/admin/messages?classe={$course->slug}");
        $message = \App\Models\Message::where('is_group', true)->latest('id')->firstOrFail();
        Storage::disk('local')->assertExists($message->attachment_path);
        $this->get("/messages/{$message->id}/fichier")->assertOk();

        $this->actingAs($child)->get("/espace/messages?classe={$course->slug}")->assertInertia(fn (Assert $page) => $page
            ->where('thread.3.file.image', true)->where('thread.3.body', 'Voici la fiche.'));
        $this->actingAs($child)->get("/messages/{$message->id}/fichier")->assertOk();
        $this->actingAs($teacher)->get("/admin/messages?classe={$course->slug}")->assertInertia(fn (Assert $page) => $page->where('thread.3.seen_by', 1));

        // Hors de la classe : ni le groupe ni le fichier ; pas de fichier dangereux.
        $stranger = $this->learner();
        $this->actingAs($stranger)->get("/espace/messages?classe={$course->slug}")->assertForbidden();
        $this->actingAs($stranger)->get("/messages/{$message->id}/fichier")->assertForbidden();
        $this->actingAs($stranger)->post('/messages', ['group' => $course->slug, 'body' => 'Salut'])->assertForbidden();
        $this->actingAs($child)->post('/messages', ['group' => $course->slug, 'file' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')])->assertSessionHasErrors('file');

        // Messages privés : double coche bleue quand c'est lu.
        $this->actingAs($child)->post('/messages', ['recipient_id' => $teacher->id, 'body' => 'Merci !']);
        $this->actingAs($child)->get("/espace/messages?avec={$teacher->id}")->assertInertia(fn (Assert $page) => $page->where('thread', fn ($t) => collect($t)->last()['read'] === false));
        $this->actingAs($teacher)->get("/admin/messages?avec={$child->id}");
        $this->actingAs($child)->get("/espace/messages?avec={$teacher->id}")->assertInertia(fn (Assert $page) => $page->where('thread', fn ($t) => collect($t)->last()['read'] === true));
    }
}
