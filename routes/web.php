<?php

use App\Http\Controllers\ProcessController;
use App\Http\Controllers\ProcessEditorController;
use App\Http\Controllers\ProcessExportController;
use App\Http\Controllers\TimelineController;
use App\Http\Controllers\WorkingCopyController;
use App\Models\Customer;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/', function () {
        return view('welcome');
    });

    Route::get('/timeline', [TimelineController::class, 'index'])->name('timeline.index');
    Route::get('/timeline/{customer}', [TimelineController::class, 'show'])->name('timeline.show');
    Route::get('/flows/{customer}', fn (Customer $customer) => redirect()->route('timeline.show', $customer, 301));

    Route::get('/processes', [ProcessController::class, 'index'])->name('processes.index');
    Route::post('/processes', [ProcessController::class, 'store'])->name('processes.store');
    Route::post('/processes/blank', [ProcessController::class, 'storeBlank'])->name('processes.blank');
    Route::get('/processes/{process}/export', ProcessExportController::class)->name('processes.export');
    Route::put('/processes/{process}/working-copy', [WorkingCopyController::class, 'update'])->name('processes.working-copy');
    Route::post('/processes/{process}/undo', [WorkingCopyController::class, 'undo'])->name('processes.undo');
    Route::post('/processes/{process}/redo', [WorkingCopyController::class, 'redo'])->name('processes.redo');
    Route::post('/processes/{process}/reset', [WorkingCopyController::class, 'reset'])->name('processes.reset');
    Route::put('/processes/{process}/layout', [WorkingCopyController::class, 'layout'])->name('processes.layout');
    Route::get('/processes/{process}', [ProcessEditorController::class, 'show'])->name('processes.edit');
});
