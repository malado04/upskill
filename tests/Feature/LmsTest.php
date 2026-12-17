<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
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
        foreach (['/livres', '/conditions', '/confidentialite', '/cookies'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->actingAs($this->learner());
        foreach (['/espace/cours', '/espace/devoirs', '/espace/certificats', '/espace/profil', '/espace/livres', '/espace/messages'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->actingAs(User::where('role', 'admin')->first());
        foreach (['/admin', '/admin/cours', '/admin/categories', '/admin/devoirs', '/admin/certificats', '/admin/apprenants', '/admin/staff', '/admin/niveaux', '/admin/calendrier', '/admin/livres', '/admin/messages', '/admin/revenus', '/admin/pages', '/admin/parametres'] as $url) {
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

    public function test_catalogue_covers_every_cycle_and_searches_categories(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('cycles', 6));

        $this->get('/cours?cycle=elementaire&classe=cm1')->assertInertia(fn (Assert $page) => $page
            ->where('courses.total', 2)
            ->has('cycles', 6));

        $this->get('/cours?cycle=prescolaire')->assertInertia(fn (Assert $page) => $page
            ->where('courses.data.0.grade', 'Grande section'));

        // La recherche trouve aussi la catégorie (reprise d'upskill) et la classe.
        $this->get('/cours?q=Marketing')->assertInertia(fn (Assert $page) => $page
            ->where('courses.data.0.category', 'Marketing'));
        $this->get('/cours?q=Terminale')->assertInertia(fn (Assert $page) => $page
            ->where('courses.data.0.grade', 'Terminale'));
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

    public function test_parent_follows_children_and_creates_their_account(): void
    {
        $parent = User::where('email', 'parent@example.com')->firstOrFail();

        $this->post('/connexion', ['email' => 'parent@example.com', 'password' => 'password'])->assertRedirect('/parent');
        $this->get('/parent')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Parent/Dashboard')
            ->where('children.0.name', 'Moussa Diallo')
            ->where('children.0.grade', 'CM1'));

        $grade = \App\Models\Grade::where('name', '6e')->firstOrFail();
        $this->post('/parent/enfants', [
            'name' => 'Awa Diallo Junior',
            'email' => 'awa.junior@example.com',
            'password' => 'motdepasse',
            'grade_id' => $grade->id,
            'relationship' => 'mere',
        ])->assertSessionHas('success');

        $child = User::where('email', 'awa.junior@example.com')->firstOrFail();
        $this->assertSame('student', $child->role);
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

    public function test_admin_manages_classes_years_and_quiz_questions(): void
    {
        $this->actingAs(User::where('role', 'admin')->first());
        $cycle = \App\Models\Cycle::where('slug', 'superieur')->firstOrFail();

        $this->post("/admin/niveaux/{$cycle->id}/classes", ['name' => 'Doctorat'])->assertSessionHas('success');
        $this->assertDatabaseHas('grades', ['cycle_id' => $cycle->id, 'name' => 'Doctorat']);

        $this->post('/admin/annees', ['name' => '2027-2028', 'starts_on' => '2027-10-01', 'ends_on' => '2028-07-31'])->assertSessionHas('success');
        $year = \App\Models\AcademicYear::where('name', '2027-2028')->firstOrFail();
        $this->put("/admin/annees/{$year->id}/courante")->assertSessionHas('success');
        $this->assertSame(1, \App\Models\AcademicYear::where('is_current', true)->count());
        $this->assertTrue($year->fresh()->is_current);

        $grade = $cycle->grades()->where('name', 'Doctorat')->first();
        $this->post('/admin/cours', [
            'title' => 'Méthodologie de la thèse',
            'summary' => 'Rédiger et soutenir sa thèse.',
            'category_id' => \App\Models\Category::first()->id,
            'cycle_id' => $cycle->id,
            'grade_id' => $grade->id,
            'level' => 'avance',
            'price' => 0,
            'status' => 'published',
            'pass_mark' => 50,
            'modules' => [[
                'title' => 'Bases',
                'lessons' => [[
                    'title' => 'Quiz', 'type' => 'quiz', 'duration' => 5,
                    'questions' => [[
                        'question' => 'Combien de chapitres au minimum ?', 'type' => 'single', 'points' => 2,
                        'options' => [['label' => 'Un', 'is_correct' => false], ['label' => 'Trois', 'is_correct' => true]],
                    ]],
                ]],
            ]],
        ])->assertSessionHasNoErrors();

        $course = Course::where('title', 'Méthodologie de la thèse')->firstOrFail();
        $this->assertSame($grade->id, $course->grade_id);
        $question = $course->lessons()->first()->questions()->with('options')->first();
        $this->assertSame(2, $question->points);
        $this->assertSame('Trois', $question->options->firstWhere('is_correct', true)->label);

        // Une classe d'un autre cycle est refusée.
        $other = \App\Models\Grade::where('name', 'CM1')->first();
        $this->put("/admin/cours/{$course->slug}", [...$course->only(['title', 'summary', 'category_id', 'level', 'price', 'status', 'pass_mark']), 'cycle_id' => $cycle->id, 'grade_id' => $other->id])
            ->assertSessionHasErrors('grade_id');
    }
}
