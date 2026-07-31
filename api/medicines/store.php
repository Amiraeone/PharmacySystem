<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/validator.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('فقط درخواست POST مجاز است', 405);
}

requireAdmin();

$data = getJsonInput();

if ($data === null) {
    errorResponse('فرمت JSON نامعتبر است', 400);
}

if (!isRequired($data, 'name')) {
    errorResponse('فیلد name الزامی است', 400);
}

if (!array_key_exists('price', $data)) {
    errorResponse('فیلد price الزامی است', 400);
}

if (!array_key_exists('threshold', $data)) {
    errorResponse('فیلد threshold الزامی است', 400);
}

if (!array_key_exists('shelf_capacity', $data)) {
    errorResponse('فیلد shelf_capacity الزامی است', 400);
}

$name = sanitizeString((string) ($data['name'] ?? ''));
$nameFa = sanitizeString((string) ($data['name_fa'] ?? ''));
$genericName = sanitizeString((string) ($data['generic_name'] ?? ''));
$category = sanitizeString((string) ($data['category'] ?? ''));

$price = (int) $data['price'];
$threshold = (int) $data['threshold'];
$shelfCapacity = (int) $data['shelf_capacity'];

if ($name === '') {
    errorResponse('نام دارو نمی‌تواند خالی باشد', 400);
}

if ($price < 0) {
    errorResponse('مقدار price نامعتبر است', 400);
}

if ($threshold < 0) {
    errorResponse('مقدار threshold نامعتبر است', 400);
}

if ($shelfCapacity < 0) {
    errorResponse('مقدار shelf_capacity نامعتبر است', 400);
}

try {
    $database = new Database();
    $conn = $database->connect();

    $checkStmt = $conn->prepare('SELECT id FROM medicines WHERE name = ? AND is_active = 1 LIMIT 1');
    $checkStmt->execute([$name]);

    if ($checkStmt->fetch()) {
        errorResponse('دارویی با این نام قبلا ثبت شده است', 409);
    }

    $stmt = $conn->prepare("
        INSERT INTO medicines
        (name, name_fa, generic_name, category, price, threshold, shelf_capacity)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $name,
        $nameFa,
        $genericName,
        $category,
        $price,
        $threshold,
        $shelfCapacity
    ]);

    $medicineId = (int) $conn->lastInsertId();

    successResponse([
        'medicine' => [
            'id' => $medicineId,
            'name' => $name,
            'name_fa' => $nameFa,
            'generic_name' => $genericName,
            'category' => $category,
            'price' => $price,
            'threshold' => $threshold,
            'shelf_capacity' => $shelfCapacity
        ]
    ], 'دارو با موفقیت ثبت شد', 201);
} catch (Throwable $e) {
    error_log('Medicine store error: ' . $e->getMessage());
    errorResponse('خطا در ثبت دارو', 500);
}
