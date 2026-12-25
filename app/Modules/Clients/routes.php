<?php

use App\Modules\Clients\Livewire\ClientDetail;
use App\Modules\Clients\Livewire\ClientIndex;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/clients', ClientIndex::class)->name('clients.index');
    Route::get('/clients/{client}', ClientDetail::class)->name('clients.show');
});
