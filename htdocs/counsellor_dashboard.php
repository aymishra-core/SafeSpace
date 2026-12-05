<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require_counsellor();

$pdo = db();
$page = query_string('page', 20);
if (!in_array($page, ['dashboard', 'students'], true)) {
    $page = 'dashboard';
}
$search = query_string('search');
$courseFilter = query_string('course');
$batchFilter = query_string('batch', 50);
$statusFilter = query_string('status', 20);
$counsellorId = current_user_id();

$sql = 'SELECT u.id, u.full_name, u.email, u.reg_number, u.course, u.batch,
               CASE WHEN o.completed = 1 THEN \'Completed\' ELSE \'Pending\' END AS survey_status
        FROM users u
        LEFT JOIN allocations a ON u.id = a.student_id
        LEFT JOIN overall_survey_responses o ON u.id = o.user_id
        WHERE a.counsellor_id = ? AND u.role = \'student\'';
$params = [$counsellorId];
if ($search !== '') {
    $sql .= " AND (u.full_name LIKE ? ESCAPE '\\\\' OR u.reg_number LIKE ? ESCAPE '\\\\' OR u.email LIKE ? ESCAPE '\\\\')";
    $like = like_contains($search);
    array_push($params, $like, $like, $like);
}
if ($courseFilter !== '') {
    $sql .= ' AND u.course = ?';
    $params[] = $courseFilter;
}
if ($batchFilter !== '') {
    $sql .= ' AND u.batch = ?';
    $params[] = $batchFilter;
}
if ($statusFilter === 'Completed') {
    $sql .= ' AND o.completed = 1';
} elseif ($statusFilter === 'Pending') {
    $sql .= ' AND (o.completed = 0 OR o.completed IS NULL)';
}
$sql .= ' ORDER BY u.full_name';
$all = $pdo->prepare($sql);
$all->execute($params);
$allStudents = $all->fetchAll();

$dash = $pdo->prepare(
    'SELECT u.id, u.full_name, u.reg_number, u.course,
            CASE WHEN o.completed = 1 THEN \'Completed\' ELSE \'Pending\' END AS survey_status
     FROM users u
     LEFT JOIN allocations a ON u.id = a.student_id
     LEFT JOIN overall_survey_responses o ON u.id = o.user_id
     WHERE a.counsellor_id = ? AND u.role = \'student\'
     ORDER BY u.full_name
     LIMIT 5'
);
$dash->execute([$counsellorId]);
$recent = $dash->fetchAll();

$stats = $pdo->prepare(
    'SELECT CASE WHEN o.completed = 1 THEN \'Completed\' ELSE \'Pending\' END AS survey_status
     FROM users u
     LEFT JOIN allocations a ON u.id = a.student_id
     LEFT JOIN overall_survey_responses o ON u.id = o.user_id
     WHERE a.counsellor_id = ? AND u.role = \'student\''
);
$stats->execute([$counsellorId]);
$statRows = $stats->fetchAll();
$totalStudents = count($statRows);
$completedSurveys = 0;
foreach ($statRows as $stat) {
    if ($stat['survey_status'] === 'Completed') {
        $completedSurveys++;
    }
}
$pendingSurveys = $totalStudents - $completedSurveys;
$completionRate = $totalStudents > 0 ? (int) round(($completedSurveys / $totalStudents) * 100) : 0;
$meanGroups = cohort_section_means(completed_responses_for_means($courseFilter, $batchFilter, $counsellorId, $search, $statusFilter));
$courseStmt = $pdo->prepare("SELECT DISTINCT u.course AS course FROM users u INNER JOIN allocations a ON a.student_id = u.id WHERE a.counsellor_id = ? AND u.role = 'student' AND u.course IS NOT NULL AND u.course <> '' ORDER BY u.course");
$courseStmt->execute([$counsellorId]);
$courses = $courseStmt->fetchAll();
$batchStmt = $pdo->prepare("SELECT DISTINCT u.batch AS batch FROM users u INNER JOIN allocations a ON a.student_id = u.id WHERE a.counsellor_id = ? AND u.role = 'student' AND u.batch IS NOT NULL AND u.batch <> '' ORDER BY u.batch DESC");
$batchStmt->execute([$counsellorId]);
$batches = $batchStmt->fetchAll();
$notice = flash('notice');

$pageTitle = 'Counsellor Dashboard — UAi Portal';
$layout = 'portal';
$portal = 'counsellor';
$activeNav = $page;
$heading = 'Welcome, Counsellor ' . (string) ($_SESSION['full_name'] ?? '') . '!';
$subheading = 'Monitor student performance and track well-being metrics';
require dirname(__DIR__) . '/includes/header.php';
?>
<?php if ($notice): ?><div class="error-message" role="alert"><?= escape_html($notice) ?></div><?php endif; ?>
<div class="stats-grid">
    <article class="stat-card"><h3><?= $totalStudents ?></h3><p>Total students</p></article>
    <article class="stat-card"><h3><?= $completedSurveys ?></h3><p>Completed surveys</p></article>
    <article class="stat-card"><h3><?= $pendingSurveys ?></h3><p>Pending surveys</p></article>
    <article class="stat-card"><h3><?= $completionRate ?>%</h3><p>Completion rate</p></article>
</div>

<?php if ($page === 'dashboard'): ?>
    <section class="cohort-card">
        <header class="cohort-header">
            <h2>Cohort mean scores</h2>
            <p>Each row is one school, course, and batch among your allocated students. Responses are not averaged across every student.</p>
        </header>
        <form class="filter-bar" method="get">
            <input type="hidden" name="page" value="dashboard">
            <div class="filter-group">
                <label for="meanCourse">Course</label>
                <select id="meanCourse" name="course">
                    <option value="">All courses</option>
                    <?php foreach ($courses as $course): ?>
                        <option value="<?= escape_html($course['course']) ?>"<?= selected_attr($courseFilter, (string) $course['course']) ?>><?= escape_html($course['course']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label for="meanBatch">Batch</label>
                <select id="meanBatch" name="batch">
                    <option value="">All batches</option>
                    <?php foreach ($batches as $batch): ?>
                        <option value="<?= escape_html($batch['batch']) ?>"<?= selected_attr($batchFilter, (string) $batch['batch']) ?>><?= escape_html($batch['batch']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Apply</button>
            <a class="btn btn-secondary" href="counsellor_dashboard.php?page=dashboard">Reset</a>
        </form>
        <?php if ($meanGroups === []): ?>
            <p class="empty-note">No completed assessments match this course and batch.</p>
        <?php else: ?>
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>School</th><th>Course</th><th>Batch</th><th>Students</th><th>Section 1</th><th>Section 2</th><th>Section 3</th><th>Section 4</th></tr></thead>
                    <tbody>
                    <?php foreach ($meanGroups as $group): ?>
                        <tr>
                            <td><?= escape_html($group['school']) ?></td>
                            <td><?= escape_html($group['course']) ?></td>
                            <td><?= escape_html($group['batch']) ?></td>
                            <td><?= (int) $group['students'] ?></td>
                            <td class="mean-score"><?= escape_html((string) ($group['means'][1] ?? 0)) ?></td>
                            <td class="mean-score"><?= escape_html((string) ($group['means'][2] ?? 0)) ?></td>
                            <td class="mean-score"><?= escape_html((string) ($group['means'][3] ?? 0)) ?></td>
                            <td class="mean-score"><?= escape_html((string) ($group['means'][4] ?? 0)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <ul class="mean-legend">
            <li>Section 1, emotional well-being: lower is better (0–3 scale).</li>
            <li>Section 2, personality assessment: personality profile (1–5 scale).</li>
            <li>Section 3, social and emotional skills: higher is better (1–5 scale).</li>
            <li>Section 4, family environment: lower is better (0–1 scale).</li>
        </ul>
    </section>
    <section class="students-section">
        <div class="section-header">
            <h2>Recent student activity</h2>
            <div class="section-actions">
                <a class="btn btn-export" href="export_times.php">Export to Excel</a>
                <span>Showing <?= min(5, $totalStudents) ?> records</span>
                <?php if ($totalStudents > 5): ?><a href="counsellor_dashboard.php?page=students">View all</a><?php endif; ?>
            </div>
        </div>
        <?php if ($recent === []): ?>
            <p class="empty-note">No students allotted yet.</p>
        <?php else: ?>
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Student name</th><th>Reg ID</th><th>Course</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($recent as $student): ?>
                        <?php $done = $student['survey_status'] === 'Completed'; ?>
                        <tr>
                            <td><strong><?= escape_html($student['full_name']) ?></strong></td>
                            <td><?= escape_html($student['reg_number']) ?></td>
                            <td><?= escape_html($student['course']) ?></td>
                            <td><span class="status-badge <?= $done ? 'status-completed' : 'status-pending' ?>"><?= escape_html($student['survey_status']) ?></span></td>
                            <td class="action-cell">
                                <a class="btn btn-view" href="student_report.php?id=<?= (int) $student['id'] ?>">View report</a>
                                <?php if ($done): ?>
                                    <a class="btn btn-export" href="export_times.php?student_id=<?= (int) $student['id'] ?>">Export time</a>
                                <?php else: ?>
                                    <button type="button" class="btn btn-export" disabled>N/A</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php else: ?>
    <section class="students-section">
        <div class="section-header">
            <h2>Complete student list</h2>
            <div class="section-actions">
                <a class="btn btn-export" href="export_times.php?search=<?= escape_html(rawurlencode($search)) ?>&amp;course=<?= escape_html(rawurlencode($courseFilter)) ?>&amp;batch=<?= escape_html(rawurlencode($batchFilter)) ?>">Export all to Excel</a>
                <span>Total: <?= count($allStudents) ?> students</span>
            </div>
        </div>
        <form class="filter-bar" method="get">
            <input type="hidden" name="page" value="students">
            <div class="filter-group">
                <label for="searchInput">Search</label>
                <input type="text" id="searchInput" name="search" value="<?= escape_html($search) ?>" placeholder="Name, Reg ID, Email">
            </div>
            <div class="filter-group">
                <label for="courseSelect">Course</label>
                <select id="courseSelect" name="course">
                    <option value="">All courses</option>
                    <?php foreach ($courses as $course): ?>
                        <option value="<?= escape_html($course['course']) ?>"<?= selected_attr($courseFilter, (string) $course['course']) ?>><?= escape_html($course['course']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label for="batchSelect">Batch</label>
                <select id="batchSelect" name="batch">
                    <option value="">All batches</option>
                    <?php foreach ($batches as $batch): ?>
                        <option value="<?= escape_html($batch['batch']) ?>"<?= selected_attr($batchFilter, (string) $batch['batch']) ?>><?= escape_html($batch['batch']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label for="statusSelect">Status</label>
                <select id="statusSelect" name="status">
                    <option value="">All</option>
                    <option value="Completed"<?= selected_attr($statusFilter, 'Completed') ?>>Completed</option>
                    <option value="Pending"<?= selected_attr($statusFilter, 'Pending') ?>>Pending</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Apply</button>
            <a class="btn btn-secondary" href="counsellor_dashboard.php?page=students">Reset</a>
        </form>
        <?php if ($allStudents === []): ?>
            <p class="empty-note">No students found.</p>
        <?php else: ?>
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Student name</th><th>Reg ID</th><th>Email</th><th>Course</th><th>Batch</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($allStudents as $student): ?>
                        <?php $done = $student['survey_status'] === 'Completed'; ?>
                        <tr>
                            <td><strong><?= escape_html($student['full_name']) ?></strong></td>
                            <td><?= escape_html($student['reg_number']) ?></td>
                            <td><?= escape_html($student['email']) ?></td>
                            <td><?= escape_html($student['course']) ?></td>
                            <td><?= escape_html($student['batch']) ?></td>
                            <td><span class="status-badge <?= $done ? 'status-completed' : 'status-pending' ?>"><?= escape_html($student['survey_status']) ?></span></td>
                            <td class="action-cell">
                                <a class="btn btn-view" href="student_report.php?id=<?= (int) $student['id'] ?>">View report</a>
                                <?php if ($done): ?>
                                    <a class="btn btn-export" href="export_times.php?student_id=<?= (int) $student['id'] ?>">Export time</a>
                                <?php else: ?>
                                    <button type="button" class="btn btn-export" disabled>N/A</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
<p class="page-footer">© 2026 Universal Ai University. All rights reserved.</p>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
