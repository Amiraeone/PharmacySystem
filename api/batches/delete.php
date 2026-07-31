<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/validator.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('فقط درخواست POST مجاز است', 405);
}

requireAdmin();

$data = getJsonInput();

if ($data === null) {
    errorResponse('فرمت JSON نامعتبر است', 400);
}

$id = (int) ($data['id'] ?? 0);

if ($id <= 0) {
    errorResponse('شناسه بچ نامعتبر است', 400);
}

try {
    $database = new Database();
    $conn = $database->connect();

    $stmt = $conn->prepare('SELECT id FROM batches WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);

    if (!$stmt->fetch()) {
        errorResponse('بچ پیدا نشد', 404);
    }

    $deleteStmt = $conn->prepare('DELETE FROM batches WHERE id = ?');
    $deleteStmt->execute([$id]);

    successResponse([], 'بچ با موفقیت حذف شد');
} catch (PDOException $e) {
    errorResponse('این بچ به اطلاعات دیگر متصل است و قابل حذف نیست', 409);
} catch (Throwable $e) {
    errorResponse('خطا در حذف بچ', 500);
}
