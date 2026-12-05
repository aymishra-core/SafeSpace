<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require_student_survey();

$student = student_profile();
$pageTitle = 'Section 4 Instructions — Home Adjustment';
$layout = 'card';
$instruction = [
    'icon' => 'fa-home',
    'title' => 'Home Adjustment Questionnaire',
    'subtitle' => 'Family Environment Assessment — Section 4 of 4',
    'paragraphs' => [
        '<strong>Hello ' . escape_html($student['full_name']) . ',</strong>',
        'Read each statement carefully and select the option that best describes your experience at home.',
        'This is the <strong>final section</strong> of the assessment. It contains <strong>15 questions</strong> about your family and home environment.',
        'Please answer based on your <strong>typical experience at home</strong>.',
    ],
    'scale_title' => 'Response scale',
    'scale' => [
        0 => 'Not True',
        1 => 'True',
    ],
    'notes' => [
        '<strong>Note:</strong> Your responses are confidential and will only be used for providing appropriate support.',
        '<strong>Interpretation guide:</strong>',
        '<strong>0–4:</strong> Healthy Home Adjustment',
        '<strong>5–9:</strong> Mild Home Adjustment Concerns',
        '<strong>10–15:</strong> Significant Home Adjustment Difficulties',
        'Higher scores indicate greater family-related emotional conflict and stress at home.',
    ],
    'warning' => '<strong>Important:</strong> This is the final section. Once you complete this, you will submit your assessment. You cannot go back to previous sections.',
    'action' => 'section4_home.php',
    'button' => 'Start Section 4',
];
require dirname(__DIR__) . '/includes/views/instruction.php';
