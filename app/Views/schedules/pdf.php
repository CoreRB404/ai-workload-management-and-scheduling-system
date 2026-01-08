<!doctype html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        /* More visible, high-contrast palette for accessibility */
        /* Palette C: Deep Green / Gold */
        :root{ --accent:#0B6D3A; --accent-strong:#084d29; --highlight:#D4A017; --muted:#333333; --th-bg:#0B6D3A; --row-alt:#f4fbf4; }
        /* Compact, print-friendly table for professors */
        @page { margin: 12mm 10mm; }
        body { font-family: DejaVu Sans, Arial, Helvetica, sans-serif; color:#111; font-size:9.5pt; margin:0; }
        .header { text-align: center; margin-bottom: 8px; }
        .title { font-size:14pt; font-weight:700; margin-bottom:4px; color:var(--accent); }
        .subtitle { font-size:9pt; color:var(--muted); margin-bottom:8px; }

        /* Strong fixed table layout so columns align and display as clear grid cells */
        table.schedules { width:100%; border-collapse: collapse; table-layout: fixed; border:0.9pt solid var(--accent-strong) !important; border-spacing:0; font-size:9pt; }
        table.schedules thead th { text-align:left; font-weight:700; padding:6px 8px; border:0.9pt solid var(--accent-strong) !important; font-size:9pt; background:var(--th-bg); color:#ffffff; }
        table.schedules tbody td { padding:5px 8px; border:0.9pt solid var(--accent-strong) !important; vertical-align:middle; font-size:9pt; word-break:break-word; white-space:normal; color:#111; }
        table.schedules tbody tr:nth-child(even) td { background:#ffffff; }
        table.schedules tbody tr:nth-child(odd) td { background:var(--row-alt); }

        /* Small helper to keep narrow columns single-line with ellipsis */
        .nowrap { white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .subject { word-break:break-word; white-space:normal; }
        .subject-code { font-weight:700; display:block; color:var(--accent-strong); }
        .subject-name { color:#666; display:block; font-size:9pt; }

        /* Make small inline labels more visible where used */
        .label { color:var(--accent-strong); font-weight:700; font-size:8.5pt; }

        /* Ensure consistent vertical alignment */
        th, td { vertical-align: middle; }

        /* Try to avoid splitting table rows across PDF pages */
        table.schedules tbody tr { page-break-inside: avoid; -webkit-column-break-inside: avoid; }

        /* Very light rule to ensure the grid prints clearly on PDF viewers */
        .schedules, .schedules th, .schedules td { -webkit-print-color-adjust: exact; }
        /* Extra selector to ensure renderers that ignore px borders pick up pt borders */
        table.schedules, table.schedules th, table.schedules td { border:0.9pt solid var(--accent-strong) !important; }

        .generated { margin-top:8px; font-size:9pt; color:var(--muted); text-align:right; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title"><?= esc($title ?? 'Schedules') ?></div>
        <div class="subtitle">Semester: <?= esc($semester) ?> &nbsp; | &nbsp; School Year: <?= esc($school_year) ?> &nbsp; | &nbsp; Generated: <?= date('Y-m-d H:i') ?></div>
    </div>

    <?php if (empty($schedules)): ?>
        <div style="text-align:center;color:#666;padding:12px;border:1px solid #eee;background:#fafafa">No schedules found for the selected filters.</div>
    <?php else: ?>

        <table class="schedules" border="1" style="border:0.9pt solid var(--accent-strong) !important;">
            <colgroup>
                <col style="width:12%">
                <col style="width:18%">
                <col style="width:20%">
                <col style="width:30%">
                <col style="width:12%">
                <col style="width:8%">
            </colgroup>
            <thead>
                <tr>
                    <th>Day</th>
                    <th>Time</th>
                    <th>Teacher</th>
                    <th>Subject</th>
                    <th>Section</th>
                    <th>Room</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($schedules as $s): ?>
                    <tr>
                        <td class="nowrap"><?= esc($s['day_of_week']) ?></td>
                        <td class="nowrap">
                            <?php
                                $start = !empty($s['start_time']) ? date('g:i A', strtotime($s['start_time'])) : '';
                                $end = !empty($s['end_time']) ? date('g:i A', strtotime($s['end_time'])) : '';
                            ?>
                            <?= esc(trim($start . ' - ' . $end)) ?>
                        </td>
                        <td class="nowrap"><?= esc(trim(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? ''))) ?></td>
                        <?php
                            // Build a single-line subject string (code + name) and truncate to keep rows single-line
                            $subjectText = trim((string)(($s['subject_code'] ?? '') . ' ' . ($s['subject_name'] ?? '')));
                            $subjectText = preg_replace('/\s+/', ' ', $subjectText);
                            $maxLen = 40; // characters to fit a single column on PDF
                            if (function_exists('mb_strlen')) {
                                if (mb_strlen($subjectText) > $maxLen) {
                                    $subjectText = mb_substr($subjectText, 0, $maxLen - 3) . '...';
                                }
                            } else {
                                if (strlen($subjectText) > $maxLen) {
                                    $subjectText = substr($subjectText, 0, $maxLen - 3) . '...';
                                }
                            }
                        ?>
                        <td class="nowrap"><?= esc($subjectText) ?></td>
                        <td class="nowrap">
                            <?= esc($s['section_name'] ?? $s['section_id']) ?>
                            <?php if (!empty($s['level']) || !empty($s['program'])): ?>
                                <br>
                                <span style="color:#666;font-size:9pt">
                                    <?= esc($s['level'] ?? '') ?><?= (!empty($s['level']) && !empty($s['program'])) ? ' • ' : '' ?><?= esc($s['program'] ?? '') ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="nowrap"><?= esc($s['room_number'] ?? $s['room_id']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="generated">Exported: <?= date('Y-m-d H:i:s') ?></div>

    <?php endif; ?>

</body>
</html>