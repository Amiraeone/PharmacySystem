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

if (!in_array($type, ['zero', 'low'], true)) {
    errorResponse('پارامتر type باید zero یا low باشد', 400);
}

try {
    $database = new Database();
    $conn = $database->connect();

    if ($type === 'zero') {
        $stmt = $conn->query("
            SELECT
                m.id AS medicine_id,
                m.name,
                m.name_fa,
                m.generic_name,
                m.category,
                m.threshold,
                COALESCE(bs.warehouse_quantity, 0) AS warehouse_quantity,
                GREATEST(
                    m.threshold - COALESCE(bs.warehouse_quantity, 0),
                    0
                ) AS shortage_quantity
            FROM medicines m
            LEFT JOIN (
                SELECT
                    medicine_id,
                    SUM(quantity) AS warehouse_quantity
                FROM batches
                GROUP BY medicine_id
            ) bs ON bs.medicine_id = m.id
            WHERE COALESCE(bs.warehouse_quantity, 0) = 0
            ORDER BY m.name_fa ASC, m.name ASC
        ");
    } else {
        $stmt = $conn->query("
            SELECT
                m.id AS medicine_id,
                m.name,
                m.name_fa,
                m.generic_name,
                m.category,
                m.threshold,
                COALESCE(bs.warehouse_quantity, 0) AS warehouse_quantity,
                GREATEST(
                    m.threshold - COALESCE(bs.warehouse_quantity, 0),
                    0
                ) AS shortage_quantity
            FROM medicines m
            LEFT JOIN (
                SELECT
                    medicine_id,
                    SUM(quantity) AS warehouse_quantity
                FROM batches
                GROUP BY medicine_id
            ) bs ON bs.medicine_id = m.id
            WHERE COALESCE(bs.warehouse_quantity, 0) > 0
              AND COALESCE(bs.warehouse_quantity, 0) < m.threshold
            ORDER BY warehouse_quantity ASC, m.name_fa ASC, m.name ASC
        ");
    }

    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    successResponse([
        'type' => $type,
        'count' => count($items),
        'items' => $items
    ], 'لیست هشدار موجودی با موفقیت دریافت شد');
} catch (Throwable $e) {
    error_log('Stock alert error: ' . $e->getMessage());
    errorResponse('خطا در دریافت هشدار موجودی', 500);
}
