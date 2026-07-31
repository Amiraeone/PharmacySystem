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
$medicineId = (int) ($data['medicine_id'] ?? 0);
$batchNumber = sanitizeString((string) ($data['batch_number'] ?? ''));
$quantity = (int) ($data['quantity'] ?? 0);
$expiryDate = sanitizeString((string) ($data['expiry_date'] ?? ''));

if ($id <= 0) {
    errorResponse('شناسه بچ نامعتبر است', 400);
}

if ($medicineId <= 0) {
    errorResponse('شناسه دارو نامعتبر است', 400);
}

if ($batchNumber === '') {
    errorResponse('شماره بچ الزامی است', 400);
}

if ($quantity <= 0) {
    errorResponse('تعداد باید بیشتر از صفر باشد', 400);
}

if ($expiryDate === '') {
    errorResponse('تاریخ انقضا الزامی است', 400);
}

$date = DateTime::createFromFormat('Y-m-d', $expiryDate);
if (!$date || $date->format('Y-m-d') !== $expiryDate) {
    errorResponse('فرمت تاریخ انقضا باید به صورت Y-m-d باشد', 400);
}

try {
    $database = new Database();
    $conn = $database->connect();

    $batchStmt = $conn->prepare('SELECT id FROM batches WHERE id = ? LIMIT 1');
    $batchStmt->execute([$id]);

    if (!$batchStmt->fetch()) {
        errorResponse('بچ پیدا نشد', 404);
    }

    $medicineStmt = $conn->prepare('SELECT id FROM medicines WHERE id = ? LIMIT 1');
    $medicineStmt->execute([$medicineId]);

    if (!$medicineStmt->fetch()) {
        errorResponse('دارو پیدا نشد', 404);
    }

    $duplicateStmt = $conn->prepare('
        SELECT id
        FROM batches
        WHERE medicine_id = ? AND batch_number = ? AND id != ?
        LIMIT 1
    ');
    $duplicateStmt->execute([$medicineId, $batchNumber, $id]);

    if ($duplicateStmt->fetch()) {
        errorResponse('این شماره بچ برای این دارو قبلا ثبت شده است', 409);
    }

    $stmt = $conn->prepare('
        UPDATE batches
        SET medicine_id = ?, batch_number = ?, quantity = ?, expiry_date = ?
        WHERE id = ?
    ');
    $stmt->execute([
        $medicineId,
        $batchNumber,
        $quantity,
        $expiryDate,
        $id
    ]);

    successResponse([
        'batch' => [
            'id' => $id,
            'medicine_id' => $medicineId,
            'batch_number' => $batchNumber,
            'quantity' => $quantity,
            'expiry_date' => $expiryDate
        ]
    ], 'بچ با موفقیت ویرایش شد');
} catch (Throwable $e) {
    errorResponse('خطا در ویرایش بچ', 500);
}
