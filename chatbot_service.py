#!/usr/bin/env python3
"""
chatbot_service.py - Removed per user request.
This file is intentionally blank; chatbot functionality has been removed.
"""

if __name__ == '__main__':
    print('chatbot_service.py has been removed per project request')
        
        # Initialize ChromaDB for vector storage (updated configuration)
        self.chroma_client = chromadb.PersistentClient(path="./chroma_db")
        
        # Initialize embedding model
        self.embedding_model = SentenceTransformer('all-MiniLM-L6-v2')
        
        # Get or create collection
        try:
            self.collection = self.chroma_client.get_collection("scheduling_knowledge")
        except:
            self.collection = self.chroma_client.create_collection("scheduling_knowledge")
        
        print(f"[OK] Chatbot initialized with model: {model_name}")
    
    def connect_db(self):
        """Connect to MySQL database"""
        return mysql.connector.connect(**self.db_config)
    
    def build_knowledge_base(self):
        """
        Build RAG knowledge base from scheduling data
        Extracts and indexes all relevant scheduling information
        """
        print("📚 Building knowledge base from database...")
        
        conn = self.connect_db()
        cursor = conn.cursor(dictionary=True)
        
        documents = []
        metadatas = []
        ids = []
        
        # 1. Index Teachers
        cursor.execute("""
            SELECT id, employee_id, first_name, last_name, email, 
                   department, max_hours_per_week, preferred_days, status
            FROM teachers WHERE status = 'active'
        """)
        teachers = cursor.fetchall()
        
        for teacher in teachers:
            doc = f"""Teacher: {teacher['first_name']} {teacher['last_name']}
Employee ID: {teacher['employee_id']}
Email: {teacher['email']}
Department: {teacher['department']}
Max Hours Per Week: {teacher['max_hours_per_week']}
Preferred Days: {teacher['preferred_days'] or 'Not specified'}
Status: {teacher['status']}"""
            
            documents.append(doc)
            metadatas.append({"type": "teacher", "id": teacher['id'], "name": f"{teacher['first_name']} {teacher['last_name']}"})
            ids.append(f"teacher_{teacher['id']}")
        
        print(f"  [OK] Indexed {len(teachers)} teachers")
        
        # 2. Index Subjects
        cursor.execute("SELECT * FROM subjects")
        subjects = cursor.fetchall()
        
        for subject in subjects:
            doc = f"""Subject: {subject['subject_code']} - {subject['subject_name']}
Level: {subject.get('level', 'N/A')}
Hours Per Week: {subject.get('hours_per_week', 'N/A')}"""
            
            documents.append(doc)
            metadatas.append({"type": "subject", "id": subject['id'], "code": subject['subject_code']})
            ids.append(f"subject_{subject['id']}")
        
        print(f"  [OK] Indexed {len(subjects)} subjects")
        
        # 3. Index Rooms
        cursor.execute("SELECT * FROM rooms")
        rooms = cursor.fetchall()
        
        for room in rooms:
            doc = f"""Room: {room['room_number']}
Type: {room.get('room_type', 'Standard')}
Capacity: {room.get('capacity', 'N/A')} students
Status: {room.get('status', 'Active')}"""
            
            documents.append(doc)
            metadatas.append({"type": "room", "id": room['id'], "number": room['room_number']})
            ids.append(f"room_{room['id']}")
        
        print(f"  [OK] Indexed {len(rooms)} rooms")
        
        # 4. Index Sections
        cursor.execute("SELECT * FROM sections")
        sections = cursor.fetchall()
        
        for section in sections:
            doc = f"""Section: {section['section_name']}
Program: {section.get('program', 'N/A')}
Level: {section.get('level', 'N/A')}
Student Count: {section.get('student_count', 'N/A')}"""
            
            documents.append(doc)
            metadatas.append({"type": "section", "id": section['id'], "name": section['section_name']})
            ids.append(f"section_{section['id']}")
        
        print(f"  [OK] Indexed {len(sections)} sections")
        
        # 5. Index Current Schedules
        cursor.execute("""
            SELECT s.*, 
                   t.first_name, t.last_name, t.department,
                   sub.subject_code, sub.subject_name,
                   r.room_number, r.building,
                   sec.section_name, sec.program
            FROM schedules s
            JOIN teachers t ON s.teacher_id = t.id
            JOIN subjects sub ON s.subject_id = sub.id
            JOIN rooms r ON s.room_id = r.id
            JOIN sections sec ON s.section_id = sec.id
            WHERE s.status = 'active'
            ORDER BY s.created_at DESC
            LIMIT 500
        """)
        schedules = cursor.fetchall()
        
        for sched in schedules:
            doc = f"""Schedule Entry:
Teacher: {sched['first_name']} {sched['last_name']} ({sched['department']})
Subject: {sched['subject_code']} - {sched['subject_name']}
Section: {sched['section_name']} ({sched['program']})
Room: {sched['room_number']} in {sched['building']}
Day: {sched['day_of_week']}
Time: {sched['start_time']} to {sched['end_time']}
Semester: {sched['semester']} {sched['school_year']}
AI Generated: {'Yes' if sched['ai_generated'] else 'No'}
Confidence: {sched['confidence_score'] or 'N/A'}"""
            
            documents.append(doc)
            metadatas.append({"type": "schedule", "id": sched['id'], "day": sched['day_of_week']})
            ids.append(f"schedule_{sched['id']}")
        
        print(f"  [OK] Indexed {len(schedules)} schedules")
        
        # 6. Index Database Schema
        schema_doc = """
Database Schema for AI Scheduler:

Tables:
1. teachers:
   - id (primary key)
   - employee_id (unique identifier)
   - first_name, last_name
   - email
   - department
   - max_hours_per_week
   - preferred_days (JSON array)
   - status ('active', 'inactive')

2. subjects:
   - id (primary key)
   - subject_code (unique)
   - subject_name
   - level (grade level)
   - hours_per_week (credit hours)

3. rooms:
   - id (primary key)
   - room_number (unique)
   - building
   - room_type ('classroom', 'lab', etc.)
   - capacity (student capacity)
   - status ('available', 'maintenance')

4. sections:
   - id (primary key)
   - section_name (unique)
   - program (academic program)
   - level (grade level)
   - student_count

5. schedules:
   - id (primary key)
   - teacher_id (foreign key to teachers)
   - subject_id (foreign key to subjects)
   - room_id (foreign key to rooms)
   - section_id (foreign key to sections)
   - day_of_week ('Monday', 'Tuesday', etc.)
   - start_time, end_time
   - semester ('1st', '2nd')
   - school_year
   - status ('active', 'inactive')
   - ai_generated (boolean)
   - confidence_score (0-100)

6. draft_schedules:
   - Similar to schedules but for draft entries before activation

Relationships:
- schedules.teacher_id -> teachers.id
- schedules.subject_id -> subjects.id
- schedules.room_id -> rooms.id
- schedules.section_id -> sections.id
"""
        
        documents.append(schema_doc)
        metadatas.append({"type": "schema", "description": "Database structure and relationships"})
        ids.append("database_schema")
        
        print("  [OK] Indexed database schema")
        
        cursor.close()
        conn.close()
        
        # Add to ChromaDB
        if documents:
            # Clear existing collection
            try:
                self.chroma_client.delete_collection("scheduling_knowledge")
            except:
                pass
            
            self.collection = self.chroma_client.create_collection("scheduling_knowledge")
            
            # Add in batches
            batch_size = 100
            for i in range(0, len(documents), batch_size):
                batch_docs = documents[i:i+batch_size]
                batch_meta = metadatas[i:i+batch_size]
                batch_ids = ids[i:i+batch_size]
                
                self.collection.add(
                    documents=batch_docs,
                    metadatas=batch_meta,
                    ids=batch_ids
                )
            
            print(f"[OK] Knowledge base built successfully! Total documents: {len(documents)}")
            return {"success": True, "total_documents": len(documents)}
        else:
            print("⚠ No documents to index!")
            return {"success": False, "message": "No data available"}
    
    def query_knowledge_base(self, query: str, n_results: int = 5) -> List[Dict]:
        """
        Query the knowledge base using semantic search
        
        Args:
            query: User's question
            n_results: Number of relevant documents to retrieve
            
        Returns:
            List of relevant documents with metadata
        """
        results = self.collection.query(
            query_texts=[query],
            n_results=n_results
        )
        
        relevant_docs = []
        if results['documents']:
            for i, doc in enumerate(results['documents'][0]):
                relevant_docs.append({
                    "content": doc,
                    "metadata": results['metadatas'][0][i],
                    "distance": results['distances'][0][i] if 'distances' in results else None
                })
        
        return relevant_docs
    
    def get_live_data(self, query_type: str, filters: Dict = None) -> Dict:
        """
        Get live data from database for specific queries
        
        Args:
            query_type: Type of data needed (teacher_schedule, room_availability, etc.)
            filters: Additional filters
            
        Returns:
            Dictionary with relevant data
        """
        conn = self.connect_db()
        cursor = conn.cursor(dictionary=True)
        
        result = {}
        
        try:
            if query_type == "teacher_schedule":
                teacher_name = filters.get("teacher_name", "")
                query = """
                    SELECT s.*, 
                           t.first_name, t.last_name,
                           sub.subject_code, sub.subject_name,
                           r.room_number,
                           sec.section_name
                    FROM schedules s
                    JOIN teachers t ON s.teacher_id = t.id
                    JOIN subjects sub ON s.subject_id = sub.id
                    JOIN rooms r ON s.room_id = r.id
                    JOIN sections sec ON s.section_id = sec.id
                    WHERE s.status = 'active'
                    AND CONCAT(t.first_name, ' ', t.last_name) LIKE %s
                    ORDER BY s.day_of_week, s.start_time
                """
                cursor.execute(query, (f"%{teacher_name}%",))
                result['schedules'] = cursor.fetchall()
            
            elif query_type == "room_availability":
                day = filters.get("day", "")
                query = """
                    SELECT r.room_number, r.building, r.capacity,
                           s.day_of_week, s.start_time, s.end_time,
                           CONCAT(t.first_name, ' ', t.last_name) as teacher_name
                    FROM rooms r
                    LEFT JOIN schedules s ON r.id = s.room_id AND s.status = 'active'
                    LEFT JOIN teachers t ON s.teacher_id = t.id
                    WHERE r.status = 'available'
                """
                if day:
                    query += " AND (s.day_of_week = %s OR s.day_of_week IS NULL)"
                    cursor.execute(query, (day,))
                else:
                    cursor.execute(query)
                result['rooms'] = cursor.fetchall()
            
            elif query_type == "teacher_workload":
                query = """
                    SELECT t.first_name, t.last_name, t.max_hours_per_week,
                           COUNT(s.id) as total_classes,
                           SUM(sub.hours_per_week) as total_hours
                    FROM teachers t
                    LEFT JOIN schedules s ON t.id = s.teacher_id AND s.status = 'active'
                    LEFT JOIN subjects sub ON s.subject_id = sub.id
                    WHERE t.status = 'active'
                    GROUP BY t.id
                    ORDER BY total_hours DESC
                """
                cursor.execute(query)
                result['workloads'] = cursor.fetchall()
            
            elif query_type == "free_teachers":
                day = filters.get("day", "Monday")
                time = filters.get("time", "08:00:00")
                query = """
                    SELECT t.id, t.first_name, t.last_name, t.department
                    FROM teachers t
                    WHERE t.status = 'active'
                    AND t.id NOT IN (
                        SELECT teacher_id FROM schedules
                        WHERE status = 'active'
                        AND day_of_week = %s
                        AND start_time <= %s
                        AND end_time > %s
                    )
                """
                cursor.execute(query, (day, time, time))
                result['teachers'] = cursor.fetchall()
        
        finally:
            cursor.close()
            conn.close()
        
        return result
    
    def generate_sql_query(self, user_query: str, context_docs: List[Dict]) -> str:
        """
        Generate SQL query for count queries using predefined patterns
        
        Args:
            user_query: User's question
            context_docs: Relevant documents from knowledge base
            
        Returns:
            Generated SQL query string
        """
        query_lower = user_query.lower()
        
        # Predefined query patterns: (required_keywords, sql)
        patterns = [
            (["teacher"], "SELECT COUNT(*) FROM teachers WHERE status = 'active'"),
            (["schedule"], "SELECT COUNT(*) FROM schedules WHERE status = 'active'"),
            (["subject"], "SELECT COUNT(*) FROM subjects"),
            (["room"], "SELECT COUNT(*) FROM rooms WHERE status = 'available'"),
            (["section"], "SELECT COUNT(*) FROM sections"),
            (["teacher", "schedule"], "SELECT COUNT(DISTINCT teacher_id) FROM schedules WHERE status = 'active'"),
            (["teacher", "schedule", "monday"], "SELECT COUNT(DISTINCT t.id) FROM teachers t JOIN schedules s ON t.id = s.teacher_id WHERE s.day_of_week = 'Monday' AND s.status = 'active' AND t.status = 'active'"),
            (["teacher", "schedule", "tuesday"], "SELECT COUNT(DISTINCT t.id) FROM teachers t JOIN schedules s ON t.id = s.teacher_id WHERE s.day_of_week = 'Tuesday' AND s.status = 'active' AND t.status = 'active'"),
            (["teacher", "schedule", "wednesday"], "SELECT COUNT(DISTINCT t.id) FROM teachers t JOIN schedules s ON t.id = s.teacher_id WHERE s.day_of_week = 'Wednesday' AND s.status = 'active' AND t.status = 'active'"),
            (["teacher", "schedule", "thursday"], "SELECT COUNT(DISTINCT t.id) FROM teachers t JOIN schedules s ON t.id = s.teacher_id WHERE s.day_of_week = 'Thursday' AND s.status = 'active' AND t.status = 'active'"),
            (["teacher", "schedule", "friday"], "SELECT COUNT(DISTINCT t.id) FROM teachers t JOIN schedules s ON t.id = s.teacher_id WHERE s.day_of_week = 'Friday' AND s.status = 'active' AND t.status = 'active'"),
            (["teacher", "schedule", "saturday"], "SELECT COUNT(DISTINCT t.id) FROM teachers t JOIN schedules s ON t.id = s.teacher_id WHERE s.day_of_week = 'Saturday' AND s.status = 'active' AND t.status = 'active'"),
            (["teacher", "schedule", "sunday"], "SELECT COUNT(DISTINCT t.id) FROM teachers t JOIN schedules s ON t.id = s.teacher_id WHERE s.day_of_week = 'Sunday' AND s.status = 'active' AND t.status = 'active'"),
            # Add more as needed
        ]
        
        for keywords, sql in patterns:
            if all(kw in query_lower for kw in keywords):
                return sql
        
        # Fallback: if no match, return empty (will say unable to determine)
        return ""
    
    def execute_sql_query(self, sql: str) -> Any:
        """
        Execute SQL query safely
        
        Args:
            sql: SQL query string
            
        Returns:
            Query result
        """
        if not sql:
            return None
        
        conn = self.connect_db()
        cursor = conn.cursor(dictionary=True)
        
        try:
            cursor.execute(sql)
            result = cursor.fetchall()
            return result
        except Exception as e:
            print(f"Error executing SQL: {e}")
            return None
        finally:
            cursor.close()
            conn.close()
    
    def generate_response(self, user_query: str, context_docs: List[Dict], live_data: Dict = None) -> str:
        """
        Generate response using Ollama with context
        
        Args:
            user_query: User's question
            context_docs: Relevant documents from knowledge base
            live_data: Additional live data from database
            
        Returns:
            AI-generated response
        """
        # Build context from retrieved documents
        context = "\n\n".join([doc['content'] for doc in context_docs])
        
        # Add live data to context if available
        if live_data:
            context += "\n\n=== LIVE DATA ===\n"
            context += json.dumps(live_data, indent=2, default=str)
        
        # Create prompt based on context availability and query relevance
        scheduling_keywords = ["schedule", "teacher", "subject", "room", "class", "section", "time", "day", "week", "semester", "ai", "generate", "assign", "workload", "free", "available", "count", "total", "how many", "number"]
        is_scheduling_query = any(word in user_query.lower() for word in scheduling_keywords)
        
        if context.strip() and is_scheduling_query:
            prompt = f"""You are a scheduling assistant. Answer using the context below. If the information is not in the context, say "I don't have that information."

CONTEXT:
{context}

QUESTION: {user_query}

ANSWER:"""
        else:
            return "I'm a scheduling assistant. I can help with questions about teachers, subjects, rooms, schedules, and more. What would you like to know?"
        
        # Generate response using Ollama
        try:
            response = ollama.generate(
                model=self.model_name,
                prompt=prompt,
                options={
                    "temperature": 1.0,
                    "num_predict": 50,
                    "top_k": 10,
                    "top_p": 0.9
                }
            )
            return response['response']
        except Exception as e:
            return f"Error generating response: {str(e)}\n\nPlease ensure Ollama is running and the model '{self.model_name}' is installed."
    
    def chat(self, user_query: str) -> Dict[str, Any]:
        """
        Main chat interface - handles user queries
        
        Args:
            user_query: User's question
            
        Returns:
            Dictionary with response and metadata
        """
        print(f"\nUser: {user_query}")
        
        # Detect query intent and extract entities
        intent = self.detect_intent(user_query)
        
        # Query knowledge base (skip for small talk)
        relevant_docs = []
        if intent != "small_talk":
            relevant_docs = self.query_knowledge_base(user_query, n_results=5)
        
        # Get live data if needed
        live_data = None
        if intent in ["teacher_schedule", "room_availability", "teacher_workload", "free_teachers"]:
            filters = self.extract_filters(user_query)
            live_data = self.get_live_data(intent, filters)
        
        # For count queries, generate and execute SQL
        if intent == "count_query":
            sql = self.generate_sql_query(user_query, relevant_docs)
            result = self.execute_sql_query(sql)
            if result and len(result) == 1:
                row = result[0]
                # Find the count value (could be 'total', 'COUNT(*)', etc.)
                count = None
                for key, value in row.items():
                    if isinstance(value, int):
                        count = value
                        break
                if count is not None:
                    response = f"The count is {count}."
                else:
                    response = f"Query result: {result}"
            elif result:
                response = f"Query result: {result}"
            else:
                response = "Unable to determine the count."
            print(f"Assistant: {response}")
            return {
                "success": True,
                "query": user_query,
                "response": response,
                "intent": intent,
                "sources": 0,
                "timestamp": datetime.now().isoformat()
            }
        
        # For greetings, respond friendly
        if intent == "greeting":
            response = "Hello! I'm your AI Scheduling Assistant. How can I help you with scheduling queries today?"
            print(f"Assistant: {response}")
            return {
                "success": True,
                "query": user_query,
                "response": response,
                "intent": intent,
                "sources": 0,
                "timestamp": datetime.now().isoformat()
            }
        
        # Generate response
        response = self.generate_response(user_query, relevant_docs, live_data)
        
        print(f"Assistant: {response}")
        
        return {
            "success": True,
            "query": user_query,
            "response": response,
            "intent": intent,
            "sources": len(relevant_docs),
            "timestamp": datetime.now().isoformat()
        }
    
    def detect_intent(self, query: str) -> str:
        """Detect user's intent from query"""
        query_lower = query.lower()
        
        if any(word in query_lower for word in ["schedule", "class", "when", "time"]):
            if any(word in query_lower for word in ["teacher", "professor", "instructor"]):
                return "teacher_schedule"
        
        if any(word in query_lower for word in ["room", "classroom", "available", "free"]):
            return "room_availability"
        
        if any(word in query_lower for word in ["workload", "hours", "teaching load", "busy"]):
            return "teacher_workload"
        
        if any(word in query_lower for word in ["free teacher", "available teacher", "who is free"]):
            return "free_teachers"
        
        if any(word in query_lower for word in ["total", "how many", "count", "number of"]):
            return "count_query"
        
        if any(word in query_lower for word in ["hi", "hello", "hey", "greetings", "good morning", "good afternoon"]):
            return "greeting"
        
        scheduling_keywords = ["schedule", "teacher", "subject", "room", "class", "section", "time", "day", "week", "semester", "ai", "generate", "assign", "workload", "free", "available", "count", "total", "how many", "number"]
        
        if not any(word in query_lower for word in scheduling_keywords):
            return "small_talk"
        
        return "general"
    
    def extract_filters(self, query: str) -> Dict:
        """Extract filters from user query"""
        filters = {}
        query_lower = query.lower()
        
        # Extract day
        days = ["monday", "tuesday", "wednesday", "thursday", "friday", "saturday"]
        for day in days:
            if day in query_lower:
                filters['day'] = day.capitalize()
                break
        
        # Extract teacher name (simple pattern matching)
        # This could be improved with NER
        for word in query.split():
            if word[0].isupper() and len(word) > 2:
                filters['teacher_name'] = filters.get('teacher_name', '') + ' ' + word
        
        if 'teacher_name' in filters:
            filters['teacher_name'] = filters['teacher_name'].strip()
        
        return filters


def main():
    """Main entry point for CLI usage"""
    if len(sys.argv) < 2:
        print("Usage: python chatbot_service.py <command> [args]")
        print("Commands:")
        print("  build_kb              - Build knowledge base from database")
        print("  chat <query>          - Ask a question")
        print("  interactive           - Start interactive chat session")
        sys.exit(1)
    
    command = sys.argv[1]
    
    # Initialize chatbot
    chatbot = SchedulingChatbot(model_name="mistral:7b")
    
    if command == "build_kb":
        result = chatbot.build_knowledge_base()
        print(json.dumps(result, indent=2))
    
    elif command == "chat":
        if len(sys.argv) < 3:
            print("Error: Please provide a query")
            sys.exit(1)
        
        query = " ".join(sys.argv[2:])
        result = chatbot.chat(query)
        print(json.dumps(result, indent=2, default=str))
    
    elif command == "interactive":
        print("\n=== AI Scheduling Assistant - Interactive Mode ===")
        print("Type 'quit' or 'exit' to end the session\n")
        
        while True:
            try:
                query = input("You: ").strip()
                if query.lower() in ['quit', 'exit', 'q']:
                    print("Goodbye! 👋")
                    break
                
                if not query:
                    continue
                
                result = chatbot.chat(query)
                print()
                
            except KeyboardInterrupt:
                print("\n\nGoodbye! 👋")
                break
            except Exception as e:
                print(f"Error: {str(e)}")


if __name__ == "__main__":
    main()
