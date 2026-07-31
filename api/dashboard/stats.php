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

    $expiryDays = 30;

    $totalMedicines = (int) $conn->query("SELECT COUNT(*) FROM medicines WHERE is_active = 1")->fetchColumn();
    $totalBatches = (int) $conn->query("
        SELECT COUNT(*) 
        FROM batches b 
        JOIN medicines m ON b.medicine_id = m.id 
        WHERE m.is_active = 1
    ")->fetchColumn();
    $totalShelfQuantity = (int) $conn->query("
        SELECT COALESCE(SUM(si.quantity), 0) 
        FROM shelf_inventory si
        JOIN medicines m ON si.medicine_id = m.id
        WHERE m.is_active = 1
    ")->fetchColumn();

    $lowStockStmt = $conn->query("
        SELECT COUNT(*) as total_low_stock
        FROM (
            SELECT 
                m.id,
                m.threshold,
                m.shelf_capacity,
                si.quantity AS shelf_quantity,
                COALESCE(b.total_qty, 0) AS warehouse_quantity
            FROM shelf_inventory si
            JOIN medicines m ON si.medicine_id = m.id
            LEFT JOIN (
                SELECT medicine_id, SUM(quantity) as total_qty
                FROM batches
                GROUP BY medicine_id
            ) b ON m.id = b.medicine_id
            WHERE m.is_active = 1
              AND (si.quantity < m.shelf_capacity 
                   OR COALESCE(b.total_qty, 0) < m.threshold)
        ) as subquery
    ");
    $lowStockCount = (int) $lowStockStmt->fetchColumn();

    $todaySalesStmt = $conn->query("
        SELECT
            COUNT(*) AS total_prescriptions,
            COALESCE(SUM(total_amount), 0) AS total_sales
        FROM prescriptions
        WHERE DATE(prescription_date) = CURDATE()
    ");
    $todaySales = $todaySalesStmt->fetch(PDO::FETCH_ASSOC);

    $expiringBatchesStmt = $conn->prepare("
        SELECT COUNT(*)
        FROM batches b
        JOIN medicines m ON b.medicine_id = m.id
        WHERE m.is_active = 1
          AND b.expiry_date IS NOT NULL
          AND b.expiry_date >= CURDATE()
          AND b.expiry_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
    ");
    $expiringBatchesStmt->execute([$expiryDays]);
    $expiringBatchesCount = (int) $expiringBatchesStmt->fetchColumn();

    $recentLogsStmt = $conn->query("
        SELECT
            l.id,
            l.action,
            l.location,
            l.quantity,
            l.previous_quantity,
            l.new_quantity,
            l.note,
            l.created_at,
            m.name AS medicine_name,
            m.name_fa AS medicine_name_fa,
            u.full_name AS performed_by_name
        FROM inventory_logs l
        JOIN medicines m ON l.medicine_id = m.id
        JOIN users u ON l.performed_by = u.id
        WHERE m.is_active = 1
        ORDER BY l.created_at DESC
        LIMIT 10
    ");
    $recentLogs = $recentLogsStmt->fetchAll(PDO::FETCH_ASSOC);

    $medicineCategoryStmt = $conn->query("
        SELECT
            COALESCE(category, 'بدون دسته') AS category,
            COUNT(*) AS count
        FROM medicines
        WHERE is_active = 1
        GROUP BY category
        ORDER BY count DESC
    ");
    $medicineCategories = $medicineCategoryStmt->fetchAll(PDO::FETCH_ASSOC);

    $inventoryActionStmt = $conn->query("
        SELECT
            action,
            COUNT(*) AS count
        FROM inventory_logs
        GROUP BY action
        ORDER BY count DESC
    ");
    $inventoryActions = $inventoryActionStmt->fetchAll(PDO::FETCH_ASSOC);

    $salesTrendStmt = $conn->query("
        SELECT
            DATE(prescription_date) AS date,
            COUNT(*) AS total_prescriptions,
            COALESCE(SUM(total_amount), 0) AS total_sales
        FROM prescriptions
        WHERE prescription_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY DATE(prescription_date)
        ORDER BY date ASC
    ");
    $salesTrend = $salesTrendStmt->fetchAll(PDO::FETCH_ASSOC);

    $lowStockMedicinesStmt = $conn->query("
        SELECT 
            m.id,
            m.name,
            m.name_fa,
            si.quantity AS shelf_quantity,
            m.shelf_capacity,
            m.threshold,
            COALESCE(b.total_qty, 0) AS warehouse_quantity,
            CASE 
                WHEN si.quantity < m.shelf_capacity THEN 1 
                ELSE 0 
            END AS is_shelf_low,
            CASE 
                WHEN COALESCE(b.total_qty, 0) < m.threshold THEN 1 
                ELSE 0 
            END AS is_warehouse_low
        FROM shelf_inventory si
        JOIN medicines m ON si.medicine_id = m.id
        LEFT JOIN (
            SELECT medicine_id, SUM(quantity) as total_qty
            FROM batches
            GROUP BY medicine_id
        ) b ON m.id = b.medicine_id
        WHERE m.is_active = 1
          AND (si.quantity < m.shelf_capacity 
               OR COALESCE(b.total_qty, 0) < m.threshold)
        ORDER BY 
            CASE WHEN si.quantity < m.shelf_capacity THEN si.quantity ELSE 999999 END ASC,
            CASE WHEN COALESCE(b.total_qty, 0) < m.threshold THEN COALESCE(b.total_qty, 0) ELSE 999999 END ASC
        LIMIT 10
    ");
    $lowStockMedicines = $lowStockMedicinesStmt->fetchAll(PDO::FETCH_ASSOC);

    $expiringMedicinesStmt = $conn->prepare("
        SELECT
            m.id,
            m.name,
            m.name_fa,
            b.batch_number,
            b.quantity,
            b.expiry_date
        FROM batches b
        JOIN medicines m ON b.medicine_id = m.id
        WHERE m.is_active = 1
          AND b.expiry_date IS NOT NULL
          AND b.expiry_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
        ORDER BY b.expiry_date ASC
        LIMIT 10
    ");
    $expiringMedicinesStmt->execute([$expiryDays]);
    $expiringMedicines = $expiringMedicinesStmt->fetchAll(PDO::FETCH_ASSOC);

    successResponse([
        'overview' => [
            'total_medicines' => $totalMedicines,
            'total_batches' => $totalBatches,
            'total_shelf_quantity' => $totalShelfQuantity,
            'low_stock_count' => $lowStockCount,
            'expiring_batches_count' => $expiringBatchesCount
        ],
        'today' => [
            'date' => date('Y-m-d'),
            'total_prescriptions' => (int) ($todaySales['total_prescriptions'] ?? 0),
            'total_sales' => (float) ($todaySales['total_sales'] ?? 0)
        ],
        'charts' => [
            'medicine_categories' => $medicineCategories,
            'inventory_actions' => $inventoryActions,
            'sales_trend' => $salesTrend,
            'low_stock_medicines' => $lowStockMedicines,
            'expiring_medicines' => $expiringMedicines
        ],
        'recent_logs' => $recentLogs
    ], 'آمار داشبورد با موفقیت دریافت شد');
} catch (Throwable $e) {
    error_log('Dashboard stats error: ' . $e->getMessage());
    errorResponse('خطا در دریافت آمار داشبورد', 500);
}