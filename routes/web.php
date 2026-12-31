<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CurriculumController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\StudentAuthController;
use App\Http\Controllers\StudentDashboardController;
use App\Http\Controllers\StudentActivityController;
use App\Http\Controllers\ParentDashboardController;

Route::get('/', [CurriculumController::class, 'index'])
    ->name('curriculum.home');
Route::get('/niveaux/{grade:slug}', [
    CurriculumController::class,
    'showGrade'
])->name('curriculum.grade');
Route::get(
    '/niveaux/{grade:slug}/{specializationSlug}/{subjectSlug}',
    [CurriculumController::class, 'showSubject']
)->name('curriculum.subject');
Route::get(
    '/niveaux/{grade:slug}/{specializationSlug}/{subjectSlug}',
    [CurriculumController::class, 'showSubject']
)->name('curriculum.subject');
Route::get('/exercices/{exercise}', [
    QuizController::class,
    'show'
])->whereNumber('exercise')->name('quiz.show');

Route::post('/exercices/{exercise}/check', [
    QuizController::class,
    'check'
])->whereNumber('exercise')->name('quiz.check');
Route::middleware('guest')->group(function () {

    Route::get('/register', [
        StudentAuthController::class,
        'showRegister'
    ])->name('register');

    Route::post('/register', [
        StudentAuthController::class,
        'register'
    ])->middleware('throttle:5,1')
        ->name('student.register');

    Route::get('/login', [
        StudentAuthController::class,
        'showLogin'
    ])->name('login');

    Route::post('/login', [
        StudentAuthController::class,
        'login'
    ])->middleware('throttle:5,1')
        ->name('student.login');
});

Route::post('/logout', [
    StudentAuthController::class,
    'logout'
])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {

    Route::get('/mon-espace', [
        StudentDashboardController::class,
        'index'
    ])->name('student.dashboard');

    Route::get('/mon-espace/tentatives/{attempt}', [
        StudentDashboardController::class,
        'showAttempt'
    ])->whereNumber('attempt')
        ->name('student.attempt');
});

Route::post('/activity/heartbeat', [
    StudentActivityController::class,
    'heartbeat'
])->middleware(['auth', 'throttle:10,1'])
    ->name('student.activity.heartbeat');

Route::get('/espace-parent', [
    ParentDashboardController::class,
    'index'
])->middleware('auth')
    ->name('parent.dashboard');

Route::middleware('auth')->prefix('defis')->controller(\App\Http\Controllers\ChallengeController::class)->group(function () {
    Route::get('/', 'index')->name('challenges');
    Route::post('/', 'create')->middleware('throttle:10,1');
    Route::get('/historique', 'history')->name('challenges.history');
    Route::post('/rejoindre', 'join')->middleware('throttle:15,1');
    Route::get('/{code}', 'room')->whereNumber('code')->name('challenge.room');
    Route::post('/{code}', 'sync')->whereNumber('code')->middleware('throttle:150,1');
});
