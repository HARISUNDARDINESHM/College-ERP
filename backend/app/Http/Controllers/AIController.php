<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Attendance;
use App\Models\InternalMark;
use App\Models\Timetable;
use App\Models\Circular;
use App\Models\AIChatSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class AIController extends Controller
{
    public function handleQuery(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'query' => 'required|string|max:1000'
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }

        $user = $request->user();
        $query = strtolower($request->query);

        // Process the query and determine intent
        $intent = $this->determineIntent($query);
        
        switch ($intent) {
            case 'attendance':
                $response = $this->handleAttendanceQuery($user, $query);
                break;
            case 'marks':
                $response = $this->handleMarksQuery($user, $query);
                break;
            case 'timetable':
                $response = $this->handleTimetableQuery($user, $query);
                break;
            case 'circulars':
                $response = $this->handleCircularsQuery($user, $query);
                break;
            default:
                $response = $this->handleGeneralQuery($user, $query);
        }

        // Store the query and response in chat history
        $this->storeChatHistory($user, $query, $response);

        return response()->json([
            'response' => $response,
            'intent' => $intent
        ]);
    }

    private function determineIntent($query)
    {
        if (strpos($query, 'attendance') !== false || 
            strpos($query, 'present') !== false || 
            strpos($query, 'absent') !== false) {
            return 'attendance';
        }

        if (strpos($query, 'mark') !== false || 
            strpos($query, 'score') !== false || 
            strpos($query, 'grade') !== false || 
            strpos($query, 'internal') !== false) {
            return 'marks';
        }

        if (strpos($query, 'timetable') !== false || 
            strpos($query, 'schedule') !== false || 
            strpos($query, 'class') !== false || 
            strpos($query, 'period') !== false) {
            return 'timetable';
        }

        if (strpos($query, 'circular') !== false || 
            strpos($query, 'notice') !== false || 
            strpos($query, 'announcement') !== false) {
            return 'circulars';
        }

        return 'general';
    }

    private function handleAttendanceQuery($user, $query)
    {
        // Extract subject and date information from query
        $subject = $this->extractSubjectFromQuery($query);
        $dateRange = $this->extractDateRangeFromQuery($query);
        
        // Get attendance data based on extracted parameters
        $attendanceQuery = Attendance::where('student_id', $user->id);
        
        if ($subject) {
            $attendanceQuery->whereHas('subject', function($q) use ($subject) {
                $q->where('name', 'like', "%$subject%")
                  ->orWhere('code', 'like', "%$subject%");
            });
        }
        
        if ($dateRange['start']) {
            $attendanceQuery->where('date', '>=', $dateRange['start']);
        }
        
        if ($dateRange['end']) {
            $attendanceQuery->where('date', '<=', $dateRange['end']);
        }
        
        $attendanceRecords = $attendanceQuery->with('subject')->get();
        $summary = $this->calculateAttendanceSummary($attendanceRecords);
        
        // Generate natural language response
        if ($attendanceRecords->isEmpty()) {
            return "I couldn't find any attendance records for the specified criteria.";
        }
        
        $response = "Your attendance summary: ";
        $response .= "Total classes: {$summary['total']}, ";
        $response .= "Present: {$summary['present']}, ";
        $response .= "Absent: {$summary['absent']}, ";
        $response .= "Late: {$summary['late']}. ";
        $response .= "Overall attendance percentage: {$summary['percentage']}%.";
        
        return $response;
    }

    private function handleMarksQuery($user, $query)
    {
        // Extract subject and internal number from query
        $subject = $this->extractSubjectFromQuery($query);
        $internalNumber = $this->extractInternalNumberFromQuery($query);
        
        // Get marks data based on extracted parameters
        $marksQuery = InternalMark::where('student_id', $user->id);
        
        if ($subject) {
            $marksQuery->whereHas('subject', function($q) use ($subject) {
                $q->where('name', 'like', "%$subject%")
                  ->orWhere('code', 'like', "%$subject%");
            });
        }
        
        if ($internalNumber) {
            $marksQuery->where('internal_number', $internalNumber);
        }
        
        $marks = $marksQuery->with('subject')->get();
        
        // Generate natural language response
        if ($marks->isEmpty()) {
            return "I couldn't find any marks records for the specified criteria.";
        }
        
        $response = "Here are your marks: ";
        foreach ($marks as $mark) {
            $response .= "{$mark->subject->name} - Internal {$mark->internal_number}: ";
            $response .= "Marks: {$mark->marks}, ";
            $response .= "Assignment: {$mark->assignment_marks}, ";
            $response .= "Total: {$mark->total}. ";
        }
        
        return $response;
    }

    private function extractSubjectFromQuery($query)
    {
        // Simple implementation - can be enhanced with NLP
        $subjects = ['math', 'mathematics', 'science', 'physics', 'chemistry', 
                    'biology', 'english', 'computer', 'programming', 'database'];
        
        foreach ($subjects as $subject) {
            if (strpos($query, $subject) !== false) {
                return $subject;
            }
        }
        
        return null;
    }

    private function extractDateRangeFromQuery($query)
    {
        $startDate = null;
        $endDate = null;
        
        // Simple implementation for date extraction
        if (strpos($query, 'this week') !== false) {
            $startDate = Carbon::now()->startOfWeek();
            $endDate = Carbon::now()->endOfWeek();
        } elseif (strpos($query, 'this month') !== false) {
            $startDate = Carbon::now()->startOfMonth();
            $endDate = Carbon::now()->endOfMonth();
        } elseif (strpos($query, 'last month') !== false) {
            $startDate = Carbon::now()->subMonth()->startOfMonth();
            $endDate = Carbon::now()->subMonth()->endOfMonth();
        }
        
        return [
            'start' => $startDate ? $startDate->format('Y-m-d') : null,
            'end' => $endDate ? $endDate->format('Y-m-d') : null
        ];
    }

    private function extractInternalNumberFromQuery($query)
    {
        // Extract internal number from query
        if (preg_match('/internal\s*(\d+)/i', $query, $matches)) {
            return (int)$matches[1];
        }
        
        if (preg_match('/internal\s*(one|two|three|four|five)/i', $query, $matches)) {
            $numbers = ['one' => 1, 'two' => 2, 'three' => 3, 'four' => 4, 'five' => 5];
            return $numbers[strtolower($matches[1])] ?? null;
        }
        
        return null;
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

    private function storeChatHistory($user, $query, $response)
    {
        // Store chat history in database
        $user->aiChatSessions()->create([
            'session_token' => session()->getId(),
            'query' => $query,
            'response' => $response,
            'context' => json_encode(['user_id' => $user->id, 'timestamp' => now()])
        ]);
    }

    public function getChatHistory(Request $request)
    {
        $user = $request->user();
        $sessions = $user->aiChatSessions()
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();

        return response()->json([
            'sessions' => $sessions
        ]);
    }
}