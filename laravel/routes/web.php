<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\CommentController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ArticleController::class, 'index'])->name('home');

Route::get('/galery/{article}', [ArticleController::class, 'show'])
    ->whereNumber('article')
    ->name('galery');

Route::middleware('auth:sanctum')->group(function () {
    Route::resource('articles', ArticleController::class)->except(['index', 'show']);
    Route::scopeBindings()->group(function () {
        Route::resource('articles.comments', CommentController::class)->except(['index', 'show']);
    });

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::resource('articles', ArticleController::class)->only(['index', 'show']);
Route::scopeBindings()->group(function () {
    Route::resource('articles.comments', CommentController::class)->only(['index', 'show']);
});

Route::get('/about', function () {
    return view('about');
})->name('about');

Route::get('/contacts', function () {
    $contacts = [
        ['label' => 'Электронная почта', 'value' => 'study@example.com'],
        ['label' => 'Автор проекта', 'value' => 'Акобян Нуне Акобовна'],
        ['label' => 'Учебная группа', 'value' => '251-321'],
    ];

    return view('contacts', ['contacts' => $contacts]);
})->name('contacts');

Route::middleware('guest')->group(function () {
    Route::get('/signin', [AuthController::class, 'create'])->name('signin');
    Route::post('/signin', [AuthController::class, 'registration'])->name('signin.registration');
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'authenticate'])->name('login.authenticate');
});
