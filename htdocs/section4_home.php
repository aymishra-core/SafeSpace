<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';

survey_render([
    'start' => 82,
    'end' => 96,
    'session_key' => 'section4_answers',
    'self' => 'section4_home.php',
    'prev_section' => 'section3_eqsq.php?q=81',
    'next_section' => 'review.php',
    'questions' => home_questions(),
    'options' => home_options(),
    'title' => 'Section 4',
    'last_label' => 'Review',
]);
