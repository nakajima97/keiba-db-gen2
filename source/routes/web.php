<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EntryCommentController;
use App\Http\Controllers\HorseController;
use App\Http\Controllers\HorseNoteController;
use App\Http\Controllers\InsightsController;
use App\Http\Controllers\RaceController;
use App\Http\Controllers\RaceEntryController;
use App\Http\Controllers\RaceMarkColumnController;
use App\Http\Controllers\RaceMarkController;
use App\Http\Controllers\RaceMarkMemoController;
use App\Http\Controllers\RaceNominationColumnMarkController;
use App\Http\Controllers\RaceNominationColumnMemoController;
use App\Http\Controllers\RaceNominationController;
use App\Http\Controllers\RaceNominationMarkColumnController;
use App\Http\Controllers\RaceResultController;
use App\Http\Controllers\TicketPurchaseController;
use App\Http\Controllers\TicketStatsController;
use App\Http\Controllers\TrainerNoteController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'show'])->name('dashboard');
    Route::get('/insights', [InsightsController::class, 'index'])->name('insights');
    Route::get('/tickets', [TicketPurchaseController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/new', [TicketPurchaseController::class, 'create'])->name('tickets.new');
    Route::get('/tickets/stats', [TicketStatsController::class, 'index'])->name('tickets.stats');
    Route::post('/tickets', [TicketPurchaseController::class, 'store'])->name('tickets.store');
    Route::delete('/tickets/{ticket_purchase}', [TicketPurchaseController::class, 'destroy'])->name('tickets.destroy');

    Route::get('/races', [RaceController::class, 'index'])->name('races.index');
    Route::get('/races/new', [RaceController::class, 'create'])->name('races.create');
    Route::post('/races', [RaceController::class, 'store'])->name('races.store');
    Route::get('/races/{race:uid}', [RaceController::class, 'show'])->name('races.show');

    Route::get('/races/{race:uid}/entries/new', [RaceEntryController::class, 'create'])->name('races.entries.create');
    Route::post('/races/{race:uid}/entries', [RaceEntryController::class, 'store'])->name('races.entries.store');
    Route::get('/races/{race:uid}/entries/add', [RaceEntryController::class, 'addCreate'])->name('races.entries.add.create');
    Route::post('/races/{race:uid}/entries/add', [RaceEntryController::class, 'addStore'])->name('races.entries.add.store');
    Route::get('/races/{race:uid}/entries/{entry:uid}/edit', [RaceEntryController::class, 'edit'])->name('races.entries.edit');
    Route::put('/races/{race:uid}/entries/{entry:uid}', [RaceEntryController::class, 'update'])->name('races.entries.update');

    Route::get('/races/{uid}/result/new', [RaceResultController::class, 'create'])->name('races.result.create');
    Route::post('/races/{uid}/result', [RaceResultController::class, 'store'])->name('races.result.store');
    Route::get('/races/{uid}/result/edit', [RaceResultController::class, 'edit'])->name('races.result.edit');
    Route::delete('/races/{uid}/result', [RaceResultController::class, 'destroy'])->name('races.result.destroy');

    Route::get('/horses', [HorseController::class, 'index'])->name('horses.index');
    Route::get('/horses/{horse:uid}', [HorseController::class, 'show'])->name('horses.show');

    Route::prefix('api')->group(function () {
        Route::get('/races/{race:uid}/mark-columns', [RaceMarkColumnController::class, 'index'])->name('api.races.mark-columns.index');
        Route::post('/races/{race:uid}/mark-columns', [RaceMarkColumnController::class, 'store'])->name('api.races.mark-columns.store');
        Route::patch('/races/{race:uid}/mark-columns/{id}', [RaceMarkColumnController::class, 'update'])->name('api.races.mark-columns.update');
        Route::delete('/races/{race:uid}/mark-columns/{id}', [RaceMarkColumnController::class, 'destroy'])->name('api.races.mark-columns.destroy');
        Route::put('/races/{race:uid}/mark-columns/{column_id}/entries/{race_entry_id}/mark', [RaceMarkController::class, 'upsert'])->name('api.races.mark-columns.entries.mark.upsert');
        Route::put('/races/{race:uid}/mark-columns/{column_id}/entries/{race_entry_id}/memo', [RaceMarkMemoController::class, 'upsert'])->name('api.races.mark-columns.entries.memo.upsert');
        Route::delete('/races/{race:uid}/mark-columns/{column_id}/entries/{race_entry_id}/memo', [RaceMarkMemoController::class, 'destroy'])->name('api.races.mark-columns.entries.memo.destroy');

        Route::post('/races/{race:uid}/nominations', [RaceNominationController::class, 'store'])->name('api.races.nominations.store');
        Route::delete('/races/{race:uid}/nominations/{nomination_id}', [RaceNominationController::class, 'destroy'])->name('api.races.nominations.destroy');
        Route::put('/races/{race:uid}/nominations/{nomination_id}/mark', [RaceNominationController::class, 'upsertMark'])->name('api.races.nominations.mark.upsert');
        Route::get('/races/{race:uid}/nomination-mark-columns', [RaceNominationMarkColumnController::class, 'index'])->name('api.races.nomination-mark-columns.index');
        Route::post('/races/{race:uid}/nomination-mark-columns', [RaceNominationMarkColumnController::class, 'store'])->name('api.races.nomination-mark-columns.store');
        Route::patch('/races/{race:uid}/nomination-mark-columns/{id}', [RaceNominationMarkColumnController::class, 'update'])->name('api.races.nomination-mark-columns.update');
        Route::delete('/races/{race:uid}/nomination-mark-columns/{id}', [RaceNominationMarkColumnController::class, 'destroy'])->name('api.races.nomination-mark-columns.destroy');
        Route::put('/races/{race:uid}/nomination-mark-columns/{column_id}/nominations/{nomination_id}/mark', [RaceNominationColumnMarkController::class, 'upsert'])->name('api.races.nomination-mark-columns.nominations.mark.upsert');
        Route::put('/races/{race:uid}/nomination-mark-columns/{column_id}/nominations/{nomination_id}/memo', [RaceNominationColumnMemoController::class, 'upsert'])->name('api.races.nomination-mark-columns.nominations.memo.upsert');
        Route::delete('/races/{race:uid}/nomination-mark-columns/{column_id}/nominations/{nomination_id}/memo', [RaceNominationColumnMemoController::class, 'destroy'])->name('api.races.nomination-mark-columns.nominations.memo.destroy');

        Route::get('/horses/search', [HorseController::class, 'search'])->name('api.horses.search');
        Route::get('/horses/{horse}/notes', [HorseNoteController::class, 'index'])->name('api.horses.notes.index');
        Route::post('/horses/{horse}/notes', [HorseNoteController::class, 'store'])->name('api.horses.notes.store');
        Route::put('/horse-notes/{note}', [HorseNoteController::class, 'update'])->name('api.horse-notes.update');
        Route::delete('/horse-notes/{note}', [HorseNoteController::class, 'destroy'])->name('api.horse-notes.destroy');

        Route::post('/races/{race:uid}/entries/{race_entry_id}/comments', [EntryCommentController::class, 'store'])->name('api.races.entries.comments.store');
        Route::patch('/races/{race:uid}/entries/{race_entry_id}/comments/{speaker_type}/{comment_id}', [EntryCommentController::class, 'update'])->name('api.races.entries.comments.update');
        Route::delete('/races/{race:uid}/entries/{race_entry_id}/comments/{speaker_type}/{comment_id}', [EntryCommentController::class, 'destroy'])->name('api.races.entries.comments.destroy');

        Route::put('/trainers/{trainer}/note', [TrainerNoteController::class, 'upsert'])->name('api.trainers.note.upsert');
        Route::delete('/trainers/{trainer}/note', [TrainerNoteController::class, 'destroy'])->name('api.trainers.note.destroy');
    });
});

require __DIR__.'/settings.php';
