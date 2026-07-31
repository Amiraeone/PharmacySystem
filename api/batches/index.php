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

try {
    $database = new Database();
    $conn = $database->connect();

    $stmt = $conn->query('
        SELECT
            batches.id,
            batches.medicine_id,
            medicines.name AS medicine_name,
            medicines.name_fa,
            batches.batch_number,
            batches.quantity,
            batches.expiry_date
        FROM batches
        INNER JOIN medicines ON medicines.id = batches.medicine_id
        ORDER BY batches.id DESC
    ');

    $batches = $stmt->fetchAll(PDO::FETCH_ASSOC);

    successResponse([
        'batches' => $batches
    ], 'لیست بچ‌ها دریافت شد');
} catch (Throwable $e) {
    errorResponse('خطا در دریافت لیست بچ‌ها', 500);
}
