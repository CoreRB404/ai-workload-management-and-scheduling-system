"""Export UI-friendly active schedules (human-readable) to CSV and print top rows.
Usage: python tools/export_ui_schedules_csv.py [semester] [school_year]
Defaults to: "First Semester" "2024-2025".
Saves CSV to exports/schedules_UI_<semester>_<school_year>.csv and prints first 30 lines.
"""
import mysql.connector
import csv
import os
import sys

from datetime import date

def default_school_year():
    today = date.today()
    if today.month >= 6:
        return f"{today.year}-{today.year + 1}"
    return f"{today.year - 1}-{today.year}"

SEMESTER = sys.argv[1] if len(sys.argv) > 1 else "First Semester"
SCHOOL_YEAR = sys.argv[2] if len(sys.argv) > 2 else default_school_year()

DB_CFG = {'host': 'localhost', 'user': 'root', 'password': '', 'database': 'ai_scheduler'}

out_dir = os.path.join(os.getcwd(), 'exports')
os.makedirs(out_dir, exist_ok=True)
filename = f"schedules_UI_{SEMESTER.replace(' ', '_')}_{SCHOOL_YEAR.replace('/', '-')}.csv"
out_path = os.path.join(out_dir, filename)

conn = mysql.connector.connect(**DB_CFG)
cursor = conn.cursor(dictionary=True)

# Fetch schedules for semester
q = "SELECT * FROM schedules WHERE semester = %s AND school_year = %s AND status = 'active' ORDER BY teacher_id, day_of_week, start_time"
cursor.execute(q, (SEMESTER, SCHOOL_YEAR))
rows = cursor.fetchall()

# Helper to fetch a record by id from a table and try to build a display name
def fetch_record(table, id_value):
    if id_value is None:
        return None
    try:
        cursor.execute(f"SELECT * FROM {table} WHERE id = %s", (id_value,))
        return cursor.fetchone()
    except Exception:
        return None

def build_display_name(record, prefer_keys=None):
    if not record:
        return ''
    prefer_keys = prefer_keys or []
    # If there's a 'name' or 'title' field use it
    for k in ['name', 'title', 'label', 'code'] + prefer_keys:
        if k in record and record[k]:
            return str(record[k])
    # Combine first/last if present
    if 'first_name' in record and 'last_name' in record and (record['first_name'] or record['last_name']):
        return f"{record.get('first_name','').strip()} {record.get('last_name','').strip()}".strip()
    # Fallback to email or id
    for k in ['email','username']:
        if k in record and record[k]:
            return str(record[k])
    return str(record.get('id',''))

# Build enriched rows
enriched = []
for r in rows:
    teacher = fetch_record('teachers', r.get('teacher_id'))
    subject = fetch_record('subjects', r.get('subject_id'))
    section = fetch_record('sections', r.get('section_id'))
    room = fetch_record('rooms', r.get('room_id'))

    # Use explicit display fields discovered in DB schema
    if teacher:
        t_first = teacher.get('first_name') or ''
        t_last = teacher.get('last_name') or ''
        teacher_name = (t_first + ' ' + t_last).strip() or str(teacher.get('employee_id') or teacher.get('id'))
    else:
        teacher_name = ''

    if subject:
        sc = subject.get('subject_code') or ''
        sn = subject.get('subject_name') or ''
        subject_name = (sc + ' - ' + sn).strip(' -')
    else:
        subject_name = ''

    if section:
        sec_name = section.get('section_name') or ''
        prog = section.get('program') or ''
        section_name = (sec_name + ' • ' + prog).strip(' •')
    else:
        section_name = ''

    if room:
        rn = room.get('room_number') or ''
        b = room.get('building') or ''
        room_name = (rn + ' ' + b).strip()
    else:
        room_name = ''

    enriched.append({
        'id': r.get('id'),
        'teacher_id': r.get('teacher_id'),
        'teacher_name': teacher_name,
        'subject_id': r.get('subject_id'),
        'subject_name': subject_name,
        'section_id': r.get('section_id'),
        'section_name': section_name,
        'room_id': r.get('room_id'),
        'room_name': room_name,
        'day_of_week': r.get('day_of_week'),
        'start_time': r.get('start_time'),
        'end_time': r.get('end_time'),
        'semester': r.get('semester'),
        'school_year': r.get('school_year'),
        'status': r.get('status'),
        'ai_generated': r.get('ai_generated'),
        'confidence_score': r.get('confidence_score'),
        'created_at': r.get('created_at')
    })

# Write CSV
    if enriched:
        fieldnames = list(enriched[0].keys())
        try:
            with open(out_path, 'w', newline='', encoding='utf-8') as f:
                writer = csv.DictWriter(f, fieldnames=fieldnames)
                writer.writeheader()
                for e in enriched:
                    writer.writerow({k: ('' if e[k] is None else str(e[k])) for k in fieldnames})
            written_path = out_path
        except PermissionError:
            # Try a fallback filename with suffix
            import time
            alt = out_path.replace('.csv', f'_v{int(time.time())}.csv')
            with open(alt, 'w', newline='', encoding='utf-8') as f:
                writer = csv.DictWriter(f, fieldnames=fieldnames)
                writer.writeheader()
                for e in enriched:
                    writer.writerow({k: ('' if e[k] is None else str(e[k])) for k in fieldnames})
            written_path = alt

        # Print top 30 lines
        print(f"Wrote {len(enriched)} rows to {written_path}\n")
        with open(written_path, 'r', encoding='utf-8') as f:
            for i, line in enumerate(f):
                if i >= 31:
                    break
                print(line.rstrip('\n'))
else:
    print(f"No active schedules found for {SEMESTER} {SCHOOL_YEAR}")

cursor.close()
conn.close()
