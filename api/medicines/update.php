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

if (!isRequired($data, 'id')) {
    errorResponse('شناسه دارو الزامی است', 400);
}

if (!isRequired($data, 'name')) {
    errorResponse('فیلد name الزامی است', 400);
}

$id = (int) $data['id'];

if ($id <= 0) {
    errorResponse('شناسه دارو نامعتبر است', 400);
}

$name = sanitizeString((string) ($data['name'] ?? ''));
$nameFa = sanitizeString((string) ($data['name_fa'] ?? ''));
$genericName = sanitizeString((string) ($data['generic_name'] ?? ''));
$category = sanitizeString((string) ($data['category'] ?? ''));
$price = (int) ($data['price'] ?? 0);
$threshold = (int) ($data['threshold'] ?? 0);
$shelfCapacity = (int) ($data['shelf_capacity'] ?? 0);

if ($name === '') {
    errorResponse('نام دارو نمی‌تواند خالی باشد', 400);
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

    $existsStmt = $conn->prepare('SELECT id FROM medicines WHERE id = ? LIMIT 1');
    $existsStmt->execute([$id]);

    if (!$existsStmt->fetch()) {
        errorResponse('دارو پیدا نشد', 404);
    }

    $duplicateStmt = $conn->prepare('SELECT id FROM medicines WHERE name = ? AND is_active = 1 LIMIT 1');
    $duplicateStmt->execute([$name, $id]);

    if ($duplicateStmt->fetch()) {
        errorResponse('دارویی با این نام قبلا ثبت شده است', 409);
    }

    $stmt = $conn->prepare('
        UPDATE medicines
        SET name = ?, name_fa = ?, generic_name = ?, category = ?, price = ?, threshold = ?, shelf_capacity = ?
        WHERE id = ?
    ');

    $stmt->execute([
        $name,
        $nameFa,
        $genericName,
        $category,
        $price,
        $threshold,
        $shelfCapacity,
        $id
    ]);

    successResponse([
        'id' => $id,
        'medicine' => [
            'id' => $id,
            'name' => $name,
            'name_fa' => $nameFa,
            'generic_name' => $genericName,
            'category' => $category,
            'price' => $price,
            'threshold' => $threshold,
            'shelf_capacity' => $shelfCapacity
        ]
    ], 'دارو با موفقیت ویرایش شد');
} catch (Throwable $e) {
    errorResponse('خطا در ویرایش دارو', 500);
}
