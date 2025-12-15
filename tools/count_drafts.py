import mysql.connector,json
try:
    conn=mysql.connector.connect(host='localhost',user='root',password='',database='ai_scheduler')
    cur=conn.cursor()
    cur.execute("SELECT COUNT(*) FROM draft_schedules WHERE semester=%s AND school_year=%s",('First Semester','2024-2025'))
    cnt=cur.fetchone()[0]
    print(json.dumps({'ok':True,'draft_count':cnt}))
    cur.close();conn.close()
except Exception as e:
    print(json.dumps({'ok':False,'error':str(e)}))
