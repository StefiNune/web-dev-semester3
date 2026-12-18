<?php

use App\Http\Controllers\MainController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MainController::class, 'index'])->name('home');

Route::get('/galery/{article}', [MainController::class, 'galery'])
    ->whereNumber('article')
    ->name('galery');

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
