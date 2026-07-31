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

if ($data === null) {
    errorResponse('فرمت JSON نامعتبر است', 400);
}

$prescriptionId = (int) ($data['id'] ?? 0);
$patientName = sanitizeString((string) ($data['patient_name'] ?? ''));
$prescriptionNumber = sanitizeString((string) ($data['prescription_number'] ?? ''));
$items = $data['items'] ?? [];

if ($prescriptionId <= 0) {
    errorResponse('شناسه نسخه نامعتبر است', 400);
}

if ($patientName === '' || $prescriptionNumber === '' || empty($items) || !is_array($items)) {
    errorResponse('اطلاعات نسخه یا آیتم‌ها ناقص است', 400);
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
    $existingPrescription = $prescriptionStmt->fetch(PDO::FETCH_ASSOC);

    if (!$existingPrescription) {
        $conn->rollBack();
        errorResponse('نسخه پیدا نشد', 404);
    }

    $oldItemsStmt = $conn->prepare("
        SELECT medicine_id, quantity
        FROM prescription_items
        WHERE prescription_id = ?
        ORDER BY id ASC
    ");
    $oldItemsStmt->execute([$prescriptionId]);
    $oldItems = $oldItemsStmt->fetchAll(PDO::FETCH_ASSOC);

    // برگرداندن موجودی آیتم‌های قبلی به قفسه
    foreach ($oldItems as $oldItem) {
        $medicineId = (int) $oldItem['medicine_id'];
        $restoreQty = (int) $oldItem['quantity'];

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

        $logRestoreStmt = $conn->prepare("
            INSERT INTO inventory_logs
            (medicine_id, location, action, quantity, previous_quantity, new_quantity, note, performed_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $logRestoreStmt->execute([
            $medicineId,
            'shelf',
            'return',
            $restoreQty,
            $previousQty,
            $newQty,
            'برگشت موجودی بابت ویرایش نسخه شماره: ' . $existingPrescription['prescription_number'],
            $performedBy
        ]);
    }

    // حذف آیتم‌های قدیمی تا آیتم‌های جدید جایگزین شوند
    $deleteItemsStmt = $conn->prepare("
        DELETE FROM prescription_items
        WHERE prescription_id = ?
    ");
    $deleteItemsStmt->execute([$prescriptionId]);

    // مرحله 2: ثبت آیتم‌های جدید و کسر دوباره از قفسه
    $totalAmount = 0;

    foreach ($items as $item) {
        $medicineId = (int) ($item['medicine_id'] ?? 0);
        $quantity = (int) ($item['quantity'] ?? 0);
        $unitPrice = (int) ($item['unit_price'] ?? 0);

        if ($medicineId <= 0 || $quantity <= 0 || $unitPrice < 0) {
            $conn->rollBack();
            errorResponse('یکی از آیتم‌های نسخه نامعتبر است', 400);
        }

        $subtotal = $quantity * $unitPrice;
        $totalAmount += $subtotal;

        $shelfStmt = $conn->prepare("
            SELECT id, quantity
            FROM shelf_inventory
            WHERE medicine_id = ?
            FOR UPDATE
        ");
        $shelfStmt->execute([$medicineId]);
        $shelf = $shelfStmt->fetch(PDO::FETCH_ASSOC);

        if (!$shelf || (int) $shelf['quantity'] < $quantity) {
            $conn->rollBack();
            errorResponse('موجودی دارو با شناسه ' . $medicineId . ' کافی نیست', 400);
        }

        $previousQty = (int) $shelf['quantity'];
        $newQty = $previousQty - $quantity;

        $updateShelfStmt = $conn->prepare("
            UPDATE shelf_inventory
            SET quantity = ?
            WHERE id = ?
        ");
        $updateShelfStmt->execute([$newQty, (int) $shelf['id']]);

        $insertItemStmt = $conn->prepare("
            INSERT INTO prescription_items
            (prescription_id, medicine_id, quantity, unit_price, subtotal)
            VALUES (?, ?, ?, ?, ?)
        ");
        $insertItemStmt->execute([
            $prescriptionId,
            $medicineId,
            $quantity,
            $unitPrice,
            $subtotal
        ]);

        $logDeductStmt = $conn->prepare("
            INSERT INTO inventory_logs
            (medicine_id, location, action, quantity, previous_quantity, new_quantity, note, performed_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $logDeductStmt->execute([
            $medicineId,
            'shelf',
            'sale',
            $quantity,
            $previousQty,
            $newQty,
            'کسر موجودی بابت ویرایش نسخه شماره: ' . $prescriptionNumber,
            $performedBy
        ]);
    }

    $updatePrescriptionStmt = $conn->prepare("
        UPDATE prescriptions
        SET prescription_number = ?, patient_name = ?, total_amount = ?
        WHERE id = ?
    ");
    $updatePrescriptionStmt->execute([
        $prescriptionNumber,
        $patientName,
        $totalAmount,
        $prescriptionId
    ]);

    $conn->commit();

    successResponse([
        'id' => $prescriptionId,
        'total_amount' => $totalAmount
    ], 'نسخه با موفقیت ویرایش شد');
} catch (Throwable $e) {
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }

    errorResponse('خطا در ویرایش نسخه: ' . $e->getMessage(), 500);
}
