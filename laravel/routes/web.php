<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\ArticleNotificationController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\CommentModerationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ArticleController::class, 'index'])->name('home');

Route::get('/galery/{article}', [ArticleController::class, 'show'])
    ->whereNumber('article')
    ->middleware('article.view')
    ->name('galery');

Route::middleware('auth:sanctum')->group(function () {
    Route::resource('articles', ArticleController::class)->except(['index', 'show']);
    Route::scopeBindings()->group(function () {
        Route::resource('articles.comments', CommentController::class)->except(['index', 'show']);
    });

    Route::middleware('can:moderate')->prefix('moderation/comments')->name('moderation.')->group(function () {
        Route::get('/', [CommentModerationController::class, 'index'])->name('index');
        Route::patch('/{comment}/approve', [CommentModerationController::class, 'approve'])->name('approve');
        Route::patch('/{comment}/reject', [CommentModerationController::class, 'reject'])->name('reject');
    });

    Route::post('/notifications/{notification}/open', [ArticleNotificationController::class, 'open'])
        ->whereUuid('notification')->name('notifications.open');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::resource('articles', ArticleController::class)->only(['index']);
Route::get('/articles/{article}', [ArticleController::class, 'show'])
    ->whereNumber('article')
    ->middleware('article.view')
    ->name('articles.show');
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
