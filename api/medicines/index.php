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

    $stmt = $conn->query('
        SELECT 
            m.id, 
            m.name, 
            m.name_fa, 
            m.generic_name, 
            m.category, 
            m.unit,
            m.price, 
            m.threshold, 
            m.shelf_capacity,
            COALESCE(si.quantity, 0) AS shelf_stock
        FROM medicines m
        LEFT JOIN shelf_inventory si ON m.id = si.medicine_id
        WHERE m.is_active = 1
        ORDER BY m.id DESC
    ');

    $medicines = $stmt->fetchAll(PDO::FETCH_ASSOC);

    successResponse([
        'medicines' => $medicines
    ], 'لیست داروها دریافت شد');
} catch (Throwable $e) {
    errorResponse('خطا در دریافت لیست داروها', 500);
}