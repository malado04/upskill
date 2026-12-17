<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use Database\Seeders\CatalogueSeeder;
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
        $this->seed(CatalogueSeeder::class);
    }

    private function learner(): User
    {
        return User::where('email', 'apprenant@example.com')->first();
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
        $this->get('/cours')->assertInertia(fn (Assert $page) => $page->component('Courses/Index')->where('courses.total', 8));
        $this->get('/cours/premiers-secours')->assertNotFound();
        $this->get('/cours?categories[]=numerique')->assertInertia(fn (Assert $page) => $page->where('courses.total', 3));
        $this->get('/cours?prix[]=payant')->assertInertia(fn (Assert $page) => $page->where('courses.total', 1));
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
            $response = $this->post("/lecons/{$lesson->id}/terminer");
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
        foreach (['/admin', '/admin/cours', '/admin/categories', '/admin/devoirs', '/admin/certificats', '/admin/apprenants', '/admin/staff', '/admin/calendrier', '/admin/livres', '/admin/messages', '/admin/revenus', '/admin/pages', '/admin/parametres'] as $url) {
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
            ->assertInertia(fn (Assert $page) => $page->where('courses.total', 1));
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
}
