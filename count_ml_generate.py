import re,collections
p='ml_generate_2026_2027.json'
with open(p,'rb') as f:
    s=f.read().decode('utf-8','replace')
ids=re.findall(r'"teacher_id"\s*:\s*(\d+)',s)
c=collections.Counter(ids)
with open('ml_counts.txt','w',encoding='utf-8') as out:
    out.write('total_sessions: '+str(sum(c.values()))+'\n')
    for k,v in c.most_common():
        out.write(f'teacher_{k}:{v}\n')
print('wrote ml_counts.txt')
