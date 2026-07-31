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

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if ($data === null || !isset($data['id'])) {
    errorResponse('شناسه دارو الزامی است', 400);
}

$id = (int) $data['id'];

if ($id <= 0) {
    errorResponse('شناسه دارو نامعتبر است', 400);
}

try {
    $database = new Database();
    $conn = $database->connect();

    // بررسی وجود دارو
    $existsStmt = $conn->prepare('SELECT name_fa, name, is_active FROM medicines WHERE id = ? LIMIT 1');
    $existsStmt->execute([$id]);
    $medicine = $existsStmt->fetch(PDO::FETCH_ASSOC);

    if (!$medicine) {
        errorResponse('دارو مورد نظر یافت نشد', 404);
    }

    // اگر قبلاً غیرفعال شده
    if ((int) $medicine['is_active'] === 0) {
        errorResponse('این دارو قبلاً حذف شده است', 400);
    }

    $stmt = $conn->prepare('UPDATE medicines SET is_active = 0 WHERE id = ?');
    $stmt->execute([$id]);

    successResponse(['id' => $id], 'دارو با موفقیت حذف شد');

} catch (Throwable $e) {
    error_log('Medicine soft delete error: ' . $e->getMessage());
    errorResponse('خطا در حذف دارو: ' . $e->getMessage(), 500);
}