<?php

use App\Http\Controllers\Setup\AcademicYearController;
use App\Http\Controllers\Setup\FeeStructureController;
use App\Http\Controllers\Setup\FeeTypeController;
use App\Http\Controllers\Setup\SchoolClassController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentFeeController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'active'])->get('/user', function (Request $request) {
    return $request->user();
});

Route::middleware(['auth:sanctum', 'active', 'role:admin'])->group(function () {
    Route::get('/admin/ping', function () {
        return response()->json(['message' => 'admin ok']);
    });

    Route::get('/staff', [StaffController::class, 'index']);
    Route::post('/staff', [StaffController::class, 'store']);
    Route::patch('/staff/{user}', [StaffController::class, 'update']);

    Route::get('/students', [StudentController::class, 'index']);
    Route::post('/students', [StudentController::class, 'store']);
    Route::patch('/students/{student}', [StudentController::class, 'update']);
    Route::delete('/students/{student}', [StudentController::class, 'destroy']);

    Route::get('/student-fees', [StudentFeeController::class, 'index']);
    Route::post('/student-fees', [StudentFeeController::class, 'store']);
    Route::delete('/student-fees/{studentFee}', [StudentFeeController::class, 'destroy']);

    Route::prefix('setup')->group(function () {
        Route::get('/academic-years', [AcademicYearController::class, 'index']);
        Route::post('/academic-years', [AcademicYearController::class, 'store']);
        Route::patch('/academic-years/{academicYear}', [AcademicYearController::class, 'update']);

        Route::get('/classes', [SchoolClassController::class, 'index']);
        Route::post('/classes', [SchoolClassController::class, 'store']);
        Route::patch('/classes/{schoolClass}', [SchoolClassController::class, 'update']);

        Route::get('/fee-types', [FeeTypeController::class, 'index']);
        Route::post('/fee-types', [FeeTypeController::class, 'store']);
        Route::patch('/fee-types/{feeType}', [FeeTypeController::class, 'update']);

        Route::get('/fee-structures', [FeeStructureController::class, 'index']);
        Route::post('/fee-structures', [FeeStructureController::class, 'store']);
        Route::patch('/fee-structures/{feeStructure}', [FeeStructureController::class, 'update']);
    });
});

Route::middleware(['auth:sanctum', 'active', 'role:student'])
    ->get('/student/fees', [StudentFeeController::class, 'mine']);
