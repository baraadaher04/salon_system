<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('permission:view clients')->group(function () {
        Route::get('/clients/search', [ClientController::class, 'search'])->name('clients.search');
        Route::get('/clients/lookup', [ClientController::class, 'lookup'])->name('clients.lookup');
        Route::resource('clients', ClientController::class);
    });

    Route::middleware('permission:view services')->group(function () {
        Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
        Route::post('/services', [ServiceController::class, 'store'])->middleware('permission:create services')->name('services.store');
        Route::put('/services/{service}', [ServiceController::class, 'update'])->middleware('permission:update services')->name('services.update');
        Route::delete('/services/{service}', [ServiceController::class, 'destroy'])->middleware('permission:delete services')->name('services.destroy');
        Route::post('/service-categories', [ServiceController::class, 'storeCategory'])->middleware('permission:create services')->name('service-categories.store');
    });

    Route::middleware('permission:view appointments')->group(function () {
        Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
        Route::get('/appointments/calendar', [AppointmentController::class, 'calendar'])->name('appointments.calendar');
        Route::post('/appointments', [AppointmentController::class, 'store'])->middleware('permission:create appointments')->name('appointments.store');
        Route::get('/appointments/{appointment}/edit', [AppointmentController::class, 'edit'])->name('appointments.edit');
        Route::put('/appointments/{appointment}', [AppointmentController::class, 'update'])->middleware('permission:update appointments')->name('appointments.update');
        Route::delete('/appointments/{appointment}', [AppointmentController::class, 'destroy'])->middleware('permission:delete appointments')->name('appointments.destroy');
    });

    Route::middleware('permission:view payments')->group(function () {
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/history', [PaymentController::class, 'history'])->name('payments.history');
        Route::get('/payments/{invoice}', [PaymentController::class, 'show'])->name('payments.show');
        Route::post('/payments/{invoice}/collect', [PaymentController::class, 'collect'])->middleware('permission:create payments')->name('payments.collect');
        Route::post('/payments/{invoice}/discount', [PaymentController::class, 'applyDiscount'])->middleware('permission:create payments')->name('payments.discount');
    });

    Route::middleware('permission:view inventory')->group(function () {
        Route::get('/inventory', [ProductController::class, 'index'])->name('inventory.index');
        Route::post('/inventory/sell', [ProductController::class, 'sell'])->middleware('permission:create payments')->name('inventory.sell');
        Route::post('/inventory', [ProductController::class, 'store'])->middleware('permission:create inventory')->name('inventory.store');
        Route::put('/inventory/{product}', [ProductController::class, 'update'])->middleware('permission:update inventory')->name('inventory.update');
        Route::delete('/inventory/{product}', [ProductController::class, 'destroy'])->middleware('permission:delete inventory')->name('inventory.destroy');
    });

    Route::middleware('permission:view expenses')->group(function () {
        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/expenses', [ExpenseController::class, 'store'])->middleware('permission:create expenses')->name('expenses.store');
        Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->middleware('permission:delete expenses')->name('expenses.destroy');
    });

    Route::middleware('permission:view reports')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/pdf', [ReportController::class, 'exportPdf'])->name('reports.pdf');
    });

    Route::middleware('permission:view employees')->group(function () {
        Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::post('/employees', [EmployeeController::class, 'store'])->middleware('permission:create employees')->name('employees.store');
        Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->middleware('permission:update employees')->name('employees.update');
    });

    Route::middleware('permission:view settings')->group(function () {
        Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingController::class, 'update'])->middleware('permission:update settings')->name('settings.update');
    });
});
