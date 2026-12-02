<?php

use App\Http\Controllers\FlowController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/', function () {
        return view('welcome');
    });

    Route::get('/flows/{customer}', [FlowController::class, 'show'])->name('flows.show');
});
