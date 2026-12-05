<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require_student_survey();

$student = student_profile();
$pageTitle = 'Section 2 Instructions — BFI-44';
$layout = 'card';
$instruction = [
    'icon' => 'fa-clipboard-list',
    'title' => 'The Big Five Inventory (BFI-44)',
    'subtitle' => 'Personality Assessment — Section 2 of 4',
    'paragraphs' => [
        '<strong>Hello ' . escape_html($student['full_name']) . ',</strong>',
        'Below are 44 statements that may or may not describe you. For each statement, indicate the extent to which you agree or disagree.',
        '<strong>Please remember:</strong>',
        'Answer every statement based on your <strong>typical behaviour and feelings</strong>.',
        'There are <strong>no correct or incorrect responses</strong>.',
        'Your responses will be kept confidential and used only for counselling purposes.',
        'Choose the option that best reflects <strong>how you are most of the time</strong>.',
    ],
    'scale_title' => 'Response scale',
    'scale' => [
        1 => 'Disagree Strongly',
        2 => 'Disagree a Little',
        3 => 'Neither Agree nor Disagree',
        4 => 'Agree a Little',
        5 => 'Agree Strongly',
    ],
    'notes' => [],
    'warning' => '<strong>Important:</strong> Once you proceed, you cannot go back to previous sections.',
    'action' => 'section2_bfi.php',
    'button' => 'Start Section 2',
];
require dirname(__DIR__) . '/includes/views/instruction.php';
