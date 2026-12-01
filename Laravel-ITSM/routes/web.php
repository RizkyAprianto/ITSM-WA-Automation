<?php

use App\Http\Controllers\CisoLoginController;
use App\Http\Controllers\CisoTicketController;
use App\Http\Middleware\EnsureCisoAccess;
use App\Http\Controllers\TicketAttachmentController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [CisoLoginController::class, 'create'])->name('login');
    Route::post('/login', [CisoLoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->post('/logout', [CisoLoginController::class, 'destroy'])->name('logout');

Route::middleware(['auth', EnsureCisoAccess::class])->group(function () {
    Route::get('/', [CisoTicketController::class, 'dashboard'])->name('dashboard');
    Route::get('/tiket', [CisoTicketController::class, 'index'])->name('tickets.index');
    Route::get('/tiket/{ticket:ticket_number}', [CisoTicketController::class, 'show'])->name('tickets.show');
    Route::post('/tiket/{ticket:ticket_number}/status', [CisoTicketController::class, 'transition'])->name('tickets.transition');
    Route::post('/tiket/{ticket:ticket_number}/disposisi', [CisoTicketController::class, 'assign'])->name('tickets.assign');
    Route::get('/tiket/{ticket:ticket_number}/lampiran/{attachment}/{mode}', TicketAttachmentController::class)
        ->whereNumber('attachment')->whereIn('mode', ['lihat', 'unduh'])->name('tickets.attachments');
});
