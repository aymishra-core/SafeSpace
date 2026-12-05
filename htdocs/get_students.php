<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');

if (current_user_id() <= 0) {
    http_response_code(403);
    echo json_encode(['error' => 'Sign in required']);
    exit;
}

if (current_role() === 'counsellor') {
    $counsellorId = current_user_id();
} elseif (is_admin_role()) {
    $counsellorId = (int) ($_GET['counsellor_id'] ?? 0);
} else {
    http_response_code(403);
    echo json_encode(['error' => 'Not allowed']);
    exit;
}

if ($counsellorId <= 0) {
    echo json_encode([]);
    exit;
}

$stmt = db()->prepare(
    'SELECT u.id, u.full_name, u.reg_number, u.email
     FROM users u
     INNER JOIN allocations a ON u.id = a.student_id
     WHERE a.counsellor_id = ? AND u.role = ?
     ORDER BY u.full_name'
);
$stmt->execute([$counsellorId, 'student']);
echo json_encode($stmt->fetchAll());
