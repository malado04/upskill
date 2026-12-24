<?php

use App\Http\Controllers\Admin\CourseController as AdminCourseController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ManageController;
use App\Http\Controllers\Admin\AiController;
use App\Http\Controllers\Admin\ClassroomController as AdminClassroomController;
use App\Http\Controllers\Admin\ExamController;
use App\Http\Controllers\Admin\LevelController;
use App\Http\Controllers\Admin\PathController as AdminPathController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LearnController;
use App\Http\Controllers\LearnerController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ParentController;
use App\Http\Controllers\PathController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Site public
Route::get('/', HomeController::class)->name('home');
Route::get('/cours', [CourseController::class, 'index'])->name('courses.index');
Route::get('/cours/{course}', [CourseController::class, 'show'])->name('courses.show');
Route::get('/parcours', [PathController::class, 'index'])->name('paths.index');
Route::get('/parcours/{path}', [PathController::class, 'show'])->name('paths.show');
Route::get('/verifier-certificat/{code?}', [CertificateController::class, 'verify'])->middleware('throttle:30,1')->name('certificates.verify');
Route::redirect('/espace/livres', '/livres');
Route::get('/livres', [\App\Http\Controllers\BookController::class, 'index'])->name('ebooks');
Route::get('/livres/{book}', [\App\Http\Controllers\BookController::class, 'show'])->name('books.show');
Route::get('/livres/{book}/fichier', [\App\Http\Controllers\BookController::class, 'file'])->middleware('auth')->name('books.file');
Route::get('/soutien-scolaire', [\App\Http\Controllers\TutoringController::class, 'show'])->name('tutoring.show');
Route::post('/soutien-scolaire', [\App\Http\Controllers\TutoringController::class, 'store'])->middleware('throttle:5,1')->name('tutoring.store');
Route::get('/avis', [\App\Http\Controllers\ReviewController::class, 'index'])->name('reviews.index');
Route::get('/actualites', [\App\Http\Controllers\NewsController::class, 'index'])->name('news.index');
Route::get('/actualites/{news}', [\App\Http\Controllers\NewsController::class, 'show'])->name('news.show');
foreach (['conditions' => 'Conditions d’utilisation', 'confidentialite' => 'Politique de confidentialité', 'cookies' => 'Politique des cookies'] as $slug => $title) {
    Route::get("/{$slug}", fn () => Inertia::render('Legal', ['title' => $title, 'body' => \App\Models\Setting::get("legal_{$slug}")]))->name("legal.{$slug}");
}

// Authentification
Route::middleware('guest')->group(function () {
    Route::get('/connexion', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/connexion', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/inscription', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/inscription', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/mot-de-passe-oublie', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/mot-de-passe-oublie', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/nouveau-mot-de-passe/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/nouveau-mot-de-passe', [PasswordResetController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
});
Route::post('/deconnexion', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Espace apprenant
Route::middleware('auth')->group(function () {
    Route::get('/espace', DashboardController::class)->name('dashboard');
    Route::get('/espace/cours', [LearnerController::class, 'courses'])->name('learner.courses');
    Route::get('/espace/devoirs', [LearnerController::class, 'assignments'])->name('learner.assignments');
    Route::post('/espace/devoirs/{assignment}', [LearnerController::class, 'submitAssignment'])->name('learner.assignments.submit');
    Route::get('/rendus/fichiers/{file}', [LearnerController::class, 'submissionFile'])->name('submissions.file');
    Route::delete('/rendus/fichiers/{file}', [LearnerController::class, 'destroySubmissionFile'])->name('submissions.file.destroy');
    Route::post('/rendus/{submission}/commentaires', [\App\Http\Controllers\Admin\ManageController::class, 'comment'])->middleware('throttle:30,1')->name('submissions.comment');
    Route::get('/espace/certificats', [LearnerController::class, 'certificates'])->name('learner.certificates');
    Route::get('/espace/profil', [LearnerController::class, 'profile'])->name('learner.profile');
    Route::put('/espace/profil', [LearnerController::class, 'updateProfile']);
    foreach (array_keys(LearnerController::SECTIONS) as $section) {
        Route::get("/espace/{$section}", [LearnerController::class, 'comingSoon'])->defaults('section', $section)->name("learner.{$section}");
    }

    // Classes en ligne : invitations, code de classe, page de la classe, messages
    Route::get('/invitations/{token}', [ClassroomController::class, 'showInvitation'])->name('invitations.show');
    Route::post('/invitations/{token}/accepter', [ClassroomController::class, 'accept'])->name('invitations.accept');
    Route::post('/invitations/{token}/refuser', [ClassroomController::class, 'decline'])->name('invitations.decline');
    Route::get('/paiements/{reference}', [\App\Http\Controllers\PaymentController::class, 'show'])->name('payments.show');
    Route::post('/paiements/{reference}/annuler', [\App\Http\Controllers\PaymentController::class, 'cancel'])->name('payments.cancel');
    Route::get('/espace/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications');
    Route::get('/rejoindre/{code}', [ClassroomController::class, 'joinLink'])->name('classroom.join.link');
    Route::post('/rejoindre', [ClassroomController::class, 'join'])->middleware('throttle:10,1')->name('classroom.join');
    Route::get('/classe/{course}', [ClassroomController::class, 'show'])->name('classroom.show');
    Route::post('/avis', [\App\Http\Controllers\ReviewController::class, 'storeSite'])->middleware('throttle:10,1')->name('reviews.site.store');
    Route::post('/cours/{course}/avis', [\App\Http\Controllers\ReviewController::class, 'storeCourse'])->middleware('throttle:10,1')->name('reviews.course.store');
    Route::delete('/avis/{review}', [\App\Http\Controllers\ReviewController::class, 'destroy'])->name('reviews.destroy');
    Route::get('/visio/{live}', [\App\Http\Controllers\LiveSessionController::class, 'show'])->name('live.show');
    Route::get('/espace/messages', [MessageController::class, 'index'])->name('messages');
    Route::get('/admin/messages', [MessageController::class, 'index'])->middleware('admin:staff')->name('admin.messages');
    Route::post('/messages', [MessageController::class, 'store'])->middleware('throttle:30,1')->name('messages.store');
    Route::get('/messages/{message}/fichier', [MessageController::class, 'file'])->name('messages.file');

    Route::post('/parcours/{path}/suivre', [PathController::class, 'follow'])->name('paths.follow');
    Route::delete('/parcours/{path}/suivre', [PathController::class, 'unfollow'])->name('paths.unfollow');
    Route::post('/cours/{course}/inscription', [CourseController::class, 'enroll'])->name('courses.enroll');
    Route::get('/apprendre/{course}/{lesson?}', [LearnController::class, 'show'])->name('learn');
    Route::post('/lecons/{lesson}/terminer', [LearnController::class, 'complete'])->name('lessons.complete');
    Route::post('/lecons/{lesson}/examen', [LearnController::class, 'startExam'])->name('lessons.exam.start');
    Route::post('/lecons/{lesson}/quiz', [LearnController::class, 'submitQuiz'])->middleware('throttle:30,1')->name('lessons.quiz');
    Route::post('/lecons/{lesson}/commentaires', [LearnController::class, 'comment'])->middleware('throttle:20,1')->name('lessons.comment');
    Route::get('/parent', [ParentController::class, 'dashboard'])->name('parent.dashboard');
    Route::post('/parent/enfants', [ParentController::class, 'storeChild'])->middleware('throttle:10,1')->name('parent.children.store');
    Route::get('/certificats/{certificate}', [CertificateController::class, 'show'])->name('certificates.show');
});

// Administration
// Administrateurs et formateurs : gestion de leurs cours et devoirs
Route::middleware(['auth', 'admin:staff'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('cours', AdminCourseController::class)
        ->except('show')
        ->parameters(['cours' => 'course'])
        ->names('courses');
    Route::get('/devoirs', [ManageController::class, 'assignments'])->name('assignments');
    Route::get('/cours/{course}/classe', [AdminClassroomController::class, 'show'])->name('classroom');
    Route::post('/cours/{course}/invitations', [AdminClassroomController::class, 'invite'])->middleware('throttle:20,1')->name('classroom.invite');
    Route::delete('/invitations/{invitation}', [AdminClassroomController::class, 'cancelInvitation'])->name('classroom.invitations.destroy');
    Route::post('/cours/{course}/code', [AdminClassroomController::class, 'regenerateCode'])->name('classroom.code');
    Route::delete('/cours/{course}/eleves/{user}', [AdminClassroomController::class, 'removeStudent'])->name('classroom.students.destroy');
    Route::post('/cours/{course}/travaux', [AdminClassroomController::class, 'storeAssignment'])->name('classroom.assignments.store');
    Route::put('/travaux/{assignment}', [AdminClassroomController::class, 'updateAssignment'])->name('classroom.assignments.update');
    Route::delete('/travaux/{assignment}', [AdminClassroomController::class, 'destroyAssignment'])->name('classroom.assignments.destroy');
    Route::post('/cours/{course}/visios', [\App\Http\Controllers\LiveSessionController::class, 'store'])->middleware('throttle:20,1')->name('live.store');
    Route::put('/visios/{live}', [\App\Http\Controllers\LiveSessionController::class, 'update'])->name('live.update');
    Route::delete('/visios/{live}', [\App\Http\Controllers\LiveSessionController::class, 'destroy'])->name('live.destroy');
    Route::get('/soutien', [\App\Http\Controllers\Admin\TutoringController::class, 'index'])->name('tutoring.index');
    Route::put('/soutien/{tutoring}', [\App\Http\Controllers\Admin\TutoringController::class, 'update'])->name('tutoring.update');
    Route::put('/cours/{course}/dates-limites', [AdminClassroomController::class, 'deadlines'])->name('classroom.deadlines');
    Route::post('/cours/{course}/annonces', [AdminClassroomController::class, 'storeAnnouncement'])->name('classroom.announcements.store');
    Route::delete('/annonces/{announcement}', [AdminClassroomController::class, 'destroyAnnouncement'])->name('classroom.announcements.destroy');
    Route::put('/rendus/{submission}', [ManageController::class, 'grade'])->name('submissions.grade');
    Route::get('/examens', [ExamController::class, 'index'])->name('exams');
    Route::put('/examens/{attempt}', [ExamController::class, 'grade'])->name('exams.grade');
    Route::post('/ia/generer', [AiController::class, 'generate'])->middleware('throttle:20,1')->name('ai.generate');
});

// Administrateurs seulement
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');

    Route::get('/categories', [ManageController::class, 'categories'])->name('categories');
    Route::post('/categories', [ManageController::class, 'storeCategory']);
    Route::put('/categories/{category}', [ManageController::class, 'updateCategory'])->name('categories.update');
    Route::delete('/categories/{category}', [ManageController::class, 'destroyCategory'])->name('categories.destroy');

    Route::get('/pages', [\App\Http\Controllers\Admin\SiteController::class, 'pages'])->name('pages');
    Route::get('/avis', [\App\Http\Controllers\Admin\ReviewController::class, 'index'])->name('reviews');
    Route::put('/avis/{review}/visibilite', [\App\Http\Controllers\Admin\ReviewController::class, 'toggle'])->name('reviews.toggle');
    Route::post('/actualites', [\App\Http\Controllers\Admin\SiteController::class, 'storeNews'])->name('news.store');
    Route::put('/actualites/{news}', [\App\Http\Controllers\Admin\SiteController::class, 'updateNews'])->name('news.update');
    Route::delete('/actualites/{news}', [\App\Http\Controllers\Admin\SiteController::class, 'destroyNews'])->name('news.destroy');
    Route::put('/pages-legales', [\App\Http\Controllers\Admin\SiteController::class, 'updateLegal'])->name('legal.update');
    Route::get('/parametres', [\App\Http\Controllers\Admin\SiteController::class, 'settings'])->name('settings');
    Route::put('/parametres', [\App\Http\Controllers\Admin\SiteController::class, 'updateSettings'])->name('settings.update');
    Route::resource('livres', \App\Http\Controllers\Admin\BookController::class)->except('show')->parameters(['livres' => 'book'])->names('books');
    Route::get('/revenus', [\App\Http\Controllers\Admin\PaymentController::class, 'index'])->name('payments');
    Route::post('/revenus/debloquer', [\App\Http\Controllers\Admin\PaymentController::class, 'grant'])->name('payments.grant');
    Route::post('/paiements/{payment}/confirmer', [\App\Http\Controllers\Admin\PaymentController::class, 'confirm'])->name('payments.confirm');
    Route::post('/paiements/{payment}/annuler', [\App\Http\Controllers\Admin\PaymentController::class, 'cancel'])->name('payments.cancel');

    Route::get('/niveaux', [LevelController::class, 'index'])->name('levels');
    Route::post('/niveaux', [LevelController::class, 'store']);
    Route::put('/niveaux/{level}', [LevelController::class, 'update'])->name('levels.update');
    Route::delete('/niveaux/{level}', [LevelController::class, 'destroy'])->name('levels.destroy');

    Route::resource('parcours', AdminPathController::class)
        ->except('show')
        ->parameters(['parcours' => 'path'])
        ->names('paths');

    Route::get('/certificats', [ManageController::class, 'certificates'])->name('certificates');
    Route::get('/apprenants', [ManageController::class, 'students'])->name('students');
    Route::get('/staff', [ManageController::class, 'staff'])->name('staff');
    Route::get('/calendrier', [ManageController::class, 'calendar'])->name('calendar');
    Route::post('/calendrier', [ManageController::class, 'storeEvent']);
    Route::delete('/calendrier/{event}', [ManageController::class, 'destroyEvent'])->name('calendar.destroy');

    foreach (array_keys(ManageController::SECTIONS) as $section) {
        Route::get("/{$section}", [ManageController::class, 'comingSoon'])->defaults('section', $section)->name($section);
    }
});
