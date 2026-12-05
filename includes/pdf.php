<?php

declare(strict_types=1);

/**
 * @return list<string>
 */
function pdf_wrap(string $text, int $width = 90): array
{
    $text = trim(preg_replace('/\s+/', ' ', $text) ?? $text);
    if ($text === '') {
        return [''];
    }
    $lines = [];
    $current = '';
    foreach (explode(' ', $text) as $word) {
        $next = $current === '' ? $word : $current . ' ' . $word;
        if (strlen($next) > $width && $current !== '') {
            $lines[] = $current;
            $current = $word;
        } else {
            $current = $next;
        }
    }
    if ($current !== '') {
        $lines[] = $current;
    }
    return $lines === [] ? [''] : $lines;
}

function pdf_escape(string $text): string
{
    $text = str_replace(["\\", "(", ")"], ["\\\\", "\\(", "\\)"], $text);
    if (function_exists('iconv')) {
        $converted = iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
        if ($converted !== false) {
            return $converted;
        }
    }
    return preg_replace('/[^\x20-\x7E]/', '?', $text) ?? $text;
}

/**
 * @param list<string> $lines
 */
function pdf_bytes(array $lines): string
{
    $safe = [];
    foreach ($lines as $line) {
        $safe[] = pdf_escape($line);
    }
    if ($safe === []) {
        $safe[] = '';
    }
    $pages = array_chunk($safe, 46);
    $pageIds = [];
    $contentIds = [];
    $next = 4;
    foreach ($pages as $_page) {
        $pageIds[] = $next++;
        $contentIds[] = $next++;
    }

    $objects = [];
    $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
    $kids = implode(' ', array_map(static fn (int $id): string => $id . ' 0 R', $pageIds));
    $objects[2] = '<< /Type /Pages /Count ' . count($pages) . ' /Kids [' . $kids . '] >>';
    $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';

    foreach ($pages as $index => $pageLines) {
        $commands = ['BT', '/F1 10 Tf', '14 TL', '40 800 Td'];
        foreach ($pageLines as $lineIndex => $line) {
            if ($lineIndex > 0) {
                $commands[] = 'T*';
            }
            $commands[] = '(' . $line . ') Tj';
        }
        $commands[] = 'ET';
        $stream = implode("\n", $commands);
        $objects[$contentIds[$index]] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream";
        $objects[$pageIds[$index]] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents '
            . $contentIds[$index] . ' 0 R /Resources << /Font << /F1 3 0 R >> >> >>';
    }

    ksort($objects);
    $pdf = "%PDF-1.4\n";
    $offsets = [];
    foreach ($objects as $id => $body) {
        $offsets[$id] = strlen($pdf);
        $pdf .= $id . " 0 obj\n" . $body . "\nendobj\n";
    }
    $xref = strlen($pdf);
    $size = count($objects) + 1;
    $pdf .= "xref\n0 {$size}\n";
    $pdf .= "0000000000 65535 f \n";
    for ($id = 1; $id < $size; $id++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
    }
    $pdf .= "trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    return $pdf;
}

/**
 * @param list<string> $lines
 */
function pdf_download(string $filename, array $lines): void
{
    $bytes = pdf_bytes($lines);
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . (string) strlen($bytes));
    header('Cache-Control: private, max-age=0, must-revalidate');
    echo $bytes;
    exit;
}
