import json
import os
import sys
import pandas as pd
# Ensure project root is on sys.path so we can import ml_scheduler when running from tools/
sys.path.insert(0, os.path.abspath(os.path.join(os.path.dirname(__file__), '..')))
from ml_scheduler import ScheduleMLModel
from sklearn.metrics import accuracy_score, classification_report, confusion_matrix
from sklearn.model_selection import cross_val_score
import numpy as np

WRITEPATH = os.path.join(os.getcwd(), 'writable')
if not os.path.isdir(WRITEPATH):
    os.makedirs(WRITEPATH, exist_ok=True)


def safe_hour(x):
    try:
        s = str(x)
        if 'days' in s:
            return int(s.split(':')[0].split()[-1])
        return int(s.split(':')[0])
    except Exception:
        return 8


def filter_seen(df, encoder, col):
    # return boolean mask of rows where df[col] is in encoder.classes_
    try:
        classes = set(encoder.classes_)
        return df[col].isin(classes)
    except Exception:
        return np.array([False] * len(df))


if __name__ == '__main__':
    m = ScheduleMLModel()
    df = m.fetch_historical_data()

    if df is None or df.empty:
        print(json.dumps({"success": False, "message": "No historical data available"}))
        exit(0)

    # Ensure expected columns
    if 'school_year' in df.columns and df['school_year'].notnull().any():
        yrs = sorted(df['school_year'].dropna().unique())
        test_year = yrs[-1]
        train_df = df[df['school_year'] != test_year].copy()
        test_df = df[df['school_year'] == test_year].copy()
    else:
        # fallback random split
        from sklearn.model_selection import train_test_split
        train_df, test_df = train_test_split(df, test_size=0.2, random_state=42)
        test_year = None

    if train_df.empty or test_df.empty:
        print(json.dumps({"success": False, "message": "Insufficient split data for evaluation"}))
        exit(0)

    # Prepare training data (this fits encoders)
    # compute hour for train
    train_df['hour'] = train_df['start_time'].apply(safe_hour)
    X_train, y_train = m.prepare_training_data(train_df)
    if X_train is None:
        print(json.dumps({"success": False, "message": "Failed to prepare training data"}))
        exit(0)

    # Fit model on train
    m.model.fit(X_train, y_train)
    train_acc = float(m.model.score(X_train, y_train))

    # Prepare test features using the fitted encoders. Filter out unseen categories.
    test_df = test_df.copy()
    test_df['hour'] = test_df['start_time'].apply(safe_hour)

    mask_subject = filter_seen(test_df, m.subject_encoder, 'subject_id')
    mask_day = filter_seen(test_df, m.day_encoder, 'day_of_week')
    mask_room = filter_seen(test_df, m.room_encoder, 'room_id')
    mask_teacher = filter_seen(test_df, m.teacher_encoder, 'teacher_id')

    mask = mask_subject & mask_day & mask_room & mask_teacher

    test_filtered = test_df[mask]

    if test_filtered.empty:
        # Can't evaluate with unseen labels; report this
        out = {
            'success': True,
            'message': 'Evaluation completed but no test rows matched trained encodings (all unseen categories)',
            'train_rows': len(train_df),
            'test_rows': len(test_df),
            'test_filtered_rows': 0,
            'train_accuracy': train_acc
        }
        print(json.dumps(out, indent=2))
        with open(os.path.join(WRITEPATH, 'ml_evaluation_report.json'), 'w') as f:
            json.dump(out, f, indent=2)
        exit(0)

    # Transform test to numeric using encoders
    try:
        subj_enc = m.subject_encoder.transform(test_filtered['subject_id'])
        day_enc = m.day_encoder.transform(test_filtered['day_of_week'])
        room_enc = m.room_encoder.transform(test_filtered['room_id'])
        hour = test_filtered['hour'].values
        capacity = test_filtered.get('capacity', pd.Series([0]*len(test_filtered))).fillna(0).astype(float).values
        hours_per_week = test_filtered.get('hours_per_week', pd.Series([0]*len(test_filtered))).fillna(0).astype(float).values
    except Exception as e:
        print(json.dumps({'success': False, 'message': 'Failed to encode test features', 'error': str(e)}))
        exit(0)

    X_test = np.vstack([subj_enc, day_enc, hour, capacity, hours_per_week]).T

    y_test = m.teacher_encoder.transform(test_filtered['teacher_id'])

    y_pred = m.model.predict(X_test)

    acc = accuracy_score(y_test, y_pred)
    report = classification_report(y_test, y_pred, output_dict=True)
    cm = confusion_matrix(y_test, y_pred).tolist()

    # Cross-validate on training data for a more robust estimate
    try:
        cv_scores = cross_val_score(m.model, X_train, y_train, cv=5, scoring='accuracy')
        cv_mean = float(cv_scores.mean())
    except Exception:
        cv_mean = None

    out = {
        'success': True,
        'train_rows': len(train_df),
        'test_rows': len(test_df),
        'test_filtered_rows': len(test_filtered),
        'train_accuracy': train_acc,
        'test_accuracy': float(acc),
        'cv_mean_accuracy': cv_mean,
        'classification_report': report,
        'confusion_matrix': cm
    }

    print(json.dumps(out, indent=2))
    with open(os.path.join(WRITEPATH, 'ml_evaluation_report.json'), 'w') as f:
        json.dump(out, f, indent=2)
