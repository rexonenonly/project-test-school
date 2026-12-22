<?php

use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', fn () => redirect('/students'));
    Route::view('/students', 'students.index')->name('students.index');
    Route::view('/teachers', 'teachers.index')->name('teachers.index');
    Route::view('/classes', 'classes.index')->name('classes.index');
    Route::view('/reports', 'reports.index')->name('reports.index');
});
