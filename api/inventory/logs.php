<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    errorResponse('فقط درخواست GET مجاز است', 405);
}

requireAuth();

try {
    $database = new Database();
    $conn = $database->connect();

    $medicineId = isset($_GET['medicine_id']) ? (int)$_GET['medicine_id'] : null;
    $action = isset($_GET['action']) ? $_GET['action'] : null;
    $location = isset($_GET['location']) ? $_GET['location'] : null;

    $query = "
        SELECT 
            l.id,
            l.action,
            l.location,
            l.quantity,
            l.previous_quantity,
            l.new_quantity,
            l.note,
            l.created_at,
            m.name as medicine_name,
            m.name_fa as medicine_name_fa,
            u.full_name as operator_name,
            b.batch_number
        FROM inventory_logs l
        JOIN medicines m ON l.medicine_id = m.id
        JOIN users u ON l.performed_by = u.id
        LEFT JOIN batches b ON l.batch_id = b.id
        WHERE 1=1
    ";

    $params = [];

    if ($medicineId) {
        $query .= " AND l.medicine_id = ?";
        $params[] = $medicineId;
    }
    if ($action) {
        $query .= " AND l.action = ?";
        $params[] = $action;
    }
    if ($location) {
        $query .= " AND l.location = ?";
        $params[] = $location;
    }

    $query .= " ORDER BY l.created_at DESC LIMIT 100";

    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    successResponse($logs, 'لیست لاگ‌های انبار با موفقیت دریافت شد');

} catch (Throwable $e) {
    errorResponse('خطا در دریافت لاگ‌ها: ' . $e->getMessage(), 500);
}
