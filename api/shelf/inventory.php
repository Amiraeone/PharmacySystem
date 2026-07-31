<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    errorResponse('Only GET method is allowed', 405);
}
requireAuth();

$database = new Database();
$conn = $database->connect();

try {
    $sql = "
        SELECT
            m.id,
            m.name,
            m.name_fa,
            m.generic_name,
            m.category,
            m.threshold,
            m.shelf_capacity,
            si.quantity AS shelf_quantity,
            (m.shelf_capacity - si.quantity) AS missing_quantity
        FROM medicines m
        INNER JOIN shelf_inventory si ON m.id = si.medicine_id
        ORDER BY m.name ASC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

    successResponse($result, 'لیست داروهای موجود در قفسه با موفقیت دریافت شد');
} catch (PDOException $e) {
    errorResponse('خطا در دریافت اطلاعات قفسه‌ها: ' . $e->getMessage(), 500);
}