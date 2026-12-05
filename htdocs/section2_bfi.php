<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';

survey_render([
    'start' => 22,
    'end' => 65,
    'session_key' => 'section2_answers',
    'self' => 'section2_bfi.php',
    'prev_section' => 'section1_dass.php?q=21',
    'next_section' => 'section3_instruction.php',
    'questions' => bfi_questions(),
    'options' => bfi_options(),
    'title' => 'Section 2',
]);
