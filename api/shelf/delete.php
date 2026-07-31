<?php
declare(strict_types=1);
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('فقط درخواست POST مجاز است', 405);
}

requireAdmin();

$data = json_decode(file_get_contents('php://input'), true);
$medicineId = (int) ($data['medicine_id'] ?? 0);

if ($medicineId <= 0) {
    errorResponse('شناسه دارو نامعتبر است', 400);
}

try {
    $database = new Database();
    $conn = $database->connect();
    $conn->beginTransaction();

    // بررسی وجود دارو در قفسه
    $checkStmt = $conn->prepare('SELECT quantity FROM shelf_inventory WHERE medicine_id = ?');
    $checkStmt->execute([$medicineId]);
    $shelfItem = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if (!$shelfItem) {
        $conn->rollBack();
        errorResponse('این دارو در قفسه وجود ندارد', 404);
    }

    $previousQty = (int) $shelfItem['quantity'];

    // حذف رکورد از shelf_inventory
    $deleteStmt = $conn->prepare('DELETE FROM shelf_inventory WHERE medicine_id = ?');
    $deleteStmt->execute([$medicineId]);

    // ثبت لاگ
    $userId = $_SESSION['user']['id'];
    $logStmt = $conn->prepare('
        INSERT INTO inventory_logs 
        (medicine_id, batch_id, location, action, quantity, previous_quantity, new_quantity, note, performed_by) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ');
    
    $logStmt->execute([
        $medicineId,
        null,
        'shelf',
        'delete_from_shelf',
        $previousQty,
        $previousQty,
        0,
        'حذف کامل دارو از قفسه',
        $userId
    ]);

    $conn->commit();

    successResponse([
        'medicine_id' => $medicineId,
        'deleted_quantity' => $previousQty
    ], 'دارو با موفقیت از قفسه حذف شد');

} catch (Throwable $e) {
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log('Delete from shelf error: ' . $e->getMessage());
    errorResponse('خطا در حذف دارو از قفسه', 500);
}