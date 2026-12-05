<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';

if (current_user_id() > 0 && current_role() !== '') {
    redirect_for_role(current_role());
}

$error = (string) ($_SESSION['login_error'] ?? '');
unset($_SESSION['login_error']);

$pageTitle = APP_PRODUCT_NAME;
$layout = 'login';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="top-left-logo">
    <img src="assets/img/college_logo.png" alt="College logo">
</div>

<div class="main-wrapper">
    <section class="content-section">
        <h1 class="ai-title"><img class="ai-mark" src="assets/img/uai_logo.png" alt="UAI"><span>Safe Space AI-Driven Analysis</span></h1>
        <p class="welcome-line">Welcome to <span>UAi Survey &amp; Support Portal</span></p>
        <p class="description">Your one-stop platform to access surveys, get support, and connect with services designed for your academic journey.</p>
        <img class="mascot" src="assets/img/mascot.png" alt="Safe Space mascot">
        <div class="info-item">
            <div class="info-icon" aria-hidden="true"><i class="fa-solid fa-clipboard-list"></i></div>
            <div><b>Participate in Surveys</b><span>Share your feedback and help shape our community.</span></div>
        </div>
        <div class="info-item">
            <div class="info-icon" aria-hidden="true"><i class="fa-solid fa-headphones"></i></div>
            <div><b>Get Support</b><span>Access guidance and assistance whenever you need it.</span></div>
        </div>
        <div class="info-item">
            <div class="info-icon" aria-hidden="true"><i class="fa-solid fa-graduation-cap"></i></div>
            <div><b>Student Services</b><span>Explore resources created for your success.</span></div>
        </div>
    </section>

    <section class="login-section" aria-labelledby="login-title">
        <div class="card-header-icon" id="main-icon" aria-hidden="true"><i class="fa-solid fa-graduation-cap"></i></div>
        <h2 id="login-title">Student Login</h2>
        <p class="subtitle">Sign in to access your surveys, support, and services</p>

        <?php if ($error !== ''): ?>
            <div class="error-message" role="alert"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> <?= escape_html($error) ?></div>
        <?php endif; ?>

        <form action="auth.php" method="post">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="email">Username / Email ID</label>
                <div class="input-with-icon">
                    <i class="fa-regular fa-envelope" aria-hidden="true"></i>
                    <input type="email" id="email" name="email" placeholder="Enter your email" autocomplete="username" required>
                </div>
            </div>
            <div class="form-group">
                <label for="loginPassword">Password</label>
                <div class="password-container">
                    <i class="fa-solid fa-lock" aria-hidden="true"></i>
                    <input type="password" name="password" id="loginPassword" placeholder="Enter your password" autocomplete="current-password" required>
                    <button type="button" class="toggle-password" data-target="loginPassword" aria-label="Show password"><i class="fa-regular fa-eye" aria-hidden="true"></i></button>
                </div>
                <a href="#" class="forgot-link">Forgot Password?</a>
            </div>
            <input type="hidden" name="role" id="selected_role" value="student">
            <button type="submit" class="btn btn-primary btn-block"><i class="fa-solid fa-arrow-right-to-bracket" aria-hidden="true"></i> Login</button>
        </form>

        <p class="divider">Or login as</p>
        <div class="role-switch" role="group" aria-label="Choose a role">
            <button type="button" id="btn-student" class="role-btn active" data-role="student"><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i><span>Student</span></button>
            <button type="button" id="btn-counsellor" class="role-btn" data-role="counsellor"><i class="fa-solid fa-user-tie" aria-hidden="true"></i><span>Counsellor</span></button>
            <button type="button" id="btn-admin" class="role-btn" data-role="admin"><i class="fa-solid fa-user-shield" aria-hidden="true"></i><span>Admin</span></button>
        </div>
        <p class="signup-link"><a href="signup.php"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> Don't have an account? Sign Up</a></p>
        <div class="help-footer">
            <b><i class="fa-solid fa-headphones" aria-hidden="true"></i> Need Help?</b>
            Contact support at support@universalai.in or call +91 1800 123 4567
        </div>
    </section>
</div>
<footer class="bottom-bar">
    <div>Innovate. Inspire. Impact.</div>
    <div>&copy; 2026 Universal Ai University. All rights reserved.</div>
</footer>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
