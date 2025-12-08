# 🤖 AI Chatbot Integration - NEW FEATURE!

## What's New?

Your scheduling system now includes an **AI-powered chatbot assistant** that can answer questions about teachers, schedules, rooms, and workloads in natural language!

### ✨ Key Features

- 🗣️ **Natural Language Queries** - Ask questions in plain English
- 🔒 **100% Free & Local** - Uses Ollama (no API costs, runs on your server)
- 📊 **Real-Time Data** - Accesses live database for current information
- 🧠 **RAG Technology** - Retrieval-Augmented Generation for accurate answers
- 💬 **Modern Chat UI** - Beautiful, responsive interface
- 🚀 **Easy Setup** - Automated installation script included

---

## 🚀 Quick Start

### 1. Run Setup Script
```powershell
.\setup_chatbot.ps1
```

This will:
- Install Python dependencies (langchain, chromadb, ollama)
- Download and configure Ollama
- Build the knowledge base from your database
- Verify everything is working

### 2. Start Your Server
```powershell
php spark serve
```

### 3. Access the Chatbot
```
http://localhost:8080/chatbot
```

That's it! Start asking questions!

---

## 💬 What Can You Ask?

### Example Queries

**Teacher Schedules:**
- "What is Teacher Smith's schedule for Monday?"
- "Show me all of Professor Johnson's classes"
- "How many hours is Teacher Garcia teaching this week?"

**Room Availability:**
- "Which rooms are available on Monday at 2pm?"
- "Show me all lecture halls with capacity over 50"
- "Is Room 301 available on Friday afternoon?"

**Workload Analysis:**
- "Show me the workload distribution for all teachers"
- "Which teachers are free on Tuesday morning?"
- "Who has the highest teaching load?"

**Subject Information:**
- "Who teaches Database Management?"
- "What subjects require a lab?"
- "Show me all 3rd year Computer Science subjects"

**Schedule Conflicts:**
- "Are there any scheduling conflicts?"
- "Check for overlapping classes in Room 205"

---

## 📋 Requirements

### Software Needed

| Software | Version | Download |
|----------|---------|----------|
| Python | 3.8+ | [python.org](https://python.org) |
| Ollama | Latest | [ollama.com](https://ollama.com) |
| PHP | 7.4+ | Included in XAMPP |

### System Requirements

- **RAM**: 8GB minimum (16GB recommended)
- **Disk**: 5GB free (for AI models)
- **OS**: Windows 10/11, Linux, or macOS

---

## 🏗️ Architecture

```
User → Web UI → CodeIgniter API → Python Service → Ollama (LLM)
                                       ↓
                                 ChromaDB (RAG)
                                       ↓
                                MySQL Database
```

**How it works:**
1. User types question in chat interface
2. Question sent to PHP API endpoint
3. Python service retrieves relevant data from vector database (RAG)
4. Ollama LLM generates natural language response
5. Response displayed in chat UI

---

## 📚 Documentation

- **Full Integration Guide**: `CHATBOT_INTEGRATION_GUIDE.md`
- **Quick Reference**: `CHATBOT_QUICK_REFERENCE.md`
- **Setup Script**: `setup_chatbot.ps1`

---

## 🔧 Maintenance

### Rebuild Knowledge Base

After adding or modifying teachers, schedules, or rooms:

**Via Web UI:**
Click "Rebuild Knowledge Base" button in chatbot interface

**Via Command Line:**
```powershell
python chatbot_service.py build_kb
```

### Check System Status

Visit: `http://localhost:8080/chatbot/health`

---

## 🛠️ Troubleshooting

### Chatbot Not Working?

**1. Check Ollama is Running**
```powershell
curl http://localhost:11434
```

If not running:
```powershell
ollama serve
```

**2. Verify Python Dependencies**
```powershell
pip install -r requirements.txt
```

**3. Test Python Service Directly**
```powershell
python chatbot_service.py chat "test query"
```

**4. Review Logs**
```powershell
type writable\logs\log-*.log
```

See `CHATBOT_QUICK_REFERENCE.md` for more troubleshooting tips.

---

## 🔒 Security

The chatbot is currently **read-only** and cannot modify your database. It can only:
- ✅ Answer questions
- ✅ Retrieve information
- ✅ Analyze data

To enable write operations (schedule modifications), see the Advanced Features section in `CHATBOT_INTEGRATION_GUIDE.md`.

---

## 💡 Tips for Best Results

1. **Be Specific**: "Teacher Smith's Monday 2pm class" vs "schedule"
2. **Use Names**: Reference specific teachers, rooms, or sections
3. **Natural Language**: Ask as if talking to a person
4. **Rebuild KB**: After major data changes for up-to-date answers

---

## 📊 Technology Stack

- **Frontend**: Vanilla JavaScript + Bootstrap 5
- **Backend API**: CodeIgniter 4 (PHP)
- **AI Service**: Python 3.8+
- **LLM Host**: Ollama (local)
- **Model**: Llama 2 (free, open-source)
- **Vector DB**: ChromaDB
- **Embeddings**: Sentence Transformers
- **Framework**: LangChain

All components are **free and open-source**!

---

## 🎯 Use Cases

### For Administrators
- Quickly check teacher availability
- Analyze workload distribution
- Find scheduling conflicts
- Room utilization analysis

### For Teachers
- View personal schedules
- Check room assignments
- Find free colleagues for collaboration

### For Staff
- Answer scheduling queries
- Verify room bookings
- Cross-check class assignments

---

## 🚀 Future Enhancements

Planned features:
- 🔄 Schedule modification capabilities (write actions)
- 🌍 Multi-language support
- 📱 Mobile app integration
- 📊 Analytics dashboard
- 🎤 Voice input/output
- 📧 Email/SMS notifications

---

## 📞 Support

### Getting Help

1. **Check Quick Reference**: `CHATBOT_QUICK_REFERENCE.md`
2. **Read Full Guide**: `CHATBOT_INTEGRATION_GUIDE.md`
3. **Review Logs**: `writable/logs/`
4. **Test Components**: Use health check endpoint

### Common Issues & Solutions

See the Troubleshooting section in `CHATBOT_INTEGRATION_GUIDE.md` for detailed solutions.

---

## ✅ What's Included

New files added to your system:

```
📁 Your Project
├── chatbot_service.py          ← Main Python chatbot service
├── setup_chatbot.ps1            ← Automated setup script
├── requirements.txt             ← Updated with chatbot dependencies
├── CHATBOT_INTEGRATION_GUIDE.md ← Comprehensive documentation
├── CHATBOT_QUICK_REFERENCE.md   ← Quick commands reference
├── README_CHATBOT.md            ← This file
├── chroma_db/                   ← Vector database (created on setup)
└── app/
    ├── Controllers/
    │   └── Chatbot.php          ← REST API controller
    ├── Libraries/
    │   └── AIChatbot.php        ← PHP interface to Python
    ├── Views/
    │   └── chatbot/
    │       └── index.php        ← Chat UI
    └── Config/
        └── Routes.php           ← Updated with chatbot routes
```

---

## 🎉 Ready to Use!

Everything is set up and ready to go. Just run:

```powershell
.\setup_chatbot.ps1
php spark serve
```

Then visit: **http://localhost:8080/chatbot**

Start asking questions and explore the power of AI-assisted scheduling!

---

**Version**: 1.0.0  
**Last Updated**: December 6, 2025  
**License**: Same as main project
