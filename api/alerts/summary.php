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

    // ۱. دریافت تنظیمات روزهای انقضا
    $settingStmt = $conn->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'expiry_alert_days' LIMIT 1");
    $settingStmt->execute();
    $expiryAlertDays = (int) ($settingStmt->fetchColumn() ?: 30);

    // ۲. محاسبه موجودی کل هر دارو بر اساس بچ‌ها
    // این کوئری پایه برای تشخیص zero و low stock است
    $stockStatsQuery = "
        SELECT 
            m.threshold,
            COALESCE(SUM(b.quantity), 0) as total_qty
        FROM medicines m
        LEFT JOIN batches b ON m.id = b.medicine_id
        GROUP BY m.id
    ";
    $stocks = $conn->query($stockStatsQuery)->fetchAll(PDO::FETCH_ASSOC);

    $zeroStockCount = 0;
    $lowStockCount = 0;

    foreach ($stocks as $stock) {
        $qty = (float)$stock['total_qty'];
        $threshold = (float)$stock['threshold'];
        
        if ($qty <= 0) {
            $zeroStockCount++;
        } elseif ($qty < $threshold) {
            $lowStockCount++;
        }
    }

    // ۳. شمارش بچ‌های در شرف انقضا
    $expiringStmt = $conn->prepare("
        SELECT COUNT(*) 
        FROM batches 
        WHERE expiry_date >= CURDATE() 
          AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL :days DAY)
          AND quantity > 0
    ");
    $expiringStmt->execute(['days' => $expiryAlertDays]);
    $expiringCount = (int)$expiringStmt->fetchColumn();

    // ۴. شمارش بچ‌های منقضی شده
    $expiredCount = (int)$conn->query("
        SELECT COUNT(*) FROM batches WHERE expiry_date < CURDATE() AND quantity > 0
    ")->fetchColumn();

    successResponse([
        'expiry_alert_days' => $expiryAlertDays,
        'counts' => [
            'zero_stock' => $zeroStockCount,
            'low_stock' => $lowStockCount,
            'expiring_batches' => $expiringCount,
            'expired_batches' => $expiredCount,
            'total_alerts' => $zeroStockCount + $lowStockCount + $expiringCount + $expiredCount
        ]
    ], 'خلاصه هشدارها با موفقیت به‌روزرسانی شد');

} catch (Throwable $e) {
    error_log('Summary alerts error: ' . $e->getMessage());
    errorResponse('خطا در دریافت خلاصه هشدارها', 500);
}
