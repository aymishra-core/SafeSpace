<?php

declare(strict_types=1);

$code = isset($errorCode) ? (int) $errorCode : (int) ($_GET['code'] ?? 500);
if (!in_array($code, [403, 404, 500], true)) {
    $code = 500;
}
if (!headers_sent()) {
    http_response_code($code);
}

$titles = [
    403 => 'Access denied',
    404 => 'Page not found',
    500 => 'Something went wrong',
];
$messages = [
    403 => 'You do not have permission to view this page.',
    404 => 'That page is not part of the portal.',
    500 => 'The portal could not complete this request. Please try again in a moment.',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titles[$code] . ' — AI Safe Space Driven Analysis Production', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="layout-card">
    <div class="card-wrap">
        <article class="panel center">
            <h1><?= htmlspecialchars($titles[$code], ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="lede"><?= htmlspecialchars($messages[$code], ENT_QUOTES, 'UTF-8') ?></p>
            <a class="btn btn-primary" href="index.php">Back to the portal</a>
        </article>
    </div>
</body>
</html>
