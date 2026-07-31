<?php

declare(strict_types=1);

function successResponse(array $data = [], string $message = 'Success', int $statusCode = 200): void
{
    http_response_code($statusCode);

    echo json_encode([
        'success' => true,
        'message' => $message,
        'data' => $data,
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

function errorResponse(string $message = 'Error', int $statusCode = 400, array $errors = []): void
{
    http_response_code($statusCode);

    echo json_encode([
        'success' => false,
        'message' => $message,
        'errors' => $errors,
    ], JSON_UNESCAPED_UNICODE);

    exit;
}
