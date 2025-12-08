<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?> - AI Scheduler</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f5f5f5;
        }
        
        .chat-container {
            max-width: 1200px;
            margin: 20px auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .chat-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
        }
        
        .chat-header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 600;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            margin-top: 5px;
        }
        
        .status-ready {
            background: rgba(255,255,255,0.3);
        }
        
        .status-degraded {
            background: rgba(255,200,0,0.3);
        }
        
        .chat-body {
            display: flex;
            height: 600px;
        }
        
        .chat-sidebar {
            width: 300px;
            border-right: 1px solid #e0e0e0;
            background: #fafafa;
            overflow-y: auto;
        }
        
        .chat-main {
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
        }
        
        .message {
            margin-bottom: 20px;
            display: flex;
            animation: fadeIn 0.3s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .message.user {
            justify-content: flex-end;
        }
        
        .message-content {
            max-width: 70%;
            padding: 12px 16px;
            border-radius: 18px;
            word-wrap: break-word;
        }
        
        .message.user .message-content {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-bottom-right-radius: 4px;
        }
        
        .message.assistant .message-content {
            background: #f0f0f0;
            color: #333;
            border-bottom-left-radius: 4px;
        }
        
        .message-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 10px;
            font-size: 18px;
        }
        
        .message.user .message-avatar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .message.assistant .message-avatar {
            background: #4CAF50;
            color: white;
        }
        
        .chat-input-area {
            border-top: 1px solid #e0e0e0;
            padding: 20px;
            background: white;
        }
        
        .chat-input {
            display: flex;
            gap: 10px;
        }
        
        .chat-input textarea {
            flex: 1;
            border: 2px solid #e0e0e0;
            border-radius: 25px;
            padding: 12px 20px;
            resize: none;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        .chat-input textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .btn-send {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .btn-send:hover {
            transform: scale(1.05);
        }
        
        .btn-send:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .suggested-queries {
            padding: 15px;
        }
        
        .suggested-queries h6 {
            font-size: 13px;
            color: #666;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .suggestion-chip {
            display: block;
            padding: 10px 15px;
            margin-bottom: 8px;
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            font-size: 13px;
            color: #333;
            text-decoration: none;
            transition: all 0.2s;
            cursor: pointer;
        }
        
        .suggestion-chip:hover {
            background: #f5f5f5;
            border-color: #667eea;
            transform: translateX(5px);
        }
        
        .typing-indicator {
            display: flex;
            gap: 4px;
            padding: 12px 16px;
        }
        
        .typing-indicator span {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #999;
            animation: typing 1.4s infinite;
        }
        
        .typing-indicator span:nth-child(2) {
            animation-delay: 0.2s;
        }
        
        .typing-indicator span:nth-child(3) {
            animation-delay: 0.4s;
        }
        
        @keyframes typing {
            0%, 60%, 100% { transform: translateY(0); }
            30% { transform: translateY(-10px); }
        }
        
        .empty-state {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: #999;
            text-align: center;
        }
        
        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.3;
        }
        
        .system-status {
            padding: 15px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .status-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            font-size: 12px;
        }
        
        .status-item i {
            margin-right: 5px;
        }
        
        .status-ok {
            color: #4CAF50;
        }
        
        .status-error {
            color: #f44336;
        }
        
        .action-buttons {
            padding: 15px;
            border-top: 1px solid #e0e0e0;
        }
        
        .action-buttons button {
            width: 100%;
            margin-bottom: 8px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="/dashboard">AI Scheduler</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="/dashboard">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/teachers">Teachers</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/schedules">Schedules</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="/chatbot">AI Assistant</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="chat-container">
        <div class="chat-header">
            <h1><i class="bi bi-robot"></i> AI Scheduling Assistant</h1>
            <span class="status-badge <?= $status['ready'] ? 'status-ready' : 'status-degraded' ?>">
                <?= $status['ready'] ? '● Ready' : '● Not Ready' ?>
            </span>
        </div>
        
        <div class="chat-body">
            <div class="chat-sidebar">
                <div class="system-status">
                    <h6>System Status</h6>
                    <div class="status-item">
                        <span><i class="bi bi-check-circle"></i> Chatbot Script</span>
                        <i class="bi <?= $status['chatbot_script_exists'] ? 'bi-check-circle-fill status-ok' : 'bi-x-circle-fill status-error' ?>"></i>
                    </div>
                    <div class="status-item">
                        <span><i class="bi bi-cpu"></i> Ollama Service</span>
                        <i class="bi <?= $status['ollama_running'] ? 'bi-check-circle-fill status-ok' : 'bi-x-circle-fill status-error' ?>"></i>
                    </div>
                    <div class="status-item">
                        <span><i class="bi bi-database"></i> Knowledge Base</span>
                        <i class="bi <?= $status['knowledge_base_exists'] ? 'bi-check-circle-fill status-ok' : 'bi-x-circle-fill status-error' ?>"></i>
                    </div>
                </div>
                
                <div class="suggested-queries">
                    <h6>Suggested Questions</h6>
                    <?php foreach ($suggested_queries as $query): ?>
                        <a href="#" class="suggestion-chip" data-query="<?= esc($query) ?>">
                            <?= esc($query) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
                
                <div class="action-buttons">
                    <button class="btn btn-sm btn-outline-primary" id="btnRebuildKB">
                        <i class="bi bi-arrow-repeat"></i> Rebuild Knowledge Base
                    </button>
                    <button class="btn btn-sm btn-outline-danger" id="btnClearHistory">
                        <i class="bi bi-trash"></i> Clear History
                    </button>
                </div>
            </div>
            
            <div class="chat-main">
                <div class="chat-messages" id="chatMessages">
                    <?php if (!$status['ready']): ?>
                        <div class="alert alert-warning m-3">
                            <h5><i class="bi bi-exclamation-triangle"></i> Setup Required</h5>
                            <p>The AI Assistant is not fully configured. Please ensure:</p>
                            <ul>
                                <?php if (!$status['ollama_running']): ?>
                                    <li>Ollama is installed and running (visit <a href="https://ollama.com" target="_blank">ollama.com</a>)</li>
                                <?php endif; ?>
                                <?php if (!$status['knowledge_base_exists']): ?>
                                    <li>Knowledge base is built (click "Rebuild Knowledge Base" button)</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <div class="empty-state" id="emptyState">
                        <i class="bi bi-chat-dots"></i>
                        <h5>How can I help you today?</h5>
                        <p>Ask me anything about schedules, teachers, rooms, or subjects</p>
                    </div>
                </div>
                
                <div class="chat-input-area">
                    <div class="chat-input">
                        <textarea 
                            id="messageInput" 
                            rows="1" 
                            placeholder="Ask me about schedules, teachers, rooms..."
                            <?= !$status['ready'] ? 'disabled' : '' ?>
                        ></textarea>
                        <button 
                            class="btn-send" 
                            id="btnSend"
                            <?= !$status['ready'] ? 'disabled' : '' ?>
                        >
                            <i class="bi bi-send-fill"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const chatMessages = document.getElementById('chatMessages');
        const messageInput = document.getElementById('messageInput');
        const btnSend = document.getElementById('btnSend');
        const emptyState = document.getElementById('emptyState');
        const btnRebuildKB = document.getElementById('btnRebuildKB');
        const btnClearHistory = document.getElementById('btnClearHistory');
        
        // Auto-resize textarea
        messageInput.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 150) + 'px';
        });
        
        // Handle suggestion clicks
        document.querySelectorAll('.suggestion-chip').forEach(chip => {
            chip.addEventListener('click', function(e) {
                e.preventDefault();
                const query = this.dataset.query;
                messageInput.value = query;
                messageInput.focus();
            });
        });
        
        // Send message
        async function sendMessage() {
            const message = messageInput.value.trim();
            if (!message) return;
            
            // Hide empty state
            emptyState.style.display = 'none';
            
            // Add user message
            addMessage(message, 'user');
            messageInput.value = '';
            messageInput.style.height = 'auto';
            
            // Show typing indicator
            const typingId = addTypingIndicator();
            
            // Disable input
            messageInput.disabled = true;
            btnSend.disabled = true;
            
            try {
                const response = await fetch('/chatbot/chat', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ query: message })
                });
                
                const data = await response.json();
                
                // Remove typing indicator
                removeTypingIndicator(typingId);
                
                if (data.success && data.response) {
                    addMessage(data.response, 'assistant');
                } else {
                    addMessage('Sorry, I encountered an error: ' + (data.error || 'Unknown error'), 'assistant', true);
                }
                
            } catch (error) {
                removeTypingIndicator(typingId);
                addMessage('Sorry, I could not connect to the AI service. Please try again.', 'assistant', true);
            } finally {
                messageInput.disabled = false;
                btnSend.disabled = false;
                messageInput.focus();
            }
        }
        
        function addMessage(content, sender, isError = false) {
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${sender}`;
            
            const avatar = document.createElement('div');
            avatar.className = 'message-avatar';
            avatar.innerHTML = sender === 'user' ? '<i class="bi bi-person-fill"></i>' : '<i class="bi bi-robot"></i>';
            
            const contentDiv = document.createElement('div');
            contentDiv.className = 'message-content';
            if (isError) contentDiv.style.background = '#ffebee';
            contentDiv.textContent = content;
            
            if (sender === 'user') {
                messageDiv.appendChild(contentDiv);
                messageDiv.appendChild(avatar);
            } else {
                messageDiv.appendChild(avatar);
                messageDiv.appendChild(contentDiv);
            }
            
            chatMessages.appendChild(messageDiv);
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }
        
        function addTypingIndicator() {
            const id = 'typing-' + Date.now();
            const messageDiv = document.createElement('div');
            messageDiv.className = 'message assistant';
            messageDiv.id = id;
            
            const avatar = document.createElement('div');
            avatar.className = 'message-avatar';
            avatar.innerHTML = '<i class="bi bi-robot"></i>';
            
            const typing = document.createElement('div');
            typing.className = 'typing-indicator';
            typing.innerHTML = '<span></span><span></span><span></span>';
            
            messageDiv.appendChild(avatar);
            messageDiv.appendChild(typing);
            chatMessages.appendChild(messageDiv);
            chatMessages.scrollTop = chatMessages.scrollHeight;
            
            return id;
        }
        
        function removeTypingIndicator(id) {
            const element = document.getElementById(id);
            if (element) element.remove();
        }
        
        // Event listeners
        btnSend.addEventListener('click', sendMessage);
        
        messageInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });
        
        // Rebuild knowledge base
        btnRebuildKB.addEventListener('click', async function() {
            if (!confirm('This will rebuild the knowledge base from current database. Continue?')) return;
            
            const originalText = this.innerHTML;
            this.innerHTML = '<i class="bi bi-arrow-repeat spinner-border spinner-border-sm"></i> Building...';
            this.disabled = true;
            
            try {
                const response = await fetch('/chatbot/build-kb', { method: 'POST' });
                const data = await response.json();
                
                if (data.success) {
                    alert('Knowledge base rebuilt successfully!');
                    location.reload();
                } else {
                    alert('Failed to rebuild knowledge base: ' + (data.message || 'Unknown error'));
                }
            } catch (error) {
                alert('Error: ' + error.message);
            } finally {
                this.innerHTML = originalText;
                this.disabled = false;
            }
        });
        
        // Clear history
        btnClearHistory.addEventListener('click', async function() {
            if (!confirm('Clear chat history for this session?')) return;
            
            try {
                await fetch('/chatbot/history', { method: 'DELETE' });
                chatMessages.innerHTML = '';
                emptyState.style.display = 'flex';
            } catch (error) {
                alert('Error clearing history: ' + error.message);
            }
        });
    </script>
</body>
</html>
