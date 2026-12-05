<?php

declare(strict_types=1);

/**
 * @var array{
 *   icon: string,
 *   title: string,
 *   subtitle: string,
 *   paragraphs: array<int, string>,
 *   scale_title: string,
 *   scale: array<int|string, string>,
 *   notes: array<int, string>,
 *   warning: string,
 *   action: string,
 *   button: string
 * } $instruction
 */

require dirname(__DIR__) . '/header.php';
?>
<div class="card-wrap">
    <article class="panel">
        <div class="panel-icon"><i class="fas <?= escape_html($instruction['icon']) ?>" aria-hidden="true"></i></div>
        <h1><?= escape_html($instruction['title']) ?></h1>
        <p class="lede"><?= escape_html($instruction['subtitle']) ?></p>

        <div class="prose">
            <?php foreach ($instruction['paragraphs'] as $paragraph): ?>
                <p><?= $paragraph ?></p>
            <?php endforeach; ?>
        </div>

        <?php if ($instruction['scale'] !== []): ?>
            <div class="scale-box">
                <h2><?= escape_html($instruction['scale_title']) ?></h2>
                <?php foreach ($instruction['scale'] as $number => $label): ?>
                    <div class="scale-item"><span><?= escape_html((string) $number) ?></span><span><?= escape_html($label) ?></span></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($instruction['notes'] !== []): ?>
            <div class="prose note-box">
                <?php foreach ($instruction['notes'] as $note): ?>
                    <p><?= $note ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($instruction['warning'] !== ''): ?>
            <p class="warning-box"><?= $instruction['warning'] ?></p>
        <?php endif; ?>

        <a class="btn btn-primary btn-block" href="<?= escape_html($instruction['action']) ?>"><?= escape_html($instruction['button']) ?></a>
    </article>
</div>
<?php require dirname(__DIR__) . '/footer.php'; ?>
