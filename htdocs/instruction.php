<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require_student();

if (empty($_SESSION['consent_given'])) {
    redirect('consent.php');
}
if (survey_is_complete(current_user_id())) {
    redirect('survey_success.php');
}

if (!isset($_SESSION['instruction_unlock_at'])) {
    $_SESSION['instruction_unlock_at'] = time() + 30;
}
$startWait = max(0, (int) $_SESSION['instruction_unlock_at'] - time());

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['start'])) {
    csrf_verify();
    if (time() < (int) $_SESSION['instruction_unlock_at']) {
        flash('notice', 'Please wait until the instructions countdown finishes.');
        redirect('instruction.php');
    }
    unset($_SESSION['instruction_unlock_at']);
    $_SESSION['survey_started'] = true;
    redirect('section1_instruction.php');
}
$notice = flash('notice');

$student = student_profile();
$pageTitle = 'Instructions — Psychological Assessment';
$layout = 'card';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="card-wrap wide">
    <article class="panel">
        <div class="panel-icon"><i class="fas fa-clipboard-list" aria-hidden="true"></i></div>
        <h1>Assessment Instructions</h1>
        <p class="lede">Hello <?= escape_html($student['full_name']) ?>! Please read the instructions carefully</p>
        <div class="instruction-grid">
            <div class="instruction-card">
                <div class="instruction-icon" aria-hidden="true"><i class="fas fa-hourglass-half"></i></div>
                <h2>Complete in One Sitting</h2>
                <p>Once you start, you must complete all 96 questions in one session.</p>
            </div>
            <div class="instruction-card">
                <div class="instruction-icon" aria-hidden="true"><i class="fas fa-arrow-left"></i></div>
                <h2>Navigate Freely</h2>
                <p>Use Previous button or click question numbers to jump between questions.</p>
            </div>
            <div class="instruction-card">
                <div class="instruction-icon" aria-hidden="true"><i class="fas fa-check-circle"></i></div>
                <h2>Final Submission</h2>
                <p>After completing all 96 questions, you'll need to confirm submission.</p>
            </div>
        </div>
        <div class="note-box prose">
            <h2><i class="fas fa-info-circle" aria-hidden="true"></i> Important</h2>
            <p>Answer all questions honestly. There are no right or wrong answers.</p>
            <p>You must answer every question. You cannot skip any question.</p>
            <p>You cannot change answers after final submission.</p>
            <p>Total assessment time: 20-25 minutes.</p>
        </div>
        <p class="warning-box"><strong>Important:</strong> Once you start the assessment, you must complete it in one sitting. If you leave or close the browser, you will lose all progress and have to start over from the beginning.</p>
        <?php if (!empty($notice)): ?><div class="error-message" role="alert"><?= escape_html($notice) ?></div><?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <?php if ($startWait > 0): ?>
                <p class="start-wait" id="startCountdown" data-seconds="<?= (int) $startWait ?>">Read the instructions. Start is available in <strong id="countSeconds"><?= (int) $startWait ?></strong> seconds.</p>
            <?php endif; ?>
            <button type="submit" name="start" value="1" class="btn btn-primary btn-block" id="startBtn"<?= $startWait > 0 ? ' disabled' : '' ?>>Start Assessment</button>
        </form>
    </article>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
