<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('فقط درخواست POST مجاز است', 405);
}

requireAuth();

// دریافت داده‌ها
$data = json_decode(file_get_contents('php://input'), true);
if ($data === null) {
    errorResponse('داده‌های ارسالی نامعتبر است', 400);
}

$userId = $_SESSION['user']['id'];
$currentUsername = $_SESSION['user']['username'];
$newUsername = isset($data['username']) ? trim((string)$data['username']) : '';
$newPassword = isset($data['password']) ? trim((string)$data['password']) : '';

if (empty($newUsername)) {
    errorResponse('نام کاربری نمی‌تواند خالی باشد', 400);
}

try {
    $database = new Database();
    $conn = $database->connect();

    // بررسی تکراری نبودن نام کاربری برای دیگران (نه خود کاربر)
    $checkStmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
    $checkStmt->execute([$newUsername, $userId]);
    if ($checkStmt->fetch()) {
        errorResponse('این نام کاربری قبلاً انتخاب شده است', 400);
    }

    // بررسی اینکه آیا تغییری وجود دارد یا نه
    $passwordChanged = !empty($newPassword);
    $usernameChanged = ($newUsername !== $currentUsername);

    // اگر هیچ تغییری وجود ندارد، فقط پیام موفقیت برگردان
    if (!$usernameChanged && !$passwordChanged) {
        successResponse([], 'تغییری اعمال نشده است');
        exit;
    }

    // آماده‌سازی کوئری آپدیت
    if ($passwordChanged) {
        // آپدیت نام کاربری و پسورد جدید
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt = $conn->prepare("UPDATE users SET username = ?, password = ? WHERE id = ?");
        $stmt->execute([$newUsername, $hashedPassword, $userId]);
    } else {
        // فقط آپدیت نام کاربری (اگر تغییر کرده)
        if ($usernameChanged) {
            $stmt = $conn->prepare("UPDATE users SET username = ? WHERE id = ?");
            $stmt->execute([$newUsername, $userId]);
        }
    }

    // به‌روزرسانی سشن فعلی
    $_SESSION['user']['username'] = $newUsername;

    successResponse([], 'پروفایل با موفقیت به‌روزرسانی شد');

} catch (Throwable $e) {
    error_log('Update profile error: ' . $e->getMessage());
    errorResponse('خطا در به‌روزرسانی مشخصات کاربری', 500);
}