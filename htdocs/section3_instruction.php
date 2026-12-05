<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require_student_survey();

$student = student_profile();
$pageTitle = 'Section 3 Instructions';
$layout = 'card';
$instruction = [
    'icon' => 'fa-clipboard-list',
    'title' => 'Section 3: Social & Emotional Skills',
    'subtitle' => 'Please read the instructions carefully',
    'paragraphs' => [
        '<strong>Hello ' . escape_html($student['full_name']) . ',</strong>',
        'This section contains <strong>16 questions</strong> about your social and emotional skills.',
        'Read each statement carefully and choose the option that best describes you.',
        'Be honest about your typical reactions and feelings. There are no right or wrong answers.',
    ],
    'scale_title' => 'Response scale',
    'scale' => [
        1 => 'Disagree Strongly',
        2 => 'Disagree a Little',
        3 => 'Neutral',
        4 => 'Agree a Little',
        5 => 'Agree Strongly',
    ],
    'notes' => [],
    'warning' => '<strong>Important:</strong> You must answer all 16 questions. Once you proceed, you cannot go back to previous sections.',
    'action' => 'section3_eqsq.php',
    'button' => 'Start Section 3',
];
require dirname(__DIR__) . '/includes/views/instruction.php';
