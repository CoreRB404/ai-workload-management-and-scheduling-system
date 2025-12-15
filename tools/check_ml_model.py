import json
import os, sys
# Ensure project root is on sys.path (handles spaces or execution oddities)
sys.path.insert(0, os.getcwd())
from ml_scheduler import ScheduleMLModel
m = ScheduleMLModel()
res = {"loaded": False, "historical_count": None, "accuracy": None, "error": None}
try:
    loaded = m.load_model()
    res['loaded'] = bool(loaded)
    try:
        df = m.fetch_historical_data()
        res['historical_count'] = 0 if df is None else len(df)
        if df is not None and not df.empty:
            X,y = m.prepare_training_data(df)
            if X is not None:
                try:
                    score = m.model.score(X,y)
                    res['accuracy'] = float(score)
                except Exception as e:
                    res['error'] = 'score_error: ' + str(e)
        else:
            # no df rows
            pass
    except Exception as e:
        res['error'] = 'fetch_error: ' + str(e)
except Exception as e:
    res['error'] = 'load_error: ' + str(e)
print(json.dumps(res))
