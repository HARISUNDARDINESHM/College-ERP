<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function attendance()
    {
        return $this->hasMany(Attendance::class, 'student_id');
    }

    public function internalMarks()
    {
        return $this->hasMany(InternalMark::class, 'student_id');
    }

    public function leaves()
    {
        return $this->hasMany(Leave::class);
    }

    public function complaints()
    {
        return $this->hasMany(Complaint::class);
    }

    public function aiChatSessions()
    {
        return $this->hasMany(AIChatSession::class);
    }

    // Helper methods to check user roles
    public function isStudent()
    {
        return $this->role->name === 'student';
    }

    public function isTeacher()
    {
        return $this->role->name === 'teacher';
    }

    public function isHod()
    {
        return $this->role->name === 'hod';
    }

    public function isDean()
    {
        return $this->role->name === 'dean';
    }

    public function isAdmin()
    {
        return $this->role->name === 'admin';
    }
}