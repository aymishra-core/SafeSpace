<?php

declare(strict_types=1);

/** @var string $pageTitle */
/** @var string $layout */
/** @var array $student */
/** @var string $questionText */
/** @var array<int, string> $options */
/** @var int|null $current */
/** @var int $progress */
/** @var int $q */
/** @var bool $showPrev */
/** @var string $prevLabel */
/** @var string $nextLabel */

require dirname(__DIR__) . '/header.php';
?>
<div class="survey-wrap">
    <article class="survey-card">
        <section class="info-card" aria-label="Student information">
            <h2><i class="fas fa-user-graduate" aria-hidden="true"></i> Student information</h2>
            <dl class="info-row">
                <div><dt>Name</dt><dd><?= escape_html($student['full_name']) ?></dd></div>
                <div><dt>Reg ID</dt><dd><?= escape_html($student['reg_number']) ?></dd></div>
                <div><dt>Course</dt><dd><?= escape_html($student['course']) ?></dd></div>
                <div><dt>Batch</dt><dd><?= escape_html($student['batch']) ?></dd></div>
                <div><dt>Academic year</dt><dd><?= escape_html($student['academic_year']) ?></dd></div>
            </dl>
        </section>

        <div class="progress-block">
            <div class="progress-label"><span>Overall progress</span><span><?= (int) $progress ?>%</span></div>
            <div class="progress-track" role="progressbar" aria-valuenow="<?= (int) $progress ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Overall progress">
                <div class="progress-fill" style="--progress: <?= (int) $progress ?>%"></div>
            </div>
        </div>

        <form method="post" class="question-form" id="questionForm" data-current="<?= $current === null ? '' : escape_html((string) $current) ?>">
            <?= csrf_field() ?>
            <fieldset>
                <legend class="question-text"><?= (int) $q ?>. <?= escape_html($questionText) ?></legend>
                <div class="options">
                    <?php foreach ($options as $value => $label): ?>
                        <label class="option-item">
                            <input type="radio" name="answer" value="<?= (int) $value ?>" <?= ($current !== null && (int) $current === (int) $value) ? 'checked' : '' ?> required>
                            <span class="option-radio" aria-hidden="true"></span>
                            <span class="option-value"><?= (int) $value ?></span>
                            <span class="option-label"><?= escape_html($label) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <div class="nav-buttons">
                <div>
                    <?php if ($showPrev): ?>
                        <button type="submit" name="save_previous" value="1" class="btn btn-secondary" formnovalidate>
                            <i class="fas fa-arrow-left" aria-hidden="true"></i> <?= escape_html($prevLabel) ?>
                        </button>
                    <?php endif; ?>
                </div>
                <button type="submit" name="save_next" value="1" class="btn btn-primary" id="nextBtn" <?= $current === null ? 'disabled' : '' ?>>
                    <?= escape_html($nextLabel) ?> <i class="fas fa-arrow-right" aria-hidden="true"></i>
                </button>
            </div>
        </form>
    </article>
</div>
<?php require dirname(__DIR__) . '/footer.php'; ?>
