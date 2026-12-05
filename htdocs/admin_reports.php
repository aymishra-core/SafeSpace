<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require_login();
if (!is_admin_role() && current_role() !== 'counsellor') {
    redirect('index.php');
}

$pdo = db();
$isAdmin = is_admin_role();
$search = query_string('search');
$courseFilter = query_string('course');
$batchFilter = query_string('batch', 50);
$statusFilter = query_string('status', 20);

$sql = 'SELECT u.id, u.full_name, u.email, u.reg_number, u.course, u.batch,
               CASE WHEN o.completed = 1 THEN \'Completed\' ELSE \'Pending\' END AS survey_status
        FROM users u';
$params = [];
if ($isAdmin) {
    $sql .= ' LEFT JOIN overall_survey_responses o ON u.id = o.user_id WHERE u.role = \'student\'';
} else {
    $sql .= ' LEFT JOIN allocations a ON u.id = a.student_id
              LEFT JOIN overall_survey_responses o ON u.id = o.user_id
              WHERE a.counsellor_id = ? AND u.role = \'student\'';
    $params[] = current_user_id();
}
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
$list = $pdo->prepare($sql);
$list->execute($params);
$students = $list->fetchAll();

$statsSql = $isAdmin
    ? "SELECT CASE WHEN o.completed = 1 THEN 'Completed' ELSE 'Pending' END AS survey_status
       FROM users u LEFT JOIN overall_survey_responses o ON u.id = o.user_id WHERE u.role = 'student'"
    : "SELECT CASE WHEN o.completed = 1 THEN 'Completed' ELSE 'Pending' END AS survey_status
       FROM users u
       LEFT JOIN allocations a ON u.id = a.student_id
       LEFT JOIN overall_survey_responses o ON u.id = o.user_id
       WHERE a.counsellor_id = ? AND u.role = 'student'";
$stats = $pdo->prepare($statsSql);
$stats->execute($isAdmin ? [] : [current_user_id()]);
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

$meanGroups = cohort_section_means(completed_responses_for_means($courseFilter, $batchFilter, $isAdmin ? null : current_user_id(), $search, $statusFilter));
$courses = $pdo->query("SELECT DISTINCT course FROM users WHERE role = 'student' AND course IS NOT NULL AND course <> '' ORDER BY course")->fetchAll();
$batches = $pdo->query("SELECT DISTINCT batch FROM users WHERE role = 'student' AND batch IS NOT NULL AND batch <> '' ORDER BY batch DESC")->fetchAll();

$pageTitle = 'Reports — UAi Portal';
$layout = 'portal';
$portal = $isAdmin ? 'admin' : 'counsellor';
$activeNav = $isAdmin ? 'reports' : 'dashboard';
$heading = 'Welcome, ' . ($isAdmin ? 'Admin ' : 'Counsellor ') . (string) ($_SESSION['full_name'] ?? '') . '!';
$subheading = 'Manage students, monitor surveys, and track performance';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="stats-grid">
    <article class="stat-card"><h3><?= $totalStudents ?></h3><p>Total students</p></article>
    <article class="stat-card"><h3><?= $completedSurveys ?></h3><p>Completed surveys</p></article>
    <article class="stat-card"><h3><?= $pendingSurveys ?></h3><p>Pending surveys</p></article>
    <article class="stat-card"><h3><?= $completionRate ?>%</h3><p>Completion rate</p></article>
</div>

<section class="cohort-card">
    <header class="cohort-header">
        <h2>Cohort mean scores</h2>
        <p>Each row is one school, course, and batch from the filters on this page. Responses are not averaged across every student.</p>
    </header>
    <?php if ($meanGroups === []): ?>
        <p class="empty-note">No completed assessments match these filters.</p>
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
        <h2>Student list</h2>
        <div class="section-actions">
            <a class="btn btn-export" href="export_times.php?search=<?= escape_html(rawurlencode($search)) ?>&amp;course=<?= escape_html(rawurlencode($courseFilter)) ?>&amp;batch=<?= escape_html(rawurlencode($batchFilter)) ?>">Export to Excel</a>
            <span><?= count($students) ?> records</span>
        </div>
    </div>
    <form class="filter-bar" method="get">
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
        <button type="submit" class="btn btn-primary">Filter</button>
        <a class="btn btn-secondary" href="admin_reports.php">Reset</a>
    </form>
    <div class="table-scroll">
        <?php if ($students === []): ?>
            <p class="empty-note">No students found.</p>
        <?php else: ?>
            <table class="data-table">
                <thead><tr><th>Student name</th><th>Reg ID</th><th>Course</th><th>Batch</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($students as $row): ?>
                    <?php $done = $row['survey_status'] === 'Completed'; ?>
                    <tr>
                        <td><strong><?= escape_html($row['full_name']) ?></strong><br><span class="muted"><?= escape_html($row['email']) ?></span></td>
                        <td><?= escape_html($row['reg_number']) ?></td>
                        <td><?= escape_html($row['course']) ?></td>
                        <td><?= escape_html($row['batch']) ?></td>
                        <td><span class="status-badge <?= $done ? 'status-completed' : 'status-pending' ?>"><?= escape_html($row['survey_status']) ?></span></td>
                        <td class="action-cell">
                            <a class="btn btn-view" href="student_report.php?id=<?= (int) $row['id'] ?>">View report</a>
                            <?php if ($done): ?>
                                <a class="btn btn-export" href="export_times.php?student_id=<?= (int) $row['id'] ?>">Export time</a>
                            <?php else: ?>
                                <button type="button" class="btn btn-export" disabled>N/A</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>
<p class="page-footer">© 2026 Universal Ai University. All rights reserved.</p>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
