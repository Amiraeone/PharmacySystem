<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/validator.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    errorResponse('فقط درخواست GET مجاز است', 405);
}

requireAuth();

$search = sanitizeString((string) ($_GET['q'] ?? ''));

if ($search === '') {
    errorResponse('عبارت جستجو الزامی است', 400);
}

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
            u.full_name AS technician_name
        FROM prescriptions p
        JOIN users u ON p.technician_id = u.id
        WHERE p.prescription_number LIKE ?
           OR p.patient_name LIKE ?
        ORDER BY p.created_at DESC
        LIMIT 50
    ");

    $likeSearch = '%' . $search . '%';
    $stmt->execute([$likeSearch, $likeSearch]);

    $prescriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    successResponse($prescriptions, 'نتایج جستجوی نسخه با موفقیت دریافت شد');
} catch (Throwable $e) {
    errorResponse('خطا در جستجوی نسخه‌ها: ' . $e->getMessage(), 500);
}
