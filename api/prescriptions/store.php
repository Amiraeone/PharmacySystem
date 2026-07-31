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

$patientName = sanitizeString((string) ($data['patient_name'] ?? ''));
$patientNationalId = sanitizeString((string) ($data['patient_national_id'] ?? ''));
$items = $data['items'] ?? [];

if (empty($patientName) || empty($patientNationalId) || empty($items) || !is_array($items)) {
    errorResponse('اطلاعات نسخه، کد ملی بیمار یا لیست داروها ناقص است', 400);
}

if (!preg_match('/^\d{10}$/', $patientNationalId)) {
    errorResponse('کد ملی بیمار باید ۱۰ رقم باشد', 400);
}


try {
    $database = new Database();
    $conn = $database->connect();
    $conn->beginTransaction();

    $stmt = $conn->prepare('
        INSERT INTO prescriptions (
    prescription_number,
    patient_name,
    patient_national_id,
    technician_id,
    prescription_date,
    total_amount
)
VALUES (?, ?, ?, ?, CURDATE(), ?)
    ');
    $stmt->execute(['TEMP', $patientName, $patientNationalId, $performedBy, 0]);
    $prescriptionId = (int) $conn->lastInsertId();

    // تولید شماره نسخه یکتا (مثلاً RX-100) و آپدیت آن
    $prescriptionNumber = "RX-" . $prescriptionId;
    $updateNum = $conn->prepare('UPDATE prescriptions SET prescription_number = ? WHERE id = ?');
    $updateNum->execute([$prescriptionNumber, $prescriptionId]);

    $totalAmount = 0;
    $responseItems = [];

    //  پردازش داروها
    foreach ($items as $item) {
        $medicineId = (int) $item['medicine_id'];
        $qtyNeeded = (int) $item['quantity'];

        $medStmt = $conn->prepare('SELECT name, price FROM medicines WHERE id = ?');
        $medStmt->execute([$medicineId]);
        $medicineData = $medStmt->fetch(PDO::FETCH_ASSOC);

        if (!$medicineData) {
            throw new Exception("دارو با کد $medicineId یافت نشد.");
        }

        $unitPrice = (int) $medicineData['price'];
        $subtotal = $qtyNeeded * $unitPrice;
        $totalAmount += $subtotal;

        // ببررسی موجودی قفسه
        $shelfStmt = $conn->prepare('SELECT id, quantity FROM shelf_inventory WHERE medicine_id = ? FOR UPDATE');
        $shelfStmt->execute([$medicineId]);
        $shelfRow = $shelfStmt->fetch(PDO::FETCH_ASSOC);

        if (!$shelfRow || (int) $shelfRow['quantity'] < $qtyNeeded) {
            throw new Exception("موجودی دارو ({$medicineData['name']}) در قفسه کافی نیست.");
        }

        $previousQty = (int) $shelfRow['quantity'];
        $newQty = $previousQty - $qtyNeeded;

        // بروزرسانی قفسه
        $updateShelf = $conn->prepare('UPDATE shelf_inventory SET quantity = ? WHERE id = ?');
        $updateShelf->execute([$newQty, (int) $shelfRow['id']]);

        // ثبت آیتم نسخه
        $itemStmt = $conn->prepare('
            INSERT INTO prescription_items (prescription_id, medicine_id, quantity, unit_price, subtotal)
            VALUES (?, ?, ?, ?, ?)
        ');
        $itemStmt->execute([$prescriptionId, $medicineId, $qtyNeeded, $unitPrice, $subtotal]);

        // ثبت لاگ
        $logStmt = $conn->prepare('
            INSERT INTO inventory_logs (medicine_id, location, action, quantity, previous_quantity, new_quantity, note, performed_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $logStmt->execute([$medicineId, 'shelf', 'sale', $qtyNeeded, $previousQty, $newQty, "ثبت نسخه: $prescriptionNumber", $performedBy]);

        $responseItems[] = [
            'medicine_name' => $medicineData['name'],
            'quantity' => $qtyNeeded,
            'unit_price' => $unitPrice,
            'subtotal' => $subtotal
        ];
    }

    // آپدیت مبلغ کل نهایی در جدول اصلی
    $updateTotal = $conn->prepare('UPDATE prescriptions SET total_amount = ? WHERE id = ?');
    $updateTotal->execute([$totalAmount, $prescriptionId]);

    $conn->commit();

    // پاسخ کامل جهت نمایش در مودال چاپ
    successResponse([
        'prescription' => [
            'id' => $prescriptionId,
            'prescription_number' => $prescriptionNumber,
            'patient_name' => $patientName,
            'patient_national_id' => $patientNationalId,    
            'prescription_date' => date('Y-m-d'),
            'total_amount' => $totalAmount,
            'items' => $responseItems
        ]
    ], 'نسخه با موفقیت ثبت شد');

} catch (Throwable $e) {
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }
    errorResponse($e->getMessage(), 400);
}
