-- Populate historical schedules based on section_subjects (3 sessions per subject for 3 hours/week)
INSERT INTO historical_schedules (teacher_id, subject_id, section_id, room_id, day_of_week, start_time, end_time, semester, school_year)
SELECT 
    (ss.section_id % 5) + 1 as teacher_id,
    ss.subject_id,
    ss.section_id,
    (ss.section_id % 7) + 1 as room_id,
    CASE (ss.id + n.num) % 5
        WHEN 0 THEN 'Monday'
        WHEN 1 THEN 'Tuesday'
        WHEN 2 THEN 'Wednesday'
        WHEN 3 THEN 'Thursday'
        ELSE 'Friday'
    END as day_of_week,
    CASE (ss.id + n.num) % 8
        WHEN 0 THEN '08:00:00'
        WHEN 1 THEN '09:00:00'
        WHEN 2 THEN '10:00:00'
        WHEN 3 THEN '11:00:00'
        WHEN 4 THEN '13:00:00'
        WHEN 5 THEN '14:00:00'
        WHEN 6 THEN '15:00:00'
        ELSE '16:00:00'
    END as start_time,
    CASE (ss.id + n.num) % 8
        WHEN 0 THEN '09:00:00'
        WHEN 1 THEN '10:00:00'
        WHEN 2 THEN '11:00:00'
        WHEN 3 THEN '12:00:00'
        WHEN 4 THEN '14:00:00'
        WHEN 5 THEN '15:00:00'
        WHEN 6 THEN '16:00:00'
        ELSE '17:00:00'
    END as end_time,
    'First Semester',
    '2023-2024'
FROM section_subjects ss
CROSS JOIN (SELECT 0 as num UNION ALL SELECT 1 UNION ALL SELECT 2) n
JOIN subjects sub ON ss.subject_id = sub.id
WHERE n.num < sub.hours_per_week;

-- Populate active schedules matching section_subjects for current year
INSERT INTO schedules (teacher_id, subject_id, section_id, room_id, day_of_week, start_time, end_time, semester, school_year, status, ai_generated, confidence_score)
SELECT 
    (ss.section_id % 5) + 1 as teacher_id,
    ss.subject_id,
    ss.section_id,
    (ss.section_id % 7) + 1 as room_id,
    CASE (ss.id + n.num) % 5
        WHEN 0 THEN 'Monday'
        WHEN 1 THEN 'Tuesday'
        WHEN 2 THEN 'Wednesday'
        WHEN 3 THEN 'Thursday'
        ELSE 'Friday'
    END as day_of_week,
    CASE (ss.id + n.num) % 8
        WHEN 0 THEN '08:00:00'
        WHEN 1 THEN '09:00:00'
        WHEN 2 THEN '10:00:00'
        WHEN 3 THEN '11:00:00'
        WHEN 4 THEN '13:00:00'
        WHEN 5 THEN '14:00:00'
        WHEN 6 THEN '15:00:00'
        ELSE '16:00:00'
    END as start_time,
    CASE (ss.id + n.num) % 8
        WHEN 0 THEN '09:00:00'
        WHEN 1 THEN '10:00:00'
        WHEN 2 THEN '11:00:00'
        WHEN 3 THEN '12:00:00'
        WHEN 4 THEN '14:00:00'
        WHEN 5 THEN '15:00:00'
        WHEN 6 THEN '16:00:00'
        ELSE '17:00:00'
    END as end_time,
    'First Semester',
    '2024-2025',
    'active',
    0,
    NULL
FROM section_subjects ss
CROSS JOIN (SELECT 0 as num UNION ALL SELECT 1 UNION ALL SELECT 2) n
JOIN subjects sub ON ss.subject_id = sub.id
WHERE n.num < sub.hours_per_week;

SELECT COUNT(*) as 'Historical Schedules' FROM historical_schedules;
SELECT COUNT(*) as 'Active Schedules' FROM schedules;
SELECT COUNT(*) as 'Section-Subject Assignments' FROM section_subjects;
