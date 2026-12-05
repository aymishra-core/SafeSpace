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
if (survey_is_complete(current_user_id())) {
    redirect('survey_success.php');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['confirm'])) {
    csrf_verify();
    $update = db()->prepare(
        'UPDATE overall_survey_responses SET completed = 1, submitted_at = NOW() WHERE user_id = ?'
    );
    $update->execute([current_user_id()]);
    if ($update->rowCount() === 0) {
        flash('notice', 'No saved answers were found. Please complete the assessment before submitting.');
        redirect('review.php');
    }
    redirect('survey_success.php');
}

$student = student_profile();
$stmt = db()->prepare('SELECT responses FROM overall_survey_responses WHERE user_id = ?');
$stmt->execute([current_user_id()]);
$row = $stmt->fetch();
$answered = count_answered_all(csv_slots($row['responses'] ?? null));
$percent = (int) round(($answered / 96) * 100);

$pageTitle = 'Submit Survey';
$layout = 'card';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="card-wrap">
    <article class="panel center">
        <section class="info-card left">
            <h2>Student information</h2>
            <dl class="info-row">
                <div><dt>Name</dt><dd><?= escape_html($student['full_name']) ?></dd></div>
                <div><dt>Reg ID</dt><dd><?= escape_html($student['reg_number']) ?></dd></div>
                <div><dt>Course</dt><dd><?= escape_html($student['course']) ?></dd></div>
                <div><dt>Batch</dt><dd><?= escape_html($student['batch']) ?></dd></div>
                <div><dt>Academic year</dt><dd><?= escape_html($student['academic_year']) ?></dd></div>
            </dl>
        </section>
        <div class="panel-icon"><i class="fas fa-check-circle" aria-hidden="true"></i></div>
        <h1>Submit assessment</h1>
        <p class="lede">You're almost done, <strong><?= escape_html($student['full_name']) ?></strong>.</p>
        <div class="progress-block">
            <div class="progress-label"><span>Completion progress</span><span><?= $percent ?>%</span></div>
            <div class="progress-track" role="progressbar" aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-fill" style="--progress: <?= $percent ?>%"></div>
            </div>
            <div class="mini-stats">
                <div><strong><?= $answered ?>/96</strong><span>Answered</span></div>
                <div><strong><?= $percent ?>%</strong><span>Complete</span></div>
                <div><strong>4</strong><span>Sections</span></div>
            </div>
        </div>
        <p class="warning-box"><strong>Important.</strong> Once you submit, you cannot change your answers. Please review all responses before confirming.</p>
        <form method="post" class="button-row">
            <?= csrf_field() ?>
            <a class="btn btn-secondary" href="review.php">Review</a>
            <button type="submit" name="confirm" value="1" class="btn btn-primary">Confirm and submit</button>
        </form>
    </article>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
