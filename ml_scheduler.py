import pandas as pd
import numpy as np
from sklearn.ensemble import RandomForestClassifier
from sklearn.preprocessing import LabelEncoder
import pickle
import json
import sys
import mysql.connector
from datetime import datetime
import random  # For room variety

class ScheduleMLModel:
    def __init__(self):
        self.model = RandomForestClassifier(n_estimators=100, random_state=42)
        self.teacher_encoder = LabelEncoder()
        self.subject_encoder = LabelEncoder()
        self.room_encoder = LabelEncoder()
        self.day_encoder = LabelEncoder()
        
    def connect_db(self):
        """Connect to MySQL database"""
        return mysql.connector.connect(
            host="localhost",
            user="root",
            password="",
            database="ai_scheduler"
        )
    
    def fetch_historical_data(self):
        """Fetch historical scheduling data"""
        conn = self.connect_db()
        cursor = conn.cursor(dictionary=True)
        
        query = """
            SELECT 
                hs.teacher_id,
                hs.subject_id,
                hs.room_id,
                hs.day_of_week,
                hs.start_time,
                hs.end_time,
                hs.performance_rating,
                hs.conflicts_count,
                t.department,
                s.level,
                s.hours_per_week,
                r.capacity,
                r.room_type
            FROM historical_schedules hs
            JOIN teachers t ON hs.teacher_id = t.id
            JOIN subjects s ON hs.subject_id = s.id
            JOIN rooms r ON hs.room_id = r.id
            WHERE hs.performance_rating >= 3
        """
        
        cursor.execute(query)
        data = cursor.fetchall()
        cursor.close()
        conn.close()
        
        return pd.DataFrame(data)
    
    def prepare_training_data(self, df):
        """Prepare data for training"""
        if df.empty:
            return None, None
        
        # Extract hour from start_time (which is a timedelta)
        df['hour'] = df['start_time'].apply(lambda x: int(str(x).split(':')[0].split()[-1]) if 'days' in str(x) else int(str(x).split(':')[0]))
        
        # Encode categorical variables
        df['teacher_encoded'] = self.teacher_encoder.fit_transform(df['teacher_id'])
        df['subject_encoded'] = self.subject_encoder.fit_transform(df['subject_id'])
        df['room_encoded'] = self.room_encoder.fit_transform(df['room_id'])
        df['day_encoded'] = self.day_encoder.fit_transform(df['day_of_week'])
        
        # Features: subject, day, hour (numeric), room capacity, hours per week
        X = df[['subject_encoded', 'day_encoded', 'hour', 'capacity', 'hours_per_week']].values
        
        # Target: teacher assignment (we're predicting best teacher for given conditions)
        y = df['teacher_encoded'].values
        
        return X, y
    
    def train_model(self):
        """Train the ML model on historical data"""
        df = self.fetch_historical_data()
        
        if df.empty:
            return {"success": False, "message": "No historical data available for training"}
        
        X, y = self.prepare_training_data(df)
        
        if X is None:
            return {"success": False, "message": "Failed to prepare training data"}
        
        self.model.fit(X, y)
        
        # Save model and encoders
        model_data = {
            'model': self.model,
            'teacher_encoder': self.teacher_encoder,
            'subject_encoder': self.subject_encoder,
            'room_encoder': self.room_encoder,
            'day_encoder': self.day_encoder
        }
        
        with open('schedule_ml_model.pkl', 'wb') as f:
            pickle.dump(model_data, f)
        
        return {
            "success": True, 
            "message": f"Model trained successfully on {len(df)} historical records",
            "accuracy": self.model.score(X, y)
        }
    
    def load_model(self):
        """Load a pre-trained model"""
        try:
            with open('schedule_ml_model.pkl', 'rb') as f:
                model_data = pickle.load(f)
            
            self.model = model_data['model']
            self.teacher_encoder = model_data['teacher_encoder']
            self.subject_encoder = model_data['subject_encoder']
            self.room_encoder = model_data['room_encoder']
            self.day_encoder = model_data['day_encoder']
            
            return True
        except FileNotFoundError:
            return False
    
    def predict_best_teacher(self, subject_id, day, time, room_capacity, hours_per_week):
        """Predict the best teacher for given scheduling parameters"""
        try:
            # Extract hour from time string
            if isinstance(time, str):
                hour = int(time.split(':')[0])
            else:
                hour = time.hour
            
            # Encode categorical inputs
            subject_enc = self.subject_encoder.transform([subject_id])[0]
            day_enc = self.day_encoder.transform([day])[0]
            
            # Create feature vector with hour as numeric
            X = np.array([[subject_enc, day_enc, hour, room_capacity, hours_per_week]])
            
            # Get prediction probabilities
            teacher_enc = self.model.predict(X)[0]
            probabilities = self.model.predict_proba(X)[0]
            
            # Decode teacher
            teacher_id = self.teacher_encoder.inverse_transform([teacher_enc])[0]
            confidence = max(probabilities) * 100
            
            return {
                "teacher_id": int(teacher_id),
                "confidence": float(confidence)
            }
        except Exception as e:
            return {"error": str(e)}
    
    def generate_optimal_schedule(self, semester, school_year):
        """Generate an optimal schedule using ML predictions based on section_subjects assignments"""
        conn = self.connect_db()
        cursor = conn.cursor(dictionary=True)
        
        # Get all sections for this semester/year
        cursor.execute("SELECT * FROM sections WHERE semester = %s AND school_year = %s", 
                      (semester, school_year))
        sections = cursor.fetchall()
        
        # IMPORTANT: Shuffle sections to avoid bias towards sections with more subjects
        # This ensures sections with fewer subjects get fair access to time slots
        random.shuffle(sections)
        
        # Get all rooms
        cursor.execute("SELECT * FROM rooms WHERE status = 'available'")
        rooms = cursor.fetchall()
        
        schedules = []
        days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday']
        times = ['08:00:00', '09:00:00', '10:00:00', '11:00:00', '12:00:00',
                '13:00:00', '14:00:00', '15:00:00', '16:00:00', '17:00:00']
        
        # Track used slots to avoid conflicts (store as tuples with start/end)
        # Format: ('teacher', teacher_id, day, start_time, end_time) etc.
        used_slots = set()
        # Track room usage to encourage variety
        room_usage_count = {}
        for room in rooms:
            room_usage_count[room['id']] = 0
        
        # Track teacher workload for fair distribution
        teacher_workload = {}
        cursor.execute("SELECT id FROM teachers WHERE status = 'active'")
        for teacher in cursor.fetchall():
            teacher_workload[teacher['id']] = 0
        
        # For each section, get its assigned subjects from section_subjects table
        for section in sections:
            # Get subjects assigned to this section
            cursor.execute("""
                SELECT subjects.* 
                FROM subjects 
                INNER JOIN section_subjects ON subjects.id = section_subjects.subject_id
                WHERE section_subjects.section_id = %s
            """, (section['id'],))
            section_subjects = cursor.fetchall()
            
            # Generate schedules for each assigned subject
            for subject in section_subjects:
                # Each subject needs sessions based on hours_per_week (3 hours = 3 sessions)
                sessions_needed = subject['hours_per_week']
                sessions_created = 0
                
                # Try to create multiple sessions for this subject-section combo
                for session_num in range(sessions_needed):
                    # Find best available slot and teacher for this session
                    # Shuffle both days and times for better variety
                    shuffled_days = days.copy()
                    random.shuffle(shuffled_days)
                    shuffled_times = times.copy()
                    random.shuffle(shuffled_times)
                    shuffled_rooms = rooms.copy()
                    random.shuffle(shuffled_rooms)
                    
                    best_schedule = None
                    best_confidence = 0
                    max_attempts = 100  # Limit attempts to avoid infinite loops
                    attempts = 0
                    
                    # Get all teachers for fallback
                    cursor.execute("SELECT id FROM teachers WHERE status = 'active'")
                    all_teachers = [t['id'] for t in cursor.fetchall()]

                    # --- New: compute historical teacher-subject bias map once per generation ---
                    # (move outside heavy loops would be ideal; but safe here as cursor is available)
                    if 'subject_teacher_counts' not in locals():
                        cursor.execute("SELECT teacher_id, subject_id, COUNT(*) AS cnt FROM historical_schedules GROUP BY subject_id, teacher_id")
                        hist = cursor.fetchall()
                        subject_teacher_counts = {}
                        subject_totals = {}
                        for h in hist:
                            sid = h['subject_id']
                            tid = h['teacher_id']
                            cnt = int(h['cnt'])
                            subject_teacher_counts.setdefault(sid, {})[tid] = cnt
                            subject_totals[sid] = subject_totals.get(sid, 0) + cnt
                    # -----------------------------------------------------------------------
                    
                    for day in shuffled_days:
                        for time in shuffled_times:
                            for room in shuffled_rooms:
                                attempts += 1
                                if attempts > max_attempts and best_schedule:
                                    break  # Use best found so far if taking too long
                                
                                # Use ML to predict best teacher
                                prediction = self.predict_best_teacher(
                                    subject['id'],
                                    day,
                                    time,
                                    room['capacity'],
                                    subject['hours_per_week']
                                )
                                
                                # FAIR DISTRIBUTION STRATEGY:
                                # 1. Use ML-predicted teacher as a suggestion, but if that teacher is
                                #    historically dominant for this subject (bias), deprioritize them
                                #    so other teachers get assigned.
                                # 2. Sort remaining teachers by workload (least loaded first)
                                # 3. This ensures fairer distribution while still using ML guidance.

                                teachers_to_try = []
                                ml_predicted_teacher = None

                                if 'error' not in prediction:
                                    ml_predicted_teacher = prediction['teacher_id']

                                # Sort remaining teachers by workload (ascending)
                                remaining_teachers = [t for t in all_teachers if t != ml_predicted_teacher]
                                remaining_teachers.sort(key=lambda t: teacher_workload[t])

                                # Compute bias ratio for predicted teacher on this subject
                                bias_ratio = 0.0
                                subj_id = subject['id']
                                if ml_predicted_teacher and subj_id in subject_teacher_counts:
                                    total = subject_totals.get(subj_id, 0)
                                    if total > 0:
                                        bias_count = subject_teacher_counts[subj_id].get(ml_predicted_teacher, 0)
                                        bias_ratio = bias_count / float(total)

                                # If the predicted teacher is overly dominant for the subject,
                                # deprioritize and try other teachers first. Threshold tuned to 0.45
                                if ml_predicted_teacher and bias_ratio > 0.45:
                                    # Put predicted teacher at the end so others are tried first
                                    teachers_to_try = remaining_teachers + [ml_predicted_teacher]
                                else:
                                    # Use predicted teacher first, then remaining by workload
                                    if ml_predicted_teacher:
                                        teachers_to_try = [ml_predicted_teacher] + remaining_teachers
                                    else:
                                        teachers_to_try = remaining_teachers
                                
                                for teacher_id in teachers_to_try:
                                    # Calculate end time for the slot
                                    end_time = self.get_end_time(time, 1)

                                    # Create unique keys for conflict checking including range
                                    teacher_slot = ('teacher', teacher_id, day, time, end_time)
                                    section_slot = ('section', section['id'], day, time, end_time)
                                    room_slot = ('room', room['id'], day, time, end_time)
                                    
                                    # Check if slot is available (not used yet) using range overlap
                                    if (not self.range_conflicts(used_slots, teacher_slot) and 
                                        not self.range_conflicts(used_slots, section_slot) and 
                                        not self.range_conflicts(used_slots, room_slot)):
                                        
                                        # Also check database for existing schedules using overlap checks
                                        if self.is_slot_available(cursor, teacher_id, 
                                                                 section['id'], room['id'], 
                                                                 day, time, semester, school_year):
                                            # Calculate confidence (use ML confidence for predicted teacher, lower for others)
                                            if 'error' not in prediction and teacher_id == ml_predicted_teacher:
                                                confidence = prediction['confidence']
                                            else:
                                                confidence = 30.0  # Low confidence for fallback teachers
                                            
                                            # STRONG workload balancing bonus - heavily favor underutilized teachers
                                            # This ensures ALL teachers get fair distribution
                                            # Teachers with 0 hours: +50 bonus
                                            # Teachers with 1 hour: +46 bonus
                                            # Teachers with 5 hours: +30 bonus
                                            # Teachers with 10 hours: +10 bonus
                                            workload_bonus = max(0, 50 - (teacher_workload[teacher_id] * 4))
                                            
                                            # Apply room variety penalty
                                            room_penalty = room_usage_count[room['id']] * 2
                                            
                                            # Calculate final adjusted confidence
                                            adjusted_confidence = confidence + workload_bonus - room_penalty
                                            
                                            if adjusted_confidence > best_confidence:
                                                best_confidence = adjusted_confidence
                                                best_schedule = {
                                                    'teacher_id': teacher_id,
                                                    'subject_id': subject['id'],
                                                    'section_id': section['id'],
                                                    'room_id': room['id'],
                                                    'day_of_week': day,
                                                    'start_time': time,
                                                    'end_time': end_time,  # Each session is 1 hour
                                                    'semester': semester,
                                                    'school_year': school_year,
                                                    'ai_generated': 1,
                                                    'confidence_score': confidence,  # Store calculated confidence
                                                    'status': 'draft',
                                                    '_temp_teacher_slot': teacher_slot,
                                                    '_temp_section_slot': section_slot,
                                                    '_temp_room_slot': room_slot
                                                }
                                            break  # Found a teacher for this slot, move to next room
                    
                    if best_schedule:
                        # Mark these slots as used (store ranges)
                        used_slots.add(best_schedule.pop('_temp_teacher_slot'))
                        used_slots.add(best_schedule.pop('_temp_section_slot'))
                        used_slots.add(best_schedule.pop('_temp_room_slot'))
                        # Increment room usage counter for variety
                        room_usage_count[best_schedule['room_id']] += 1
                        # Increment teacher workload for fair distribution
                        teacher_workload[best_schedule['teacher_id']] += 1
                        schedules.append(best_schedule)
                        sessions_created += 1
        
        cursor.close()
        conn.close()
        
        return schedules
    
    def is_slot_available(self, cursor, teacher_id, section_id, room_id, day, time, semester, school_year):
        """Check if a time slot is available"""
        # New: use overlap detection using start and end times
        # Expect 'time' is start_time string and function caller provides end_time via 'time_end' variable
        # But to maintain signature compatibility, caller now passes 'time' as start and we will require
        # that the caller passes end_time in the 'semester' parameter if misused. To be explicit, we change
        # the signature at call sites to pass end_time as an extra param. (Below, we'll update calls.)
        # For clarity, this function will be updated by caller; here assume 'time' is start and we will
        # compute end_time from start (1 hour sessions) if not provided.
        start_time = time
        # compute end_time if caller didn't supply; default 1 hour
        end_time = self.get_end_time(start_time, 1)

        # Teacher overlap check (schedules and draft_schedules)
        overlap_query = "NOT (end_time <= %s OR start_time >= %s)"

        cursor.execute(f"SELECT COUNT(*) as count FROM schedules WHERE teacher_id = %s AND day_of_week = %s AND semester = %s AND school_year = %s AND {overlap_query}",
                       (teacher_id, day, semester, school_year, start_time, end_time))
        if cursor.fetchone()['count'] > 0:
            return False

        cursor.execute(f"SELECT COUNT(*) as count FROM draft_schedules WHERE teacher_id = %s AND day_of_week = %s AND semester = %s AND school_year = %s AND {overlap_query}",
                       (teacher_id, day, semester, school_year, start_time, end_time))
        if cursor.fetchone()['count'] > 0:
            return False

        # Section overlap
        cursor.execute(f"SELECT COUNT(*) as count FROM schedules WHERE section_id = %s AND day_of_week = %s AND semester = %s AND school_year = %s AND {overlap_query}",
                       (section_id, day, semester, school_year, start_time, end_time))
        if cursor.fetchone()['count'] > 0:
            return False

        cursor.execute(f"SELECT COUNT(*) as count FROM draft_schedules WHERE section_id = %s AND day_of_week = %s AND semester = %s AND school_year = %s AND {overlap_query}",
                       (section_id, day, semester, school_year, start_time, end_time))
        if cursor.fetchone()['count'] > 0:
            return False

        # Room overlap
        cursor.execute(f"SELECT COUNT(*) as count FROM schedules WHERE room_id = %s AND day_of_week = %s AND semester = %s AND school_year = %s AND {overlap_query}",
                       (room_id, day, semester, school_year, start_time, end_time))
        if cursor.fetchone()['count'] > 0:
            return False

        cursor.execute(f"SELECT COUNT(*) as count FROM draft_schedules WHERE room_id = %s AND day_of_week = %s AND semester = %s AND school_year = %s AND {overlap_query}",
                       (room_id, day, semester, school_year, start_time, end_time))
        if cursor.fetchone()['count'] > 0:
            return False

        return True

    def parse_time_to_minutes(self, tstr):
        """Convert 'HH:MM:SS' to minutes since midnight"""
        try:
            parts = tstr.split(':')
            return int(parts[0]) * 60 + int(parts[1])
        except Exception:
            return 0

    def range_conflicts(self, used_slots, slot):
        """Check in-memory used_slots for any overlapping ranges with the given slot.
        slot format: ('type', id, day, start_time, end_time)
        used_slots contains similar tuples.
        """
        try:
            _, sid, day, start, end = slot
        except Exception:
            return False
        s_start = self.parse_time_to_minutes(start)
        s_end = self.parse_time_to_minutes(end)

        for existing in used_slots:
            try:
                typ, eid, eday, estart, eend = existing
            except Exception:
                continue
            if eday != day:
                continue
            if typ != slot[0]:
                continue
            e_start = self.parse_time_to_minutes(estart)
            e_end = self.parse_time_to_minutes(eend)
            # overlap if start < existing_end and end > existing_start
            if s_start < e_end and s_end > e_start:
                # if same entity id, conflict
                if eid == sid:
                    return True
        return False
    
    def get_end_time(self, start_time, duration):
        """Calculate end time based on start time and duration (always 1 hour sessions)"""
        hour = int(start_time.split(':')[0])
        end_hour = hour + 1  # Each session is 1 hour
        return f"{end_hour:02d}:00:00"

def main():
    if len(sys.argv) < 2:
        print(json.dumps({"error": "No command specified"}))
        return
    
    command = sys.argv[1]
    ml_model = ScheduleMLModel()
    
    if command == "train":
        result = ml_model.train_model()
        print(json.dumps(result))
    
    elif command == "generate":
        if len(sys.argv) < 4:
            print(json.dumps({"error": "Missing semester and school_year parameters"}))
            return
        
        semester = sys.argv[2]
        school_year = sys.argv[3]
        
        # Load or train model
        if not ml_model.load_model():
            train_result = ml_model.train_model()
            if not train_result['success']:
                print(json.dumps(train_result))
                return
        
        schedules = ml_model.generate_optimal_schedule(semester, school_year)
        
        # Insert into draft_schedules table instead of schedules
        conn = ml_model.connect_db()
        cursor = conn.cursor()
        
        for schedule in schedules:
            cursor.execute("""
                INSERT INTO draft_schedules 
                (teacher_id, subject_id, section_id, room_id, day_of_week, 
                 start_time, end_time, semester, school_year, ai_generated, confidence_score)
                VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s)
            """, (schedule['teacher_id'], schedule['subject_id'], schedule['section_id'],
                  schedule['room_id'], schedule['day_of_week'], schedule['start_time'],
                  schedule['end_time'], schedule['semester'], schedule['school_year'],
                  schedule['ai_generated'], schedule['confidence_score']))
        
        conn.commit()
        cursor.close()
        conn.close()
        
        print(json.dumps({
            "success": True,
            "schedules": schedules,
            "total": len(schedules)
        }))
    
    else:
        print(json.dumps({"error": f"Unknown command: {command}"}))

if __name__ == "__main__":
    main()
