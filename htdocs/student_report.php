<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require_login();

if (!is_admin_role() && current_role() !== 'counsellor') {
    redirect('index.php');
}

$studentId = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare(
    'SELECT id, full_name, reg_number, course, batch, academic_year
     FROM users WHERE id = ? AND role = ?'
);
$stmt->execute([$studentId, 'student']);
$student = $stmt->fetch();
$home = home_for_role();

if (!$student) {
    flash('notice', 'Student not found.');
    redirect($home);
}

if (current_role() === 'counsellor') {
    $allowed = db()->prepare('SELECT 1 FROM allocations WHERE student_id = ? AND counsellor_id = ?');
    $allowed->execute([$studentId, current_user_id()]);
    if (!$allowed->fetchColumn()) {
        flash('notice', 'That student is not allocated to you.');
        redirect($home);
    }
}

$surveyStmt = db()->prepare(
    'SELECT responses, submitted_at FROM overall_survey_responses WHERE user_id = ? AND completed = 1'
);
$surveyStmt->execute([$studentId]);
$survey = $surveyStmt->fetch();
if (!$survey) {
    flash('notice', 'Student has not completed the assessment yet.');
    redirect($home);
}

$report = Assessment::score(Assessment::parse((string) $survey['responses']));
$submitted = !empty($survey['submitted_at']) ? date('d M Y', strtotime((string) $survey['submitted_at'])) : '—';

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="Psychological_Report_' . date('Y-m-d') . '.xls"');
    header('Cache-Control: max-age=0');
}

$strengths = [];
if ($report['bfi']['extraversion']['level'] === 'High') {
    $strengths[] = 'Extraversion';
}
if ($report['bfi']['agreeableness']['level'] === 'High') {
    $strengths[] = 'Agreeableness';
}
if ($report['bfi']['openness']['level'] === 'High') {
    $strengths[] = 'Openness';
}
if ($report['eqsq']['sq']['level'] === 'High') {
    $strengths[] = 'Social Quotient';
}
$concerns = [];
if ($report['bfi']['neuroticism']['level'] === 'High') {
    $concerns[] = 'high Neuroticism';
}
foreach (['depression' => 'Depression', 'anxiety' => 'Anxiety', 'stress' => 'Stress'] as $key => $label) {
    if ($report['dass'][$key]['level'] !== 'Normal') {
        $concerns[] = strtolower($report['dass'][$key]['level']) . ' ' . $label;
    }
}
if ($report['home']['level'] !== 'Healthy Adjustment') {
    $concerns[] = strtolower($report['home']['level']);
}

$answers = Assessment::parse((string) $survey['responses']);
$questions = survey_questions();
$itemScores = [];
for ($number = 1; $number <= 96; $number++) {
    $raw = $answers[$number - 1] ?? '';
    $itemScores[] = [
        'number' => $number,
        'text' => (string) ($questions[$number] ?? ''),
        'score' => ($raw === '' || $raw === null) ? 'No answer' : (string) $raw,
    ];
}

if (isset($_GET['export']) && $_GET['export'] === 'pdf') {
    require dirname(__DIR__) . '/includes/pdf.php';
    $lines = [
        'Psychological Assessment Report',
        (string) $student['full_name'] . '  |  ' . (string) $student['reg_number'],
        'Course: ' . (string) $student['course'] . '    Batch: ' . (string) $student['batch'],
        'Assessment date: ' . $submitted,
        '',
        '1. Big Five Inventory (BFI-44)',
    ];
    foreach (['extraversion' => 'Extraversion', 'agreeableness' => 'Agreeableness', 'conscientiousness' => 'Conscientiousness', 'neuroticism' => 'Neuroticism', 'openness' => 'Openness to Experience'] as $key => $label) {
        $lines[] = $label . ': ' . $report['bfi'][$key]['score'] . ' / ' . $report['bfi'][$key]['max'] . ' (' . $report['bfi'][$key]['level'] . ')';
    }
    $lines[] = '';
    $lines[] = '2. Depression Anxiety Stress Scale (DASS-21)';
    foreach (['depression' => 'Depression', 'anxiety' => 'Anxiety', 'stress' => 'Stress'] as $key => $label) {
        $lines[] = $label . ': ' . $report['dass'][$key]['score'] . ' / ' . $report['dass'][$key]['max'] . ' (' . $report['dass'][$key]['level'] . ')';
    }
    $lines[] = '';
    $lines[] = '3. Emotional Quotient-Social Quotient (EQ-SQ)';
    $lines[] = 'EQ: ' . $report['eqsq']['eq']['score'] . ' / 40 (' . $report['eqsq']['eq']['level'] . ')';
    $lines[] = 'SQ: ' . $report['eqsq']['sq']['score'] . ' / 40 (' . $report['eqsq']['sq']['level'] . ')';
    $lines[] = '';
    $lines[] = '4. Home Adjustment Questionnaire';
    $lines[] = 'Home Adjustment: ' . $report['home']['score'] . ' / 15 (' . $report['home']['level'] . ')';
    $lines[] = '';
    $lines[] = 'Question scores';
    foreach ($itemScores as $item) {
        $lines = array_merge($lines, pdf_wrap(
            'Q' . $item['number'] . '  Score: ' . $item['score'] . '  ' . $item['text']
        ));
    }
    $lines[] = '';
    $lines[] = 'Integrated summary';
    $lines = array_merge($lines, pdf_wrap(
        'Key strengths: ' . ($strengths === [] ? 'various domains' : implode(', ', $strengths))
    ));
    $lines = array_merge($lines, pdf_wrap(
        'Areas requiring attention: ' . ($concerns === [] ? 'minimal concerns identified' : implode(', ', $concerns))
    ));
    $lines = array_merge($lines, pdf_wrap(
        'Overall, the profile indicates that the student\'s current functioning is influenced by personality characteristics, emotional well-being, social competencies, and perceived family environment. Regular follow-up and proactive support are recommended.'
    ));
    $lines[] = '';
    $lines[] = 'This report is confidential and is for counselling and support.';
    pdf_download('Psychological_Report_' . date('Y-m-d') . '.pdf', $lines);
}

$pageTitle = 'Psychological Assessment Report — ' . $student['full_name'];
$layout = 'report';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="report-toolbar">
    <a class="btn btn-secondary" href="<?= escape_html($home) ?>">Back</a>
    <a class="btn btn-export" href="student_report.php?id=<?= (int) $student['id'] ?>&amp;export=excel">Download Excel</a>
    <a class="btn btn-primary" href="student_report.php?id=<?= (int) $student['id'] ?>&amp;export=pdf">Download PDF</a>
    <button type="button" class="btn btn-secondary js-print">Print</button>
</div>
<article class="report-container">
    <header class="report-header">
        <h1>Psychological Assessment Report</h1>
        <p>Comprehensive well-being evaluation based on standardized psychological assessments</p>
        <p class="ai-badge"><i class="fas fa-robot" aria-hidden="true"></i> Safe Space AI-Driven Analysis</p>
    </header>
    <dl class="info-row report-meta">
        <div><dt>Name</dt><dd><?= escape_html($student['full_name']) ?></dd></div>
        <div><dt>Reg ID</dt><dd><?= escape_html($student['reg_number']) ?></dd></div>
        <div><dt>Course</dt><dd><?= escape_html($student['course']) ?></dd></div>
        <div><dt>Batch</dt><dd><?= escape_html($student['batch']) ?></dd></div>
        <div><dt>Assessment date</dt><dd><?= escape_html($submitted) ?></dd></div>
    </dl>

    <section class="report-section">
        <h2>1. Big Five Inventory (BFI-44)</h2>
        <table class="data-table">
            <thead><tr><th>Domain</th><th>Score</th><th>Level</th></tr></thead>
            <tbody>
            <?php foreach (['extraversion' => 'Extraversion', 'agreeableness' => 'Agreeableness', 'conscientiousness' => 'Conscientiousness', 'neuroticism' => 'Neuroticism', 'openness' => 'Openness to Experience'] as $key => $label): ?>
                <tr>
                    <td><?= escape_html($label) ?></td>
                    <td><?= (int) $report['bfi'][$key]['score'] ?> / <?= (int) $report['bfi'][$key]['max'] ?></td>
                    <td><span class="level-badge <?= escape_html($report['bfi'][$key]['class']) ?>"><?= escape_html($report['bfi'][$key]['level']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="interpretation-box">
            <?php foreach (['extraversion' => 'Extraversion', 'agreeableness' => 'Agreeableness', 'conscientiousness' => 'Conscientiousness', 'neuroticism' => 'Neuroticism', 'openness' => 'Openness'] as $key => $label): ?>
                <p><strong><?= escape_html($label) ?> (<?= escape_html($report['bfi'][$key]['level']) ?>):</strong> The student's score on <?= escape_html($label) ?> falls within the <?= escape_html($report['bfi'][$key]['level']) ?> range.</p>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="report-section">
        <h2>2. Depression Anxiety Stress Scale (DASS-21)</h2>
        <table class="data-table">
            <thead><tr><th>Domain</th><th>Score</th><th>Severity</th></tr></thead>
            <tbody>
            <?php foreach (['depression' => 'Depression', 'anxiety' => 'Anxiety', 'stress' => 'Stress'] as $key => $label): ?>
                <tr>
                    <td><?= escape_html($label) ?></td>
                    <td><?= (int) $report['dass'][$key]['score'] ?> / <?= (int) $report['dass'][$key]['max'] ?></td>
                    <td><span class="level-badge <?= escape_html($report['dass'][$key]['class']) ?>"><?= escape_html($report['dass'][$key]['level']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="interpretation-box">
            <?php foreach (['depression' => 'Depression', 'anxiety' => 'Anxiety', 'stress' => 'Stress'] as $key => $label): ?>
                <p><strong><?= escape_html($label) ?> (<?= escape_html($report['dass'][$key]['level']) ?>):</strong> The student's score falls within the <?= escape_html($report['dass'][$key]['level']) ?> range.</p>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="report-section">
        <h2>3. Emotional Quotient–Social Quotient (EQ-SQ)</h2>
        <table class="data-table">
            <thead><tr><th>Domain</th><th>Score</th><th>Level</th></tr></thead>
            <tbody>
                <tr>
                    <td>Emotional Quotient (EQ)</td>
                    <td><?= (int) $report['eqsq']['eq']['score'] ?> / 40</td>
                    <td><span class="level-badge <?= escape_html($report['eqsq']['eq']['class']) ?>"><?= escape_html($report['eqsq']['eq']['level']) ?></span></td>
                </tr>
                <tr>
                    <td>Social Quotient (SQ)</td>
                    <td><?= (int) $report['eqsq']['sq']['score'] ?> / 40</td>
                    <td><span class="level-badge <?= escape_html($report['eqsq']['sq']['class']) ?>"><?= escape_html($report['eqsq']['sq']['level']) ?></span></td>
                </tr>
            </tbody>
        </table>
        <div class="interpretation-box">
            <p><strong>EQ (<?= escape_html($report['eqsq']['eq']['level']) ?>):</strong> The student's EQ score falls within the <?= escape_html($report['eqsq']['eq']['level']) ?> range.</p>
            <p><strong>SQ (<?= escape_html($report['eqsq']['sq']['level']) ?>):</strong> The student's SQ score falls within the <?= escape_html($report['eqsq']['sq']['level']) ?> range.</p>
        </div>
    </section>

    <section class="report-section">
        <h2>4. Home Adjustment Questionnaire</h2>
        <table class="data-table">
            <thead><tr><th>Domain</th><th>Score</th><th>Interpretation</th></tr></thead>
            <tbody>
                <tr>
                    <td>Home Adjustment</td>
                    <td><?= (int) $report['home']['score'] ?> / 15</td>
                    <td><span class="level-badge <?= escape_html($report['home']['class']) ?>"><?= escape_html($report['home']['level']) ?></span></td>
                </tr>
            </tbody>
        </table>
        <div class="interpretation-box">
            <p><strong>Home Adjustment (<?= escape_html($report['home']['level']) ?>):</strong> The student's Home Adjustment score indicates <?= escape_html($report['home']['level']) ?>.</p>
        </div>
    </section>

    <section class="report-section">
        <h2>Question scores</h2>
        <p>Each value is the answer recorded for that question.</p>
        <div class="table-scroll">
            <table class="data-table item-score-table">
                <thead><tr><th>Question</th><th>Item</th><th>Score</th></tr></thead>
                <tbody>
                <?php foreach ($itemScores as $item): ?>
                    <tr>
                        <td><?= (int) $item['number'] ?></td>
                        <td><?= escape_html($item['text']) ?></td>
                        <td><?= escape_html($item['score']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="report-section">
        <h2>Integrated summary</h2>
        <div class="summary-box">
            <p>The assessment findings suggest that the student shows <strong>key strengths in <?= escape_html($strengths === [] ? 'various domains' : implode(', ', $strengths)) ?></strong>.</p>
            <p>Areas requiring attention include <strong><?= escape_html($concerns === [] ? 'minimal concerns identified' : implode(', ', $concerns)) ?></strong>.</p>
            <p>Overall, the profile indicates that the student's current functioning is influenced by a combination of personality characteristics, emotional well-being, social competencies, and perceived family environment. <strong>Regular follow-up and proactive support are recommended.</strong></p>
        </div>
    </section>
    <footer class="report-footer">
        <p>This report is generated for counselling and support purposes. All information is confidential.</p>
        <p>© 2026 Universal Ai University. All rights reserved.</p>
    </footer>
</article>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
