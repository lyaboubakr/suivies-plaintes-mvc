<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\UserController;

Route::get('/', fn() => redirect()->route('login'));

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');

Route::middleware(['auth', 'active.account'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Réclamations (CRUD + Notes + Statut + Assignation)
    Route::resource('complaints', ComplaintController::class)->except(['edit', 'update', 'destroy']);
    Route::post('/complaints/{complaint}/notes', [ComplaintController::class, 'addNote'])->name('complaints.addNote');
    Route::post('/complaints/{complaint}/status', [ComplaintController::class, 'updateStatus'])->name('complaints.updateStatus');
    Route::post('/complaints/{complaint}/assign', [ComplaintController::class, 'assign'])->name('complaints.assign');

    // Rubriques complémentaires
    Route::get('/clients', [ComplaintController::class, 'clients'])->name('clients.index');
    Route::get('/categories', fn() => view('categories'))->name('categories');
    Route::get('/notifications', [ComplaintController::class, 'notifications'])->name('notifications');

    // Pilotage Super Admin (Équipe, Rapports, Export CSV, Audit)
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::post('/users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');
    Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.resetPassword');

    Route::get('/reports', [ComplaintController::class, 'reports'])->name('reports');
    Route::get('/reports/export', [ComplaintController::class, 'exportCsv'])->name('reports.export');
    Route::get('/audit', [ComplaintController::class, 'audit'])->name('audit');
    Route::get('/api/notifications', [ComplaintController::class, 'notificationsJson'])->name('api.notifications');

});
