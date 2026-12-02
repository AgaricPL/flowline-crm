<?php

use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/', function () {
        return view('welcome');
    });

    Route::get('/flows/{customer}', function () {
        return 'flow';
    })->name('flows.show');
});
