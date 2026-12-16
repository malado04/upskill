<?php

use App\Http\Controllers\Admin\CourseController as AdminCourseController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LearnController;
use Illuminate\Support\Facades\Route;

// Site public
Route::get('/', HomeController::class)->name('home');
Route::get('/cours', [CourseController::class, 'index'])->name('courses.index');
Route::get('/cours/{course}', [CourseController::class, 'show'])->name('courses.show');

// Authentification
Route::middleware('guest')->group(function () {
    Route::get('/connexion', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/connexion', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/inscription', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/inscription', [AuthController::class, 'register'])->middleware('throttle:10,1');
});
Route::post('/deconnexion', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Espace apprenant
Route::middleware('auth')->group(function () {
    Route::get('/espace', DashboardController::class)->name('dashboard');
    Route::post('/cours/{course}/inscription', [CourseController::class, 'enroll'])->name('courses.enroll');
    Route::get('/apprendre/{course}/{lesson?}', [LearnController::class, 'show'])->name('learn');
    Route::post('/lecons/{lesson}/terminer', [LearnController::class, 'complete'])->name('lessons.complete');
    Route::get('/certificats/{certificate}', [CertificateController::class, 'show'])->name('certificates.show');
});

// Administration
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::resource('cours', AdminCourseController::class)
        ->except('show')
        ->parameters(['cours' => 'course'])
        ->names('courses');
});
