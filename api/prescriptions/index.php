<?php
declare(strict_types=1);
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../config/database.php';

requireAuth();

try {
    $database = new Database();
    $conn = $database->connect();

    $stmt = $conn->query("
        SELECT 
            p.*, 
            u.full_name as technician_name,
            (SELECT COUNT(*) FROM prescription_items WHERE prescription_id = p.id) as items_count
        FROM prescriptions p
        JOIN users u ON p.technician_id = u.id
        ORDER BY p.created_at DESC
    ");
    $prescriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    successResponse($prescriptions, 'لیست نسخه‌ها دریافت شد');
} catch (Throwable $e) {
    errorResponse('خطا: ' . $e->getMessage(), 500);
}