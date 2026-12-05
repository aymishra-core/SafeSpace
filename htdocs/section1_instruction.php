<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require_student_survey();

$pageTitle = 'Section 1 Instructions';
$layout = 'card';
$instruction = [
    'icon' => 'fa-clipboard-list',
    'title' => 'Section 1: Emotional Well-being',
    'subtitle' => 'Please read the instructions carefully',
    'paragraphs' => [
        'This section contains <strong>21 questions</strong> about your emotional well-being over the past week.',
        'Please read each statement and select the option that indicates how much the statement applied to you <strong>over the past week</strong>.',
        'There are no right or wrong answers. Do not spend too much time on any statement.',
    ],
    'scale_title' => 'Rating scale',
    'scale' => [
        0 => 'Did not apply to me at all',
        1 => 'Applied to me to some degree, or some of the time',
        2 => 'Applied to me to a considerable degree, or a good part of the time',
        3 => 'Applied to me very much, or most of the time',
    ],
    'notes' => [],
    'warning' => '<strong>Important:</strong> You must answer all questions. Once you submit, you cannot change your answers.',
    'action' => 'section1_dass.php',
    'button' => 'Start Section 1',
];
require dirname(__DIR__) . '/includes/views/instruction.php';
