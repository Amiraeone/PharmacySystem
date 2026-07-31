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

$type = isset($_GET['type']) ? trim((string) $_GET['type']) : '';

if (!in_array($type, ['expiring', 'expired'], true)) {
    errorResponse('پارامتر type باید expiring یا expired باشد', 400);
}

$expiryAlertDays = 30;

try {
    $database = new Database();
    $conn = $database->connect();

    if ($type === 'expiring') {
        $stmt = $conn->prepare("
            SELECT
                b.id,
                b.medicine_id,
                b.batch_number,
                b.quantity,
                b.expiry_date,
                b.supplier,
                b.location,
                DATEDIFF(b.expiry_date, CURDATE()) AS days_left,
                m.name,
                m.name_fa,
                m.generic_name,
                m.category,
                m.price AS medicine_price,
                COALESCE(s.quantity, 0) AS shelf_quantity
            FROM batches b
            JOIN medicines m ON b.medicine_id = m.id
            LEFT JOIN shelf_inventory s ON s.medicine_id = b.medicine_id
            WHERE b.expiry_date IS NOT NULL
              AND b.expiry_date >= CURDATE()
              AND b.expiry_date <= DATE_ADD(CURDATE(), INTERVAL :expiry_alert_days DAY)
              AND b.quantity > 0
            ORDER BY b.expiry_date ASC, m.name_fa ASC, m.name ASC
        ");
        $stmt->bindValue(':expiry_alert_days', $expiryAlertDays, PDO::PARAM_INT);
        $stmt->execute();
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        successResponse([
            'type' => 'expiring',
            'expiry_alert_days' => $expiryAlertDays,
            'count' => count($items),
            'items' => $items
        ], 'لیست بچ‌های نزدیک انقضا با موفقیت دریافت شد');
        
        exit;
    }

    if ($type === 'expired') {
        $stmt = $conn->query("
            SELECT
                b.id,
                b.medicine_id,
                b.batch_number,
                b.quantity,
                b.expiry_date,
                b.supplier,
                b.location,
                ABS(DATEDIFF(b.expiry_date, CURDATE())) AS days_expired,
                m.name,
                m.name_fa,
                m.generic_name,
                m.category,
                m.price AS medicine_price,
                COALESCE(s.quantity, 0) AS shelf_quantity
            FROM batches b
            JOIN medicines m ON b.medicine_id = m.id
            LEFT JOIN shelf_inventory s ON s.medicine_id = b.medicine_id
            WHERE b.expiry_date IS NOT NULL
              AND b.expiry_date < CURDATE()
              AND b.quantity > 0
            ORDER BY b.expiry_date ASC, m.name_fa ASC, m.name ASC
        ");

        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        successResponse([
            'type' => 'expired',
            'count' => count($items),
            'items' => $items
        ], 'لیست بچ‌های منقضی‌شده با موفقیت دریافت شد');
        
        exit;
    }

} catch (Throwable $e) {
    error_log('Expiry alert error: ' . $e->getMessage());
    errorResponse('خطا در دریافت هشدارهای انقضا: ' . $e->getMessage(), 500);
}