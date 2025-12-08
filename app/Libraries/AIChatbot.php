<?php

// AIChatbot library neutralized per user request
namespace App\Libraries;

class AIChatbot
{
    public function getStatus(): array
    {
        return ['ready' => false, 'message' => 'AI Chatbot functionality removed by user'];
    }
}
    
    /**
     * Build the knowledge base from current database
     * Should be run after significant data changes
     * 
     * @return array Result with success status and message
     */
    public function buildKnowledgeBase(): array
    {
        log_message('info', 'Building AI chatbot knowledge base...');
        
        $command = sprintf('"%s" "%s" build_kb 2>&1', $this->pythonPath, $this->chatbotScript);
        
        exec($command, $output, $returnCode);
        
        $outputStr = implode("\n", $output);
        log_message('info', 'Knowledge base build output: ' . $outputStr);
        
        if ($returnCode === 0) {
            // Try to parse JSON output
            $lastLine = end($output);
            $result = json_decode($lastLine, true);
            
            if ($result) {
                return $result;
            }
            
            return [
                'success' => true,
                'message' => 'Knowledge base built successfully',
                'output' => $outputStr
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Failed to build knowledge base',
            'error' => $outputStr
        ];
    }
    
    /**
     * Send a query to the AI chatbot
     * 
     * @param string $query User's question
     * @param array $options Additional options (context, user_id, etc.)
     * @return array Response with answer and metadata
     */
    public function chat(string $query, array $options = []): array
    {
        if (empty($query)) {
            return [
                'success' => false,
                'error' => 'Query cannot be empty'
            ];
        }
        
        log_message('info', 'AI Chatbot Query: ' . $query);
        
        // Escape query for command line
        $escapedQuery = escapeshellarg($query);
        
        $command = sprintf('"%s" "%s" chat %s 2>&1', 
            $this->pythonPath, 
            $this->chatbotScript, 
            $escapedQuery
        );
        
        exec($command, $output, $returnCode);
        
        $outputStr = implode("\n", $output);
        log_message('info', 'Chatbot response output: ' . $outputStr);
        
        if ($returnCode === 0) {
            // Try to find and parse JSON response
            foreach (array_reverse($output) as $line) {
                $result = json_decode($line, true);
                if ($result && isset($result['response'])) {
                    // Add chat history logging
                    $this->logChatHistory($query, $result['response'], $options);
                    
                    return $result;
                }
            }
        }
        
        // If we couldn't parse a proper response, return error
        return [
            'success' => false,
            'error' => 'Failed to get valid response from chatbot',
            'output' => $outputStr,
            'return_code' => $returnCode
        ];
    }
    
    /**
     * Start an interactive chat session (for CLI/testing)
     * 
     * @return void
     */
    public function startInteractiveSession(): void
    {
        $command = sprintf('"%s" "%s" interactive', $this->pythonPath, $this->chatbotScript);
        passthru($command);
    }
    
    /**
     * Check if Ollama service is running
     * 
     * @return bool
     */
    public function isOllamaRunning(): bool
    {
        // Try to connect to Ollama default port
        $connection = @fsockopen('localhost', 11434, $errno, $errstr, 1);
        
        if ($connection) {
            fclose($connection);
            return true;
        }
        
        return false;
    }
    
    /**
     * Get chatbot status and configuration
     * 
     * @return array Status information
     */
    public function getStatus(): array
    {
        $status = [
            'chatbot_script_exists' => file_exists($this->chatbotScript),
            'python_path' => $this->pythonPath,
            'ollama_running' => $this->isOllamaRunning(),
            'knowledge_base_exists' => is_dir(ROOTPATH . 'chroma_db'),
        ];
        
        // Check if knowledge base has data
        if ($status['knowledge_base_exists']) {
            $dbPath = ROOTPATH . 'chroma_db';
            $status['knowledge_base_size'] = $this->getDirectorySize($dbPath);
        }
        
        $status['ready'] = $status['chatbot_script_exists'] 
                          && $status['ollama_running'] 
                          && $status['knowledge_base_exists'];
        
        return $status;
    }
    
    /**
     * Log chat history to database
     * 
     * @param string $query
     * @param string $response
     * @param array $options
     * @return void
     */
    protected function logChatHistory(string $query, string $response, array $options = []): void
    {
        try {
            $db = \Config\Database::connect();
            
            // Create chat_history table if it doesn't exist
            if (!$db->tableExists('chat_history')) {
                $forge = \Config\Database::forge();
                $forge->addField([
                    'id' => [
                        'type' => 'INT',
                        'constraint' => 11,
                        'unsigned' => true,
                        'auto_increment' => true,
                    ],
                    'user_id' => [
                        'type' => 'INT',
                        'constraint' => 11,
                        'null' => true,
                    ],
                    'query' => [
                        'type' => 'TEXT',
                    ],
                    'response' => [
                        'type' => 'TEXT',
                    ],
                    'intent' => [
                        'type' => 'VARCHAR',
                        'constraint' => 100,
                        'null' => true,
                    ],
                    'session_id' => [
                        'type' => 'VARCHAR',
                        'constraint' => 255,
                        'null' => true,
                    ],
                    'created_at' => [
                        'type' => 'DATETIME',
                    ],
                ]);
                $forge->addKey('id', true);
                $forge->createTable('chat_history');
            }
            
            $data = [
                'user_id' => $options['user_id'] ?? null,
                'query' => $query,
                'response' => $response,
                'intent' => $options['intent'] ?? null,
                'session_id' => session_id(),
                'created_at' => date('Y-m-d H:i:s'),
            ];
            
            $db->table('chat_history')->insert($data);
            
        } catch (\Exception $e) {
            log_message('error', 'Failed to log chat history: ' . $e->getMessage());
        }
    }
    
    /**
     * Get directory size in bytes
     * 
     * @param string $path
     * @return int
     */
    protected function getDirectorySize(string $path): int
    {
        $size = 0;
        
        if (is_dir($path)) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path)) as $file) {
                if ($file->isFile()) {
                    $size += $file->getSize();
                }
            }
        }
        
        return $size;
    }
    
    /**
     * Format size in human-readable format
     * 
     * @param int $bytes
     * @return string
     */
    public function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }
    
    /**
     * Get suggested queries based on current data
     * 
     * @return array List of suggested queries
     */
    public function getSuggestedQueries(): array
    {
        return [
            "What is Teacher Smith's schedule for this week?",
            "Which rooms are available on Monday at 2pm?",
            "Show me the workload distribution for all teachers",
            "Who are the free teachers on Friday afternoon?",
            "What subjects does the Computer Science department teach?",
            "Which teachers can teach Database Management?",
            "Show me all lecture halls with capacity over 50",
            "What's the schedule for Section BSCS-3A?",
            "How many hours is Professor Johnson teaching this semester?",
            "Find conflicts in the current schedule",
        ];
    }
}
