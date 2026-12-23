<?php

use App\Http\Controllers\ConsoleController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/console');

Route::get('/console', ConsoleController::class)->name('console');
