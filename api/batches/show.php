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

if (!$id || $id <= 0) {
    errorResponse('شناسه بچ نامعتبر است', 400);
}

try {
    $database = new Database();
    $conn = $database->connect();

    $stmt = $conn->prepare('
        SELECT
            batches.id,
            batches.medicine_id,
            medicines.name AS medicine_name,
            medicines.name_fa,
            medicines.generic_name,
            medicines.category,
            batches.batch_number,
            batches.quantity,
            batches.expiry_date
        FROM batches
        INNER JOIN medicines ON medicines.id = batches.medicine_id
        WHERE batches.id = ?
        LIMIT 1
    ');
    $stmt->execute([$id]);

    $batch = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$batch) {
        errorResponse('بچ پیدا نشد', 404);
    }

    successResponse([
        'batch' => $batch
    ], 'اطلاعات بچ دریافت شد');
} catch (Throwable $e) {
    errorResponse('خطا در دریافت اطلاعات بچ', 500);
}
