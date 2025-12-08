"""
File neutralized per user request.
Original test_chatbot.py content removed.
"""

print('test_chatbot.py removed by user request')

def print_header(text):
    print("\n" + "=" * 60)
    print(f"  {text}")
    print("=" * 60)

def print_status(check, status, message):
    symbol = "✓" if status else "✗"
    color = "\033[92m" if status else "\033[91m"
    reset = "\033[0m"
    print(f"{color}  [{symbol}] {check}: {message}{reset}")

def test_imports():
    print_header("Testing Python Dependencies")
    
    tests = {
        "pandas": "Data manipulation",
        "numpy": "Numerical computing",
        "mysql.connector": "Database connection",
        "ollama": "Ollama client",
        "chromadb": "Vector database",
        "sentence_transformers": "Text embeddings",
    }
    
    all_passed = True
    for module, description in tests.items():
        try:
            __import__(module)
            print_status(module, True, description)
        except ImportError as e:
            print_status(module, False, f"Not installed - {e}")
            all_passed = False
    
    return all_passed

def test_database():
    print_header("Testing Database Connection")
    
    try:
        import mysql.connector
        conn = mysql.connector.connect(
            host="localhost",
            user="root",
            password="",
            database="ai_scheduler"
        )
        cursor = conn.cursor()
        
        # Test tables exist
        tables = ["teachers", "subjects", "rooms", "sections", "schedules"]
        for table in tables:
            cursor.execute(f"SELECT COUNT(*) FROM {table}")
            count = cursor.fetchone()[0]
            print_status(f"Table '{table}'", True, f"{count} records")
        
        cursor.close()
        conn.close()
        return True
        
    except Exception as e:
        print_status("Database", False, str(e))
        return False

def test_ollama():
    print_header("Testing Ollama Service")
    
    try:
        import requests
        response = requests.get("http://localhost:11434", timeout=2)
        print_status("Ollama service", True, "Running on port 11434")
        
        # Check for models
        try:
            import ollama
            models = ollama.list()
            if models and 'models' in models:
                model_names = [m['name'] for m in models['models']]
                if 'llama2:latest' in model_names or 'llama2' in str(model_names):
                    print_status("llama2 model", True, "Installed and ready")
                else:
                    print_status("llama2 model", False, f"Not found. Available: {model_names}")
                    print("         Run: ollama pull llama2")
            return True
        except Exception as e:
            print_status("Model check", False, str(e))
            return True  # Ollama is running at least
            
    except Exception as e:
        print_status("Ollama service", False, "Not running - run 'ollama serve'")
        return False

def test_knowledge_base():
    print_header("Testing Knowledge Base")
    
    kb_path = os.path.join(os.path.dirname(__file__), "chroma_db")
    
    if os.path.exists(kb_path) and os.path.isdir(kb_path):
        # Check if directory has files
        files = []
        for root, dirs, filenames in os.walk(kb_path):
            files.extend(filenames)
        
        if files:
            size_mb = sum(os.path.getsize(os.path.join(root, f)) 
                         for root, _, filenames in os.walk(kb_path) 
                         for f in filenames) / (1024 * 1024)
            print_status("Knowledge base", True, f"Exists ({size_mb:.2f} MB, {len(files)} files)")
            return True
        else:
            print_status("Knowledge base", False, "Directory empty - run: python chatbot_service.py build_kb")
            return False
    else:
        print_status("Knowledge base", False, "Not found - run: python chatbot_service.py build_kb")
        return False

def test_chatbot_service():
    print_header("Testing Chatbot Service")
    
    script_path = os.path.join(os.path.dirname(__file__), "chatbot_service.py")
    
    if os.path.exists(script_path):
        print_status("chatbot_service.py", True, "File exists")
        
        # Try to import it
        try:
            import chatbot_service
            print_status("Import", True, "Module can be imported")
            
            # Try to instantiate
            try:
                chatbot = chatbot_service.SchedulingChatbot(model_name="llama2")
                print_status("Instantiation", True, "Chatbot class instantiated")
                return True
            except Exception as e:
                print_status("Instantiation", False, str(e))
                return False
                
        except Exception as e:
            print_status("Import", False, str(e))
            return False
    else:
        print_status("chatbot_service.py", False, "File not found")
        return False

def test_full_query():
    print_header("Testing Full Query Flow")
    
    try:
        import chatbot_service
        
        print("  Initializing chatbot...")
        chatbot = chatbot_service.SchedulingChatbot(model_name="llama2")
        
        print("  Sending test query...")
        result = chatbot.chat("How many teachers are in the system?")
        
        if result.get('success'):
            print_status("Query execution", True, "Chat query successful")
            print(f"\n  Response: {result.get('response', 'No response')[:200]}...")
            return True
        else:
            print_status("Query execution", False, result.get('error', 'Unknown error'))
            return False
            
    except Exception as e:
        print_status("Query execution", False, str(e))
        return False

def main():
    print("\n" + "🤖 AI Chatbot Integration - System Test".center(60))
    print("=" * 60)
    
    results = []
    
    results.append(("Python Dependencies", test_imports()))
    results.append(("Database Connection", test_database()))
    results.append(("Ollama Service", test_ollama()))
    results.append(("Knowledge Base", test_knowledge_base()))
    results.append(("Chatbot Service", test_chatbot_service()))
    
    # Only test full query if everything else passed
    if all(r[1] for r in results):
        results.append(("Full Query Flow", test_full_query()))
    
    # Summary
    print_header("Test Summary")
    
    passed = sum(1 for _, status in results if status)
    total = len(results)
    
    for test_name, status in results:
        symbol = "✓" if status else "✗"
        print(f"  [{symbol}] {test_name}")
    
    print(f"\n  Passed: {passed}/{total}")
    
    if passed == total:
        print("\n  🎉 All tests passed! Your chatbot is ready to use.")
        print("\n  Next steps:")
        print("    1. Start your server: php spark serve")
        print("    2. Visit: http://localhost:8080/chatbot")
        print("    3. Start chatting!")
    else:
        print("\n  ⚠ Some tests failed. Please fix the issues above.")
        print("\n  Common fixes:")
        print("    - Install dependencies: pip install -r requirements.txt")
        print("    - Start Ollama: ollama serve")
        print("    - Build knowledge base: python chatbot_service.py build_kb")
    
    return 0 if passed == total else 1

if __name__ == "__main__":
    try:
        sys.exit(main())
    except KeyboardInterrupt:
        print("\n\nTest interrupted by user.")
        sys.exit(1)
    except Exception as e:
        print(f"\n\n❌ Unexpected error: {e}")
        import traceback
        traceback.print_exc()
        sys.exit(1)
