<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Producer;
use App\Http\Controllers\Staff\CheckinController;
use Illuminate\Support\Facades\Route;

/* ---------- produtor (admin também acessa) ---------- */

Route::middleware(['auth', 'role:producer,admin'])->prefix('produtor')->name('producer.')->group(function () {
    Route::get('/', [Producer\DashboardController::class, 'index'])->name('dashboard');

    Route::get('eventos/novo', [Producer\EventController::class, 'create'])->name('events.create');
    Route::post('eventos', [Producer\EventController::class, 'store'])->name('events.store');
    Route::get('eventos/{event}', [Producer\EventController::class, 'show'])->name('events.show');
    Route::get('eventos/{event}/editar', [Producer\EventController::class, 'edit'])->name('events.edit');
    Route::post('eventos/{event}', [Producer\EventController::class, 'update'])->name('events.update');
    Route::post('eventos/{event}/status', [Producer\EventController::class, 'status'])->name('events.status');

    Route::post('eventos/{event}/ingressos', [Producer\TicketTypeController::class, 'store'])->name('ticket-types.store');
    Route::post('eventos/{event}/ingressos-prive', [Producer\TicketTypeController::class, 'storeAdultSet'])->name('ticket-types.adult-set');
    Route::post('ingressos/{ticketType}', [Producer\TicketTypeController::class, 'update'])->name('ticket-types.update');

    Route::post('eventos/{event}/fotos', [Producer\PhotoController::class, 'store'])->name('photos.store');
    Route::delete('fotos/{photo}', [Producer\PhotoController::class, 'destroy'])->name('photos.destroy');

    Route::post('eventos/{event}/avisos', [Producer\AnnouncementController::class, 'store'])
        ->middleware('throttle:10,1')->name('announcements.store');
    Route::get('eventos/{event}/participantes.csv', [Producer\EventController::class, 'csv'])->name('events.csv');
    Route::post('eventos/{event}/repasse', [Producer\FinanceController::class, 'requestPayout'])->name('payouts.store');

    Route::get('financeiro', [Producer\FinanceController::class, 'index'])->name('finance');
    Route::post('financeiro', [Producer\FinanceController::class, 'updatePix'])->name('finance.pix');
    Route::post('financeiro/infinitepay', [Producer\FinanceController::class, 'updateHandle'])->name('finance.handle');

    Route::get('taxas', [Producer\FeeController::class, 'index'])->name('fees');
    Route::post('taxas/{invoice}/pagar', [Producer\FeeController::class, 'pay'])->name('fees.pay');
    Route::post('estornos/{order}/feito', [Producer\FeeController::class, 'refundDone'])->name('refunds.done');

    Route::get('convites', [Producer\InviteController::class, 'index'])->name('invites');
    Route::post('convites', [Producer\InviteController::class, 'store'])->name('invites.store');

    Route::get('equipe', [Producer\StaffController::class, 'index'])->name('staff');
    Route::post('equipe', [Producer\StaffController::class, 'store'])->name('staff.store');
    Route::delete('equipe/{member}', [Producer\StaffController::class, 'destroy'])->name('staff.destroy');
});

/* ---------- portaria ---------- */

Route::middleware(['auth', 'role:staff,producer,admin'])->prefix('portaria')->name('checkin.')->group(function () {
    Route::get('/', [CheckinController::class, 'index'])->name('index');
    Route::get('{event}', [CheckinController::class, 'show'])->name('show');
    Route::post('{event}/ler', [CheckinController::class, 'scan'])->middleware('throttle:240,1')->name('scan');
    Route::get('{event}/buscar', [CheckinController::class, 'search'])->middleware('throttle:120,1')->name('search');
});

/* ---------- administração ---------- */

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('usuarios', [Admin\UserController::class, 'index'])->name('users');
    Route::patch('usuarios/{user}', [Admin\UserController::class, 'update'])->name('users.update');
    Route::get('cidades', [Admin\CityController::class, 'index'])->name('cities');
    Route::patch('cidades/{city}', [Admin\CityController::class, 'update'])->name('cities.update');
    Route::post('cidades/{city}/alternar', [Admin\CityController::class, 'toggle'])->name('cities.toggle');
    Route::post('cidades/{city}/regioes', [Admin\CityController::class, 'addRegion'])->name('regions.store');
    Route::delete('regioes/{region}', [Admin\CityController::class, 'removeRegion'])->name('regions.destroy');
    Route::get('contatos', [Admin\LeadController::class, 'index'])->name('leads');
    Route::get('contatos/exportar', [Admin\LeadController::class, 'csv'])->name('leads.csv');
    Route::patch('contatos/{lead}', [Admin\LeadController::class, 'update'])->name('leads.update');
    Route::delete('contatos/{lead}', [Admin\LeadController::class, 'destroy'])->name('leads.destroy');
    Route::get('faturas', [Admin\FeeInvoiceController::class, 'index'])->name('fees');
    Route::post('faturas/{invoice}', [Admin\FeeInvoiceController::class, 'update'])->name('fees.update');
    Route::get('estornos', [Admin\RefundController::class, 'index'])->name('refunds');
    Route::post('estornos/{order}/feito', [Admin\RefundController::class, 'done'])->name('refunds.done');
    Route::get('repasses', [Admin\PayoutController::class, 'index'])->name('payouts');
    Route::post('repasses/{payout}', [Admin\PayoutController::class, 'update'])->name('payouts.update');
});
