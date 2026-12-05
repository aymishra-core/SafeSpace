<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require_login();

if (!is_admin_role() && current_role() !== 'counsellor') {
    redirect('index.php');
}

$pdo = db();
$singleId = (int) ($_GET['student_id'] ?? 0);
$search = query_string('search');
$courseFilter = query_string('course');
$batchFilter = query_string('batch', 50);
$params = [];

if ($singleId > 0) {
    if (current_role() === 'counsellor') {
        $allowed = $pdo->prepare('SELECT 1 FROM allocations WHERE student_id = ? AND counsellor_id = ?');
        $allowed->execute([$singleId, current_user_id()]);
        if (!$allowed->fetchColumn()) {
            http_response_code(403);
            $errorCode = 403;
            include __DIR__ . '/error.php';
            exit;
        }
    }
    $sql = 'SELECT u.id, u.full_name, u.reg_number, u.course, o.time_tracking, o.submitted_at
            FROM users u
            INNER JOIN overall_survey_responses o ON u.id = o.user_id
            WHERE u.id = ? AND u.role = \'student\' AND o.completed = 1';
    $params[] = $singleId;
    $nameStmt = $pdo->prepare('SELECT full_name FROM users WHERE id = ?');
    $nameStmt->execute([$singleId]);
    $studentName = (string) ($nameStmt->fetchColumn() ?: 'student');
    $filename = 'time_analysis_' . preg_replace('/[^a-zA-Z0-9]/', '_', $studentName) . '_' . date('Y-m-d');
} elseif (current_role() === 'counsellor') {
    $sql = 'SELECT u.id, u.full_name, u.reg_number, u.course, o.time_tracking, o.submitted_at
            FROM users u
            INNER JOIN allocations a ON u.id = a.student_id
            INNER JOIN overall_survey_responses o ON u.id = o.user_id
            WHERE a.counsellor_id = ? AND u.role = \'student\' AND o.completed = 1';
    $params[] = current_user_id();
    $filename = 'question_time_analysis_' . date('Y-m-d');
} else {
    $sql = 'SELECT u.id, u.full_name, u.reg_number, u.course, o.time_tracking, o.submitted_at
            FROM users u
            INNER JOIN overall_survey_responses o ON u.id = o.user_id
            WHERE u.role = \'student\' AND o.completed = 1';
    $filename = 'question_time_analysis_' . date('Y-m-d');
}

if ($singleId === 0) {
    if ($search !== '') {
        $sql .= " AND (u.full_name LIKE ? ESCAPE '\\\\' OR u.reg_number LIKE ? ESCAPE '\\\\')";
        $like = like_contains($search);
        array_push($params, $like, $like);
    }
    if ($courseFilter !== '') {
        $sql .= ' AND u.course = ?';
        $params[] = $courseFilter;
    }
    if ($batchFilter !== '') {
        $sql .= ' AND u.batch = ?';
        $params[] = $batchFilter;
    }
}
$sql .= ' ORDER BY u.full_name';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
header('Cache-Control: max-age=0');

echo '<html><head><meta charset="UTF-8"><title>Question Time Analysis Report</title></head><body>';
echo $singleId > 0
    ? '<h2>Question-wise Time Analysis Report - Individual Student</h2>'
    : '<h2>Question-wise Time Analysis Report</h2>';
echo '<p>Generated on: ' . escape_html(date('d-m-Y H:i:s')) . '</p>';
echo '<table border="1" cellpadding="5" cellspacing="0"><thead><tr style="background-color:#004aad;color:white;">';
echo '<th>Sl No</th><th>Student Name</th><th>Reg ID</th><th>Course</th><th>Submitted Date</th>';
for ($i = 1; $i <= 96; $i++) {
    echo '<th>Q' . $i . ' (sec)</th>';
}
echo '<th>Avg Time (sec)</th><th>Total Time (min)</th><th>Questions Answered</th></tr></thead><tbody>';

$summaries = [];
$serial = 0;
foreach ($rows as $row) {
    $serial++;
    $times = explode(',', (string) ($row['time_tracking'] ?? ''));
    $totalTime = 0;
    $answered = 0;
    echo '<tr>';
    echo '<td>' . $serial . '</td>';
    echo '<td><strong>' . escape_html($row['full_name']) . '</strong></td>';
    echo '<td>' . escape_html($row['reg_number']) . '</td>';
    echo '<td>' . escape_html($row['course']) . '</td>';
    $submitted = !empty($row['submitted_at']) ? date('d-m-Y', strtotime((string) $row['submitted_at'])) : '';
    echo '<td>' . escape_html($submitted) . '</td>';
    for ($i = 1; $i <= 96; $i++) {
        $time = isset($times[$i - 1]) ? (int) $times[$i - 1] : 0;
        echo '<td>' . $time . '</td>';
        if ($time > 0) {
            $totalTime += $time;
            $answered++;
        }
    }
    $avg = $answered > 0 ? round($totalTime / $answered, 1) : 0;
    $minutes = round($totalTime / 60, 1);
    $summaries[] = [$avg, $minutes];
    echo '<td><strong>' . escape_html((string) $avg) . '</strong></td>';
    echo '<td><strong>' . escape_html((string) $minutes) . '</strong></td>';
    echo '<td>' . $answered . ' / 96</td>';
    echo '</tr>';
}
if ($serial === 0) {
    echo '<tr><td colspan="101" align="center">No data found</td></tr>';
}
echo '</tbody></table>';

if ($singleId === 0 && $serial > 0) {
    $avgSum = 0.0;
    $minSum = 0.0;
    foreach ($summaries as [$avg, $minutes]) {
        $avgSum += $avg;
        $minSum += $minutes;
    }
    echo '<br><br><h3>Summary Statistics</h3>';
    echo '<table border="1" cellpadding="5" cellspacing="0">';
    echo '<tr style="background-color:#004aad;color:white;"><th>Total Students</th><th>Average Time per Question (sec)</th><th>Average Total Time (min)</th></tr>';
    echo '<tr><td>' . $serial . '</td><td>' . escape_html((string) round($avgSum / $serial, 1)) . ' sec</td><td>' . escape_html((string) round($minSum / $serial, 1)) . ' min</td></tr>';
    echo '</table>';
}
echo '<br><p><em>Report generated by AI Safe Space Driven Analysis Production</em></p></body></html>';
