"""Save schedules for a semester to CSV file under exports/.
Usage: python tools/save_schedules_csv.py [semester] [school_year]
Defaults: "First Semester" "2024-2025".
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

DB_CFG = {
    'host': 'localhost',
    'user': 'root',
    'password': '',
    'database': 'ai_scheduler'
}

out_dir = os.path.join(os.getcwd(), 'exports')
os.makedirs(out_dir, exist_ok=True)
filename = f"schedules_{SEMESTER.replace(' ', '_')}_{SCHOOL_YEAR.replace('/', '-')}.csv"
out_path = os.path.join(out_dir, filename)

conn = mysql.connector.connect(**DB_CFG)
cursor = conn.cursor(dictionary=True)

q = "SELECT * FROM schedules WHERE semester = %s AND school_year = %s ORDER BY teacher_id, day_of_week, start_time"
cursor.execute(q, (SEMESTER, SCHOOL_YEAR))
rows = cursor.fetchall()

if not rows:
    print(f"No schedules found for {SEMESTER} {SCHOOL_YEAR}")
else:
    fieldnames = list(rows[0].keys())
    with open(out_path, 'w', newline='', encoding='utf-8') as f:
        writer = csv.DictWriter(f, fieldnames=fieldnames)
        writer.writeheader()
        for r in rows:
            # convert None to '' and ensure strings
            clean = {k: ('' if v is None else str(v)) for k, v in r.items()}
            writer.writerow(clean)
    print(f"Wrote {len(rows)} rows to {out_path}")

cursor.close()
conn.close()
