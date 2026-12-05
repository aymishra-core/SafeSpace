<?php

declare(strict_types=1);

/**
 * AI Safe Space Driven Analysis Production
 * Optional sample accounts. This file is not loaded by the website.
 * Run it yourself: php scripts/seed_sample_data.php
 * Running it again skips emails and registration IDs that already exist.
 * Every new account uses the password SamplePass1, stored with password_hash().
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Run this script from the command line: php scripts/seed_sample_data.php\n");
    exit(1);
}

require dirname(__DIR__) . '/includes/bootstrap.php';

$options = signup_options();
$hash = password_hash('SamplePass1', PASSWORD_DEFAULT);

$rename = db()->prepare("UPDATE users SET email = ? WHERE email = ? AND role = 'faculty'");
$rename->execute(['admin@universalai.in', 'root@universalai.in']);
if ($rename->rowCount() > 0) {
    echo "renamed root@universalai.in to admin@universalai.in\n";
}

/**
 * @param array{email: string, reg_number: string, role: string, full_name: string, course?: string, department?: string, batch?: string, division?: string} $row
 */
function seed_account(array $row, string $hash): int
{
    $existing = db()->prepare('SELECT id FROM users WHERE email = ? OR reg_number = ? LIMIT 1');
    $existing->execute([$row['email'], $row['reg_number']]);
    $id = $existing->fetchColumn();
    if ($id !== false) {
        echo "skip {$row['email']}\n";
        return (int) $id;
    }
    if ($row['role'] === 'student') {
        $insert = db()->prepare(
            'INSERT INTO users (email, password, role, full_name, reg_number, course, department, academic_year, batch, division)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insert->execute([
            $row['email'],
            $hash,
            'student',
            $row['full_name'],
            $row['reg_number'],
            $row['course'] ?? '',
            $row['department'] ?? '',
            '2025-2026',
            $row['batch'] ?? '2025-2029',
            $row['division'] ?? 'A',
        ]);
    } else {
        $insert = db()->prepare(
            'INSERT INTO users (email, password, role, full_name, reg_number) VALUES (?, ?, ?, ?, ?)'
        );
        $insert->execute([$row['email'], $hash, $row['role'], $row['full_name'], $row['reg_number']]);
    }
    echo "added {$row['email']}\n";
    return (int) db()->lastInsertId();
}

seed_account([
    'email' => 'admin@universalai.in',
    'reg_number' => 'UAI00AD00001',
    'role' => 'faculty',
    'full_name' => 'Portal Administrator',
], $hash);

$counsellorIds = [];
for ($i = 1; $i <= 3; $i++) {
    $counsellorIds[] = seed_account([
        'email' => 'counsellor' . $i . '@universalai.in',
        'reg_number' => sprintf('UAI00CR%05d', $i),
        'role' => 'counsellor',
        'full_name' => 'Counsellor ' . $i,
    ], $hash);
}

$studentIds = [];
for ($n = 1; $n <= 15; $n++) {
    $studentIds[] = seed_account([
        'email' => sprintf('student%02d@example.com', $n),
        'reg_number' => sprintf('UAI05BT%05d', 10000 + $n),
        'role' => 'student',
        'full_name' => 'Student ' . sprintf('%02d', $n),
        'course' => $options['courses'][($n - 1) % count($options['courses'])],
        'department' => $options['departments'][($n - 1) % count($options['departments'])],
        'batch' => $options['batches'][($n - 1) % count($options['batches'])],
        'division' => $options['divisions'][($n - 1) % count($options['divisions'])],
    ], $hash);
}

$findAllocation = db()->prepare('SELECT id FROM allocations WHERE student_id = ?');
$addAllocation = db()->prepare('INSERT INTO allocations (student_id, counsellor_id) VALUES (?, ?)');
foreach ($studentIds as $index => $studentId) {
    $findAllocation->execute([$studentId]);
    if ($findAllocation->fetch()) {
        echo "allocation exists for student $studentId\n";
        continue;
    }
    $counsellorId = $counsellorIds[intdiv($index, 5)];
    $addAllocation->execute([$studentId, $counsellorId]);
    echo "allocated student $studentId to counsellor $counsellorId\n";
}

echo "Finished. New accounts use the password SamplePass1.\n";
