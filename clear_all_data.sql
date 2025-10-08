-- SQL script to delete all data from workload_management database
-- This will clear all data but keep table structures intact

-- Disable foreign key checks to avoid constraint issues
SET FOREIGN_KEY_CHECKS = 0;

-- Delete all data from tables (order matters due to foreign key relationships)
DELETE FROM schedules;
DELETE FROM teachers;
DELETE FROM classes;
DELETE FROM rooms;
DELETE FROM users;

-- Reset auto increment counters to start from 1
ALTER TABLE schedules AUTO_INCREMENT = 1;
ALTER TABLE teachers AUTO_INCREMENT = 1;
ALTER TABLE classes AUTO_INCREMENT = 1;
ALTER TABLE rooms AUTO_INCREMENT = 1;
ALTER TABLE users AUTO_INCREMENT = 1;

-- Re-enable foreign key checks
SET FOREIGN_KEY_CHECKS = 1;

-- Insert professor-focused data
-- Users (Professors, Admin, Staff) - Using hashed passwords
INSERT INTO users (name, email, password, role, created_at) VALUES
('Dr. Sarah Johnson', 'admin@university.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NOW()),
('Prof. Michael Chen', 'mchen@university.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', NOW()),
('Dr. Emily Rodriguez', 'erodriguez@university.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', NOW()),
('Prof. David Thompson', 'dthompson@university.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', NOW()),
('Dr. Lisa Wang', 'lwang@university.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', NOW()),
('Academic Staff Coordinator', 'staff@university.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff', NOW());

-- NOTE: All passwords above are hashed versions of "password"
-- You can login with:
-- Admin: admin@university.edu / password
-- Teachers: mchen@university.edu / password (etc.)
-- Staff: staff@university.edu / password

-- Professors (using teachers table)
INSERT INTO teachers (user_id, specialization, max_hours_per_week, availability) VALUES
(2, 'Computer Science & Algorithms', 20, 'Mon-Wed-Fri Morning, Tue-Thu Afternoon'),
(3, 'Mathematics & Statistics', 18, 'Mon-Wed-Fri Afternoon, Tue-Thu Morning'),
(4, 'Physics & Engineering', 22, 'Mon-Tue-Wed-Thu Morning'),
(5, 'Biology & Life Sciences', 16, 'Tue-Wed-Thu-Fri Afternoon');

-- University Rooms
INSERT INTO rooms (room_name, capacity, type) VALUES
('Lecture Hall A', 120, 'hall'),
('CS Lab 101', 40, 'lab'),
('Math Classroom 201', 50, 'classroom'),
('Physics Lab 301', 35, 'lab'),
('Biology Lab 401', 30, 'lab'),
('Seminar Room B', 25, 'classroom');

-- University Courses
INSERT INTO classes (class_name, subject, hours_per_week, preferred_time) VALUES
('Data Structures & Algorithms', 'Computer Science', 4, 'Morning'),
('Advanced Calculus', 'Mathematics', 3, 'Afternoon'),
('Quantum Physics', 'Physics', 4, 'Morning'),
('Molecular Biology', 'Biology', 3, 'Afternoon'),
('Discrete Mathematics', 'Mathematics', 3, 'Morning'),
('Thermodynamics', 'Physics', 3, 'Afternoon'),
('Database Systems', 'Computer Science', 4, 'Afternoon'),
('Genetics', 'Biology', 3, 'Morning');

-- Professor Schedule Assignments
INSERT INTO schedules (class_id, teacher_id, room_id, day_of_week, time_slot, status) VALUES
(1, 1, 2, 'Monday', '09:00-11:00', 'AI_ASSIGNED'),
(2, 2, 3, 'Tuesday', '14:00-16:00', 'AI_ASSIGNED'),
(3, 3, 4, 'Wednesday', '10:00-12:00', 'AI_ASSIGNED'),
(4, 4, 5, 'Thursday', '15:00-17:00', 'AI_ASSIGNED'),
(5, 2, 3, 'Friday', '09:00-11:00', 'AI_ASSIGNED'),
(6, 3, 1, 'Monday', '14:00-16:00', 'MANUAL_ADJUSTED'),
(7, 1, 2, 'Wednesday', '14:00-17:00', 'AI_ASSIGNED'),
(8, 4, 5, 'Tuesday', '10:00-12:00', 'AI_ASSIGNED');

-- Verification queries (optional - uncomment to check results)
-- SELECT COUNT(*) as users_count FROM users;
-- SELECT COUNT(*) as teachers_count FROM teachers;
-- SELECT COUNT(*) as classes_count FROM classes;
-- SELECT COUNT(*) as rooms_count FROM rooms;
-- SELECT COUNT(*) as schedules_count FROM schedules;

-- View inserted data (optional - uncomment to see the data)
-- SELECT u.name, u.email, u.role, t.specialization FROM users u LEFT JOIN teachers t ON u.user_id = t.user_id;
-- SELECT * FROM rooms;
-- SELECT * FROM classes;
-- SELECT c.class_name, u.name as professor_name, r.room_name, s.day_of_week, s.time_slot 
--   FROM schedules s 
--   JOIN classes c ON s.class_id = c.class_id 
--   JOIN teachers t ON s.teacher_id = t.teacher_id 
--   JOIN users u ON t.user_id = u.user_id 
--   JOIN rooms r ON s.room_id = r.room_id 
--   ORDER BY s.day_of_week, s.time_slot;