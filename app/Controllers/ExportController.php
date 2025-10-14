<?php

namespace App\Controllers;

use App\Models\ScheduleModel;
use App\Models\TeacherModel;
use TCPDF;

class ExportController extends BaseController
{
    protected $scheduleModel;
    protected $teacherModel;
    protected $classModel;
    protected $roomModel;

    public function __construct()
    {
        $this->scheduleModel = new ScheduleModel();
        $this->teacherModel = new TeacherModel();
        $this->classModel = new \App\Models\ClassModel();
        $this->roomModel = new \App\Models\RoomModel();
    }
    
    /**
     * Export analytics reports as PDF
     */
    public function reportsAsPDF()
    {
        // Check if user is admin
        if (session()->get('role') !== 'admin') {
            return redirect()->to('/login')->with('error', 'Only administrators can access this feature.');
        }
        
        // Get the same data that the reports page uses
        $scheduleStats = $this->scheduleModel->getScheduleStatistics();
        $roomUtilization = $this->roomModel->getRoomUtilization();
        
        // Get teacher workloads
        $teachers = $this->teacherModel->getAllTeachersWithUsers();
        $workloads = [];

        foreach ($teachers as $teacher) {
            $workloadData = $this->teacherModel->getTeacherWorkload($teacher['teacher_id']);
            $workloads[] = [
                'teacher_id' => $teacher['teacher_id'],
                'teacher_name' => $teacher['name'],
                'specialization' => $teacher['specialization'],
                'max_hours' => $workloadData['max_hours'],
                'current_hours' => $workloadData['weekly_hours'],
                'available_hours' => $workloadData['available_hours'],
                'utilization_percentage' => $workloadData['utilization_percentage'],
                'schedule_count' => $workloadData['schedule_count'],
                'is_overloaded' => $workloadData['is_overloaded'],
                'status' => $workloadData['is_overloaded'] ? 'Overloaded' : 
                           ($workloadData['utilization_percentage'] > 80 ? 'High Load' : 
                           ($workloadData['utilization_percentage'] > 50 ? 'Moderate Load' : 'Light Load'))
            ];
        }
        
        // Create new PDF document
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

        // Set document information
        $pdf->SetCreator('Workload Management System');
        $pdf->SetAuthor('AI Workload Management');
        $pdf->SetTitle('Analytics & Reports');
        $pdf->SetSubject('Workload Management Analytics');
        $pdf->SetKeywords('reports, analytics, workload, management, statistics');

        // Set default header and footer data
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(true);
        $pdf->setFooterData(array(0,0,0), array(0,0,0));

        // Set default monospaced font
        $pdf->SetDefaultMonospacedFont('courier');

        // Set margins
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetHeaderMargin(5);
        $pdf->SetFooterMargin(10);

        // Set auto page breaks
        $pdf->SetAutoPageBreak(TRUE, 15);

        // Set image scale factor
        $pdf->setImageScale(1.25);

        // Set font
        $pdf->SetFont('helvetica', '', 10);

        // Add a page
        $pdf->AddPage();
        
        // HTML content for PDF
        $html = '<style>
            h1 { font-size: 20pt; color: #4a5568; }
            h2 { font-size: 14pt; color: #5c6ac4; margin-bottom: 10px; }
            .section-header { background-color: #eef2ff; padding: 5px; color: #5a67d8; font-weight: bold; }
            table { border-collapse: collapse; width: 100%; margin-top: 15px; margin-bottom: 20px; }
            th { background-color: #f7fafc; color: #4a5568; font-weight: bold; padding: 6px; text-align: left; border: 1px solid #e2e8f0; font-size: 9pt; }
            td { border: 1px solid #e2e8f0; padding: 6px; font-size: 9pt; }
            .subheader { color: #4a5568; font-size: 10pt; margin-bottom: 20px; }
            .footer { font-size: 9pt; color: #718096; text-align: center; margin-top: 20px; }
            .progress-container { background-color: #f7fafc; border: 1px solid #e2e8f0; height: 20px; width: 100%; margin-bottom: 10px; }
            .progress-bar { background-color: #4299e1; height: 20px; display: block; }
            .stats-box { border: 1px solid #e2e8f0; padding: 10px; margin-bottom: 15px; background-color: #f9fafb; }
            .overloaded { color: #e53e3e; font-weight: bold; }
            .high-load { color: #dd6b20; font-weight: bold; }
            .moderate-load { color: #3182ce; font-weight: bold; }
            .light-load { color: #38a169; font-weight: bold; }
        </style>';
        
        // Add header
        $html .= '<h1>Analytics & Reports</h1>';
        $html .= '<div class="subheader">Generated on ' . date('F j, Y') . ' by ' . session()->get('name') . '</div>';
        
        // Key Statistics
        $html .= '<div class="section-header">Key Statistics</div>';
        $html .= '<div class="stats-box">';
        $html .= '<table border="0" cellpadding="5">';
        $html .= '<tr>';
        $html .= '<td width="25%"><strong>Total Teachers:</strong> ' . count($workloads) . '</td>';
        $html .= '<td width="25%"><strong>Total Rooms:</strong> ' . count($roomUtilization) . '</td>';
        $html .= '<td width="25%"><strong>Total Schedules:</strong> ' . $scheduleStats['total_schedules'] . '</td>';
        $html .= '<td width="25%"><strong>AI Assigned:</strong> ' . $scheduleStats['ai_assigned'] . '</td>';
        $html .= '</tr>';
        $html .= '</table>';
        $html .= '</div>';
        
        // Room Utilization
        $html .= '<h2>Room Utilization</h2>';
        $html .= '<table border="1" cellpadding="5">';
        $html .= '<tr>
                    <th width="30%">Room</th>
                    <th width="15%">Type</th>
                    <th width="15%">Capacity</th>
                    <th width="15%">Used Slots</th>
                    <th width="15%">Available</th>
                    <th width="10%">Usage %</th>
                  </tr>';
                  
        // Sort rooms by usage percentage
        usort($roomUtilization, function($a, $b) {
            return $b['usage_percentage'] <=> $a['usage_percentage'];
        });
        
        foreach ($roomUtilization as $room) {
            $html .= '<tr>';
            $html .= '<td>' . htmlspecialchars($room['room_name']) . '</td>';
            $html .= '<td>' . htmlspecialchars($room['type']) . '</td>';
            $html .= '<td>' . htmlspecialchars($room['capacity']) . '</td>';
            $html .= '<td>' . htmlspecialchars($room['scheduled_slots']) . '</td>';
            $html .= '<td>' . htmlspecialchars($room['available_slots']) . '</td>';
            $html .= '<td>' . htmlspecialchars($room['usage_percentage']) . '%</td>';
            $html .= '</tr>';
        }
        
        $html .= '</table>';
        
        // Teacher Workloads
        $html .= '<h2>Teacher Workloads</h2>';
        $html .= '<table border="1" cellpadding="5">';
        $html .= '<tr>
                    <th width="30%">Teacher</th>
                    <th width="20%">Specialization</th>
                    <th width="10%">Hours</th>
                    <th width="10%">Max</th>
                    <th width="15%">Usage %</th>
                    <th width="15%">Status</th>
                  </tr>';
                  
        // Sort teachers by utilization percentage
        usort($workloads, function($a, $b) {
            return $b['utilization_percentage'] <=> $a['utilization_percentage'];
        });
        
        foreach ($workloads as $teacher) {
            $statusClass = '';
            if ($teacher['is_overloaded']) {
                $statusClass = ' class="overloaded"';
            } elseif ($teacher['utilization_percentage'] > 80) {
                $statusClass = ' class="high-load"';
            } elseif ($teacher['utilization_percentage'] > 50) {
                $statusClass = ' class="moderate-load"';
            } else {
                $statusClass = ' class="light-load"';
            }
            
            $html .= '<tr>';
            $html .= '<td>' . htmlspecialchars($teacher['teacher_name']) . '</td>';
            $html .= '<td>' . htmlspecialchars($teacher['specialization'] ?? 'Not specified') . '</td>';
            $html .= '<td>' . htmlspecialchars($teacher['current_hours']) . '</td>';
            $html .= '<td>' . htmlspecialchars($teacher['max_hours']) . '</td>';
            $html .= '<td>' . htmlspecialchars($teacher['utilization_percentage']) . '%</td>';
            $html .= '<td' . $statusClass . '>' . htmlspecialchars($teacher['status']) . '</td>';
            $html .= '</tr>';
        }
        
        $html .= '</table>';
        
        // Schedule by Day of Week
        $html .= '<h2>Weekly Distribution</h2>';
        $html .= '<table border="1" cellpadding="5">';
        $html .= '<tr>
                    <th width="30%">Day</th>
                    <th width="25%">Classes</th>
                    <th width="25%">Percentage</th>
                    <th width="20%">Distribution</th>
                  </tr>';
        
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        foreach ($days as $day) {
            $count = $scheduleStats['by_day'][$day] ?? 0;
            $percentage = $scheduleStats['total_schedules'] > 0 ? 
                round(($count / $scheduleStats['total_schedules']) * 100, 1) : 0;
            
            $html .= '<tr>';
            $html .= '<td>' . $day . '</td>';
            $html .= '<td>' . $count . ' classes</td>';
            $html .= '<td>' . $percentage . '%</td>';
            $html .= '<td>';
            $html .= '<div class="progress-container">';
            $html .= '<div class="progress-bar" style="width: ' . $percentage . '%;"></div>';
            $html .= '</div>';
            $html .= '</td>';
            $html .= '</tr>';
        }
        
        $html .= '</table>';
        
        $html .= '<div class="footer">This report was automatically generated by the AI Workload Management System on ' . date('F j, Y \a\t g:i A') . '.</div>';
        
        // Output the HTML content
        $pdf->writeHTML($html, true, false, true, false, '');
        
        // Close and output PDF document
        $pdf->Output('analytics_reports.pdf', 'I');
        exit;
    }

    /**
     * Export teacher schedule as PDF
     * 
     * @param int|null $teacherId Teacher ID to export schedule for (or current logged in teacher if null)
     */
    public function scheduleAsPDF($teacherId = null)
    {
        $userRole = session()->get('role');
        
        // If no teacherId is specified and user is an admin, show the full schedule
        if ($teacherId === null && $userRole === 'admin') {
            return $this->exportAllSchedules();
        }
        
        // If not specified, get current logged in teacher ID
        if ($teacherId === null) {
            $teacherId = session()->get('teacher_id');
            
            // If not a teacher, check for access permissions
            if (!$teacherId) {
                // Only admins can access any teacher's schedule
                if ($userRole !== 'admin') {
                    return redirect()->to('/login')->with('error', 'You must be logged in as a teacher or admin to view schedules.');
                }
            }
        } else {
            // Check if admin (only admins can view other teacher schedules)
            if ($userRole !== 'admin' && session()->get('teacher_id') != $teacherId) {
                return redirect()->to('/login')->with('error', 'You don\'t have permission to view this schedule.');
            }
        }

        // Get teacher information and schedule data
        $teacher = $this->teacherModel->getTeacherWithUser($teacherId);
        $schedule = $this->scheduleModel->getTeacherSchedule($teacherId);

        // If no teacher found
        if (!$teacher) {
            return redirect()->to('/dashboard')->with('error', 'Teacher not found.');
        }

        // Create new PDF document
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

        // Set document information
        $pdf->SetCreator('Workload Management System');
        $pdf->SetAuthor('AI Workload Management');
        $pdf->SetTitle('Teaching Schedule - ' . $teacher['name']);
        $pdf->SetSubject('Weekly Teaching Schedule');
        $pdf->SetKeywords('schedule, teaching, classes, workload, management');

        // Set default header and footer data
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(true);
        $pdf->setFooterData(array(0,0,0), array(0,0,0));

        // Set default monospaced font
        $pdf->SetDefaultMonospacedFont('courier');

        // Set margins
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetHeaderMargin(5);
        $pdf->SetFooterMargin(10);

        // Set auto page breaks
        $pdf->SetAutoPageBreak(TRUE, 15);

        // Set image scale factor
        $pdf->setImageScale(1.25);

        // Set font
        $pdf->SetFont('helvetica', '', 10);

        // Add a page
        $pdf->AddPage();

        // HTML content for PDF
        $html = '<style>
            h1 { font-size: 20pt; color: #4a5568; }
            h2 { font-size: 14pt; color: #5c6ac4; }
            .teacher-name { color: #667eea; font-weight: bold; }
            .section-header { background-color: #eef2ff; padding: 5px; color: #5a67d8; font-weight: bold; }
            table { border-collapse: collapse; width: 100%; margin-top: 15px; }
            th { background-color: #f7fafc; color: #4a5568; font-weight: bold; padding: 8px; text-align: left; border: 1px solid #e2e8f0; }
            td { border: 1px solid #e2e8f0; padding: 8px; }
            .summary { background-color: #f7fafc; padding: 10px; margin-bottom: 15px; }
            .subheader { color: #4a5568; font-size: 10pt; margin-bottom: 20px; }
            .footer { font-size: 9pt; color: #718096; text-align: center; margin-top: 20px; }
        </style>';
        
        // Add header with teacher info
        $html .= '<h1>Weekly Teaching Schedule</h1>';
        $html .= '<div class="subheader">Generated on ' . date('F j, Y') . '</div>';
        
        $html .= '<div class="summary">';
        $html .= '<h2>Teacher: <span class="teacher-name">' . htmlspecialchars($teacher['name']) . '</span></h2>';
        if (!empty($teacher['specialization'])) {
            $html .= '<p>Specialization: ' . htmlspecialchars($teacher['specialization']) . '</p>';
        }
        
        // Calculate summary info
        $totalClasses = count($schedule);
        $activeDays = count(array_unique(array_column($schedule, 'day_of_week')));
        $differentRooms = count(array_unique(array_column($schedule, 'room_name')));
        
        $totalHours = 0;
        foreach ($schedule as $class) {
            if (preg_match('/(\d{2}):(\d{2})-(\d{2}):(\d{2})/', $class['time_slot'], $matches)) {
                $start = intval($matches[1]) + (intval($matches[2]) / 60);
                $end = intval($matches[3]) + (intval($matches[4]) / 60);
                $totalHours += ($end - $start);
            }
        }
        
        $html .= '<p><strong>Total Classes:</strong> ' . $totalClasses . ' | ';
        $html .= '<strong>Weekly Hours:</strong> ' . number_format($totalHours, 1) . ' | ';
        $html .= '<strong>Active Days:</strong> ' . $activeDays . ' | ';
        $html .= '<strong>Different Rooms:</strong> ' . $differentRooms . '</p>';
        $html .= '</div>';
        
        if (empty($schedule)) {
            $html .= '<p><i>No classes have been assigned to this teacher yet.</i></p>';
        } else {
            // Sort schedule by day and time
            $days_order = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
            usort($schedule, function($a, $b) use ($days_order) {
                $day_a = array_search($a['day_of_week'], $days_order);
                $day_b = array_search($b['day_of_week'], $days_order);
                if ($day_a == $day_b) {
                    return strcmp($a['time_slot'], $b['time_slot']);
                }
                return $day_a - $day_b;
            });
            
            $html .= '<div class="section-header">Schedule Details</div>';
            $html .= '<table border="1" cellpadding="5">';
            $html .= '<tr>';
            $html .= '<th width="15%">Day</th>';
            $html .= '<th width="20%">Time</th>';
            $html .= '<th width="30%">Class</th>';
            $html .= '<th width="15%">Subject</th>';
            $html .= '<th width="15%">Room</th>';
            $html .= '<th width="5%">Hours</th>';
            $html .= '</tr>';
            
            $currentDay = '';
            foreach ($schedule as $class) {
                // Group by days with subtle background changes
                if ($currentDay != $class['day_of_week']) {
                    $currentDay = $class['day_of_week'];
                    $bgColor = ($days_order[array_search($currentDay, $days_order)] % 2 == 0) ? '#ffffff' : '#f8fafc';
                    $html .= '<tr bgcolor="' . $bgColor . '">';
                } else {
                    $html .= '<tr>';
                }
                
                $html .= '<td>' . htmlspecialchars($class['day_of_week']) . '</td>';
                $html .= '<td>' . htmlspecialchars($class['time_slot']) . '</td>';
                $html .= '<td>' . htmlspecialchars($class['class_name']) . '</td>';
                $html .= '<td>' . htmlspecialchars($class['subject'] ?? 'N/A') . '</td>';
                $html .= '<td>' . htmlspecialchars($class['room_name']) . '</td>';
                
                // Calculate duration
                $duration = '2.0';
                if (preg_match('/(\d{2}):(\d{2})-(\d{2}):(\d{2})/', $class['time_slot'], $matches)) {
                    $start = intval($matches[1]) + (intval($matches[2]) / 60);
                    $end = intval($matches[3]) + (intval($matches[4]) / 60);
                    $duration = number_format($end - $start, 1);
                }
                $html .= '<td>' . $duration . '</td>';
                $html .= '</tr>';
            }
            
            $html .= '</table>';
        }
        
        $html .= '<div class="footer">This document was automatically generated by the AI Workload Management System on ' . date('F j, Y \a\t g:i A') . '.</div>';
        
        // Output the HTML content
        $pdf->writeHTML($html, true, false, true, false, '');
        
        // Close and output PDF document
        $pdf->Output('teaching_schedule_' . $teacherId . '.pdf', 'I');
        exit;
    }

    /**
     * Export all schedules as PDF (for admin use)
     */
    public function exportAllSchedules()
    {
        // Check if user is admin
        if (session()->get('role') !== 'admin') {
            return redirect()->to('/login')->with('error', 'Only administrators can access this feature.');
        }
        
        // Get all schedules with details
        $schedules = $this->scheduleModel->getCompleteSchedule();

        // Create new PDF document
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

        // Set document information
        $pdf->SetCreator('Workload Management System');
        $pdf->SetAuthor('AI Workload Management');
        $pdf->SetTitle('Complete Schedule');
        $pdf->SetSubject('All Weekly Teaching Schedules');
        $pdf->SetKeywords('schedule, teaching, classes, workload, management');

        // Set default header and footer data
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(true);
        $pdf->setFooterData(array(0,0,0), array(0,0,0));

        // Set default monospaced font
        $pdf->SetDefaultMonospacedFont('courier');

        // Set margins
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetHeaderMargin(5);
        $pdf->SetFooterMargin(10);

        // Set auto page breaks
        $pdf->SetAutoPageBreak(TRUE, 15);

        // Set image scale factor
        $pdf->setImageScale(1.25);

        // Set font
        $pdf->SetFont('helvetica', '', 10);

        // Add a page
        $pdf->AddPage('L'); // Landscape orientation for the master schedule

        // HTML content for PDF
        $html = '<style>
            h1 { font-size: 20pt; color: #4a5568; }
            h2 { font-size: 14pt; color: #5c6ac4; margin-bottom: 10px; }
            .section-header { background-color: #eef2ff; padding: 5px; color: #5a67d8; font-weight: bold; }
            table { border-collapse: collapse; width: 100%; margin-top: 15px; margin-bottom: 20px; }
            th { background-color: #f7fafc; color: #4a5568; font-weight: bold; padding: 6px; text-align: left; border: 1px solid #e2e8f0; font-size: 9pt; }
            td { border: 1px solid #e2e8f0; padding: 6px; font-size: 9pt; }
            .subheader { color: #4a5568; font-size: 10pt; margin-bottom: 20px; }
            .footer { font-size: 9pt; color: #718096; text-align: center; margin-top: 20px; }
            .room-bg { background-color: #e6fffa; }
            .teacher-bg { background-color: #e6f6ff; }
            .class-bg { background-color: #faf5ff; }
        </style>';
        
        // Add header
        $html .= '<h1>Complete Schedule Overview</h1>';
        $html .= '<div class="subheader">Generated on ' . date('F j, Y') . ' by ' . session()->get('name') . '</div>';
        
        // Group schedules by day of week
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $schedulesByDay = [];
        
        foreach ($days as $day) {
            $schedulesByDay[$day] = array_filter($schedules, function($schedule) use ($day) {
                return $schedule['day_of_week'] === $day;
            });
        }
        
        // Get summary stats
        $totalSchedules = count($schedules);
        $totalTeachers = count(array_unique(array_column($schedules, 'teacher_id')));
        $totalRooms = count(array_unique(array_column($schedules, 'room_id')));
        $totalClasses = count(array_unique(array_column($schedules, 'class_id')));
        
        $html .= '<div class="section-header">Schedule Summary</div>';
        $html .= '<table border="1" cellpadding="5">';
        $html .= '<tr>
                    <th>Total Classes</th>
                    <th>Total Teachers</th>
                    <th>Total Rooms</th>
                    <th>Total Schedule Entries</th>
                  </tr>';
        $html .= '<tr>
                    <td>' . $totalClasses . '</td>
                    <td>' . $totalTeachers . '</td>
                    <td>' . $totalRooms . '</td>
                    <td>' . $totalSchedules . '</td>
                  </tr>';
        $html .= '</table>';
        
        // For each day, create a table of schedules
        foreach ($days as $day) {
            if (empty($schedulesByDay[$day])) {
                continue; // Skip days with no schedules
            }
            
            // Sort schedules by time slot
            usort($schedulesByDay[$day], function($a, $b) {
                return strcmp($a['time_slot'], $b['time_slot']);
            });
            
            $html .= '<h2>' . $day . '</h2>';
            
            $html .= '<table border="1" cellpadding="5">';
            $html .= '<tr>
                        <th>Time</th>
                        <th class="teacher-bg">Teacher</th>
                        <th class="class-bg">Class</th>
                        <th>Subject</th>
                        <th class="room-bg">Room</th>
                        <th>Section</th>
                        <th>Duration</th>
                      </tr>';
                      
            foreach ($schedulesByDay[$day] as $schedule) {
                // Calculate duration
                $duration = '2.0';
                if (preg_match('/(\d{2}):(\d{2})-(\d{2}):(\d{2})/', $schedule['time_slot'], $matches)) {
                    $start = intval($matches[1]) + (intval($matches[2]) / 60);
                    $end = intval($matches[3]) + (intval($matches[4]) / 60);
                    $duration = number_format($end - $start, 1);
                }
                
                $html .= '<tr>';
                $html .= '<td><strong>' . htmlspecialchars($schedule['time_slot']) . '</strong></td>';
                $html .= '<td class="teacher-bg">' . htmlspecialchars($schedule['teacher_name']) . '</td>';
                $html .= '<td class="class-bg">' . htmlspecialchars($schedule['class_name']) . '</td>';
                $html .= '<td>' . htmlspecialchars($schedule['subject'] ?? 'N/A') . '</td>';
                $html .= '<td class="room-bg">' . htmlspecialchars($schedule['room_name']) . 
                      ' (' . htmlspecialchars($schedule['room_type']) . ')</td>';
                $html .= '<td>' . htmlspecialchars($schedule['section_code'] ?? 'N/A') . '</td>';
                $html .= '<td>' . $duration . 'h</td>';
                $html .= '</tr>';
            }
            
            $html .= '</table>';
        }
        
        $html .= '<div class="footer">This document was automatically generated by the AI Workload Management System on ' . date('F j, Y \a\t g:i A') . '.</div>';
        
        // Output the HTML content
        $pdf->writeHTML($html, true, false, true, false, '');
        
        // Close and output PDF document
        $pdf->Output('complete_schedule.pdf', 'I');
        exit;
    }
}