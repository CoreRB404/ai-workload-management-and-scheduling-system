<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use App\Models\ScheduleModel;
use App\Models\TeacherModel;
use App\Models\SubjectModel;
use App\Models\RoomModel;
use App\Models\SectionModel;

class Chatbot extends BaseController
{
    protected $groqApiKey;
    protected $groqApiUrl = 'https://api.groq.com/openai/v1/chat/completions';
    protected $scheduleModel;
    protected $teacherModel;
    protected $subjectModel;
    protected $roomModel;
    protected $sectionModel;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        
        // Load Groq API key from environment or config
        $this->groqApiKey = getenv('GROQ_API_KEY') ?: 'your_groq_api_key_here';
        
        // If API key is still placeholder, try to load from .env file manually
        if ($this->groqApiKey === 'your_groq_api_key_here' && file_exists(ROOTPATH . '.env')) {
            $envContent = file_get_contents(ROOTPATH . '.env');
            $lines = explode("\n", $envContent);
            foreach ($lines as $line) {
                $line = trim($line);
                if (strpos($line, 'GROQ_API_KEY') === 0 && strpos($line, '=') !== false) {
                    list($key, $value) = explode('=', $line, 2);
                    $key = trim($key);
                    $value = trim($value);
                    $this->groqApiKey = $value;
                    break;
                }
            }
        }
        
        // Load models
        $this->scheduleModel = new ScheduleModel();
        $this->teacherModel = new TeacherModel();
        $this->subjectModel = new SubjectModel();
        $this->roomModel = new RoomModel();
        $this->sectionModel = new SectionModel();

        // Load helpers
        helper('school_year');
    }

    public function index()
    {
        return view('chatbot/index', [
            'title' => 'AI Assistant Chatbot'
        ]);
    }

    public function chat()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Invalid request']);
        }

        $json = $this->request->getJSON(true);
        $messages = $json['messages'] ?? [];

        if (empty($messages)) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'No messages provided']);
        }

        // Check if API key is configured
        if ($this->groqApiKey === 'your_groq_api_key_here') {
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Groq API key not configured']);
        }

        // Add system context if this is the first user message
        if (count($messages) === 2 && $messages[0]['role'] === 'system') {
            $systemContext = $this->getSystemContext();
            $messages[0]['content'] = $systemContext;
        }

        // Check if the user is asking for specific data and fetch it
        $enhancedMessages = $this->enhanceWithData($messages);

        // Debug: Log the enhancement
        if (!empty($enhancedMessages) && count($enhancedMessages) > count($messages)) {
            log_message('info', 'Chatbot enhanced query with database data');
        }

        try {
            $response = $this->callGroqAPI($enhancedMessages);
            
            if ($response && isset($response['choices'][0]['message']['content'])) {
                return $this->response->setJSON([
                    'reply' => $response['choices'][0]['message']['content']
                ]);
            } else {
                return $this->response->setStatusCode(500)->setJSON(['error' => 'Invalid API response']);
            }
        } catch (\Exception $e) {
            log_message('error', 'Chatbot API error: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON(['error' => 'AI request failed: ' . $e->getMessage()]);
        }
    }

    private function getSystemContext()
    {
        // Get current system statistics
        $totalTeachers = $this->teacherModel->where('status', 'active')->countAllResults();
        $totalSubjects = $this->subjectModel->countAllResults();
        $totalRooms = $this->roomModel->where('status', 'available')->countAllResults();
        $totalSections = $this->sectionModel->countAllResults();
        $activeSchedules = $this->scheduleModel->where('status', 'active')->countAllResults();

        // Get current semester/year info
        $currentSemester = $this->request->getGet('semester') ?? 'First Semester';
        $currentSchoolYear = $this->request->getGet('school_year') ?? default_school_year();

        $context = "You are a helpful AI assistant for a university scheduling management system. ";
        $context .= "The system currently has:\n";
        $context .= "- {$totalTeachers} active teachers\n";
        $context .= "- {$totalSubjects} subjects\n";
        $context .= "- {$totalRooms} available rooms\n";
        $context .= "- {$totalSections} sections\n";
        $context .= "- {$activeSchedules} active schedules\n\n";
        $context .= "Current context: {$currentSemester} {$currentSchoolYear}\n\n";
        $context .= "You can help users with:\n";
        $context .= "- Answering questions about schedules, teachers, subjects, rooms, and sections\n";
        $context .= "- Providing information about the scheduling system\n";
        $context .= "- Offering advice on scheduling best practices\n";
        $context .= "- Handling specific queries like 'total schedules for 2024-2025' or 'how many teachers'\n";
        $context .= "- Extracting school years and semesters from natural language queries\n";
        $context .= "- Suggesting more specific questions when queries are ambiguous\n";
        $context .= "- Explaining how to use the system\n\n";
        $context .= "When users ask about specific data, you can access real-time information from the database. ";
        $context .= "Be flexible with query interpretation - understand phrases like 'how many', 'total', 'list', etc. ";
        $context .= "If a specific school year is mentioned (like '2024-2025'), use that year for the query. ";
        $context .= "If no year is specified, use the current context year. ";
        $context .= "When queries are incomplete or ambiguous, suggest more specific alternatives. ";
        $context .= "Be conversational and helpful - guide users toward better questions. ";
        $context .= "Be helpful, accurate, and provide specific details when possible.";

        return $context;
    }

    private function enhanceWithData($messages)
    {
        $lastMessage = end($messages);
        if ($lastMessage['role'] !== 'user') {
            return $messages;
        }

        $userQuery = strtolower($lastMessage['content']);
        $additionalContext = "";

        // Extract school year from query (e.g., "2024-2025", "2025-2026")
        $schoolYear = $this->extractSchoolYear($userQuery);
        if (!$schoolYear) {
            $schoolYear = $this->request->getGet('school_year') ?? default_school_year();
        }

        // Extract semester from query
        $semester = $this->extractSemester($userQuery);
        if (!$semester) {
            $semester = $this->request->getGet('semester') ?? 'First Semester';
        }

        // Handle incomplete or ambiguous queries
        // Handle incomplete or ambiguous queries first
        $incompleteContext = $this->handleIncompleteQuery($userQuery, $semester, $schoolYear);
        if (!empty($incompleteContext)) {
            $additionalContext .= $incompleteContext;
        } else {
            // Handle specific queries only if not incomplete
            if ($this->isCountQuery($userQuery)) {
                $additionalContext .= $this->handleCountQuery($userQuery, $semester, $schoolYear);
            }
            // Handle schedule-related queries
            elseif (strpos($userQuery, 'schedule') !== false || strpos($userQuery, 'sched') !== false) {
                $additionalContext .= $this->handleScheduleQuery($userQuery, $semester, $schoolYear);
            }
            // Handle teacher queries
            elseif (strpos($userQuery, 'teacher') !== false) {
                $additionalContext .= $this->handleTeacherQuery($userQuery);
            }
            // Handle subject queries
            elseif (strpos($userQuery, 'subject') !== false) {
                $additionalContext .= $this->handleSubjectQuery($userQuery);
            }
            // Handle room queries
            elseif (strpos($userQuery, 'room') !== false) {
                $additionalContext .= $this->handleRoomQuery($userQuery);
            }
            // Handle section queries
            elseif (strpos($userQuery, 'section') !== false) {
                $additionalContext .= $this->handleSectionQuery($userQuery);
            }
        }

        if (!empty($additionalContext)) {
            $messages[] = [
                'role' => 'system',
                'content' => "Additional context from the database:" . $additionalContext
            ];
        }

        return $messages;
    }

    private function handleIncompleteQuery($query, $semester, $schoolYear)
    {
        $context = "";

        // Handle incomplete schedule queries
        if (preg_match('/^(schedules?|sched)\s*$/i', $query) ||
            (preg_match('/^(schedules?|sched)\s+(for|in)?\s*(\d{4}-\d{4})?\s*$/i', $query) && !preg_match('/\d{4}-\d{4}/', $query))) {
            $count = $this->scheduleModel->where('status', 'active')
                                        ->where('semester', $semester)
                                        ->where('school_year', $schoolYear)
                                        ->countAllResults();
            $context .= "\n\nI see you want information about schedules. Here are some specific questions you can ask:\n";
            $context .= "- 'How many schedules are there?'\n";
            $context .= "- 'List all current schedules'\n";
            $context .= "- 'Show schedules for {$schoolYear}'\n";
            $context .= "- 'What schedules are active this semester?'\n";
            $context .= "- 'How many schedules for 2024-2025?'\n";
            if ($count > 0) {
                $context .= "\nThere are currently {$count} active schedules for {$semester} {$schoolYear}.";
            }
        }
        // Handle incomplete teacher queries
        elseif (preg_match('/^(teachers?|teach)\s*$/i', $query) || $query === 'teacher') {
            $count = $this->teacherModel->where('status', 'active')->countAllResults();
            $context .= "\n\nI see you want information about teachers. Here are some specific questions you can ask:\n";
            $context .= "- 'How many teachers are there?'\n";
            $context .= "- 'List all active teachers'\n";
            $context .= "- 'Show me the teachers'\n";
            if ($count > 0) {
                $context .= "\nThere are currently {$count} active teachers in the system.";
            }
        }
        // Handle incomplete subject queries
        elseif (preg_match('/^(subjects?|subj)\s*$/i', $query) || $query === 'subject') {
            $count = $this->subjectModel->countAllResults();
            $context .= "\n\nI see you want information about subjects. Here are some specific questions you can ask:\n";
            $context .= "- 'How many subjects are there?'\n";
            $context .= "- 'List all subjects'\n";
            $context .= "- 'What subjects do we have?'\n";
            if ($count > 0) {
                $context .= "\nThere are currently {$count} subjects in the system.";
            }
        }
        // Handle incomplete room queries
        elseif (preg_match('/^(rooms?|rms?)\s*$/i', $query) || $query === 'room') {
            $count = $this->roomModel->where('status', 'available')->countAllResults();
            $context .= "\n\nI see you want information about rooms. Here are some specific questions you can ask:\n";
            $context .= "- 'How many rooms are available?'\n";
            $context .= "- 'List all available rooms'\n";
            $context .= "- 'What rooms can we use?'\n";
            if ($count > 0) {
                $context .= "\nThere are currently {$count} available rooms in the system.";
            }
        }
        // Handle incomplete section queries
        elseif (preg_match('/^(sections?|secs?)\s*$/i', $query) || $query === 'section') {
            $count = $this->sectionModel->countAllResults();
            $context .= "\n\nI see you want information about sections. Here are some specific questions you can ask:\n";
            $context .= "- 'How many sections are there?'\n";
            $context .= "- 'List all sections'\n";
            $context .= "- 'What sections do we have?'\n";
            if ($count > 0) {
                $context .= "\nThere are currently {$count} sections in the system.";
            }
        }
        // Handle vague queries
        elseif (preg_match('/^(what|how|show|list|tell me)\s+(is|are|do|does|can|should)/i', $query) ||
                preg_match('/^(info|information|data|details)/i', $query)) {
            $context .= "\n\nI can help you with information about your scheduling system! Here are some specific questions you can ask:\n";
            $context .= "- 'How many schedules are there?'\n";
            $context .= "- 'List all teachers'\n";
            $context .= "- 'What subjects do we have?'\n";
            $context .= "- 'How many rooms are available?'\n";
            $context .= "- 'Show me the sections'\n";
            $context .= "- 'What schedules are active for {$schoolYear}?'\n";
        }

        return $context;
    }

    private function extractSemester($query)
    {
        if (strpos($query, 'second semester') !== false || strpos($query, '2nd semester') !== false) {
            return 'Second Semester';
        }
        if (strpos($query, 'first semester') !== false || strpos($query, '1st semester') !== false) {
            return 'First Semester';
        }
        return null;
    }

    private function isCountQuery($query)
    {
        $countWords = ['total', 'count', 'how many', 'number of', 'amount of'];
        foreach ($countWords as $word) {
            if (strpos($query, $word) !== false) {
                return true;
            }
        }
        return false;
    }

    private function handleCountQuery($query, $semester, $schoolYear)
    {
        $context = "";

        if (strpos($query, 'schedule') !== false || strpos($query, 'sched') !== false) {
            $count = $this->scheduleModel->where('status', 'active')
                                        ->where('semester', $semester)
                                        ->where('school_year', $schoolYear)
                                        ->countAllResults();
            $context .= "\n\nTotal active schedules for {$semester} {$schoolYear}: {$count}";
        }
        elseif (strpos($query, 'teacher') !== false) {
            $count = $this->teacherModel->where('status', 'active')->countAllResults();
            $context .= "\n\nTotal active teachers: {$count}";
        }
        elseif (strpos($query, 'subject') !== false) {
            $count = $this->subjectModel->countAllResults();
            $context .= "\n\nTotal subjects: {$count}";
        }
        elseif (strpos($query, 'room') !== false) {
            $count = $this->roomModel->where('status', 'available')->countAllResults();
            $context .= "\n\nTotal available rooms: {$count}";
        }
        elseif (strpos($query, 'section') !== false) {
            $count = $this->sectionModel->countAllResults();
            $context .= "\n\nTotal sections: {$count}";
        }

        return $context;
    }

    private function handleScheduleQuery($query, $semester, $schoolYear)
    {
        $context = "";

        if ($this->isCountQuery($query)) {
            $count = $this->scheduleModel->where('status', 'active')
                                        ->where('semester', $semester)
                                        ->where('school_year', $schoolYear)
                                        ->countAllResults();
            $context .= "\n\nTotal active schedules for {$semester} {$schoolYear}: {$count}";
        } else {
            $schedules = $this->scheduleModel->getSchedulesBySemester($semester, $schoolYear, 'active');
            if (!empty($schedules)) {
                $context .= "\n\nActive Schedules ({$semester} {$schoolYear}):\n";
                foreach (array_slice($schedules, 0, 15) as $schedule) {
                    $teacher = $this->teacherModel->find($schedule['teacher_id']);
                    $subject = $this->subjectModel->find($schedule['subject_id']);
                    $room = $this->roomModel->find($schedule['room_id']);
                    $section = $this->sectionModel->find($schedule['section_id']);

                    $context .= "- {$teacher['first_name']} {$teacher['last_name']}: {$subject['name']} in {$room['name']} for {$section['name']} ({$schedule['day_of_week']} {$schedule['start_time']}-{$schedule['end_time']})\n";
                }
                if (count($schedules) > 15) {
                    $context .= "... and " . (count($schedules) - 15) . " more schedules\n";
                }
            } else {
                $context .= "\n\nNo active schedules found for {$semester} {$schoolYear}.";
            }
        }

        return $context;
    }

    private function handleTeacherQuery($query)
    {
        $context = "";

        if ($this->isCountQuery($query)) {
            $count = $this->teacherModel->where('status', 'active')->countAllResults();
            $context .= "\n\nTotal active teachers: {$count}";
        } else {
            $teachers = $this->teacherModel->where('status', 'active')->findAll();
            if (!empty($teachers)) {
                $context .= "\n\nActive Teachers:\n";
                foreach ($teachers as $teacher) {
                    $context .= "- {$teacher['first_name']} {$teacher['last_name']} ({$teacher['employee_id']})\n";
                }
            }
        }

        return $context;
    }

    private function handleSubjectQuery($query)
    {
        $context = "";

        if ($this->isCountQuery($query)) {
            $count = $this->subjectModel->countAllResults();
            $context .= "\n\nTotal subjects: {$count}";
        } else {
            $subjects = $this->subjectModel->findAll();
            if (!empty($subjects)) {
                $context .= "\n\nAvailable Subjects:\n";
                foreach ($subjects as $subject) {
                    $context .= "- {$subject['name']} ({$subject['code']})\n";
                }
            }
        }

        return $context;
    }

    private function handleRoomQuery($query)
    {
        $context = "";

        if ($this->isCountQuery($query)) {
            $count = $this->roomModel->where('status', 'available')->countAllResults();
            $context .= "\n\nTotal available rooms: {$count}";
        } else {
            $rooms = $this->roomModel->where('status', 'available')->findAll();
            if (!empty($rooms)) {
                $context .= "\n\nAvailable Rooms:\n";
                foreach ($rooms as $room) {
                    $context .= "- {$room['name']} (Capacity: {$room['capacity']})\n";
                }
            }
        }

        return $context;
    }

    private function handleSectionQuery($query)
    {
        $context = "";

        if ($this->isCountQuery($query)) {
            $count = $this->sectionModel->countAllResults();
            $context .= "\n\nTotal sections: {$count}";
        } else {
            $sections = $this->sectionModel->findAll();
            if (!empty($sections)) {
                $context .= "\n\nSections:\n";
                foreach ($sections as $section) {
                    $context .= "- {$section['name']} ({$section['year_level']} Year)\n";
                }
            }
        }

        return $context;
    }

    private function callGroqAPI($messages)
    {
        $data = [
            'model' => 'llama-3.1-8b-instant',
            'messages' => $messages,
            'max_tokens' => 1000,
            'temperature' => 0.7
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->groqApiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->groqApiKey
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // For development only

        $result = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            throw new \Exception('Groq API request failed with status ' . $httpCode . ': ' . $result);
        }

        return json_decode($result, true);
    }

    private function extractSchoolYear($query)
    {
        // Extract school year patterns like "2024-2025", "2025-2026", etc.
        if (preg_match('/(\d{4}-\d{4})/', $query, $matches)) {
            return $matches[1];
        }
        return null;
    }
}