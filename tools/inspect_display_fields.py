"""Inspect key tables for displayable columns and show a sample row.
Prints JSON with column lists and one sample row per table.
"""
import mysql.connector
import json

DB_CFG = {'host': 'localhost', 'user': 'root', 'password': '', 'database': 'ai_scheduler'}
TABLES = ['teachers','subjects','sections','rooms']

conn = mysql.connector.connect(**DB_CFG)
cursor = conn.cursor(dictionary=True)

out = {}
for t in TABLES:
    cursor.execute("SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema = %s AND table_name = %s ORDER BY ORDINAL_POSITION", (DB_CFG['database'], t))
    cols = [r['COLUMN_NAME'] for r in cursor.fetchall()]
    sample = None
    try:
        cursor.execute(f"SELECT * FROM {t} LIMIT 1")
        sample = cursor.fetchone()
    except Exception:
        sample = None
    out[t] = {'columns': cols, 'sample': sample}

print(json.dumps(out, indent=2, default=str))

cursor.close()
conn.close()
