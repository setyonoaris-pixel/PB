<?php

use App\Http\Controllers\MatchSetupController;
use App\Http\Controllers\RallyController;
use App\Http\Controllers\ScoreboardController;
use App\Http\Controllers\TournamentController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MatchSetupController::class, 'index'])->name('matches.setup');
Route::get('/matches/setup/players', [MatchSetupController::class, 'players'])->name('matches.setup.players');
Route::post('/matches', [MatchSetupController::class, 'store'])->name('matches.store');

Route::prefix('/tournaments')->name('tournaments.')->group(function () {
    Route::get('/', [TournamentController::class, 'index'])->name('index');
    Route::post('/', [TournamentController::class, 'store'])->name('store');
    Route::get('/{tournament}', [TournamentController::class, 'show'])->name('show');
    Route::post('/{tournament}/fixtures/{fixture}/start', [TournamentController::class, 'startFixture'])->name('fixtures.start');
});

Route::prefix('/matches/{match}')->group(function () {
    Route::get('/', [ScoreboardController::class, 'show'])->name('scoreboard.show');
    Route::post('/rallies', [RallyController::class, 'store'])->name('rallies.store');
    Route::post('/rallies/undo', [RallyController::class, 'undo'])->name('rallies.undo');
    Route::post('/next-game', [ScoreboardController::class, 'nextGame'])->name('scoreboard.next-game');
    Route::post('/reset', [ScoreboardController::class, 'reset'])->name('scoreboard.reset');
    Route::post('/swap-sides', [ScoreboardController::class, 'swapSides'])->name('scoreboard.swap-sides');
    Route::post('/setting', [ScoreboardController::class, 'decideSetting'])->name('scoreboard.setting');
    Route::post('/set-server', [ScoreboardController::class, 'setServer'])->name('scoreboard.set-server');
});
