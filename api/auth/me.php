<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../helpers/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    errorResponse('فقط درخواست GET مجاز است', 405);
}

if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'کاربر وارد نشده است',
        'data' => null
    ]);
    exit;
}

$user = $_SESSION['user'];

successResponse([
    'user' => [
        'id' => (int) $user['id'],
        'username' => (string) $user['username'],
        'full_name' => (string) $user['full_name'],
        'role' => (string) $user['role'],
    ],
], 'اطلاعات کاربر دریافت شد');
