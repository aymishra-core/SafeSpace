<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';

$error = '';
$success = false;
$options = signup_options();
$selectedRole = 'student';
$old = [
    'full_name' => '',
    'reg_number' => '',
    'email' => '',
    'course' => '',
    'department' => '',
    'academic_year' => '',
    'batch' => '',
    'division' => '',
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();
    $old['full_name'] = post_string('full_name');
    $old['reg_number'] = post_string('reg_number', 100);
    $old['email'] = post_string('email');
    $old['course'] = post_string('course');
    $old['department'] = post_string('department');
    $old['academic_year'] = post_string('academic_year', 50);
    $old['batch'] = post_string('batch', 50);
    $old['division'] = post_string('division', 50);
    $password = $_POST['password'] ?? '';
    $password = is_string($password) ? $password : '';
    $selectedRole = post_string('role', 20);
    $allowedRoles = ['student', 'counsellor', 'faculty'];

    if ($old['full_name'] === '' || $old['reg_number'] === '' || $old['email'] === '' || $password === '') {
        $error = 'Please complete every required field.';
    } elseif (!in_array($selectedRole, $allowedRoles, true)) {
        $error = 'Please choose a valid role.';
        $selectedRole = 'student';
    } elseif (filter_var($old['email'], FILTER_VALIDATE_EMAIL) === false) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8 || strlen($password) > 72) {
        $error = 'Password must be between 8 and 72 characters.';
    } elseif ($selectedRole === 'student' && preg_match('/^UAI[0-9]{2}[A-Z]{2}[0-9]{5}$/', $old['reg_number']) !== 1) {
        $error = 'Registration ID must look like UAI05BT12555.';
    } elseif ($selectedRole === 'student') {
        if (
            !in_array($old['course'], $options['courses'], true)
            || !in_array($old['department'], $options['departments'], true)
            || !in_array($old['academic_year'], $options['academic_years'], true)
            || !in_array($old['batch'], $options['batches'], true)
            || !in_array($old['division'], $options['divisions'], true)
        ) {
            $error = 'Please complete the student fields.';
        }
    }

    if ($error === '') {
        $duplicate = 'An account with this email or Reg ID already exists. Please log in.';
        $exists = db()->prepare('SELECT id FROM users WHERE email = ? OR reg_number = ? LIMIT 1');
        $exists->execute([$old['email'], $old['reg_number']]);
        if ($exists->fetch()) {
            $error = $duplicate;
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            try {
                if ($selectedRole === 'student') {
                    $insert = db()->prepare(
                        'INSERT INTO users (email, password, role, full_name, reg_number, course, department, academic_year, batch, division)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $insert->execute([
                        $old['email'], $hash, $selectedRole, $old['full_name'], $old['reg_number'],
                        $old['course'], $old['department'], $old['academic_year'], $old['batch'], $old['division'],
                    ]);
                } else {
                    $insert = db()->prepare(
                        'INSERT INTO users (email, password, role, full_name, reg_number) VALUES (?, ?, ?, ?, ?)'
                    );
                    $insert->execute([$old['email'], $hash, $selectedRole, $old['full_name'], $old['reg_number']]);
                }
                $success = true;
                $old = array_map(static fn (): string => '', $old);
            } catch (PDOException $e) {
                $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
                if ($sqlState === '23000') {
                    $error = $duplicate;
                } else {
                    throw $e;
                }
            }
        }
    }
}

$yearPick = $old['academic_year'];
$batchPick = $old['batch'];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    if ($yearPick === '') {
        $yearPick = '2025-2026';
    }
    if ($batchPick === '') {
        $batchPick = '2025-2029';
    }
}

$pageTitle = 'Sign Up — UAi Portal';
$layout = 'card';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="card-wrap">
    <article class="panel signup-panel">
        <header class="center">
            <h1><i class="fas fa-user-plus" aria-hidden="true"></i> Create Account</h1>
            <p class="lede">Join UAi Student Well-being Portal</p>
        </header>

        <?php if ($error !== ''): ?>
            <div class="error-message" role="alert"><i class="fas fa-exclamation-circle" aria-hidden="true"></i> <?= escape_html($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="success-message" role="status">
                <i class="fas fa-check-circle" aria-hidden="true"></i>
                Account created successfully! <a href="index.php">Login here</a>
            </div>
        <?php endif; ?>

        <form method="post" id="signupForm">
            <?= csrf_field() ?>
            <div class="form-row">
                <div class="form-group">
                    <label for="full_name"><i class="fas fa-user" aria-hidden="true"></i> Full Name</label>
                    <input type="text" id="full_name" name="full_name" value="<?= escape_html($old['full_name']) ?>" placeholder="Enter your full name" required>
                </div>
                <div class="form-group">
                    <label for="reg_number"><i class="fas fa-id-card" aria-hidden="true"></i> ID / Registration Number</label>
                    <input type="text" id="reg_number" name="reg_number" value="<?= escape_html($old['reg_number']) ?>" placeholder="e.g., UAI05BT12555" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="signup_email"><i class="fas fa-envelope" aria-hidden="true"></i> Email ID</label>
                    <input type="email" id="signup_email" name="email" value="<?= escape_html($old['email']) ?>" placeholder="Enter your email" autocomplete="email" required>
                </div>
                <div class="form-group">
                    <label for="signup_password"><i class="fas fa-lock" aria-hidden="true"></i> Password</label>
                    <input type="password" id="signup_password" name="password" placeholder="Create a password" autocomplete="new-password" minlength="8" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="roleSelect"><i class="fas fa-users" aria-hidden="true"></i> Register as</label>
                    <select name="role" id="roleSelect" required>
                        <option value="student"<?= selected_attr($selectedRole, 'student') ?>>Student</option>
                        <option value="counsellor"<?= selected_attr($selectedRole, 'counsellor') ?>>Counsellor</option>
                        <option value="faculty"<?= selected_attr($selectedRole, 'faculty') ?>>Admin</option>
                    </select>
                </div>
            </div>

            <div id="studentFields" class="student-fields<?= $selectedRole === 'student' ? '' : ' is-hidden' ?>">
                <div class="form-row">
                    <div class="form-group">
                        <label for="course"><i class="fas fa-graduation-cap" aria-hidden="true"></i> Course / Program</label>
                        <select name="course" id="course">
                            <option value="">Select Course</option>
                            <?php foreach ($options['courses'] as $course): ?>
                                <option value="<?= escape_html($course) ?>"<?= selected_attr($old['course'], $course) ?>><?= escape_html($course) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="department"><i class="fas fa-building" aria-hidden="true"></i> Department</label>
                        <select name="department" id="department">
                            <option value="">Select Department</option>
                            <?php foreach ($options['departments'] as $department): ?>
                                <option value="<?= escape_html($department) ?>"<?= selected_attr($old['department'], $department) ?>><?= escape_html($department) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="academic_year"><i class="fas fa-calendar-alt" aria-hidden="true"></i> Academic Year</label>
                        <select name="academic_year" id="academic_year">
                            <option value="">Select Academic Year</option>
                            <?php foreach ($options['academic_years'] as $year): ?>
                                <option value="<?= escape_html($year) ?>"<?= selected_attr($yearPick, $year) ?>><?= escape_html($year) ?><?= $year === '2023-2024' ? ' (1st Year)' : ($year === '2024-2025' ? ' (2nd Year)' : ($year === '2025-2026' ? ' (3rd Year)' : ' (4th Year)')) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="batch"><i class="fas fa-calendar-week" aria-hidden="true"></i> Batch</label>
                        <select name="batch" id="batch">
                            <option value="">Select Batch</option>
                            <?php foreach ($options['batches'] as $batch): ?>
                                <option value="<?= escape_html($batch) ?>"<?= selected_attr($batchPick, $batch) ?>><?= escape_html($batch) ?> Batch</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="division"><i class="fas fa-layer-group" aria-hidden="true"></i> Division</label>
                        <select name="division" id="division">
                            <option value="">Select Division</option>
                            <?php foreach ($options['divisions'] as $division): ?>
                                <option value="<?= escape_html($division) ?>"<?= selected_attr($old['division'], $division) ?>>Division <?= escape_html($division) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-arrow-right" aria-hidden="true"></i> Sign Up</button>
        </form>
        <p class="signup-link">Already have an account? <a href="index.php">Login here</a></p>
    </article>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
