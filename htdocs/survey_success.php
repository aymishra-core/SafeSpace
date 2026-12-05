<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require_student();

$student = student_profile();
$stmt = db()->prepare('SELECT completed, submitted_at FROM overall_survey_responses WHERE user_id = ?');
$stmt->execute([current_user_id()]);
$row = $stmt->fetch() ?: null;
$done = $row && (int) $row['completed'] === 1;
$submitted = $done && !empty($row['submitted_at']) ? date('d M Y', strtotime((string) $row['submitted_at'])) : '';
$sections = [
    'Section 1: Emotional well-being',
    'Section 2: Personality assessment',
    'Section 3: Social and emotional skills',
    'Section 4: Family environment',
];

$pageTitle = 'My Results — UAi Portal';
$layout = 'portal';
$portal = 'student';
$activeNav = 'results';
$heading = 'My assessment results';
$subheading = 'Completion status for the four sections';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="info-card">
    <h2>Student information</h2>
    <dl class="info-row">
        <div><dt>Name</dt><dd><?= escape_html($student['full_name']) ?></dd></div>
        <div><dt>Reg ID</dt><dd><?= escape_html($student['reg_number']) ?></dd></div>
        <div><dt>Course</dt><dd><?= escape_html($student['course']) ?></dd></div>
        <div><dt>Batch</dt><dd><?= escape_html($student['batch']) ?></dd></div>
    </dl>
</section>

<section class="info-card">
    <h2><?= $done ? 'Completed' : 'Not completed' ?></h2>
    <?php if ($done): ?>
        <p>Submitted<?= $submitted !== '' ? ' on ' . escape_html($submitted) : '' ?>. Your counsellor can open the detailed report.</p>
    <?php else: ?>
        <p>The assessment is not submitted yet. <a href="consent.php">Continue the assessment</a></p>
    <?php endif; ?>
    <ul class="section-name-list">
        <?php foreach ($sections as $name): ?>
            <li><?= escape_html($name) ?></li>
        <?php endforeach; ?>
    </ul>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
