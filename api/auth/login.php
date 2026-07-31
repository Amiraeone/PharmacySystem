<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/validator.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('فقط درخواست POST مجاز است', 405);
}

$data = getJsonInput();

if ($data === null) {
    errorResponse('فرمت JSON نامعتبر است', 400);
}

if (!isRequired($data, 'username')) {
    errorResponse('نام کاربری الزامی است', 400);
}

if (!isRequired($data, 'password')) {
    errorResponse('رمز عبور الزامی است', 400);
}

$username = sanitizeString((string) $data['username']);
$password = (string) $data['password'];

try {
    $database = new Database();
    $conn = $database->connect();

    $stmt = $conn->prepare('
        SELECT id, username, password, full_name, role
        FROM users
        WHERE username = ?
        LIMIT 1
    ');
    $stmt->execute([$username]);

    $user = $stmt->fetch();

    if (!$user) {
        errorResponse('نام کاربری یا رمز عبور اشتباه است', 401);
    }

    $isValidPassword = false;

    if (password_verify($password, $user['password'])) {
        $isValidPassword = true;
    } elseif ($password === $user['password']) {
        $isValidPassword = true;

        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $updateStmt = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
        $updateStmt->execute([$newHash, $user['id']]);
    }

    if (!$isValidPassword) {
        errorResponse('نام کاربری یا رمز عبور اشتباه است', 401);
    }

    session_regenerate_id(true);

    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'username' => $user['username'],
        'full_name' => $user['full_name'],
        'role' => $user['role'],
    ];

    successResponse([
        'user' => $_SESSION['user'],
    ], 'ورود با موفقیت انجام شد');
} catch (PDOException $e) {
    errorResponse('خطا در اتصال یا اجرای دیتابیس', 500);
} catch (Throwable $e) {
    errorResponse('خطای داخلی سرور', 500);
}
