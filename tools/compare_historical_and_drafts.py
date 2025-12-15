"""Compare historical_schedules vs draft_schedules assignments
Usage:
  python tools/compare_historical_and_drafts.py [semester] [school_year]
Defaults to: "First Semester" "2024-2025" if not provided.

Outputs JSON summary and a human-readable report to stdout.
"""
import mysql.connector
import json
import sys
from collections import defaultdict, Counter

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


def connect_db():
    return mysql.connector.connect(**DB_CFG)


def fetch_table(cursor, table, semester=None, school_year=None):
    q = f"SELECT * FROM {table}"
    params = []
    if semester and school_year:
        q += " WHERE semester = %s AND school_year = %s"
        params = [semester, school_year]
    cursor.execute(q, params)
    return cursor.fetchall()


def id_to_name_map(cursor, table):
    # Simple helper to create id->name map if table has 'id' and 'name' columns
    out = {}
    try:
        cursor.execute(f"SELECT id, name FROM {table}")
        for r in cursor.fetchall():
            out[r['id']] = r['name']
    except Exception:
        # fallback to id->str(id)
        return {}
    return out


def main():
    conn = connect_db()
    cursor = conn.cursor(dictionary=True)

    hist = fetch_table(cursor, 'historical_schedules')
    drafts = fetch_table(cursor, 'draft_schedules', SEMESTER, SCHOOL_YEAR)

    # Useful lookups
    teachers = id_to_name_map(cursor, 'teachers')
    subjects = id_to_name_map(cursor, 'subjects')

    # Build counters
    hist_teacher_counts = Counter()
    draft_teacher_counts = Counter()

    hist_subject_teacher = defaultdict(Counter)  # subject_id -> Counter(teacher_id->count)
    draft_subject_teacher = defaultdict(Counter)

    hist_teacher_subject = defaultdict(Counter)  # teacher_id -> Counter(subject_id->count)
    draft_teacher_subject = defaultdict(Counter)

    # Populate historical counters
    for r in hist:
        t = r.get('teacher_id')
        s = r.get('subject_id')
        if t:
            hist_teacher_counts[t] += 1
        if t and s:
            hist_subject_teacher[s][t] += 1
            hist_teacher_subject[t][s] += 1

    # Populate draft counters
    for r in drafts:
        t = r.get('teacher_id')
        s = r.get('subject_id')
        if t:
            draft_teacher_counts[t] += 1
        if t and s:
            draft_subject_teacher[s][t] += 1
            draft_teacher_subject[t][s] += 1

    # Per-subject comparison
    subject_reports = []
    total_draft_assignments = 0
    matched_with_hist_most = 0

    for subj_id, draft_counter in draft_subject_teacher.items():
        total_draft = sum(draft_counter.values())
        total_draft_assignments += total_draft

        # historical top teacher for this subject
        hist_counter = hist_subject_teacher.get(subj_id, Counter())
        hist_top = hist_counter.most_common(1)[0] if hist_counter else (None, 0)
        draft_top = draft_counter.most_common(1)[0] if draft_counter else (None, 0)

        # compute how many draft assignments used historical top teacher
        hist_top_teacher = hist_top[0]
        used_hist_top_count = 0
        if hist_top_teacher:
            used_hist_top_count = draft_counter.get(hist_top_teacher, 0)
            matched_with_hist_most += used_hist_top_count

        subject_reports.append({
            'subject_id': subj_id,
            'subject_name': subjects.get(subj_id, str(subj_id)),
            'historical_top_teacher': {
                'id': hist_top[0], 'name': teachers.get(hist_top[0], str(hist_top[0])), 'count': hist_top[1]
            } if hist_top[0] else None,
            'draft_top_teacher': {
                'id': draft_top[0], 'name': teachers.get(draft_top[0], str(draft_top[0])), 'count': draft_top[1]
            } if draft_top[0] else None,
            'draft_distribution': [{ 'teacher_id': tid, 'teacher_name': teachers.get(tid, str(tid)), 'count': cnt }
                                   for tid, cnt in draft_counter.most_common()]
        })

    # Per-teacher comparison: top subjects historically vs in drafts
    teacher_reports = []
    all_teacher_ids = set(list(hist_teacher_counts.keys()) + list(draft_teacher_counts.keys()))
    for tid in sorted(all_teacher_ids):
        hist_top_subject = hist_teacher_subject.get(tid, Counter()).most_common(3)
        draft_top_subject = draft_teacher_subject.get(tid, Counter()).most_common(3)
        teacher_reports.append({
            'teacher_id': tid,
            'teacher_name': teachers.get(tid, str(tid)),
            'historical_count': hist_teacher_counts.get(tid, 0),
            'draft_count': draft_teacher_counts.get(tid, 0),
            'historical_top_subjects': [ {'subject_id': sid, 'subject_name': subjects.get(sid, str(sid)), 'count': c} for sid, c in hist_top_subject ],
            'draft_top_subjects': [ {'subject_id': sid, 'subject_name': subjects.get(sid, str(sid)), 'count': c} for sid, c in draft_top_subject ]
        })

    # Overall overlap metric: fraction of draft assignments that assigned the historical top teacher for that subject
    overlap_fraction = (matched_with_hist_most / total_draft_assignments) if total_draft_assignments > 0 else None

    out = {
        'semester': SEMESTER,
        'school_year': SCHOOL_YEAR,
        'total_historical_records': sum(hist_teacher_counts.values()),
        'total_draft_records': sum(draft_teacher_counts.values()),
        'overlap_with_historical_top_teacher_count': matched_with_hist_most,
        'overlap_with_historical_top_teacher_fraction': overlap_fraction,
        'subject_reports': subject_reports,
        'teacher_reports': teacher_reports,
        'hist_teacher_counts': dict(hist_teacher_counts),
        'draft_teacher_counts': dict(draft_teacher_counts)
    }

    print(json.dumps(out, indent=2))

    cursor.close()
    conn.close()


if __name__ == '__main__':
    main()
