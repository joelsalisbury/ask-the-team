<?php

use App\Http\Controllers\SessionController;
use App\Models\PromptSession;
use Illuminate\Support\Facades\Route;

Route::bind('session', fn ($value) => PromptSession::findOrFail($value));

Route::get('/', [SessionController::class, 'home'])->name('home');

Route::post('/sessions',             [SessionController::class, 'store'])->name('sessions.store');
Route::get('/sessions/{session}',    [SessionController::class, 'show'])->name('sessions.show');
Route::post('/sessions/{session}/restart',       [SessionController::class, 'restart'])->name('sessions.restart');
Route::post('/sessions/{session}/toggle-favorite', [SessionController::class, 'toggleFavorite'])->name('sessions.toggle-favorite');
Route::delete('/sessions/{session}',             [SessionController::class, 'destroy'])->name('sessions.destroy');
Route::delete('/sessions',                       [SessionController::class, 'destroyAll'])->name('sessions.destroy-all');

// Terminal actions
Route::post('/sessions/{session}/start-copilot', [SessionController::class, 'startCopilot'])->name('sessions.start-copilot');
Route::get('/sessions/{session}/ping',           [SessionController::class, 'ping'])->name('sessions.ping');
Route::post('/sessions/{session}/models',        [SessionController::class, 'models'])->name('sessions.models');
Route::post('/sessions/{session}/cycle-mode',    [SessionController::class, 'cycleMode'])->name('sessions.cycle-mode');
Route::post('/sessions/{session}/keypress',      [SessionController::class, 'keypress'])->name('sessions.keypress');
Route::post('/sessions/{session}/command',       [SessionController::class, 'command'])->name('sessions.command');
