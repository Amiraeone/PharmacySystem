<?php

declare(strict_types=1);


function generateCsrfToken(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}


function validateCsrfToken(?string $token): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (
        empty($_SESSION['csrf_token']) ||
        !is_string($_SESSION['csrf_token']) ||
        $token === null ||
        $token === ''
    ) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}


function refreshCsrfToken(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    return $_SESSION['csrf_token'];
}


function rateLimit(string $key, int $limit = 60, int $timeWindow = 60): bool
{
    if ($limit < 1 || $timeWindow < 1) {
        return false;
    }

    $safeKey = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $key);
    $filename = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rate_limit_' . $safeKey . '.json';
    $currentTime = time();

    $data = [
        'requests' => 0,
        'first_request' => $currentTime,
    ];

    if (file_exists($filename)) {
        $raw = file_get_contents($filename);
        $decoded = json_decode($raw ?: '', true);

        if (
            is_array($decoded) &&
            isset($decoded['requests'], $decoded['first_request']) &&
            is_numeric($decoded['requests']) &&
            is_numeric($decoded['first_request'])
        ) {
            $data['requests'] = (int) $decoded['requests'];
            $data['first_request'] = (int) $decoded['first_request'];
        }
    }

    if (($currentTime - $data['first_request']) >= $timeWindow) {
        $data = [
            'requests' => 1,
            'first_request' => $currentTime,
        ];

        file_put_contents($filename, json_encode($data, JSON_UNESCAPED_UNICODE));

        return true;
    }

    if ($data['requests'] >= $limit) {
        return false;
    }

    $data['requests']++;

    file_put_contents($filename, json_encode($data, JSON_UNESCAPED_UNICODE));

    return true;
}
