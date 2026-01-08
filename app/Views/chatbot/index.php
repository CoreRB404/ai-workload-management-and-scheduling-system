<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-robot"></i> AI Assistant Chatbot</h3>
            </div>
            <div class="card-body">
                <div class="chat-container" style="width: 100%; height: 600px; background-color: #f4f4f4; border-radius: 10px; box-shadow: 0 0 10px rgba(0, 0, 0, 0.1); display: flex; flex-direction: column; margin: 0 auto;">
                    <div class="chat-header" style="background-color: #007bff; color: white; padding: 15px; text-align: center; border-radius: 10px 10px 0 0;">
                        <h4>AI Assistant</h4>
                        <small>Your intelligent scheduling assistant</small>
                    </div>
                    <div class="chat-messages" id="chat-messages" style="flex: 1; padding: 15px; overflow-y: auto; display: flex; flex-direction: column;">
                        <!-- Messages will appear here -->
                        <div class="message ai-message" style="margin-bottom: 10px; padding: 10px; border-radius: 10px; max-width: 70%; align-self: flex-start; background-color: #e9ecef; color: black;">
                            Hello! I'm your intelligent scheduling assistant with access to real-time system data. I can answer questions like "How many schedules are there for 2024-2025?" or "List all teachers". If your question is incomplete, I'll suggest more specific ways to ask. Try asking me about schedules, teachers, subjects, rooms, or sections!
                        </div>
                    </div>
                    <div class="chat-input" style="display: flex; padding: 15px; border-top: 1px solid #ddd;">
                        <input id="msg" placeholder="Type a message..." style="flex: 1; padding: 10px; border: 1px solid #ddd; border-radius: 5px; margin-right: 10px;" />
                        <button onclick="sendMessage()" style="padding: 10px 15px; background-color: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer;">Send</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let messages = [{ role: "system", content: "You are a helpful AI assistant for a university scheduling management system with access to real-time database information. Help users with scheduling questions, provide specific details about teachers, subjects, rooms, sections, and current schedules. You can handle specific queries like 'total schedules for 2024-2025' or 'how many teachers'. Extract school years and semesters from natural language queries. When queries are incomplete or ambiguous, suggest more specific alternatives to help users ask better questions. Be conversational and guide users toward clearer, more actionable queries. When users ask about data, provide accurate information from the system database. Be flexible with query interpretation." }];

async function sendMessage() {
    const message = document.getElementById("msg").value.trim();
    if (!message) return;

    // Add user message to chat and messages array
    addMessage(message, 'user');
    messages.push({ role: "user", content: message });
    document.getElementById("msg").value = '';

    // Show typing indicator
    const typingDiv = document.createElement("div");
    typingDiv.classList.add("message", "ai-message");
    typingDiv.id = "typing";
    typingDiv.innerHTML = "<em>AI is typing...</em>";
    document.getElementById("chat-messages").appendChild(typingDiv);
    document.getElementById("chat-messages").scrollTop = document.getElementById("chat-messages").scrollHeight;

    try {
        const requestData = {
            messages: messages
        };

        const res = await fetch("<?= base_url('chatbot/chat') ?>", {
            method: "POST",
            headers: { 
                "Content-Type": "application/json",
                "X-Requested-With": "XMLHttpRequest"
            },
            body: JSON.stringify(requestData)
        });

        // Remove typing indicator
        const typingElement = document.getElementById("typing");
        if (typingElement) typingElement.remove();

        const data = await res.json();
        if (data.reply) {
            addMessage(data.reply, 'ai');
            messages.push({ role: "assistant", content: data.reply });
        } else {
            addMessage("Sorry, I couldn't get a response. Please try again.", 'ai');
        }
    } catch (error) {
        // Remove typing indicator
        const typingElement = document.getElementById("typing");
        if (typingElement) typingElement.remove();

        addMessage("Error: Unable to connect to the AI service. Please check your internet connection.", 'ai');
        console.error('Chat error:', error);
    }
}

function addMessage(text, sender) {
    const messagesDiv = document.getElementById("chat-messages");
    const messageDiv = document.createElement("div");
    messageDiv.classList.add("message", sender + "-message");
    messageDiv.style.cssText = `
        margin-bottom: 10px;
        padding: 10px;
        border-radius: 10px;
        max-width: 70%;
        word-wrap: break-word;
    `;

    if (sender === 'user') {
        messageDiv.style.cssText += `
            align-self: flex-end;
            background-color: #007bff;
            color: white;
        `;
    } else {
        messageDiv.style.cssText += `
            align-self: flex-start;
            background-color: #e9ecef;
            color: black;
        `;
    }

    messageDiv.innerHTML = text.replace(/\n/g, '<br>');
    messagesDiv.appendChild(messageDiv);
    messagesDiv.scrollTop = messagesDiv.scrollHeight;
}

// Allow sending message on Enter key
document.getElementById("msg").addEventListener("keypress", function(event) {
    if (event.key === "Enter") {
        sendMessage();
    }
});

// Focus on input when page loads
document.getElementById("msg").focus();
</script>

<style>
.chat-container .message {
    animation: fadeIn 0.3s ease-in;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.chat-container .chat-messages {
    max-height: 500px;
}

@media (max-width: 768px) {
    .chat-container {
        height: 500px !important;
    }
    .chat-container .chat-messages {
        max-height: 400px;
    }
}
</style>

<?= $this->endSection() ?>