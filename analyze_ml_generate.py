import json
from collections import Counter

p = 'ml_generate_2026_2027.json'
try:
    # read raw bytes then decode permissively to handle any BOM or stray bytes
    b = open(p,'rb').read()
    s = b.decode('utf-8', errors='replace')
except Exception as e:
    print('ERROR: cannot read',p,e)
    raise SystemExit(1)
# Locate the start of the aggregate JSON object (look for '"success"' or '"schedules"')
start = s.find('{"success"')
if start == -1:
    start = s.find('{"schedules"')
if start != -1:
    idx = start
else:
    pos = s.find('"schedules"')
    if pos == -1:
        idx = s.rfind('{')
    else:
        idx = s.rfind('{', 0, pos)

if idx == -1:
    print('ERROR: no JSON object found in file')
    raise SystemExit(1)
snippet = s[idx:idx+400]
print('---BEGIN SNIPPET---')
print(snippet[:400])
print('---END SNIPPET---')
try:
    j = json.loads(s[idx:])
except Exception as e:
    print('JSON parse error:', e)
    raise
sches = j.get('schedules', [])
print('total_sessions', len(sches))
counts = Counter([x['teacher_id'] for x in sches])
for tid, cnt in counts.most_common():
    print(f'teacher_{tid}:{cnt}')
