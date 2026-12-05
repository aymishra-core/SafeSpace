<?php

declare(strict_types=1);

function escape_html(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return is_string($value) ? $value : null;
}

function like_contains(string $value): string
{
    $value = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    return '%' . $value . '%';
}

function post_string(string $key, int $max = 255): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    $value = trim($value);
    if (strlen($value) > $max) {
        $value = substr($value, 0, $max);
    }
    return $value;
}

function query_string(string $key, int $max = 255): string
{
    $value = $_GET[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    $value = trim($value);
    if (strlen($value) > $max) {
        $value = substr($value, 0, $max);
    }
    return $value;
}

/**
 * @return array<string, string>
 */
function signup_options(): array
{
    return [
        'courses' => [
            'B.Sc. Agriculture',
            'B.Tech Computer Science',
            'B.Tech AI & ML',
            'BBA',
            'BCA',
            'MBA',
            'M.Tech',
        ],
        'departments' => [
            'Agriculture Sciences',
            'Computer Science',
            'Information Technology',
            'Business Administration',
            'Engineering',
        ],
        'academic_years' => [
            '2023-2024',
            '2024-2025',
            '2025-2026',
            '2026-2027',
        ],
        'batches' => ['2021-2025', '2022-2026', '2023-2027', '2024-2028', '2025-2029'],
        'divisions' => ['A', 'B', 'C', 'D'],
    ];
}

function selected_attr(string $current, string $value): string
{
    return $current === $value ? ' selected' : '';
}

/**
 * @param array<int, mixed> $parts
 */
function csv_slots(?string $csv): array
{
    $parts = ($csv === null || $csv === '') ? [] : explode(',', $csv);
    $slots = array_fill(1, 96, '');
    foreach ($parts as $index => $value) {
        if ($index >= 96) {
            break;
        }
        $slots[$index + 1] = (string) $value;
    }
    return $slots;
}

function count_answered_range(array $slots, int $start, int $end): int
{
    $count = 0;
    for ($i = $start; $i <= $end; $i++) {
        if (($slots[$i] ?? '') !== '') {
            $count++;
        }
    }
    return $count;
}

function count_answered_all(array $slots): int
{
    return count_answered_range($slots, 1, 96);
}

/**
 * @return array{full_name: string, reg_number: string, course: string, department: string, academic_year: string, batch: string, division: string, email: string}
 */
function student_profile(): array
{
    static $profile = null;
    if ($profile !== null) {
        return $profile;
    }
    $stmt = db()->prepare(
        'SELECT full_name, reg_number, course, department, academic_year, batch, division, email
         FROM users WHERE id = ? AND role = ?'
    );
    $stmt->execute([current_user_id(), 'student']);
    $row = $stmt->fetch() ?: [];
    $profile = [
        'full_name' => (string) ($row['full_name'] ?? $_SESSION['full_name'] ?? 'Student'),
        'reg_number' => (string) ($row['reg_number'] ?? 'REG-001'),
        'course' => (string) (($row['course'] ?? '') !== '' ? $row['course'] : 'Not Specified'),
        'department' => (string) (($row['department'] ?? '') !== '' ? $row['department'] : 'Not Specified'),
        'academic_year' => (string) (($row['academic_year'] ?? '') !== '' ? $row['academic_year'] : '2025-2026'),
        'batch' => (string) (($row['batch'] ?? '') !== '' ? $row['batch'] : '2025'),
        'division' => (string) (($row['division'] ?? '') !== '' ? $row['division'] : 'Not Specified'),
        'email' => (string) ($row['email'] ?? $_SESSION['email'] ?? ''),
    ];
    $_SESSION['student_name'] = $profile['full_name'];
    $_SESSION['reg_id'] = $profile['reg_number'];
    $_SESSION['course'] = $profile['course'];
    $_SESSION['department'] = $profile['department'];
    $_SESSION['academic_year'] = $profile['academic_year'];
    $_SESSION['batch'] = $profile['batch'];
    $_SESSION['division'] = $profile['division'];
    return $profile;
}

function survey_is_complete(int $userId): bool
{
    if ($userId <= 0) {
        return false;
    }
    $stmt = db()->prepare('SELECT completed FROM overall_survey_responses WHERE user_id = ?');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row !== false && (int) $row['completed'] === 1;
}

/**
 * @param array<int, mixed> $answers session answers keyed by question number
 * @param array<int, mixed> $times session times keyed by question number
 */
function survey_save(int $userId, array $answers, array $times): void
{
    if ($userId <= 0 || survey_is_complete($userId)) {
        return;
    }
    $pdo = db();
    $stmt = $pdo->prepare('SELECT responses, time_tracking FROM overall_survey_responses WHERE user_id = ?');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();

    $all = array_fill(1, 96, '');
    $allTimes = array_fill(1, 96, 0);
    if ($row) {
        foreach (explode(',', (string) ($row['responses'] ?? '')) as $index => $value) {
            if ($value !== '' && $index < 96) {
                $all[$index + 1] = $value;
            }
        }
        foreach (explode(',', (string) ($row['time_tracking'] ?? '')) as $index => $value) {
            if ($value !== '' && $index < 96) {
                $allTimes[$index + 1] = (int) $value;
            }
        }
    }
    foreach ($answers as $question => $answer) {
        if ($answer !== null && $answer !== '') {
            $all[(int) $question] = (string) $answer;
        }
    }
    foreach ($times as $question => $time) {
        if ((int) $time > 0) {
            $allTimes[(int) $question] = (int) $time;
        }
    }
    $responses = implode(',', $all);
    $tracking = implode(',', $allTimes);
    if ($row) {
        $update = $pdo->prepare(
            'UPDATE overall_survey_responses
             SET responses = ?, time_tracking = ?, updated_at = NOW()
             WHERE user_id = ?'
        );
        $update->execute([$responses, $tracking, $userId]);
        return;
    }
    $insert = $pdo->prepare(
        'INSERT INTO overall_survey_responses (user_id, responses, time_tracking, created_at)
         VALUES (?, ?, ?, NOW())'
    );
    $insert->execute([$userId, $responses, $tracking]);
}

/**
 * Completed responses used for section means.
 * Course and batch are the page filters. School is users.department.
 * A counsellor id limits the rows to that counsellor's allocations.
 *
 * @return list<array<string, mixed>>
 */
function completed_responses_for_means(string $course, string $batch, ?int $counsellorId, string $search = '', string $status = ''): array
{
    if ($status === 'Pending') {
        return [];
    }
    $sql = 'SELECT u.department, u.course, u.batch, o.responses
            FROM users u
            INNER JOIN overall_survey_responses o ON o.user_id = u.id AND o.completed = 1';
    $params = [];
    if ($counsellorId !== null) {
        $sql .= ' INNER JOIN allocations a ON a.student_id = u.id AND a.counsellor_id = ?';
        $params[] = $counsellorId;
    }
    $sql .= ' WHERE u.role = \'student\'';
    if ($course !== '') {
        $sql .= ' AND u.course = ?';
        $params[] = $course;
    }
    if ($batch !== '') {
        $sql .= ' AND u.batch = ?';
        $params[] = $batch;
    }
    if ($search !== '') {
        $sql .= " AND (u.full_name LIKE ? ESCAPE '\\\\' OR u.reg_number LIKE ? ESCAPE '\\\\' OR u.email LIKE ? ESCAPE '\\\\')";
        $like = like_contains($search);
        array_push($params, $like, $like, $like);
    }
    $sql .= ' ORDER BY u.department, u.course, u.batch, u.full_name';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * One mean row per school, course, and batch. Rows are never averaged across those groups.
 *
 * @param list<array<string, mixed>> $rows
 * @return list<array{school: string, course: string, batch: string, students: int, means: array<int, float>}>
 */
function cohort_section_means(array $rows): array
{
    $groups = [];
    foreach ($rows as $row) {
        $school = trim((string) ($row['department'] ?? ''));
        $course = trim((string) ($row['course'] ?? ''));
        $batch = trim((string) ($row['batch'] ?? ''));
        $key = $school . "\n" . $course . "\n" . $batch;
        if (!isset($groups[$key])) {
            $groups[$key] = [
                'school' => $school !== '' ? $school : 'Not specified',
                'course' => $course !== '' ? $course : 'Not specified',
                'batch' => $batch !== '' ? $batch : 'Not specified',
                'rows' => [],
            ];
        }
        $groups[$key]['rows'][] = $row;
    }
    $out = [];
    foreach ($groups as $group) {
        $out[] = [
            'school' => $group['school'],
            'course' => $group['course'],
            'batch' => $group['batch'],
            'students' => count($group['rows']),
            'means' => section_means_from_rows($group['rows']),
        ];
    }
    usort($out, static function (array $a, array $b): int {
        return [$a['school'], $a['course'], $a['batch']] <=> [$b['school'], $b['course'], $b['batch']];
    });
    return $out;
}

/**
 * @return array{0: int, 1: int, 2: int, 3: float}
 */
function section_means_from_rows(array $rows): array
{
    $sections = [
        1 => [1, 21],
        2 => [22, 65],
        3 => [66, 81],
        4 => [82, 96],
    ];
    $parsed = [];
    foreach ($rows as $row) {
        $parsed[] = explode(',', (string) ($row['responses'] ?? ''));
    }
    $means = [];
    foreach ($sections as $id => [$start, $end]) {
        $total = 0;
        $count = 0;
        foreach ($parsed as $resp) {
            for ($i = $start; $i <= $end; $i++) {
                if (isset($resp[$i - 1]) && $resp[$i - 1] !== '') {
                    $total += (int) $resp[$i - 1];
                    $count++;
                }
            }
        }
        $means[$id] = $count > 0 ? round($total / $count, 2) : 0;
    }
    return $means;
}

function json_attr(mixed $value): string
{
    return htmlspecialchars(
        (string) json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE),
        ENT_QUOTES,
        'UTF-8'
    );
}
