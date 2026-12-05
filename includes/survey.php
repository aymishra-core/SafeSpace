<?php

declare(strict_types=1);

/**
 * One question page for any survey section.
 *
 * Expected keys: start, end, session_key, self, prev_section, next_section,
 * questions, options, title, last_label (optional).
 *
 * @param array<string, mixed> $spec
 */
function survey_render(array $spec): void
{
    require_student_survey();

    $start = (int) $spec['start'];
    $end = (int) $spec['end'];
    $key = (string) $spec['session_key'];
    $self = (string) $spec['self'];
    $questions = $spec['questions'];
    $options = $spec['options'];

    $q = isset($_GET['q']) ? (int) $_GET['q'] : $start;
    if ($q < $start) {
        $q = $start;
    }
    if ($q > $end) {
        $q = $end;
    }

    if (!isset($_SESSION['question_start_time'])) {
        $_SESSION['question_start_time'] = time();
    }
    if (!isset($_SESSION['time_tracking']) || !is_array($_SESSION['time_tracking'])) {
        $_SESSION['time_tracking'] = array_fill(1, 96, 0);
    }
    if (!isset($_SESSION[$key]) || !is_array($_SESSION[$key])) {
        $_SESSION[$key] = array_fill($start, $end - $start + 1, null);
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        csrf_verify();
        $elapsed = time() - (int) $_SESSION['question_start_time'];
        if ($elapsed > 0 && $elapsed < 300) {
            $_SESSION['time_tracking'][$q] = $elapsed;
        }
        $_SESSION['question_start_time'] = time();

        if (isset($_POST['answer']) && $_POST['answer'] !== '') {
            $answer = (int) $_POST['answer'];
            if (array_key_exists($answer, $options)) {
                $_SESSION[$key][$q] = $answer;
            }
        }

        if (isset($_POST['save_next']) && $_SESSION[$key][$q] !== null) {
            survey_save(current_user_id(), $_SESSION[$key], $_SESSION['time_tracking']);
            if ($q < $end) {
                redirect($self . '?q=' . ($q + 1));
            }
            redirect((string) $spec['next_section']);
        }

        if (isset($_POST['save_previous'])) {
            if ($q > $start) {
                redirect($self . '?q=' . ($q - 1));
            }
            if (!empty($spec['prev_section'])) {
                redirect((string) $spec['prev_section']);
            }
        }
    }

    $pageTitle = $spec['title'] . ' — Q' . $q . ' of ' . $end;
    $layout = 'survey';
    $student = student_profile();
    $questionText = (string) ($questions[$q] ?? '');
    $current = $_SESSION[$key][$q] ?? null;
    $progress = (int) round((($q - 1) / 96) * 100);
    $isFirst = $q === $start;
    $isLast = $q === $end;
    $showPrev = !$isFirst || !empty($spec['prev_section']);
    $prevLabel = $isFirst ? 'Previous Section' : 'Previous';
    $nextLabel = ($isLast && !empty($spec['last_label'])) ? (string) $spec['last_label'] : 'Next';

    require __DIR__ . '/views/question.php';
}
