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

$currentUser = requireAdmin();
$performedBy = (int) $currentUser['id'];

$data = getJsonInput();

if ($data === null) {
    errorResponse('فرمت JSON نامعتبر است', 400);
}

$medicineId = (int) ($data['medicine_id'] ?? 0);
$quantity = (int) ($data['quantity'] ?? 0);
$note = sanitizeString((string) ($data['note'] ?? ''));

if ($medicineId <= 0) {
    errorResponse('شناسه دارو نامعتبر است', 400);
}

if ($quantity <= 0) {
    errorResponse('مقدار کسر باید بزرگتر از صفر باشد', 400);
}

try {
    $database = new Database();
    $conn = $database->connect();
    $conn->beginTransaction();

    $medicineStmt = $conn->prepare('SELECT id, name FROM medicines WHERE id = ? LIMIT 1');
    $medicineStmt->execute([$medicineId]);
    $medicine = $medicineStmt->fetch(PDO::FETCH_ASSOC);

    if (!$medicine) {
        $conn->rollBack();
        errorResponse('دارو پیدا نشد', 404);
    }

    $shelfStmt = $conn->prepare('
        SELECT id, quantity
        FROM shelf_inventory
        WHERE medicine_id = ?
        LIMIT 1
        FOR UPDATE
    ');
    $shelfStmt->execute([$medicineId]);
    $shelfRow = $shelfStmt->fetch(PDO::FETCH_ASSOC);

    if (!$shelfRow) {
        $conn->rollBack();
        errorResponse('این دارو در قفسه موجود نیست', 404);
    }

    $previousQuantity = (int) $shelfRow['quantity'];

    if ($quantity > $previousQuantity) {
        $conn->rollBack();
        errorResponse('موجودی کافی نیست', 400);
    }

    $newQuantity = $previousQuantity - $quantity;

    $updateShelfStmt = $conn->prepare('
        UPDATE shelf_inventory
        SET quantity = ?, last_updated = NOW()
        WHERE id = ?
    ');
    $updateShelfStmt->execute([$newQuantity, $shelfRow['id']]);

    $logStmt = $conn->prepare('
        INSERT INTO inventory_logs
        (medicine_id, batch_id, location, action, quantity, previous_quantity, new_quantity, note, performed_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $logStmt->execute([
        $medicineId,
        null,
        'shelf',
        'manual_deduct',
        $quantity,
        $previousQuantity,
        $newQuantity,
        $note !== '' ? $note : 'کسر دستی از قفسه',
        $performedBy
    ]);

    $conn->commit();

    successResponse([
        'medicine_id' => $medicineId,
        'medicine_name' => $medicine['name'],
        'deducted_quantity' => $quantity,
        'previous_quantity' => $previousQuantity,
        'new_quantity' => $newQuantity
    ], 'کسر موجودی با موفقیت انجام شد');
} catch (Throwable $e) {
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }

    errorResponse('خطا در کسر موجودی', 500);
}
