<?php

use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Home')->name('home');
Route::inertia('/login', 'Login')->name('login');

Route::prefix('quizz')->name('quizz.')->group(function () {
    Route::inertia('create', 'quizz/Create')->name('create');
    Route::inertia('import', 'quizz/Import')->name('import');
});

Route::inertia('sessions/join', 'sessions/Join')->name('sessions.join');
