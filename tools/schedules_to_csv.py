"""Export schedules to CSV and print to stdout.
Usage: python tools/schedules_to_csv.py [semester] [school_year]
If omitted, exports all schedules.
"""
import mysql.connector
import csv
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

if not rows:
    print("# no rows found")
    cursor.close()
    conn.close()
    sys.exit(0)

fieldnames = list(rows[0].keys())
writer = csv.DictWriter(sys.stdout, fieldnames=fieldnames)
writer.writeheader()
for r in rows:
    # ensure strings for CSV
    for k, v in r.items():
        if v is None:
            r[k] = ''
        else:
            r[k] = str(v)
    writer.writerow(r)

cursor.close()
conn.close()
