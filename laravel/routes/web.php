<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home');
})->name('home');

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
