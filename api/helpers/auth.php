<?php

declare(strict_types=1);

require_once __DIR__ . '/response.php';

function ensureSessionStarted(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}


function isLoggedIn(): bool
{
    ensureSessionStarted();

    return isset($_SESSION['user']) && is_array($_SESSION['user']);
}


function getAuthUser(): ?array
{
    ensureSessionStarted();

    if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
        return null;
    }

    return $_SESSION['user'];
}


function checkAuth(): array
{
    return requireAuth();
}


function getAuthUserId(): ?int
{
    $user = getAuthUser();

    if ($user === null || !isset($user['id']) || !is_numeric($user['id'])) {
        return null;
    }

    return (int) $user['id'];
}


function isAdmin(): bool
{
    $user = getAuthUser();

    if ($user === null) {
        return false;
    }

    if (isset($user['role']) && $user['role'] === 'admin') {
        return true;
    }

    if (isset($user['is_admin'])) {
        return (int) $user['is_admin'] === 1;
    }

    return false;
}


function requireAuth(): array
{
    $user = getAuthUser();

    if ($user === null) {
        errorResponse('شما وارد سیستم نشده‌اید. لطفاً وارد شوید.', 401);
        return [];
    }

    return $user;
}


function requireAdmin(): array
{
    $user = requireAuth();

    if (!isAdmin()) {
        errorResponse('شما مجوز انجام این عملیات را ندارید. فقط مدیر سیستم مجاز است.', 403);
        return [];
    }

    return $user;
}


function requireRoles(array $allowedRoles): array
{
    $user = requireAuth();

    if (isAdmin()) {
        return $user;
    }

    $role = $user['role'] ?? null;
    if ($role === null || !in_array($role, $allowedRoles, true)) {
        errorResponse(
            'شما مجوز انجام این عملیات را ندارید. نقش‌های مجاز: ' . implode(', ', $allowedRoles),
            403
        );
        return [];
    }

    return $user;
}


function checkAllowedRoles(array $allowedRoles): bool
{
    requireRoles($allowedRoles);
    return true;
}


function checkRole(string $requiredRole): bool
{
    requireRoles([$requiredRole]);
    return true;
}


function checkAdmin(): bool
{
    requireAdmin();
    return true;
}


function checkTechnician(): bool
{
    checkRole('technician');
    return true;
}


function checkMedicineAccess(int $medicineId, PDO $conn): bool
{
    $user = requireAuth();

    if (isAdmin()) {
        return true;
    }

    if (($user['role'] ?? null) !== 'technician') {
        return false;
    }

    $stmt = $conn->prepare("
        SELECT quantity
        FROM shelf_inventory
        WHERE medicine_id = :medicine_id
        LIMIT 1
    ");
    $stmt->execute([':medicine_id' => $medicineId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    return $result !== false && (int) ($result['quantity'] ?? 0) > 0;
}


function loginUser(array $user): void
{
    ensureSessionStarted();

    $_SESSION['user'] = [
        'id' => isset($user['id']) ? (int) $user['id'] : 0,
        'name' => isset($user['name']) ? (string) $user['name'] : '',
        'username' => isset($user['username']) ? (string) $user['username'] : '',
        'role' => isset($user['role']) ? (string) $user['role'] : 'user',
        'is_admin' => isset($user['is_admin']) ? (int) $user['is_admin'] : 0,
    ];
}


function logoutUser(): void
{
    ensureSessionStarted();

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }

    session_destroy();
}
