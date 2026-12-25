<?php

use App\Modules\Projects\Livewire\ProjectDetail;
use App\Modules\Projects\Livewire\ProjectIndex;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/projects', ProjectIndex::class)->name('projects.index');
    Route::get('/projects/{project}', ProjectDetail::class)->name('projects.show');
});
