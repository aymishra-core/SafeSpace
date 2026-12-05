<?php

declare(strict_types=1);

/**
 * Failed sign-in counts for AI Safe Space Driven Analysis Production.
 * Stored in logs/login_attempts.json so the application keeps its three tables.
 * Five failures for the same email or the same IP within 15 minutes lock that key for 15 minutes.
 */

function login_throttle_path(): string
{
    return dirname(__DIR__) . '/logs/login_attempts.json';
}

function login_client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return is_string($ip) ? $ip : '';
}

/**
 * @param callable(array<string, mixed>): array{0: array<string, mixed>, 1: mixed} $fn
 */
function login_throttle_update(callable $fn): mixed
{
    $path = login_throttle_path();
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $fp = @fopen($path, 'c+');
    if ($fp === false) {
        return $fn([])[1];
    }
    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        return $fn([])[1];
    }
    $raw = stream_get_contents($fp);
    $data = json_decode(is_string($raw) ? $raw : '', true);
    if (!is_array($data)) {
        $data = [];
    }
    [$data, $result] = $fn($data);
    rewind($fp);
    ftruncate($fp, 0);
    fwrite($fp, json_encode($data));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return $result;
}

function login_throttle_blocked(string $email, string $ip): bool
{
    return (bool) login_throttle_update(static function (array $data) use ($email, $ip): array {
        $now = time();
        $blocked = false;
        foreach (['email:' . strtolower($email), 'ip:' . $ip] as $key) {
            $row = $data[$key] ?? null;
            if (is_array($row) && (int) ($row['until'] ?? 0) > $now) {
                $blocked = true;
            }
        }
        return [$data, $blocked];
    });
}

function login_throttle_fail(string $email, string $ip): void
{
    login_throttle_update(static function (array $data) use ($email, $ip): array {
        $now = time();
        foreach (['email:' . strtolower($email), 'ip:' . $ip] as $key) {
            $row = $data[$key] ?? [];
            $stamps = [];
            if (is_array($row) && isset($row['stamps']) && is_array($row['stamps'])) {
                foreach ($row['stamps'] as $stamp) {
                    if (is_int($stamp) && ($now - $stamp) < 900) {
                        $stamps[] = $stamp;
                    }
                }
            }
            $stamps[] = $now;
            $data[$key] = [
                'stamps' => $stamps,
                'until' => count($stamps) >= 5 ? $now + 900 : 0,
            ];
        }
        return [$data, null];
    });
}

function login_throttle_clear(string $email): void
{
    login_throttle_update(static function (array $data) use ($email): array {
        unset($data['email:' . strtolower($email)]);
        return [$data, null];
    });
}
