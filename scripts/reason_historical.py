#!/usr/bin/env python
"""
Simple historical scanner that derives a concise "why" from past CSV records.

Usage:
  python reason_historical.py --input-json '{"teacher_id":123, "minutes":240, "sessions":4, "distinct_subjects":2, "distinct_sections":2, "ai_generated_pct":50}'

Outputs JSON: {"reason": "...", "basis_count": N, "model_used":"historical_scan"}

This script does NOT train a model. It aggregates historical CSVs in ../data/historical_schedules*.csv
and compares the supplied current teacher features to historical averages and the teacher's own past records (if present).
"""
import os
import sys
import json
import csv
from argparse import ArgumentParser


def load_historical(data_dir):
    files = [os.path.join(data_dir, f) for f in os.listdir(data_dir) if f.startswith('historical_schedules') and f.endswith('.csv')]
    rows = []
    for f in files:
        try:
            with open(f, 'r', encoding='utf-8', errors='replace') as fh:
                reader = csv.DictReader(fh)
                for row in reader:
                    # normalize keys and strip whitespace from values
                    clean = {}
                    for k, v in row.items():
                        if k is None:
                            continue
                        key = k.strip()
                        val = v.strip() if isinstance(v, str) else v
                        clean[key] = val
                    rows.append(clean)
        except Exception:
            continue
    return rows


def safe_int(v):
    try:
        return int(float(v))
    except Exception:
        return 0


def extract_minutes(row):
    # historical CSV may have start_time and end_time fields; try to compute minutes
    s = row.get('start_time') or ''
    e = row.get('end_time') or ''
    if not s or not e:
        return 0
    try:
        from datetime import datetime
        fmt = '%H:%M:%S' if s.count(':')==2 else '%H:%M'
        ds = datetime.strptime(s, fmt)
        de = datetime.strptime(e, fmt)
        delta = (de - ds).seconds / 60
        return int(delta) if delta>0 else 0
    except Exception:
        return 0


def aggregate_by_teacher(rows):
    by = {}
    for r in rows:
        raw_tid = (r.get('teacher_id') or '').strip()
        display_name = (r.get('teacher_name') or r.get('teacher') or '').strip()
        if raw_tid:
            tid = str(raw_tid)
        else:
            # use normalized name key when id is absent
            tid = 'name:' + display_name.lower()

        if tid not in by:
            by[tid] = {
                'minutes': 0,
                'sessions': 0,
                'subjects': set(),
                'sections': set(),
                'ai_count': 0,
                'display_name': display_name
            }
        mins = extract_minutes(r)
        by[tid]['minutes'] += mins
        by[tid]['sessions'] += 1
        if r.get('subject_id'): by[tid]['subjects'].add(str(r.get('subject_id')))
        if r.get('section_id'): by[tid]['sections'].add(str(r.get('section_id')))
        if str(r.get('ai_generated','0')).strip().lower() in ['1','true','yes']:
            by[tid]['ai_count'] += 1
    # convert sets to counts
    for k in list(by.keys()):
        by[k]['distinct_subjects'] = len(by[k]['subjects'])
        by[k]['distinct_sections'] = len(by[k]['sections'])
        by[k].pop('subjects', None)
        by[k].pop('sections', None)
    return by


def make_reason(feat, hist_by, overall_avg_minutes):
    # feat includes minutes, sessions, distinct_subjects, distinct_sections, ai_generated_pct, teacher_id
    tid = str(feat.get('teacher_id') or '').strip()
    teacher_hist = hist_by.get(tid)
    # if no direct id match, try matching by normalized display_name
    if not teacher_hist:
        name = (feat.get('teacher_name') or '').strip().lower()
        if name:
            foreach_hist = None
            for k, v in hist_by.items():
                dn = (v.get('display_name') or '').strip().lower()
                if dn and dn == name:
                    foreach_hist = v
                    break
            if foreach_hist:
                teacher_hist = foreach_hist
    reasons = []
    confidence = 'low'
    # Compare to teacher historical average if available
    if teacher_hist:
        # Use teacher historical record count as a simple confidence signal
        hist_minutes = teacher_hist.get('minutes', 0)
        hist_sessions = teacher_hist.get('sessions', 0)
        curr_sessions = int(feat.get('sessions', 0))
        # If we have reasonably many past records, and current sessions are close to historical sessions,
        # treat this as high-confidence and return that concise reason linking the count to history.
        if hist_sessions >= 3:
            # consider close if within +/-1 session or within 25% relative difference
            if abs(curr_sessions - hist_sessions) <= 1 or (hist_sessions>0 and (curr_sessions / hist_sessions) >= 0.75 and (curr_sessions / hist_sessions) <= 1.25):
                confidence = 'high'
                return f'Has {curr_sessions} schedules; high confidence from historical records (historical avg {hist_sessions})', confidence
        hist_per_session = int(hist_minutes / hist_sessions) if hist_sessions else 0
        # historical per-session average
        hist_per_session = int(hist_minutes / hist_sessions) if hist_sessions else 0
        curr_minutes = int(feat.get('minutes',0))
        if hist_per_session and curr_minutes > hist_per_session * 1.2:
            reasons.append('Higher than this teacher\'s historical load')
        elif hist_per_session and curr_minutes < hist_per_session * 0.8:
            reasons.append('Lower than this teacher\'s historical load')
    else:
        # No teacher history: compare to overall average
        curr_minutes = int(feat.get('minutes',0))
        if overall_avg_minutes and curr_minutes > overall_avg_minutes * 1.25:
            reasons.append('Higher than historical peer average')
        elif overall_avg_minutes and curr_minutes < overall_avg_minutes * 0.75:
            reasons.append('Lower than historical peer average')

    # AI share
    if feat.get('ai_generated_pct',0) >= 60:
        reasons.append('Majority assigned by AI historically')
    elif feat.get('ai_generated_pct',0) > 0:
        reasons.append('Partially assigned by AI historically')

    # Multiple subjects/sections
    if feat.get('distinct_subjects',0) > 1:
        reasons.append('Teaches multiple subjects (' + str(feat.get('distinct_subjects')) + ')')
    if feat.get('distinct_sections',0) > 1:
        reasons.append('Covers multiple sections (' + str(feat.get('distinct_sections')) + ')')

    if not reasons:
        reasons = ['Matches historical distribution']
    return '; '.join(reasons), confidence


def main():
    parser = ArgumentParser()
    parser.add_argument('--input-json', required=True)
    args = parser.parse_args()

    # Accept input JSON that may be wrapped in single or double quotes (Windows cmd may pass single quotes)
    raw = args.input_json
    if raw is None:
        print(json.dumps({'error':'missing input-json'}))
        sys.exit(1)
    raw = raw.strip()
    if (raw.startswith("'") and raw.endswith("'")) or (raw.startswith('"') and raw.endswith('"')):
        raw = raw[1:-1]
    try:
        feat = json.loads(raw)
    except Exception as e:
        print(json.dumps({'error':'invalid input-json','details': str(e)}))
        sys.exit(1)

    project_root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
    data_dir = os.path.join(project_root, 'data')
    if not os.path.isdir(data_dir):
        print(json.dumps({'reason':'No historical data available','basis_count':0,'model_used':'historical_scan'}))
        sys.exit(0)

    rows = load_historical(data_dir)
    hist_by = aggregate_by_teacher(rows)
    # compute overall average minutes across teachers
    total_min = 0
    total_teachers = 0
    for k,v in hist_by.items():
        total_min += v['minutes']
        total_teachers += 1
    overall_avg_minutes = int(total_min/total_teachers) if total_teachers else 0

    result = make_reason(feat, hist_by, overall_avg_minutes)
    if isinstance(result, tuple):
        reason_text, confidence = result
    else:
        reason_text = result
        confidence = 'low'
    print(json.dumps({'reason': reason_text, 'basis_count': total_teachers, 'model_used':'historical_scan', 'confidence': confidence}))


if __name__ == '__main__':
    main()
