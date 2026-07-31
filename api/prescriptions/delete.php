<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('فقط درخواست POST مجاز است', 405);
}

$currentUser = requireAuth();
$performedBy = (int) $currentUser['id'];

$input = json_decode(file_get_contents('php://input'), true);
$prescriptionId = (int) ($input['id'] ?? 0);

if ($prescriptionId <= 0) {
    errorResponse('شناسه نسخه نامعتبر است', 400);
}

try {
    $database = new Database();
    $conn = $database->connect();
    $conn->beginTransaction();

    $prescriptionStmt = $conn->prepare("
        SELECT id, prescription_number
        FROM prescriptions
        WHERE id = ?
        LIMIT 1
    ");
    $prescriptionStmt->execute([$prescriptionId]);
    $prescription = $prescriptionStmt->fetch(PDO::FETCH_ASSOC);

    if (!$prescription) {
        $conn->rollBack();
        errorResponse('نسخه پیدا نشد', 404);
    }

    $itemsStmt = $conn->prepare("
        SELECT id, medicine_id, quantity
        FROM prescription_items
        WHERE prescription_id = ?
        ORDER BY id ASC
    ");
    $itemsStmt->execute([$prescriptionId]);
    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($items)) {
        $deletePrescriptionStmt = $conn->prepare("DELETE FROM prescriptions WHERE id = ?");
        $deletePrescriptionStmt->execute([$prescriptionId]);

        $conn->commit();
        successResponse(null, 'نسخه بدون آیتم با موفقیت حذف شد');
    }

    foreach ($items as $item) {
        $medicineId = (int) $item['medicine_id'];
        $restoreQty = (int) $item['quantity'];

        $shelfStmt = $conn->prepare("
            SELECT id, quantity
            FROM shelf_inventory
            WHERE medicine_id = ?
            FOR UPDATE
        ");
        $shelfStmt->execute([$medicineId]);
        $shelf = $shelfStmt->fetch(PDO::FETCH_ASSOC);

        if ($shelf) {
            $previousQty = (int) $shelf['quantity'];
            $newQty = $previousQty + $restoreQty;

            $updateShelfStmt = $conn->prepare("
                UPDATE shelf_inventory
                SET quantity = ?
                WHERE id = ?
            ");
            $updateShelfStmt->execute([$newQty, (int) $shelf['id']]);
        } else {
            $previousQty = 0;
            $newQty = $restoreQty;

            $insertShelfStmt = $conn->prepare("
                INSERT INTO shelf_inventory (medicine_id, quantity)
                VALUES (?, ?)
            ");
            $insertShelfStmt->execute([$medicineId, $restoreQty]);
        }

        $logStmt = $conn->prepare("
            INSERT INTO inventory_logs
            (medicine_id, location, action, quantity, previous_quantity, new_quantity, note, performed_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $logStmt->execute([
            $medicineId,
            'shelf',
            'add',
            $restoreQty,
            $previousQty,
            $newQty,
            'بازگشت موجودی به قفسه بابت حذف نسخه شماره: ' . $prescription['prescription_number'],
            $performedBy
        ]);

    }

    $deleteItemsStmt = $conn->prepare("DELETE FROM prescription_items WHERE prescription_id = ?");
    $deleteItemsStmt->execute([$prescriptionId]);

    $deletePrescriptionStmt = $conn->prepare("DELETE FROM prescriptions WHERE id = ?");
    $deletePrescriptionStmt->execute([$prescriptionId]);

    $conn->commit();

    successResponse(null, 'نسخه با موفقیت حذف شد و موجودی به قفسه برگشت');
} catch (Throwable $e) {
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }

    errorResponse('خطا در حذف نسخه: ' . $e->getMessage(), 500);
}
