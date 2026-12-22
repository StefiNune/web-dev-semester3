<?php

use App\Http\Controllers\API\ArticleController;
use App\Http\Controllers\API\AuthController;
use Illuminate\Support\Facades\Route;

Route::name('api.')->group(function () {
    Route::get('/signin', [AuthController::class, 'create'])->name('signin');
    Route::post('/signin', [AuthController::class, 'registration'])->name('register');
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'authenticate'])->middleware('throttle:10,1')->name('authenticate');

    Route::get('/', [ArticleController::class, 'index'])->name('home');
    Route::get('/articles', [ArticleController::class, 'index'])->name('articles.index');
    Route::middleware('article.view')->group(function () {
        Route::get('/articles/{article}', [ArticleController::class, 'show'])->whereNumber('article')->name('articles.show');
        Route::get('/galery/{article}', [ArticleController::class, 'show'])->whereNumber('article')->name('galery');
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/user', [AuthController::class, 'user'])->name('user');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::resource('articles', ArticleController::class)->except(['index', 'show']);
    });
});
