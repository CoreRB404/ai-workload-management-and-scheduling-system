"""Dump active schedules from `schedules` table as JSON.
Usage: python tools/dump_active_schedules.py [semester] [school_year]
If semester/school_year are omitted, returns all schedules.
"""
import mysql.connector
import json
import sys

SEMESTER = sys.argv[1] if len(sys.argv) > 1 else None
SCHOOL_YEAR = sys.argv[2] if len(sys.argv) > 2 else None

DB_CFG = {
    'host': 'localhost',
    'user': 'root',
    'password': '',
    'database': 'ai_scheduler'
}

conn = mysql.connector.connect(**DB_CFG)
cursor = conn.cursor(dictionary=True)

q = "SELECT * FROM schedules"
params = []
if SEMESTER and SCHOOL_YEAR:
    q += " WHERE semester = %s AND school_year = %s"
    params = [SEMESTER, SCHOOL_YEAR]
q += " ORDER BY teacher_id, day_of_week, start_time"

cursor.execute(q, params)
rows = cursor.fetchall()

print(json.dumps({
    'semester': SEMESTER,
    'school_year': SCHOOL_YEAR,
    'total': len(rows),
    'rows': rows
}, default=str, indent=2))

cursor.close()
conn.close()
