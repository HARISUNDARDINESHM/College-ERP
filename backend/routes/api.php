<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\MarksController;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\AIController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\ComplaintController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth routes
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);
    
    // Attendance routes
    Route::post('/attendance', [AttendanceController::class, 'markAttendance']);
    Route::get('/attendance/student/{studentId}', [AttendanceController::class, 'getStudentAttendance']);
    Route::get('/attendance/subject/{subjectId}', [AttendanceController::class, 'getSubjectAttendance']);
    
    // Marks routes
    Route::post('/marks', [MarksController::class, 'store']);
    Route::get('/marks/student/{studentId}', [MarksController::class, 'getStudentMarks']);
    Route::get('/marks/subject/{subjectId}', [MarksController::class, 'getSubjectMarks']);
    
    // Timetable routes
    Route::get('/timetable', [TimetableController::class, 'index']);
    Route::get('/timetable/teacher/{teacherId}', [TimetableController::class, 'getTeacherTimetable']);
    Route::get('/timetable/class/{classId}', [TimetableController::class, 'getClassTimetable']);
    
    // AI Assistant routes
    Route::post('/ai/query', [AIController::class, 'handleQuery']);
    Route::get('/ai/chat-history', [AIController::class, 'getChatHistory']);
    
    // Leave management routes
    Route::post('/leaves', [LeaveController::class, 'store']);
    Route::get('/leaves', [LeaveController::class, 'index']);
    Route::put('/leaves/{id}', [LeaveController::class, 'update']);
    
    // Complaint routes
    Route::post('/complaints', [ComplaintController::class, 'store']);
    Route::get('/complaints', [ComplaintController::class, 'index']);
    Route::put('/complaints/{id}', [ComplaintController::class, 'update']);
    
    // Admin only routes
    Route::middleware('role:admin,hod,dean')->group(function () {
        Route::get('/reports/attendance', [AttendanceController::class, 'generateAttendanceReport']);
        Route::get('/reports/marks', [MarksController::class, 'generateMarksReport']);
    });
});