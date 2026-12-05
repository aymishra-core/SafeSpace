<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$pdo = db();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['assign'])) {
    csrf_verify();
    $studentId = (int) ($_POST['student_id'] ?? 0);
    $counsellorId = (int) ($_POST['counsellor_id'] ?? 0);
    $studentOk = $pdo->prepare('SELECT id FROM users WHERE id = ? AND role = ?');
    $studentOk->execute([$studentId, 'student']);
    $counsellorOk = $pdo->prepare('SELECT id FROM users WHERE id = ? AND role = ?');
    $counsellorOk->execute([$counsellorId, 'counsellor']);
    if ($studentOk->fetch() && $counsellorOk->fetch()) {
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM allocations WHERE student_id = ?')->execute([$studentId]);
        $pdo->prepare('INSERT INTO allocations (student_id, counsellor_id) VALUES (?, ?)')->execute([$studentId, $counsellorId]);
        $pdo->commit();
        flash('success', 'Counsellor assigned successfully!');
    } else {
        flash('notice', 'Choose a student and a counsellor.');
    }
    redirect('admin_allocate.php');
}

$search = query_string('search');
$courseFilter = query_string('course');
$batchFilter = query_string('batch', 50);

$sql = 'SELECT u.id, u.full_name, u.email, u.reg_number, u.course, u.batch,
               c.id AS counsellor_id, c.full_name AS counsellor_name
        FROM users u
        LEFT JOIN allocations a ON u.id = a.student_id
        LEFT JOIN users c ON a.counsellor_id = c.id
        WHERE u.role = \'student\'';
$params = [];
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
$sql .= ' ORDER BY u.id DESC';
$list = $pdo->prepare($sql);
$list->execute($params);
$students = $list->fetchAll();

$totalStudents = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$allocated = (int) $pdo->query('SELECT COUNT(*) FROM allocations')->fetchColumn();
$pending = max(0, $totalStudents - $allocated);
$completionRate = $totalStudents > 0 ? (int) round(($allocated / $totalStudents) * 100) : 0;
$courses = $pdo->query("SELECT DISTINCT course FROM users WHERE role = 'student' AND course IS NOT NULL AND course <> '' ORDER BY course")->fetchAll();
$batches = $pdo->query("SELECT DISTINCT batch FROM users WHERE role = 'student' AND batch IS NOT NULL AND batch <> '' ORDER BY batch")->fetchAll();
$counsellors = $pdo->query("SELECT id, full_name, email FROM users WHERE role = 'counsellor' ORDER BY full_name")->fetchAll();
$success = flash('success');
$notice = flash('notice');

$pageTitle = 'Admin — Allocate Counsellors';
$layout = 'portal';
$portal = 'admin';
$activeNav = 'allocate';
$heading = 'Allocate counsellors to students';
$subheading = 'Assign counsellors to students for better guidance and support';
require dirname(__DIR__) . '/includes/header.php';
?>
<?php if ($success): ?><div class="success-message" role="status"><?= escape_html($success) ?></div><?php endif; ?>
<?php if ($notice): ?><div class="error-message" role="alert"><?= escape_html($notice) ?></div><?php endif; ?>

<div class="stats-grid">
    <article class="stat-card"><h3><?= $totalStudents ?></h3><p>Total students</p></article>
    <article class="stat-card"><h3><?= $allocated ?></h3><p>Allocated</p></article>
    <article class="stat-card"><h3><?= $pending ?></h3><p>Pending</p></article>
    <article class="stat-card"><h3><?= $completionRate ?>%</h3><p>Completion rate</p></article>
</div>

<form class="filter-bar" method="get">
    <div class="filter-group">
        <label for="searchInput">Search</label>
        <input type="text" id="searchInput" name="search" value="<?= escape_html($search) ?>" placeholder="Name, Reg ID, Email">
    </div>
    <div class="filter-group">
        <label for="courseFilter">Course</label>
        <select id="courseFilter" name="course">
            <option value="">All courses</option>
            <?php foreach ($courses as $course): ?>
                <option value="<?= escape_html($course['course']) ?>"<?= selected_attr($courseFilter, (string) $course['course']) ?>><?= escape_html($course['course']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-group">
        <label for="batchFilter">Batch</label>
        <select id="batchFilter" name="batch">
            <option value="">All batches</option>
            <?php foreach ($batches as $batch): ?>
                <option value="<?= escape_html($batch['batch']) ?>"<?= selected_attr($batchFilter, (string) $batch['batch']) ?>><?= escape_html($batch['batch']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn btn-primary">Filter</button>
    <a class="btn btn-secondary" href="admin_allocate.php">Reset</a>
</form>

<section class="students-section">
    <div class="section-header">
        <h2>Student list</h2>
        <span><?= count($students) ?> records</span>
    </div>
    <div class="table-scroll">
        <table class="data-table">
            <thead>
                <tr><th>Student name</th><th>Reg ID</th><th>Course</th><th>Batch</th><th>Counsellor assignment</th></tr>
            </thead>
            <tbody>
            <?php if ($students === []): ?>
                <tr><td colspan="5">No students found.</td></tr>
            <?php endif; ?>
            <?php foreach ($students as $row): ?>
                <tr>
                    <td><strong><?= escape_html($row['full_name']) ?></strong><br><span class="muted"><?= escape_html($row['email']) ?></span></td>
                    <td><?= escape_html($row['reg_number']) ?></td>
                    <td><?= escape_html($row['course']) ?></td>
                    <td><?= escape_html($row['batch']) ?></td>
                    <td>
                        <form method="post" class="assign-form" data-confirm="Assign this counsellor?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="student_id" value="<?= (int) $row['id'] ?>">
                            <label class="visually-hidden" for="counsellor-<?= (int) $row['id'] ?>">Counsellor for <?= escape_html($row['full_name']) ?></label>
                            <select name="counsellor_id" id="counsellor-<?= (int) $row['id'] ?>" required>
                                <option value="">Select counsellor</option>
                                <?php foreach ($counsellors as $counsellor): ?>
                                    <option value="<?= (int) $counsellor['id'] ?>"<?= ((int) $row['counsellor_id'] === (int) $counsellor['id']) ? ' selected' : '' ?>>
                                        <?= escape_html($counsellor['full_name']) ?> (<?= escape_html($counsellor['email']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" name="assign" value="1" class="btn btn-primary">Assign</button>
                        </form>
                        <?php if (!empty($row['counsellor_name'])): ?>
                            <span class="status-badge status-completed"><?= escape_html($row['counsellor_name']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
