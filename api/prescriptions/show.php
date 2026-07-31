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

$prescriptionId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($prescriptionId <= 0) {
    errorResponse('شناسه نسخه نامعتبر است', 400);
}

try {
    $database = new Database();
    $conn = $database->connect();

    $stmt = $conn->prepare("
        SELECT 
            p.id,
            p.prescription_number,
            p.patient_name,
            p.patient_national_id,
            p.prescription_date,
            p.total_amount,
            p.created_at,
            u.id AS technician_id,
            u.full_name AS technician_name
        FROM prescriptions p
        JOIN users u ON p.technician_id = u.id
        WHERE p.id = ?
        LIMIT 1
    ");
    $stmt->execute([$prescriptionId]);
    $prescription = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$prescription) {
        errorResponse('نسخه پیدا نشد', 404);
    }

    $itemsStmt = $conn->prepare("
        SELECT
            pi.id,
            pi.medicine_id,
            pi.quantity,
            pi.unit_price,
            pi.subtotal,
            m.name,
            m.name_fa,
            m.generic_name
        FROM prescription_items pi
        JOIN medicines m ON pi.medicine_id = m.id
        WHERE pi.prescription_id = ?
        ORDER BY pi.id ASC
    ");
    $itemsStmt->execute([$prescriptionId]);
    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

    $prescription['items'] = $items;

    successResponse($prescription, 'جزئیات نسخه با موفقیت دریافت شد');
} catch (Throwable $e) {
    errorResponse('خطا در دریافت جزئیات نسخه: ' . $e->getMessage(), 500);
}