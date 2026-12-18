<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\CommentController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ArticleController::class, 'index'])->name('home');

Route::get('/galery/{article}', [ArticleController::class, 'show'])
    ->whereNumber('article')
    ->name('galery');

Route::resource('articles', ArticleController::class);
Route::scopeBindings()->group(function () {
    Route::resource('articles.comments', CommentController::class);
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

Route::get('/signin', [AuthController::class, 'create'])->name('signin');
Route::post('/signin', [AuthController::class, 'registration'])->name('signin.registration');
