<?php

declare(strict_types=1);

$pageTitle = $pageTitle ?? APP_PRODUCT_NAME;
if (!str_contains($pageTitle, APP_PRODUCT_NAME)) {
    $pageTitle .= ' — ' . APP_PRODUCT_NAME;
}
$layout = $layout ?? 'card';
$portal = $portal ?? '';
$activeNav = $activeNav ?? '';
$heading = $heading ?? '';
$subheading = $subheading ?? '';
$displayName = (string) ($_SESSION['full_name'] ?? 'User');

$menus = [
    'student' => [
        'caption' => 'Student Portal',
        'items' => [
            ['id' => 'dashboard', 'href' => 'student_dashboard.php?page=dashboard', 'icon' => 'fa-th-large', 'label' => 'Dashboard'],
            ['id' => 'assessments', 'href' => 'student_dashboard.php?page=assessments', 'icon' => 'fa-clipboard-list', 'label' => 'Assessments'],
            ['id' => 'results', 'href' => 'survey_success.php', 'icon' => 'fa-chart-line', 'label' => 'My Results'],
        ],
    ],
    'admin' => [
        'caption' => 'Admin Portal',
        'items' => [
            ['id' => 'dashboard', 'href' => 'admin_dashboard.php', 'icon' => 'fa-th-large', 'label' => 'Dashboard'],
            ['id' => 'allocate', 'href' => 'admin_allocate.php', 'icon' => 'fa-user-plus', 'label' => 'Allocate'],
            ['id' => 'reports', 'href' => 'admin_reports.php', 'icon' => 'fa-chart-line', 'label' => 'Reports'],
        ],
    ],
    'counsellor' => [
        'caption' => 'UAi Portal',
        'items' => [
            ['id' => 'dashboard', 'href' => 'counsellor_dashboard.php?page=dashboard', 'icon' => 'fa-chart-line', 'label' => 'Dashboard'],
            ['id' => 'students', 'href' => 'counsellor_dashboard.php?page=students', 'icon' => 'fa-users', 'label' => 'My Students'],
        ],
    ],
];
$menu = $menus[$portal] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escape_html($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="layout-<?= escape_html($layout) ?>">
<a class="skip-link" href="#content">Skip to content</a>
<?php if ($layout === 'portal' && $menu): ?>
<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="logo-capsule"><img src="assets/img/college_logo.png" alt="College logo"></div>
            <p><?= escape_html($menu['caption']) ?></p>
        </div>
        <nav class="sidebar-nav" aria-label="Primary">
            <?php foreach ($menu['items'] as $item): ?>
                <a class="nav-item<?= $activeNav === $item['id'] ? ' active' : '' ?>" href="<?= escape_html($item['href']) ?>">
                    <i class="fas <?= escape_html($item['icon']) ?>" aria-hidden="true"></i>
                    <span><?= escape_html($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </aside>
    <div class="main-content" id="content">
        <header class="page-header">
            <div class="welcome">
                <h1><?= escape_html($heading) ?></h1>
                <?php if ($subheading !== ''): ?><p><?= escape_html($subheading) ?></p><?php endif; ?>
            </div>
            <div class="user-menu">
                <button type="button" class="user-btn" id="userMenuButton" aria-expanded="false" aria-controls="userMenu">
                    <span class="user-avatar"><?= escape_html(strtoupper(substr($displayName, 0, 1))) ?></span>
                    <span class="user-meta">
                        <span class="user-name"><?= escape_html($displayName) ?></span>
                        <span class="user-role"><?= escape_html($portal === 'admin' ? 'Admin' : ucfirst($portal)) ?></span>
                    </span>
                    <i class="fas fa-chevron-down" aria-hidden="true"></i>
                </button>
                <div class="dropdown-menu" id="userMenu">
                    <form method="post" action="logout.php" class="logout-form">
                        <?= csrf_field() ?>
                        <button type="submit" class="dropdown-item logout">Sign out</button>
                    </form>
                </div>
            </div>
        </header>
<?php else: ?>
<div id="content">
<?php endif; ?>
