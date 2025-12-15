import mysql.connector, json
res={'ok':False,'count':None,'error':None}
try:
    conn=mysql.connector.connect(host='localhost',user='root',password='',database='ai_scheduler')
    cur=conn.cursor()
    cur.execute('SELECT COUNT(*) FROM historical_schedules')
    res['count']=cur.fetchone()[0]
    res['ok']=True
    cur.close(); conn.close()
except Exception as e:
    res['error']=str(e)
print(json.dumps(res))
