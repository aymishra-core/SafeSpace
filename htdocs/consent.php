<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require_student();

if (survey_is_complete(current_user_id())) {
    redirect('survey_success.php');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['agree'])) {
    csrf_verify();
    if (empty($_POST['agree_box'])) {
        flash('notice', 'Please confirm that you have read the consent form.');
    } else {
        $_SESSION['consent_given'] = true;
        redirect('details.php');
    }
}
$notice = flash('notice');

$pageTitle = 'Informed Consent Form';
$layout = 'card';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="card-wrap">
    <article class="panel">
        <div class="panel-icon"><i class="fas fa-file-signature" aria-hidden="true"></i></div>
        <h1>Informed Consent Form</h1>
        <p class="lede">Psychological Assessment</p>
        <?php if (!empty($notice)): ?><div class="error-message" role="alert"><?= escape_html($notice) ?></div><?php endif; ?>
        <div class="prose consent-text">
            <p><strong>Title of Study:</strong> Comprehensive Psychological Well-being Assessment</p>
            <p><strong>Researcher/Institution:</strong> Universal Ai University, Counselling Department</p>
            <p><strong>Purpose:</strong> To assess psychological well-being of students and provide appropriate support services.</p>
            <p><strong>Procedures:</strong> You will be asked to complete a questionnaire. The assessment will take approximately 20-25 minutes.</p>
            <p><strong>Risks and Discomforts:</strong> There are no known risks associated with this assessment. Some questions may cause slight discomfort; you may skip any question or withdraw at any time.</p>
            <p><strong>Benefits:</strong> Your responses will help identify areas where you may need support, and appropriate counselling services will be provided.</p>
            <p><strong>Confidentiality:</strong> Your responses will be kept strictly confidential. Only authorized counsellors will have access to your results. Data will be stored securely.</p>
            <p><strong>Voluntary Participation:</strong> Your participation is completely voluntary. You may refuse to participate or withdraw at any time without any penalty.</p>
            <p><strong>Contact Information:</strong> If you have any questions, please contact: support@universalai.in</p>
            <p class="center">By checking the box below, you confirm that you have read and understood this consent form.</p>
        </div>
        <form method="post">
            <?= csrf_field() ?>
            <div class="checkbox-area">
                <input type="checkbox" id="agreeCheckbox" name="agree_box" required>
                <label for="agreeCheckbox">I confirm that I have read and understood the information above. I voluntarily agree to participate in this assessment. I understand that I can withdraw at any time without any consequences.</label>
            </div>
            <div class="button-row">
                <a class="btn btn-secondary" href="student_dashboard.php">Decline</a>
                <button type="submit" name="agree" value="1" class="btn btn-primary" id="agreeBtn">I Consent &amp; Continue</button>
            </div>
        </form>
    </article>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
