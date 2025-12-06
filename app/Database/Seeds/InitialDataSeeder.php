<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class InitialDataSeeder extends Seeder
{
    public function run()
    {
        // Seed Teachers
        $teachers = [
            ['employee_id' => 'T001', 'first_name' => 'John', 'last_name' => 'Smith', 'email' => 'john.smith@university.edu', 'department' => 'Computer Science', 'max_hours_per_week' => 40, 'status' => 'active'],
            ['employee_id' => 'T002', 'first_name' => 'Mary', 'last_name' => 'Johnson', 'email' => 'mary.johnson@university.edu', 'department' => 'Mathematics', 'max_hours_per_week' => 35, 'status' => 'active'],
            ['employee_id' => 'T003', 'first_name' => 'Robert', 'last_name' => 'Williams', 'email' => 'robert.williams@university.edu', 'department' => 'Computer Science', 'max_hours_per_week' => 40, 'status' => 'active'],
            ['employee_id' => 'T004', 'first_name' => 'Jennifer', 'last_name' => 'Brown', 'email' => 'jennifer.brown@university.edu', 'department' => 'Information Technology', 'max_hours_per_week' => 38, 'status' => 'active'],
            ['employee_id' => 'T005', 'first_name' => 'Michael', 'last_name' => 'Davis', 'email' => 'michael.davis@university.edu', 'department' => 'Mathematics', 'max_hours_per_week' => 40, 'status' => 'active'],
        ];
        $this->db->table('teachers')->insertBatch($teachers);

        // Seed Subjects
        $subjects = [
            ['subject_code' => 'CS101', 'subject_name' => 'Introduction to Programming', 'units' => 3, 'hours_per_week' => 3, 'level' => '1st Year'],
            ['subject_code' => 'CS102', 'subject_name' => 'Data Structures', 'units' => 3, 'hours_per_week' => 3, 'level' => '2nd Year'],
            ['subject_code' => 'CS201', 'subject_name' => 'Database Systems', 'units' => 3, 'hours_per_week' => 3, 'level' => '2nd Year'],
            ['subject_code' => 'CS301', 'subject_name' => 'Software Engineering', 'units' => 3, 'hours_per_week' => 3, 'level' => '3rd Year'],
            ['subject_code' => 'CS401', 'subject_name' => 'Machine Learning', 'units' => 3, 'hours_per_week' => 3, 'level' => '4th Year'],
            ['subject_code' => 'MATH101', 'subject_name' => 'Calculus I', 'units' => 3, 'hours_per_week' => 3, 'level' => '1st Year'],
            ['subject_code' => 'MATH201', 'subject_name' => 'Discrete Mathematics', 'units' => 3, 'hours_per_week' => 3, 'level' => '2nd Year'],
            ['subject_code' => 'IT101', 'subject_name' => 'Web Development', 'units' => 3, 'hours_per_week' => 3, 'level' => '1st Year'],
        ];
        $this->db->table('subjects')->insertBatch($subjects);

        // Seed Rooms
        $rooms = [
            ['room_number' => 'R101', 'building' => 'Main Building', 'capacity' => 40, 'room_type' => 'lecture', 'status' => 'available'],
            ['room_number' => 'R102', 'building' => 'Main Building', 'capacity' => 35, 'room_type' => 'lecture', 'status' => 'available'],
            ['room_number' => 'R103', 'building' => 'Main Building', 'capacity' => 45, 'room_type' => 'lecture', 'status' => 'available'],
            ['room_number' => 'LAB1', 'building' => 'CS Building', 'capacity' => 30, 'room_type' => 'laboratory', 'status' => 'available'],
            ['room_number' => 'LAB2', 'building' => 'CS Building', 'capacity' => 30, 'room_type' => 'laboratory', 'status' => 'available'],
            ['room_number' => 'R201', 'building' => 'Engineering Building', 'capacity' => 50, 'room_type' => 'lecture', 'status' => 'available'],
            ['room_number' => 'R202', 'building' => 'Engineering Building', 'capacity' => 40, 'room_type' => 'mixed', 'status' => 'available'],
        ];
        $this->db->table('rooms')->insertBatch($rooms);

        // Seed Sections
        $sections = [
            ['section_name' => 'A', 'level' => '1st Year', 'program' => 'BS Computer Science', 'student_count' => 35, 'semester' => 'First Semester', 'school_year' => '2024-2025'],
            ['section_name' => 'B', 'level' => '1st Year', 'program' => 'BS Computer Science', 'student_count' => 32, 'semester' => 'First Semester', 'school_year' => '2024-2025'],
            ['section_name' => 'A', 'level' => '2nd Year', 'program' => 'BS Computer Science', 'student_count' => 30, 'semester' => 'First Semester', 'school_year' => '2024-2025'],
            ['section_name' => 'A', 'level' => '3rd Year', 'program' => 'BS Computer Science', 'student_count' => 28, 'semester' => 'First Semester', 'school_year' => '2024-2025'],
            ['section_name' => 'A', 'level' => '4th Year', 'program' => 'BS Computer Science', 'student_count' => 25, 'semester' => 'First Semester', 'school_year' => '2024-2025'],
            ['section_name' => 'A', 'level' => '1st Year', 'program' => 'BS Information Technology', 'student_count' => 38, 'semester' => 'First Semester', 'school_year' => '2024-2025'],
        ];
        $this->db->table('sections')->insertBatch($sections);

        // Seed Historical Schedules (for AI training)
        $historicalSchedules = [
            // Teacher 1 (John Smith) - CS101
            ['teacher_id' => 1, 'subject_id' => 1, 'section_id' => 1, 'room_id' => 4, 'day_of_week' => 'Monday', 'start_time' => '08:00:00', 'end_time' => '09:00:00', 'semester' => 'First Semester', 'school_year' => '2023-2024', 'performance_rating' => 4.5, 'conflicts_count' => 0],
            ['teacher_id' => 1, 'subject_id' => 1, 'section_id' => 2, 'room_id' => 4, 'day_of_week' => 'Tuesday', 'start_time' => '08:00:00', 'end_time' => '09:00:00', 'semester' => 'First Semester', 'school_year' => '2023-2024', 'performance_rating' => 4.3, 'conflicts_count' => 0],
            
            // Teacher 2 (Mary Johnson) - MATH101
            ['teacher_id' => 2, 'subject_id' => 6, 'section_id' => 1, 'room_id' => 1, 'day_of_week' => 'Wednesday', 'start_time' => '09:00:00', 'end_time' => '10:00:00', 'semester' => 'First Semester', 'school_year' => '2023-2024', 'performance_rating' => 4.7, 'conflicts_count' => 0],
            ['teacher_id' => 2, 'subject_id' => 6, 'section_id' => 2, 'room_id' => 1, 'day_of_week' => 'Thursday', 'start_time' => '09:00:00', 'end_time' => '10:00:00', 'semester' => 'First Semester', 'school_year' => '2023-2024', 'performance_rating' => 4.6, 'conflicts_count' => 0],
            
            // Teacher 3 (Robert Williams) - CS102, CS201
            ['teacher_id' => 3, 'subject_id' => 2, 'section_id' => 3, 'room_id' => 5, 'day_of_week' => 'Monday', 'start_time' => '10:00:00', 'end_time' => '11:00:00', 'semester' => 'First Semester', 'school_year' => '2023-2024', 'performance_rating' => 4.4, 'conflicts_count' => 0],
            ['teacher_id' => 3, 'subject_id' => 3, 'section_id' => 3, 'room_id' => 2, 'day_of_week' => 'Tuesday', 'start_time' => '10:00:00', 'end_time' => '11:00:00', 'semester' => 'First Semester', 'school_year' => '2023-2024', 'performance_rating' => 4.5, 'conflicts_count' => 0],
            
            // Teacher 4 (Jennifer Brown) - IT101
            ['teacher_id' => 4, 'subject_id' => 8, 'section_id' => 6, 'room_id' => 4, 'day_of_week' => 'Friday', 'start_time' => '13:00:00', 'end_time' => '14:00:00', 'semester' => 'First Semester', 'school_year' => '2023-2024', 'performance_rating' => 4.8, 'conflicts_count' => 0],
            
            // Teacher 5 (Michael Davis) - MATH201
            ['teacher_id' => 5, 'subject_id' => 7, 'section_id' => 3, 'room_id' => 3, 'day_of_week' => 'Wednesday', 'start_time' => '14:00:00', 'end_time' => '15:00:00', 'semester' => 'First Semester', 'school_year' => '2023-2024', 'performance_rating' => 4.2, 'conflicts_count' => 0],
        ];
        $this->db->table('historical_schedules')->insertBatch($historicalSchedules);

        echo "Sample data seeded successfully!\n";
    }
}
