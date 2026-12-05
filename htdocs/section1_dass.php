<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';

survey_render([
    'start' => 1,
    'end' => 21,
    'session_key' => 'section1_answers',
    'self' => 'section1_dass.php',
    'prev_section' => null,
    'next_section' => 'section2_instruction.php',
    'questions' => dass_questions(),
    'options' => dass_options(),
    'title' => 'Section 1',
]);
