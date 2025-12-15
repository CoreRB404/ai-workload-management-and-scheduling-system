import mysql.connector
import json
import math
from datetime import date

def default_school_year():
    today = date.today()
    if today.month >= 6:
        return f"{today.year}-{today.year + 1}"
    return f"{today.year - 1}-{today.year}"

SEMESTER='First Semester'
SCHOOL_YEAR=default_school_year()

res={'semester':SEMESTER,'school_year':SCHOOL_YEAR,'total_generated':0,'per_teacher':{},'stats':{}}
try:
    conn=mysql.connector.connect(host='localhost',user='root',password='',database='ai_scheduler')
    cur=conn.cursor(dictionary=True)
    # get total generated drafts for semester/year
    cur.execute("SELECT COUNT(*) as cnt FROM draft_schedules WHERE semester=%s AND school_year=%s AND ai_generated=1",(SEMESTER,SCHOOL_YEAR))
    total=cur.fetchone()['cnt']
    res['total_generated']=total
    # per teacher counts
    cur.execute("SELECT teacher_id, COUNT(*) as cnt FROM draft_schedules WHERE semester=%s AND school_year=%s AND ai_generated=1 GROUP BY teacher_id ORDER BY cnt DESC",(SEMESTER,SCHOOL_YEAR))
    rows=cur.fetchall()
    per_teacher={}
    for r in rows:
        tid=r['teacher_id']
        per_teacher[int(tid)]=int(r['cnt'])
    res['per_teacher']=per_teacher
    # stats
    counts=list(per_teacher.values()) if per_teacher else []
    if counts:
        n=len(counts)
        mean=sum(counts)/n
        var=sum((x-mean)**2 for x in counts)/n
        std=math.sqrt(var)
        mn=min(counts)
        mx=max(counts)
        # Gini coefficient
        sorted_counts=sorted(counts)
        cum = 0
        for i, val in enumerate(sorted_counts, start=1):
            cum += i*val
        gini = (2*cum)/(n*sum(sorted_counts)) - (n+1)/n
        res['stats']={'n_teachers':n,'mean':mean,'std':std,'min':mn,'max':mx,'gini':gini}
    else:
        res['stats']={'n_teachers':0}
    # also get teacher list to show zero counts for active teachers
    cur.execute("SELECT id FROM teachers WHERE status='active'")
    active=[r['id'] for r in cur.fetchall()]
    zero_teachers=[tid for tid in active if int(tid) not in per_teacher]
    res['active_teacher_count']=len(active)
    res['active_missing']=zero_teachers
    cur.close(); conn.close()
except Exception as e:
    res={'error':str(e)}
print(json.dumps(res, indent=2))
