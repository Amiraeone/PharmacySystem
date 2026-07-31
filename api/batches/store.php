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
$quantity = (int) ($data['quantity'] ?? 0);
$expiryDate = sanitizeString((string) ($data['expiry_date'] ?? ''));
$supplier = sanitizeString((string) ($data['supplier'] ?? ''));

if ($medicineId <= 0) {
    errorResponse('شناسه دارو نامعتبر است', 400);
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

    $medicineStmt = $conn->prepare('SELECT id, name, name_fa FROM medicines WHERE id = ? LIMIT 1');
    $medicineStmt->execute([$medicineId]);
    $medicine = $medicineStmt->fetch(PDO::FETCH_ASSOC);

    if (!$medicine) {
        errorResponse('دارو پیدا نشد', 404);
    }

    $stmt = $conn->prepare('
        INSERT INTO batches (medicine_id, quantity, expiry_date, supplier)
        VALUES (?, ?, ?, ?)
    ');
    $stmt->execute([
        $medicineId,
        $quantity,
        $expiryDate,
        $supplier ?: null
    ]);

    $batchId = (int) $conn->lastInsertId();

    $batchNumber = 'B-' . $medicineId . '-' . $batchId;
    
    $updateStmt = $conn->prepare('UPDATE batches SET batch_number = ? WHERE id = ?');
    $updateStmt->execute([$batchNumber, $batchId]);

    successResponse([
        'batch' => [
            'id' => $batchId,
            'medicine_id' => $medicineId,
            'medicine_name' => $medicine['name_fa'] ?: $medicine['name'],
            'batch_number' => $batchNumber,
            'quantity' => $quantity,
            'expiry_date' => $expiryDate,
            'supplier' => $supplier ?: '-',
            'created_at' => date('Y-m-d H:i:s'),
        ]
    ], 'بچ جدید با موفقیت ثبت شد', 201);
} catch (Throwable $e) {
    errorResponse('خطا در ثبت بچ: ' . $e->getMessage(), 500);
}