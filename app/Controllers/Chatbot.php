<?php

// Chatbot controller neutralized per user request - removed functionality
namespace App\Controllers;

class Chatbot
{
    public function index()
    {
        // intentionally inactive
        return redirect()->to('/')->with('message', 'Chatbot functionality has been removed');
    }
}
    
    /**
     * Display chatbot interface
     * GET /chatbot
     */
    public function index()
    {
        $data = [
            'title' => 'AI Assistant',
            'status' => $this->chatbot->getStatus(),
            'suggested_queries' => $this->chatbot->getSuggestedQueries()
        ];
        
        return view('chatbot/index', $data);
    }
    
    /**
     * Handle chat message
     * POST /chatbot/chat
     * 
     * Expected JSON: {"query": "What is teacher smith's schedule?"}
     */
    public function chat()
    {
        // Robustly handle JSON and form-encoded requests.
        // Try CodeIgniter JSON parser first, then raw php://input, then form-encoded POST.
            $input = null; // Initialize input variable

            try {
                $input = $this->request->getJSON(true);
            } catch (\Exception $ex) {
                // ignore JSON parse exceptions and try other fallbacks
                $input = null;
            }

        // If CI didn't parse JSON, try raw input (some clients send JSON without proper headers)
            if (empty($input)) {
                $raw = $this->request->getBody();
            if (!empty($raw)) {
                $decoded = json_decode($raw, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $input = $decoded;
                }
            }
        }

        // Fall back to form data
        if (empty($input)) {
                $post = $this->request->getPost();
                $input = is_array($post) ? $post : [];
        }

        // Determine query value from parsed input or fallback to form POST
        $query = '';
        if (is_array($input) && isset($input['query'])) {
            $query = $input['query'];
        } else {
            // final fallback: single post field
            $query = $this->request->getPost('query') ?? '';
        }
        
        if (empty($query)) {
            return $this->respond([
                'success' => false,
                'error' => 'Query is required'
            ], 400);
        }
        
        // Get response from chatbot
        $result = $this->chatbot->chat($query, [
            'user_id' => session()->get('user_id') ?? null,
        ]);
        
        return $this->respond($result);
    }
    
    /**
     * Build/rebuild knowledge base
     * POST /chatbot/build-kb
     */
    public function buildKnowledgeBase()
    {
        // Check if user has admin privileges (add your auth check here)
        // if (!session()->get('is_admin')) {
        //     return $this->respond(['error' => 'Unauthorized'], 403);
        // }
        
        $result = $this->chatbot->buildKnowledgeBase();
        
        return $this->respond($result);
    }
    
    /**
     * Get chatbot status
     * GET /chatbot/status
     */
    public function status()
    {
        $status = $this->chatbot->getStatus();
        
        return $this->respond([
            'success' => true,
            'status' => $status
        ]);
    }
    
    /**
     * Get chat history
     * GET /chatbot/history
     */
    public function history()
    {
        $db = \Config\Database::connect();
        
        if (!$db->tableExists('chat_history')) {
            return $this->respond([
                'success' => true,
                'history' => []
            ]);
        }
        
        $limit = $this->request->getGet('limit') ?? 50;
        $sessionId = $this->request->getGet('session_id') ?? session_id();
        
        $query = $db->table('chat_history')
            ->orderBy('created_at', 'DESC')
            ->limit($limit);
        
        if ($sessionId) {
            $query->where('session_id', $sessionId);
        }
        
        $history = $query->get()->getResultArray();
        
        return $this->respond([
            'success' => true,
            'history' => $history
        ]);
    }
    
    /**
     * Clear chat history
     * DELETE /chatbot/history
     */
    public function clearHistory()
    {
        $db = \Config\Database::connect();
        
        if (!$db->tableExists('chat_history')) {
            return $this->respond([
                'success' => true,
                'message' => 'No history to clear'
            ]);
        }
        
        $sessionId = session_id();
        
        $db->table('chat_history')
            ->where('session_id', $sessionId)
            ->delete();
        
        return $this->respond([
            'success' => true,
            'message' => 'Chat history cleared'
        ]);
    }
    
    /**
     * Get suggested queries
     * GET /chatbot/suggestions
     */
    public function suggestions()
    {
        return $this->respond([
            'success' => true,
            'suggestions' => $this->chatbot->getSuggestedQueries()
        ]);
    }
    
    /**
     * Health check endpoint
     * GET /chatbot/health
     */
    public function health()
    {
        $status = $this->chatbot->getStatus();
        
        $health = [
            'status' => $status['ready'] ? 'healthy' : 'degraded',
            'checks' => [
                'chatbot_script' => $status['chatbot_script_exists'] ? 'pass' : 'fail',
                'ollama_service' => $status['ollama_running'] ? 'pass' : 'fail',
                'knowledge_base' => $status['knowledge_base_exists'] ? 'pass' : 'fail',
            ],
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        $httpCode = $status['ready'] ? 200 : 503;
        
        return $this->respond($health, $httpCode);
    }
}
