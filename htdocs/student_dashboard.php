<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require_student();

$student = student_profile();
$stmt = db()->prepare('SELECT responses, completed FROM overall_survey_responses WHERE user_id = ?');
$stmt->execute([current_user_id()]);
$row = $stmt->fetch() ?: null;
$completed = $row && (int) $row['completed'] === 1;
$slots = csv_slots($row['responses'] ?? null);
$answered = count_answered_all($slots);
$progress = $completed ? 100 : (int) round(($answered / 96) * 100);
$page = query_string('page', 20);
if (!in_array($page, ['dashboard', 'assessments'], true)) {
    $page = 'dashboard';
}

$pageTitle = 'Student Dashboard — UAi Portal';
$layout = 'portal';
$portal = 'student';
$activeNav = $page;
$heading = 'Welcome back, ' . $student['full_name'] . '!';
$subheading = 'Track your well-being journey and stay healthy';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="info-card">
    <h2>Student information</h2>
    <dl class="info-row">
        <div><dt>Name</dt><dd><?= escape_html($student['full_name']) ?></dd></div>
        <div><dt>Reg ID</dt><dd><?= escape_html($student['reg_number']) ?></dd></div>
        <div><dt>Course</dt><dd><?= escape_html($student['course']) ?></dd></div>
        <div><dt>Batch</dt><dd><?= escape_html($student['batch']) ?></dd></div>
        <div><dt>Academic year</dt><dd><?= escape_html($student['academic_year']) ?></dd></div>
    </dl>
</section>

<?php if ($page === 'dashboard'): ?>
    <div class="stats-grid">
        <article class="stat-card"><h3><?= $progress ?>%</h3><p>Overall progress</p></article>
        <article class="stat-card"><h3>96</h3><p>Total questions</p></article>
        <article class="stat-card"><h3>4</h3><p>Sections</p></article>
        <article class="stat-card"><h3>20–25</h3><p>Minutes</p></article>
    </div>
    <section class="action-card">
        <div>
            <h2>Complete your psychological assessment</h2>
            <p>Help us understand you better by completing the comprehensive well-being evaluation.</p>
        </div>
        <?php if ($completed): ?>
            <a class="btn btn-light" href="survey_success.php">View results</a>
        <?php else: ?>
            <a class="btn btn-light" href="consent.php"><?= $progress > 0 ? 'Continue assessment' : 'Start assessment' ?></a>
        <?php endif; ?>
    </section>
<?php else: ?>
    <article class="result-card">
        <h2>Complete psychological assessment</h2>
        <p>This assessment consists of 4 sections with 96 questions covering psychological well-being.</p>
        <ul class="chip-list">
            <li>Section 1 (21 questions)</li>
            <li>Section 2 (44 questions)</li>
            <li>Section 3 (16 questions)</li>
            <li>Section 4 (15 questions)</li>
        </ul>
        <div class="progress-block">
            <div class="progress-label"><span>Your progress</span><span><?= (int) ($completed ? 100 : $progress) ?>% complete</span></div>
            <div class="progress-track"><div class="progress-fill" style="--progress: <?= $completed ? 100 : (int) $progress ?>%"></div></div>
        </div>
        <p>
            <?php if ($completed): ?>
                <span class="status-badge status-completed">Completed</span>
            <?php elseif ($progress > 0): ?>
                <span class="status-badge status-progress">In progress (<?= (int) $progress ?>%)</span>
            <?php else: ?>
                <span class="status-badge status-pending">Pending</span>
            <?php endif; ?>
        </p>
        <?php if ($completed): ?>
            <a class="btn btn-primary" href="survey_success.php">View results</a>
        <?php else: ?>
            <a class="btn btn-primary" href="consent.php"><?= $progress > 0 ? 'Continue assessment' : 'Start assessment' ?></a>
        <?php endif; ?>
    </article>
<?php endif; ?>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
