<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/home');
Route::livewire('/home', 'pages::home')->name('home');
Route::livewire('/login', 'pages::login')->name('login');
Route::livewire('/quiz/create', 'pages::quiz-create')->name('quiz.create');
Route::livewire('/quiz/create/questions', 'pages::quiz-questions')->name('quiz.create.questions');
Route::livewire('/quiz/import', 'pages::quiz-import')->name('quiz.import');
Route::livewire('/quiz/session', 'pages::quiz-session')->name('quiz.session');
