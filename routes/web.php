<?php

use Illuminate\Support\Facades\Route;

// Não há página pública: a raiz leva ao painel, e quem não está logado cai no login.
Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
