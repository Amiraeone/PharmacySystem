<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    errorResponse('فقط درخواست GET مجاز است', 405);
}

requireAuth();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    errorResponse('شناسه دارو نامعتبر است', 400);
}

try {
    $database = new Database();
    $conn = $database->connect();

    $stmt = $conn->prepare('
        SELECT id, name, name_fa, generic_name, category
        FROM medicines
        WHERE id = ?
        LIMIT 1
    ');
    $stmt->execute([$id]);

    $medicine = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$medicine) {
        errorResponse('دارو پیدا نشد', 404);
    }

    successResponse([
        'medicine' => $medicine
    ], 'دارو دریافت شد');
} catch (Throwable $e) {
    errorResponse('خطا در دریافت دارو', 500);
}
