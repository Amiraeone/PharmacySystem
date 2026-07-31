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

$currentUser = requireAuth();
$performedBy = (int) $currentUser['id'];
$data = getJsonInput();

if ($data === null) errorResponse('فرمت JSON نامعتبر است', 400);

$medicineId = (int) ($data['medicine_id'] ?? 0);
$quantityToTransfer = (int) ($data['quantity'] ?? 0);
$note = sanitizeString((string) ($data['note'] ?? 'انتقال از انبار به قفسه'));

if ($medicineId <= 0 || $quantityToTransfer <= 0) {
    errorResponse('شناسه دارو و تعداد باید مقادیر معتبر و بزرگتر از صفر باشند', 400);
}

try {
    $database = new Database();
    $conn = $database->connect();
    $conn->beginTransaction();

    // ۱. بررسی ظرفیت قفسه
    $shelfStmt = $conn->prepare('SELECT id, quantity FROM shelf_inventory WHERE medicine_id = ? FOR UPDATE');
    $shelfStmt->execute([$medicineId]);
    $shelfRow = $shelfStmt->fetch(PDO::FETCH_ASSOC);
    
    $currentShelfQty = $shelfRow ? (int)$shelfRow['quantity'] : 0;
    
    $capStmt = $conn->prepare('SELECT shelf_capacity FROM medicines WHERE id = ?');
    $capStmt->execute([$medicineId]);
    $capacity = (int) $capStmt->fetchColumn();

    if ($currentShelfQty + $quantityToTransfer > $capacity) {
        $conn->rollBack();
        errorResponse('ظرفیت قفسه کافی نیست. فضای خالی: ' . ($capacity - $currentShelfQty), 400);
    }

    // ۲. بررسی مجموع موجودی انبار
    $totalStockStmt = $conn->prepare('SELECT SUM(quantity) as total FROM batches WHERE medicine_id = ?');
    $totalStockStmt->execute([$medicineId]);
    $totalWarehouse = (int) $totalStockStmt->fetchColumn();

    if ($totalWarehouse < $quantityToTransfer) {
        $conn->rollBack();
        errorResponse('موجودی کل انبار کافی نیست. موجودی فعلی: ' . $totalWarehouse, 400);
    }

    // ۳. دریافت بچ‌ها مرتب شده بر اساس تاریخ انقضا (FIFO)
    $batchesStmt = $conn->prepare('SELECT id, quantity FROM batches WHERE medicine_id = ? AND quantity > 0 ORDER BY expiry_date ASC, id ASC FOR UPDATE');
    $batchesStmt->execute([$medicineId]);
    $batches = $batchesStmt->fetchAll(PDO::FETCH_ASSOC);

    $remainingToTransfer = $quantityToTransfer;

    // ۴. کسر از بچ‌ها به ترتیب اولویت
    foreach ($batches as $batch) {
        if ($remainingToTransfer <= 0) break;

        $deductFromThisBatch = min($batch['quantity'], $remainingToTransfer);
        
        $updateBatch = $conn->prepare('UPDATE batches SET quantity = quantity - ? WHERE id = ?');
        $updateBatch->execute([$deductFromThisBatch, $batch['id']]);

        $logStmt = $conn->prepare('
            INSERT INTO inventory_logs (medicine_id, batch_id, location, action, quantity, previous_quantity, new_quantity, note, performed_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $logStmt->execute([
            $medicineId, $batch['id'], 'warehouse', 'transfer_to_shelf', 
            $deductFromThisBatch, $batch['quantity'], $batch['quantity'] - $deductFromThisBatch, 
            $note, $performedBy
        ]);

        $remainingToTransfer -= $deductFromThisBatch;
    }

    // ۵. به‌روزرسانی قفسه
    $newShelfQty = $currentShelfQty + $quantityToTransfer;
    if ($shelfRow) {
        $updateShelf = $conn->prepare('UPDATE shelf_inventory SET quantity = ?, last_updated = NOW() WHERE id = ?');
        $updateShelf->execute([$newShelfQty, $shelfRow['id']]);
    } else {
        $insertShelf = $conn->prepare('INSERT INTO shelf_inventory (medicine_id, quantity) VALUES (?, ?)');
        $insertShelf->execute([$medicineId, $newShelfQty]);
    }

    $conn->commit();
    successResponse(['transferred' => $quantityToTransfer, 'new_shelf_qty' => $newShelfQty], 'انتقال به قفسه با موفقیت و به‌صورت هوشمند (FIFO) انجام شد');

} catch (Throwable $e) {
    if (isset($conn) && $conn->inTransaction()) $conn->rollBack();
    errorResponse('خطا در عملیات انتقال: ' . $e->getMessage(), 500);
}