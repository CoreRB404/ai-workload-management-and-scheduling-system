<?php

if (!function_exists('default_school_year')) {
    /**
     * Returns a sensible default school year string like "2024-2025".
     * Heuristic: if current month >= June, use current year as start (e.g. 2025 -> "2025-2026").
     * Otherwise use previous year as start (e.g. Jan 2025 -> "2024-2025").
     */
    function default_school_year()
    {
        $month = (int) date('n');
        $year = (int) date('Y');
        if ($month >= 6) {
            return sprintf('%d-%d', $year, $year + 1);
        }
        return sprintf('%d-%d', $year - 1, $year);
    }
}
