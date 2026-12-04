<?php

use App\Http\Controllers\CustomRequestController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EndpointController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\VariableController;
use App\Http\Controllers\WorkflowController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/areas/{key}', [DashboardController::class, 'area'])->name('areas.show');

Route::get('/endpoints/{key}', [EndpointController::class, 'show'])->name('endpoints.show');
Route::post('/endpoints/{key}', [EndpointController::class, 'send'])->name('endpoints.send');

Route::get('/workflow', [WorkflowController::class, 'index'])->name('workflow');
Route::post('/scenarios/{key}', [WorkflowController::class, 'applyScenario'])->name('scenarios.apply');

Route::get('/variables', [VariableController::class, 'index'])->name('variables');
Route::post('/variables', [VariableController::class, 'update'])->name('variables.update');
Route::post('/variables/reset', [VariableController::class, 'reset'])->name('variables.reset');

Route::get('/test-data', [VariableController::class, 'testData'])->name('test-data');
Route::post('/test-data/use', [VariableController::class, 'useTestData'])->name('test-data.use');

Route::get('/custom', [CustomRequestController::class, 'show'])->name('custom');
Route::post('/custom', [CustomRequestController::class, 'send'])->name('custom.send');

Route::get('/history', [HistoryController::class, 'index'])->name('history');
Route::get('/history/export', [HistoryController::class, 'export'])->name('history.export');
Route::post('/history/clear', [HistoryController::class, 'clear'])->name('history.clear');
