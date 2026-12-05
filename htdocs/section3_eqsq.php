<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';

survey_render([
    'start' => 66,
    'end' => 81,
    'session_key' => 'section3_answers',
    'self' => 'section3_eqsq.php',
    'prev_section' => 'section2_bfi.php?q=65',
    'next_section' => 'section4_instruction.php',
    'questions' => eqsq_questions(),
    'options' => eqsq_options(),
    'title' => 'Section 3',
]);
