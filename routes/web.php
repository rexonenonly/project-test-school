<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\OptionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SchoolClassController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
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

    Route::prefix('api')->name('api.')->group(function () {
        Route::apiResource('teachers', TeacherController::class)->except(['store', 'update', 'destroy']);
        Route::apiResource('classes', SchoolClassController::class)
            ->parameters(['classes' => 'schoolClass'])
            ->except(['store', 'update', 'destroy']);
        Route::apiResource('students', StudentController::class)->except(['store', 'update', 'destroy']);
        Route::get('options', [OptionController::class, 'index'])->name('options');
        Route::get('reports/students-by-class', [ReportController::class, 'studentsByClass'])->name('reports.students-by-class');
        Route::get('reports/teachers-by-class', [ReportController::class, 'teachersByClass'])->name('reports.teachers-by-class');
        Route::get('reports/students-homeroom', [ReportController::class, 'studentsHomeroom'])->name('reports.students-homeroom');

        Route::middleware('role:admin')->group(function () {
            Route::post('teachers', [TeacherController::class, 'store'])->name('teachers.store');
            Route::put('teachers/{teacher}', [TeacherController::class, 'update'])->name('teachers.update');
            Route::delete('teachers/{teacher}', [TeacherController::class, 'destroy'])->name('teachers.destroy');

            Route::post('classes', [SchoolClassController::class, 'store'])->name('classes.store');
            Route::put('classes/{schoolClass}', [SchoolClassController::class, 'update'])->name('classes.update');
            Route::delete('classes/{schoolClass}', [SchoolClassController::class, 'destroy'])->name('classes.destroy');

            Route::post('students', [StudentController::class, 'store'])->name('students.store');
            Route::put('students/{student}', [StudentController::class, 'update'])->name('students.update');
            Route::delete('students/{student}', [StudentController::class, 'destroy'])->name('students.destroy');
        });
    });
});
