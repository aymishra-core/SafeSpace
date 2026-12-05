<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require_student();

if (empty($_SESSION['consent_given'])) {
    redirect('consent.php');
}
if (empty($_SESSION['survey_started'])) {
    redirect('instruction.php');
}

$student = student_profile();
$completed = survey_is_complete(current_user_id());
$stmt = db()->prepare('SELECT responses FROM overall_survey_responses WHERE user_id = ?');
$stmt->execute([current_user_id()]);
$row = $stmt->fetch();
$slots = csv_slots($row['responses'] ?? null);
$sections = [
    ['Section 1: Emotional well-being (DASS-21)', 1, 21],
    ['Section 2: Personality (BFI-44)', 22, 65],
    ['Section 3: Social and emotional skills (EQ-SQ)', 66, 81],
    ['Section 4: Home adjustment', 82, 96],
];
$answered = count_answered_all($slots);
$notice = flash('notice');

$pageTitle = 'Review & Submit — UAi Portal';
$layout = 'card';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="card-wrap wide">
    <article class="panel">
        <h1><i class="fas fa-check-circle" aria-hidden="true"></i> Review your responses</h1>
        <?php if ($notice): ?><div class="error-message" role="alert"><?= escape_html($notice) ?></div><?php endif; ?>
        <section class="info-card">
            <h2>Student information</h2>
            <dl class="info-grid">
                <div><dt>Student name</dt><dd><?= escape_html($student['full_name']) ?></dd></div>
                <div><dt>Registration ID</dt><dd><?= escape_html($student['reg_number']) ?></dd></div>
                <div><dt>Course / program</dt><dd><?= escape_html($student['course']) ?></dd></div>
                <div><dt>Department</dt><dd><?= escape_html($student['department']) ?></dd></div>
                <div><dt>Email ID</dt><dd><?= escape_html($student['email']) ?></dd></div>
                <div><dt>Academic year</dt><dd><?= escape_html($student['academic_year']) ?></dd></div>
                <div><dt>Batch</dt><dd><?= escape_html($student['batch']) ?></dd></div>
                <div><dt>Division</dt><dd><?= escape_html($student['division']) ?></dd></div>
            </dl>
        </section>
        <section class="info-card">
            <h2>Assessment summary</h2>
            <p class="lede"><?= (int) $answered ?> of 96 questions have an answer saved.</p>
            <dl class="info-grid">
                <?php foreach ($sections as [$label, $start, $end]): ?>
                    <div>
                        <dt><?= escape_html($label) ?></dt>
                        <dd><?= count_answered_range($slots, $start, $end) ?> / <?= $end - $start + 1 ?> answered</dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </section>
        <p class="warning-box"><strong>Disclaimer:</strong> This information will be kept confidential and used only for student well-being purposes. Once you confirm on the next page, your answers are submitted and cannot be changed.</p>
        <div class="button-row">
            <a class="btn btn-secondary" href="section4_home.php?q=96">Previous</a>
            <?php if ($completed): ?>
                <a class="btn btn-primary" href="survey_success.php">View results</a>
            <?php else: ?>
                <a class="btn btn-primary" href="submit_survey.php">Continue to submit</a>
            <?php endif; ?>
        </div>
    </article>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
