#!/usr/bin/env python
"""
Simple reason predictor for teacher workload.

Usage:
  python reason_model.py train
  python reason_model.py predict --input-json '{"minutes":120,"sessions":3,"distinct_subjects":2,"distinct_sections":1,"ai_generated_pct":50}'

This script trains a small classifier from historical CSVs in ../data and saves a model to ../data/reason_model.pkl.
On predict it loads the model (if available) and returns JSON with a `reason` string.
If sklearn/pandas aren't available or model is missing, it falls back to a simple rule-based suggestion.
"""
import os
import sys
import json
from argparse import ArgumentParser


def fallback_reason(feat):
    reasons = []
    if feat.get('ai_generated_pct', 0) >= 60:
        reasons.append('Majority assigned by AI')
    elif feat.get('ai_generated_pct', 0) > 0:
        reasons.append('Partially assigned by AI')
    if feat.get('distinct_subjects', 0) > 1:
        reasons.append(f'Teaches multiple subjects ({feat.get("distinct_subjects")})')
    if feat.get('distinct_sections', 0) > 1:
        reasons.append(f'Covers multiple sections ({feat.get("distinct_sections")})')
    if feat.get('minutes', 0) > feat.get('avg_minutes', float('inf')) * 1.25 if feat.get('avg_minutes') else False:
        reasons.append('High total hours compared to peers')
    if not reasons:
        reasons = ['Assigned per constraints']
    return '; '.join(reasons)


def train_model(data_dir, model_path):
    try:
        import pandas as pd
        from sklearn.ensemble import RandomForestClassifier
        from sklearn.model_selection import train_test_split
        from sklearn.preprocessing import StandardScaler
        from sklearn.pipeline import Pipeline
        import joblib
    except Exception as e:
        print(json.dumps({'error': 'Missing training dependencies: ' + str(e)}))
        return 1

    # find CSVs in data_dir starting with historical_schedules
    files = [os.path.join(data_dir, f) for f in os.listdir(data_dir) if f.startswith('historical_schedules') and f.endswith('.csv')]
    if not files:
        print(json.dumps({'error': 'No historical CSVs found in ' + data_dir}))
        return 1

    dfs = []
    for f in files:
        try:
            dfs.append(pd.read_csv(f))
        except Exception:
            continue
    if not dfs:
        print(json.dumps({'error': 'Failed to read historical CSVs'}))
        return 1

    df = pd.concat(dfs, ignore_index=True)

    # Basic aggregation by teacher + semester+school_year to build features similar to PHP heuristics
    df['minutes'] = df.apply(lambda r: 0, axis=1)  # historical CSV may not have minutes; skip detailed parse
    # Attempt to compute minutes if start_time and end_time available
    if 'start_time' in df.columns and 'end_time' in df.columns:
        def compute_minutes(row):
            try:
                from datetime import datetime
                fmt = '%H:%M:%S' if ':' in (row['start_time'] or '') and row['start_time'].count(':')==2 else '%H:%M'
                s = datetime.strptime(row['start_time'], fmt)
                e = datetime.strptime(row['end_time'], fmt)
                delta = (e - s).seconds / 60
                return int(delta) if delta>0 else 0
            except Exception:
                return 0
        df['minutes'] = df.apply(compute_minutes, axis=1)

    # Build group features
    group_cols = ['teacher_id','semester','school_year'] if 'teacher_id' in df.columns else ['teacher_name']
    agg = df.groupby(group_cols).agg(
        minutes_total = ('minutes','sum'),
        sessions = ('id','count') if 'id' in df.columns else ('teacher_id','count'),
        distinct_subjects = ('subject_id', lambda x: x.nunique() if 'subject_id' in df.columns else 1),
        distinct_sections = ('section_id', lambda x: x.nunique() if 'section_id' in df.columns else 1),
        ai_generated_pct = ('ai_generated', lambda x: int(round((x==1).sum() / len(x) * 100)) if 'ai_generated' in df.columns else 0)
    ).reset_index()

    # Derive label using heuristic (same as legacy) - pick the most prominent reason
    def derive_label(row, avg_min, avg_sess):
        labels = []
        if row['ai_generated_pct'] >= 60:
            labels.append('Majority assigned by AI')
        if row['distinct_subjects'] > 1:
            labels.append('Teaches multiple subjects')
        if row['distinct_sections'] > 1:
            labels.append('Covers multiple sections')
        if avg_min and row['minutes_total'] > avg_min * 1.25:
            labels.append('High total hours')
        if not labels:
            labels = ['Assigned per constraints']
        return labels[0]

    # compute global averages to help label
    avg_minutes = agg['minutes_total'].mean() if not agg.empty else 0

    agg['label'] = agg.apply(lambda r: derive_label(r, avg_minutes, 0), axis=1)

    # train a simple classifier
    features = agg[['minutes_total','sessions','distinct_subjects','distinct_sections','ai_generated_pct']].fillna(0)
    labels = agg['label']

    try:
        X_train, X_test, y_train, y_test = train_test_split(features, labels, test_size=0.2, random_state=42)
        clf = Pipeline([('scaler', StandardScaler()), ('rf', RandomForestClassifier(n_estimators=100, random_state=42))])
        clf.fit(X_train, y_train)
        joblib.dump({'model': clf, 'avg_minutes': avg_minutes}, model_path)
        print(json.dumps({'status':'ok', 'trained': int(len(X_train)), 'model_path': model_path}))
        return 0
    except Exception as e:
        print(json.dumps({'error': 'Training failed: ' + str(e)}))
        return 1


def predict_one(model_path, feat):
    try:
        import joblib
        import numpy as np
    except Exception:
        return {'reason': fallback_reason(feat), 'model_used': False, 'error': 'dependencies_missing'}

    if not os.path.exists(model_path):
        return {'reason': fallback_reason(feat), 'model_used': False, 'error': 'model_not_found'}

    try:
        obj = joblib.load(model_path)
        clf = obj.get('model')
        avg_minutes = obj.get('avg_minutes')
        # ensure avg_minutes in features
        feat['avg_minutes'] = avg_minutes
        X = [[feat.get('minutes',0), feat.get('sessions',0), feat.get('distinct_subjects',0), feat.get('distinct_sections',0), feat.get('ai_generated_pct',0)]]
        pred = clf.predict(X)
        return {'reason': str(pred[0]), 'model_used': True}
    except Exception as e:
        return {'reason': fallback_reason(feat), 'model_used': False, 'error': str(e)}


def main():
    parser = ArgumentParser()
    parser.add_argument('mode', choices=['train','predict'])
    parser.add_argument('--input-json', help='JSON string for predict input')
    args = parser.parse_args()

    project_root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
    data_dir = os.path.join(project_root, 'data')
    model_path = os.path.join(data_dir, 'reason_model.pkl')

    if args.mode == 'train':
        rc = train_model(data_dir, model_path)
        sys.exit(rc)

    if args.mode == 'predict':
        if not args.input_json:
            print(json.dumps({'error': 'missing input-json'}))
            sys.exit(1)
        raw = args.input_json.strip()
        if (raw.startswith("'") and raw.endswith("'")) or (raw.startswith('"') and raw.endswith('"')):
            raw = raw[1:-1]
        try:
            feat = json.loads(raw)
        except Exception as e:
            print(json.dumps({'error': 'invalid json: ' + str(e)}))
            sys.exit(1)

        out = predict_one(model_path, feat)
        print(json.dumps(out))


if __name__ == '__main__':
    main()
