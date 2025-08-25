<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    public function markAttendance(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'student_id' => 'required|exists:users,id',
            'subject_id' => 'required|exists:subjects,id',
            'date' => 'required|date',
            'hour' => 'required|integer|min:1|max:8',
            'status' => 'required|in:present,absent,late,on_leave'
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }

        // Check if teacher is authorized to mark attendance for this subject
        $teacher = $request->user();
        if (!$teacher->isTeacher()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $attendance = Attendance::updateOrCreate(
            [
                'student_id' => $request->student_id,
                'subject_id' => $request->subject_id,
                'date' => $request->date,
                'hour' => $request->hour
            ],
            [
                'teacher_id' => $teacher->id,
                'status' => $request->status
            ]
        );

        return response()->json([
            'message' => 'Attendance marked successfully',
            'attendance' => $attendance
        ]);
    }

    public function getStudentAttendance(Request $request, $studentId)
    {
        $user = $request->user();
        
        // Students can only view their own attendance
        if ($user->role->name === 'student' && $user->id != $studentId) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'subject_id' => 'nullable|exists:subjects,id'
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }

        $query = Attendance::where('student_id', $studentId)
            ->whereBetween('date', [$request->start_date, $request->end_date]);

        if ($request->has('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }

        $attendance = $query->with('subject')->get();

        return response()->json([
            'attendance' => $attendance,
            'summary' => $this->calculateAttendanceSummary($attendance)
        ]);
    }

    private function calculateAttendanceSummary($attendanceRecords)
    {
        $total = $attendanceRecords->count();
        $present = $attendanceRecords->where('status', 'present')->count();
        $absent = $attendanceRecords->where('status', 'absent')->count();
        $late = $attendanceRecords->where('status', 'late')->count();
        
        $percentage = $total > 0 ? round(($present / $total) * 100, 2) : 0;

        return [
            'total' => $total,
            'present' => $present,
            'absent' => $absent,
            'late' => $late,
            'percentage' => $percentage
        ];
    }
}