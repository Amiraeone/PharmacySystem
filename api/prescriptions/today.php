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

    $stmt = $conn->prepare("
        SELECT
            p.id,
            p.prescription_number,
            p.patient_name,
            p.prescription_date,
            p.total_amount,
            p.created_at,
            u.id AS technician_id,
            u.full_name AS technician_name
        FROM prescriptions p
        JOIN users u ON p.technician_id = u.id
        WHERE DATE(p.prescription_date) = CURDATE()
        ORDER BY p.created_at DESC
    ");
    $stmt->execute();

    $prescriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $countStmt = $conn->prepare("
        SELECT
            COUNT(*) AS total_prescriptions,
            COALESCE(SUM(total_amount), 0) AS total_sales
        FROM prescriptions
        WHERE DATE(prescription_date) = CURDATE()
    ");
    $countStmt->execute();
    $stats = $countStmt->fetch(PDO::FETCH_ASSOC);

    successResponse([
        'date' => date('Y-m-d'),
        'total_prescriptions' => (int) ($stats['total_prescriptions'] ?? 0),
        'total_sales' => (float) ($stats['total_sales'] ?? 0),
        'items' => $prescriptions
    ], 'نسخه‌های امروز با موفقیت دریافت شد');
} catch (Throwable $e) {
    errorResponse('خطا در دریافت نسخه‌های امروز: ' . $e->getMessage(), 500);
}
