-- Create reports table for your database
-- Run this in your phpMyAdmin or MySQL command line

CREATE TABLE IF NOT EXISTS `reports` (
  `report_id` int(11) NOT NULL AUTO_INCREMENT,
  `report_type` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `value` varchar(100) NOT NULL,
  `percentage` decimal(5,2) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`report_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert sample report data based on your current database
INSERT INTO `reports` (`report_type`, `title`, `value`, `percentage`, `description`) VALUES
('room_utilization', 'Lecture Hall A', '8 classes', 16.67, 'Large lecture hall with 120 capacity'),
('room_utilization', 'CS Lab 101', '4 classes', 8.33, 'Computer Science laboratory'),
('room_utilization', 'Math Classroom 201', '6 classes', 12.50, 'Mathematics dedicated classroom'),
('room_utilization', 'Physics Lab 301', '3 classes', 6.25, 'Physics laboratory with equipment'),
('room_utilization', 'Biology Lab 401', '2 classes', 4.17, 'Biology laboratory'),
('room_utilization', 'Seminar Room B', '5 classes', 10.42, 'Small seminar room for discussions'),

('teacher_workload', 'Prof. Michael Chen', '12 hours', 60.00, 'Computer Science & Algorithms specialist'),
('teacher_workload', 'Dr. Emily Rodriguez', '15 hours', 83.33, 'Mathematics & Statistics specialist'),
('teacher_workload', 'Prof. David Thompson', '18 hours', 81.82, 'Physics & Engineering specialist'),
('teacher_workload', 'Dr. Lisa Wang', '9 hours', 56.25, 'Biology & Life Sciences specialist'),

('subject_distribution', 'Computer Science', '3 classes', 37.50, 'Data Structures, Database Systems courses'),
('subject_distribution', 'Mathematics', '2 classes', 25.00, 'Advanced Calculus, Discrete Math courses'),
('subject_distribution', 'Physics', '2 classes', 25.00, 'Quantum Physics, Thermodynamics courses'),
('subject_distribution', 'Biology', '1 class', 12.50, 'Molecular Biology, Genetics courses'),

('time_analysis', 'Morning Sessions (8AM-12PM)', '5 classes', 62.50, 'Most popular time slot'),
('time_analysis', 'Afternoon Sessions (12PM-5PM)', '3 classes', 37.50, 'Secondary time slot'),
('time_analysis', 'Peak Day: Monday', '3 classes', 37.50, 'Busiest day of the week'),
('time_analysis', 'Lowest Day: Friday', '1 class', 12.50, 'Lightest day of the week');

-- Query to get room utilization reports
-- SELECT * FROM reports WHERE report_type = 'room_utilization' ORDER BY percentage DESC;

-- Query to get teacher workload reports  
-- SELECT * FROM reports WHERE report_type = 'teacher_workload' ORDER BY percentage DESC;

-- Query to get subject distribution
-- SELECT * FROM reports WHERE report_type = 'subject_distribution' ORDER BY percentage DESC;

-- Query to get time analysis
-- SELECT * FROM reports WHERE report_type = 'time_analysis' ORDER BY percentage DESC;