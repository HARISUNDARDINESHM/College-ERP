<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\Department;
use App\Models\User;
use App\Models\Subject;
use App\Models\ClassModel;

class CollegeERPSeeder extends Seeder
{
    public function run()
    {
        // Create roles
        $roles = [
            ['name' => 'student', 'description' => 'Regular student'],
            ['name' => 'teacher', 'description' => 'Teaching staff'],
            ['name' => 'class_advisor', 'description' => 'Class advisor'],
            ['name' => 'hod', 'description' => 'Head of Department'],
            ['name' => 'dean', 'description' => 'Dean of the institution'],
            ['name' => 'admin', 'description' => 'System administrator'],
        ];

        foreach ($roles as $role) {
            Role::create($role);
        }

        // Create departments
        $departments = [
            ['name' => 'Computer Science', 'code' => 'CSE'],
            ['name' => 'Electronics', 'code' => 'ECE'],
            ['name' => 'Mechanical', 'code' => 'MECH'],
        ];

        foreach ($departments as $dept) {
            Department::create($dept);
        }

        // Create admin user
        User::create([
            'name' => 'Admin User',
            'email' => 'admin@college.edu',
            'password' => bcrypt('password'),
            'role_id' => 6, // admin
        ]);

        // Create HOD for Computer Science
        $csHod = User::create([
            'name' => 'CS HOD',
            'email' => 'cs.hod@college.edu',
            'password' => bcrypt('password'),
            'role_id' => 4, // hod
            'department_id' => 1, // Computer Science
        ]);

        // Update department with HOD
        Department::where('id', 1)->update(['hod_id' => $csHod->id]);

        // Create teachers
        $teachers = [
            ['name' => 'John Smith', 'email' => 'john.smith@college.edu', 'department_id' => 1],
            ['name' => 'Jane Doe', 'email' => 'jane.doe@college.edu', 'department_id' => 1],
        ];

        foreach ($teachers as $teacher) {
            User::create([
                'name' => $teacher['name'],
                'email' => $teacher['email'],
                'password' => bcrypt('password'),
                'role_id' => 2, // teacher
                'department_id' => $teacher['department_id'],
            ]);
        }

        // Create subjects
        $subjects = [
            ['code' => 'CSE101', 'name' => 'Programming Fundamentals', 'department_id' => 1],
            ['code' => 'CSE102', 'name' => 'Data Structures', 'department_id' => 1],
            ['code' => 'CSE201', 'name' => 'Database Systems', 'department_id' => 1],
        ];

        foreach ($subjects as $subject) {
            Subject::create($subject);
        }

        // Create classes
        $classes = [
            ['name' => 'CSE A', 'department_id' => 1, 'year' => 1],
            ['name' => 'CSE B', 'department_id' => 1, 'year' => 1],
        ];

        foreach ($classes as $class) {
            ClassModel::create($class);
        }

        // Create students
        for ($i = 1; $i <= 20; $i++) {
            User::create([
                'name' => 'Student ' . $i,
                'email' => 'student' . $i . '@college.edu',
                'password' => bcrypt('password'),
                'role_id' => 1, // student
                'department_id' => 1, // Computer Science
            ]);
        }
    }
}