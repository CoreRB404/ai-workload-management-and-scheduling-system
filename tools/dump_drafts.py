"""Dump draft_schedules for given semester and school_year as JSON.
Usage: python tools/dump_drafts.py [semester] [school_year]
"""
import mysql.connector
import json
import sys

SEMESTER = sys.argv[1] if len(sys.argv) > 1 else "First Semester"
SCHOOL_YEAR = sys.argv[2] if len(sys.argv) > 2 else "2024-2025"

DB_CFG = {
    'host': 'localhost',
    'user': 'root',
    'password': '',
    'database': 'ai_scheduler'
}

conn = mysql.connector.connect(**DB_CFG)
cursor = conn.cursor(dictionary=True)

cursor.execute("SELECT * FROM draft_schedules WHERE semester = %s AND school_year = %s ORDER BY teacher_id, subject_id, section_id, day_of_week, start_time",
               (SEMESTER, SCHOOL_YEAR))
rows = cursor.fetchall()

print(json.dumps({
    'semester': SEMESTER,
    'school_year': SCHOOL_YEAR,
    'total': len(rows),
    'rows': rows
}, default=str, indent=2))

cursor.close()
conn.close()
