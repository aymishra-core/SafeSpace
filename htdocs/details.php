<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require_student();

if (empty($_SESSION['consent_given'])) {
    redirect('consent.php');
}

student_profile();
redirect('instruction.php');
