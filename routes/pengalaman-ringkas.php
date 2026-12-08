<?php

use App\Http\Controllers\RujukanKantorController;
use Illuminate\Support\Facades\Route;

Route::get('/rujukan-kantor', [RujukanKantorController::class, 'index'])
    ->middleware(['auth', 'role:notaris,staf'])->name('kantor.rujukan');
