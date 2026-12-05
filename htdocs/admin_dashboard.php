<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$pdo = db();

if (isset($_GET['get_student_details'], $_GET['id'])) {
    $id = (int) $_GET['id'];
    $stmt = $pdo->prepare(
        'SELECT u.id, u.full_name, u.email, u.reg_number, u.course, u.department, u.batch,
                u.division, u.academic_year, o.responses, o.submitted_at, o.completed
         FROM users u
         LEFT JOIN overall_survey_responses o ON u.id = o.user_id
         WHERE u.id = ? AND u.role = ?'
    );
    $stmt->execute([$id, 'student']);
    $student = $stmt->fetch();
    header('Content-Type: application/json; charset=UTF-8');
    if (!$student) {
        echo json_encode(['error' => 'Student not found']);
        exit;
    }
    $decoded = json_decode((string) ($student['responses'] ?? ''), true);
    unset($student['responses']);
    $student['responses_decoded'] = is_array($decoded) ? $decoded : null;
    echo json_encode($student);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['delete_id'])) {
    csrf_verify();
    $id = (int) $_POST['delete_id'];
    $pdo->beginTransaction();
    try {
        $role = $pdo->prepare('SELECT role FROM users WHERE id = ?');
        $role->execute([$id]);
        if ($role->fetchColumn() !== 'student') {
            $pdo->rollBack();
            flash('notice', 'That account could not be deleted.');
        } else {
            $pdo->prepare('DELETE FROM allocations WHERE student_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM overall_survey_responses WHERE user_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM users WHERE id = ? AND role = ?')->execute([$id, 'student']);
            $pdo->commit();
            flash('success', 'Student deleted.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
    redirect('admin_dashboard.php');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['edit_student'])) {
    csrf_verify();
    $id = (int) ($_POST['edit_id'] ?? 0);
    $fullName = post_string('full_name');
    $email = post_string('email');
    $course = post_string('course');
    $department = post_string('department');
    $batch = post_string('batch', 50);
    $reg = post_string('reg_number', 100);
    $options = signup_options();
    $courseOk = in_array($course, $options['courses'], true);
    $batchOk = in_array($batch, $options['batches'], true);
    $departmentOk = $department === '' || in_array($department, $options['departments'], true);
    if (
        $id <= 0
        || $fullName === ''
        || $email === ''
        || $reg === ''
        || filter_var($email, FILTER_VALIDATE_EMAIL) === false
        || !$courseOk
        || !$batchOk
        || !$departmentOk
        || preg_match('/^UAI[0-9]{2}[A-Z]{2}[0-9]{5}$/', $reg) !== 1
    ) {
        flash('notice', 'Please check the student details and try again.');
        redirect('admin_dashboard.php');
    }
    $dup = $pdo->prepare('SELECT id FROM users WHERE (email = ? OR reg_number = ?) AND id <> ?');
    $dup->execute([$email, $reg, $id]);
    if ($dup->fetch()) {
        flash('notice', 'That email or Reg ID is already used by another account.');
        redirect('admin_dashboard.php');
    }
    $update = $pdo->prepare(
        'UPDATE users
         SET full_name = ?, email = ?, course = ?, department = ?, batch = ?, reg_number = ?
         WHERE id = ? AND role = ?'
    );
    $update->execute([$fullName, $email, $course, $department, $batch, $reg, $id, 'student']);
    flash('success', 'Student updated.');
    redirect('admin_dashboard.php');
}

$search = query_string('search');
$courseFilter = query_string('course');
$batchFilter = query_string('batch', 50);
$statusFilter = query_string('status', 20);

$sql = 'SELECT u.id, u.full_name, u.email, u.reg_number, u.course, u.batch, u.department,
               CASE WHEN o.completed = 1 THEN \'Completed\' ELSE \'Pending\' END AS survey_status
        FROM users u
        LEFT JOIN overall_survey_responses o ON u.id = o.user_id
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
if ($statusFilter === 'completed') {
    $sql .= ' AND o.completed = 1';
} elseif ($statusFilter === 'pending') {
    $sql .= ' AND (o.completed IS NULL OR o.completed = 0)';
}
$sql .= ' ORDER BY u.id DESC';
$list = $pdo->prepare($sql);
$list->execute($params);
$students = $list->fetchAll();

$totalStudents = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$totalSurveys = (int) $pdo->query('SELECT COUNT(*) FROM overall_survey_responses WHERE completed = 1')->fetchColumn();
$completionRate = $totalStudents > 0 ? (int) round(($totalSurveys / $totalStudents) * 100) : 0;
$courses = $pdo->query("SELECT DISTINCT course FROM users WHERE role = 'student' AND course IS NOT NULL AND course <> '' ORDER BY course")->fetchAll();
$batches = $pdo->query("SELECT DISTINCT batch FROM users WHERE role = 'student' AND batch IS NOT NULL AND batch <> '' ORDER BY batch")->fetchAll();
$success = flash('success');
$notice = flash('notice');

$pageTitle = 'Admin Dashboard';
$layout = 'portal';
$portal = 'admin';
$activeNav = 'dashboard';
$heading = 'Welcome, Admin ' . (string) ($_SESSION['full_name'] ?? '') . '!';
$subheading = 'Manage students, monitor surveys, and track performance';
require dirname(__DIR__) . '/includes/header.php';
?>
<?php if ($success): ?><div class="success-message" role="status"><?= escape_html($success) ?></div><?php endif; ?>
<?php if ($notice): ?><div class="error-message" role="alert"><?= escape_html($notice) ?></div><?php endif; ?>

<div class="stats-grid">
    <article class="stat-card"><h3><?= $totalStudents ?></h3><p>Total students</p></article>
    <article class="stat-card"><h3><?= $totalSurveys ?></h3><p>Surveys submitted</p></article>
    <article class="stat-card"><h3><?= $totalSurveys ?></h3><p>Completed</p></article>
    <article class="stat-card"><h3><?= $completionRate ?>%</h3><p>Completion rate</p></article>
</div>

<form class="filter-bar" method="get" action="admin_dashboard.php">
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
    <div class="filter-group">
        <label for="statusFilter">Status</label>
        <select id="statusFilter" name="status">
            <option value="">All</option>
            <option value="completed"<?= selected_attr($statusFilter, 'completed') ?>>Completed</option>
            <option value="pending"<?= selected_attr($statusFilter, 'pending') ?>>Pending</option>
        </select>
    </div>
    <button type="submit" class="btn btn-primary">Filter</button>
    <a class="btn btn-secondary" href="admin_dashboard.php">Reset</a>
</form>

<section class="students-section">
    <div class="section-header">
        <h2>Student list</h2>
        <div class="section-actions">
            <a class="btn btn-export" href="export_times.php"><i class="fas fa-file-excel" aria-hidden="true"></i> Export to Excel</a>
            <span><?= count($students) ?> records</span>
        </div>
    </div>
    <div class="table-scroll">
        <table class="data-table">
            <thead>
                <tr><th>Student name</th><th>Reg ID</th><th>Course</th><th>Batch</th><th>Status</th><th>Action</th></tr>
            </thead>
            <tbody>
            <?php if ($students === []): ?>
                <tr><td colspan="6">No students found.</td></tr>
            <?php endif; ?>
            <?php foreach ($students as $row): ?>
                <?php $done = $row['survey_status'] === 'Completed'; ?>
                <tr>
                    <td><strong><?= escape_html($row['full_name']) ?></strong><br><span class="muted"><?= escape_html($row['email']) ?></span></td>
                    <td><?= escape_html($row['reg_number']) ?></td>
                    <td><?= escape_html($row['course']) ?></td>
                    <td><?= escape_html($row['batch']) ?></td>
                    <td><span class="status-badge <?= $done ? 'status-completed' : 'status-pending' ?>"><?= escape_html($row['survey_status']) ?></span></td>
                    <td class="action-cell">
                        <button type="button" class="btn btn-view" data-view-student="<?= (int) $row['id'] ?>">View</button>
                        <button type="button" class="btn btn-edit" data-edit="<?= json_attr([
                            'id' => (int) $row['id'],
                            'full_name' => $row['full_name'],
                            'email' => $row['email'],
                            'reg_number' => $row['reg_number'],
                            'course' => $row['course'],
                            'department' => $row['department'],
                            'batch' => $row['batch'],
                        ]) ?>">Edit</button>
                        <form method="post" class="inline-form" data-confirm="Delete this student and their survey?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="delete_id" value="<?= (int) $row['id'] ?>">
                            <button type="submit" class="btn btn-delete">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="modal" id="studentDetailsModal" hidden>
    <div class="modal-content" role="dialog" aria-modal="true" aria-labelledby="detailsTitle">
        <button type="button" class="close-btn" data-close-modal="studentDetailsModal" aria-label="Close">&times;</button>
        <h3 id="detailsTitle">Student details</h3>
        <div id="studentDetailsContent"></div>
    </div>
</div>

<div class="modal" id="editModal" hidden>
    <div class="modal-content" role="dialog" aria-modal="true" aria-labelledby="editTitle">
        <h3 id="editTitle">Edit student information</h3>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="edit_id" id="edit_id">
            <label for="edit_full_name">Full name</label>
            <input type="text" name="full_name" id="edit_full_name" required>
            <label for="edit_email">Email</label>
            <input type="email" name="email" id="edit_email" required>
            <label for="edit_reg_number">Registration number</label>
            <input type="text" name="reg_number" id="edit_reg_number" required>
            <label for="edit_course">Course</label>
            <input type="text" name="course" id="edit_course" required>
            <label for="edit_department">Department</label>
            <input type="text" name="department" id="edit_department">
            <label for="edit_batch">Batch</label>
            <input type="text" name="batch" id="edit_batch" required>
            <div class="button-row">
                <button type="button" class="btn btn-secondary" data-close-modal="editModal">Cancel</button>
                <button type="submit" name="edit_student" value="1" class="btn btn-primary">Save changes</button>
            </div>
        </form>
    </div>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
