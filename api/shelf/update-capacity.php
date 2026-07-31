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

$medicineId = (int) ($data['medicine_id'] ?? 0);
$newCapacity = (int) ($data['shelf_capacity'] ?? 0);

if ($medicineId <= 0) {
    errorResponse('شناسه دارو نامعتبر است', 400);
}

if ($newCapacity < 0) {
    errorResponse('ظرفیت قفسه نمی‌تواند منفی باشد', 400);
}

try {
    $database = new Database();
    $conn = $database->connect();

    // بررسی وجود دارو
    $checkStmt = $conn->prepare('SELECT id FROM medicines WHERE id = ? LIMIT 1');
    $checkStmt->execute([$medicineId]);
    if (!$checkStmt->fetch()) {
        errorResponse('دارو یافت نشد', 404);
    }

    // به‌روزرسانی ظرفیت قفسه
    $stmt = $conn->prepare('UPDATE medicines SET shelf_capacity = ? WHERE id = ?');
    $stmt->execute([$newCapacity, $medicineId]);

    successResponse(['shelf_capacity' => $newCapacity], 'ظرفیت قفسه با موفقیت به‌روزرسانی شد');
} catch (Throwable $e) {
    error_log('Update capacity error: ' . $e->getMessage());
    errorResponse('خطا در به‌روزرسانی ظرفیت قفسه', 500);
}   