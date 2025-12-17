import pandas as pd
import numpy as np
from sklearn.ensemble import RandomForestClassifier
from sklearn.preprocessing import LabelEncoder
import pickle
import json
import sys
import os
import glob
import mysql.connector
from datetime import datetime
import random  # For room variety
import traceback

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
        """Fetch historical scheduling data.

        Primary source: CSV file at `data/historical_schedules.csv` (project root).
        If the CSV exists, load it with pandas and coerce missing columns.
        If CSV not found, optionally fall back to the historical_schedules DB table
        (kept only as a fallback for compatibility but CSV is preferred).
        """

        # CSV primary location: any CSV files under project 'data/' folder.
        data_dir = os.path.join(os.getcwd(), 'data')
        csv_files = []
        if os.path.isdir(data_dir):
            # Prefer files named historical*.csv, then any .csv
            hist_pattern = os.path.join(data_dir, 'historical*.csv')
            any_pattern = os.path.join(data_dir, '*.csv')
            hist_files = glob.glob(hist_pattern)
            any_files = glob.glob(any_pattern)
            # Combine, preferring historical* files first, preserve order and uniqueness
            seen = set()
            for p in (hist_files + any_files):
                if p not in seen:
                    seen.add(p)
                    csv_files.append(p)

        if csv_files:
            dfs = []
            files_used = []
            for p in csv_files:
                try:
                    dfi = pd.read_csv(p)
                    dfs.append(dfi)
                    files_used.append(p)
                except Exception as e:
                    # non-fatal: log and continue to next file
                    try:
                        print(json.dumps({"warning": "Failed to read CSV file", "path": p, "error": str(e)}))
                    except Exception:
                        pass

            if dfs:
                df = pd.concat(dfs, ignore_index=True)

                # Normalize expected columns - ensure all columns used later exist
                expected_cols = ['teacher_id', 'subject_id', 'room_id', 'day_of_week',
                                 'start_time', 'end_time', 'performance_rating',
                                 'conflicts_count', 'department', 'level',
                                 'hours_per_week', 'capacity', 'room_type']
                for c in expected_cols:
                    if c not in df.columns:
                        df[c] = None

                # Announce which files were loaded and row count
                try:
                    print(json.dumps({"info": "Loaded CSV files for training", "files": files_used, "rows": int(len(df))}))
                except Exception:
                    pass

                return df

        # CSV not found or failed to load: fallback to DB (legacy behavior)
        conn = self.connect_db()
        cursor = conn.cursor(dictionary=True)

        # Legacy DB query (no performance filter) used only as fallback
        try:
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
                LEFT JOIN teachers t ON hs.teacher_id = t.id
                LEFT JOIN subjects s ON hs.subject_id = s.id
                LEFT JOIN rooms r ON hs.room_id = r.id
            """
            cursor.execute(query)
            data = cursor.fetchall()
        except Exception:
            data = []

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

        # Fallback behavior: if no sections found for the exact school_year, try looser queries
        # 1) Try sections for the semester regardless of school_year
        # 2) Try all sections (any semester/year)
        if not sections:
            try:
                cursor.execute("SELECT * FROM sections WHERE semester = %s", (semester,))
                sections = cursor.fetchall()
                if sections:
                    print(json.dumps({"warning": f"No sections found for {semester} {school_year}; falling back to sections for {semester} across years."}))
            except Exception:
                sections = []

        if not sections:
            try:
                cursor.execute("SELECT * FROM sections")
                sections = cursor.fetchall()
                if sections:
                    print(json.dumps({"warning": f"No sections found for {semester} {school_year}; falling back to all sections in DB."}))
            except Exception:
                sections = []
        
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

        # Fairness configuration: allow some variation so ML predictions remain
        # dominant but still avoid extreme concentration on a few teachers.
        FAIRNESS_MAX_DIFF = 2  # allow a small difference (1-2) so ML dominance is strong but not strict
        FAIRNESS_MAX_SWAPS = 50  # safety cap on rebalancing attempts
        # Bias threshold: only consider a predicted teacher 'overly dominant'
        # if they account for >80% historically for the subject.
        BIAS_THRESHOLD = 0.8
        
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
                # Scheduling policy: create one-hour sessions. For a subject with
                # hours_per_week = 3, create 3 separate 1-hour sessions (can be
                # on different days/times). This matches expectation: 14 subjects
                # * 3 hours = 42 one-hour sessions.
                sessions_needed = int(subject.get('hours_per_week') or 1)
                session_duration = 1  # each generated session is 1 hour long
                sessions_created = 0

                # Try to create the required number of 1-hour sessions for this subject-section combo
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

                                # If the predicted teacher is extremely dominant for the subject,
                                # deprioritize them (only when bias_ratio > BIAS_THRESHOLD).
                                # This keeps the ML prediction first-most-of-the-time.
                                if ml_predicted_teacher and bias_ratio > BIAS_THRESHOLD:
                                    teachers_to_try = remaining_teachers + [ml_predicted_teacher]
                                else:
                                    if ml_predicted_teacher:
                                        teachers_to_try = [ml_predicted_teacher] + remaining_teachers
                                    else:
                                        teachers_to_try = remaining_teachers
                                
                                for teacher_id in teachers_to_try:
                                    # Calculate end time for the slot based on session duration
                                    end_time = self.get_end_time(time, session_duration)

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
                                                                 day, time, semester, school_year, session_duration):
                                            # Calculate confidence (use ML confidence for predicted teacher, lower for others)
                                            if 'error' not in prediction and teacher_id == ml_predicted_teacher:
                                                confidence = prediction['confidence']
                                            else:
                                                confidence = 30.0  # Low confidence for fallback teachers
                                            
                                            # Mild workload balancing bonus so ML prediction remains dominant.
                                            # Reduce bonus scale compared to previous aggressive setting.
                                            # Teachers with 0 hours: +10 bonus
                                            # Teachers with 1 hour: +9 bonus
                                            # Teachers with 5 hours: +5 bonus
                                            workload_bonus = max(0, 10 - int(teacher_workload[teacher_id] * 1.5))

                                            # Apply small room variety penalty
                                            room_penalty = room_usage_count[room['id']] * 1

                                            # Increase weight of ML confidence for predicted teacher
                                            if 'error' not in prediction and teacher_id == ml_predicted_teacher:
                                                ml_weighted = confidence * 1.2
                                            else:
                                                ml_weighted = confidence

                                            # Calculate final adjusted confidence (model-driven with mild fairness)
                                            adjusted_confidence = ml_weighted + workload_bonus - room_penalty
                                            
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
        
        # Post-generation rebalancer: try to move low-confidence assignments
        # from overloaded teachers to underloaded teachers where the slot is
        # available for the candidate teacher (checks DB via is_slot_available).
        def rebalance(schedules, cursor, semester, school_year, max_diff=FAIRNESS_MAX_DIFF, max_swaps=FAIRNESS_MAX_SWAPS):
            # Build counts from schedules
            counts = {}
            cursor.execute("SELECT id FROM teachers WHERE status = 'active'")
            for r in cursor.fetchall():
                counts[r['id']] = 0
            for s in schedules:
                counts[s['teacher_id']] = counts.get(s['teacher_id'], 0) + 1

            swaps = 0
            while swaps < max_swaps:
                # compute min and max
                items = sorted(counts.items(), key=lambda x: x[1])
                if not items:
                    break
                min_t, min_c = items[0]
                max_t, max_c = items[-1]
                if (max_c - min_c) <= max_diff:
                    break

                # candidate schedules from overloaded teacher sorted by increasing confidence
                candidates = [s for s in schedules if s['teacher_id'] == max_t]
                candidates.sort(key=lambda x: x.get('confidence_score', 0))
                moved = False
                for cand in candidates:
                    # in-memory conflict check for min_t
                    conflict = False
                    for other in schedules:
                        if other['teacher_id'] == min_t and other['day_of_week'] == cand['day_of_week'] and other['start_time'] == cand['start_time']:
                            conflict = True
                            break
                    if conflict:
                        continue

                    # Check DB availability for min_t
                    # derive duration from candidate's start/end times (fallback to 1 hour)
                    cand_start = cand.get('start_time')
                    cand_end = cand.get('end_time')
                    try:
                        dur_minutes = max(60, self.parse_time_to_minutes(cand_end) - self.parse_time_to_minutes(cand_start))
                        cand_duration = int(dur_minutes / 60)
                    except Exception:
                        cand_duration = 1

                    if self.is_slot_available(cursor, min_t, cand['section_id'], cand['room_id'], cand['day_of_week'], cand['start_time'], semester, school_year, cand_duration):
                        cand['teacher_id'] = min_t
                        counts[max_t] -= 1
                        counts[min_t] += 1
                        swaps += 1
                        moved = True
                        break

                if not moved:
                    # cannot move any more from this overloaded teacher
                    break

            return schedules

        # Run rebalance using existing cursor (safe since we only read DB)
        try:
            schedules = rebalance(schedules, cursor, semester, school_year)
        except Exception:
            # If rebalancer fails for any reason, fall back to original schedules
            pass

        cursor.close()
        conn.close()

        return schedules
    
    def is_slot_available(self, cursor, teacher_id, section_id, room_id, day, time, semester, school_year, duration=1):
        """Check if a time slot is available"""
        # New: use overlap detection using start and end times
        # Expect 'time' is start_time string and function caller provides end_time via 'time_end' variable
        # But to maintain signature compatibility, caller now passes 'time' as start and we will require
        # that the caller passes end_time in the 'semester' parameter if misused. To be explicit, we change
        # the signature at call sites to pass end_time as an extra param. (Below, we'll update calls.)
        # For clarity, this function will be updated by caller; here assume 'time' is start and we will
        # compute end_time from start (1 hour sessions) if not provided.
        start_time = time
        # compute end_time based on duration (hours)
        end_time = self.get_end_time(start_time, duration)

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
        try:
            hour = int(start_time.split(':')[0])
        except Exception:
            hour = 0
        end_hour = hour + int(duration)
        # wrap-around not expected in typical schedules, but ensure two-digit
        return f"{end_hour:02d}:00:00"

def main():
    try:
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
    except Exception as e:
        tb = traceback.format_exc()
        try:
            print(json.dumps({"success": False, "error": str(e), "traceback": tb}))
        except Exception:
            # fallback plain print
            print({'success': False, 'error': str(e)})

if __name__ == "__main__":
    main()
