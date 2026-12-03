<?php
/**
 * RetailHub - Authentication & Role-Based Access Control
 */

function isLoggedIn(): bool
{
    return !empty($_SESSION['user']['user_id']);
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function currentUserId(): ?int
{
    return isset($_SESSION['user']['user_id']) ? (int) $_SESSION['user']['user_id'] : null;
}

function currentUserName(): string
{
    return $_SESSION['user']['name'] ?? 'Guest';
}

function currentUserRole(): ?string
{
    return $_SESSION['user']['role'] ?? null;
}

function isAdmin(): bool
{
    return isLoggedIn() && currentUserRole() === 'admin';
}

function isCustomer(): bool
{
    return isLoggedIn() && currentUserRole() === 'customer';
}

/**
 * Log a user in securely by regenerating the session ID.
 */
function loginUser(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'user_id' => (int) $user['user_id'],
        'name'    => $user['name'],
        'email'   => $user['email'],
        'role'    => $user['role'],
    ];
}

/**
 * Destroy session and log out cleanly.
 */
function logoutUser(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

/**
 * Require any authenticated user.
 */
function requireLogin(string $redirectTo = 'login.php'): void
{
    if (!isLoggedIn()) {
        setFlash('warning', 'Please log in to continue.');
        redirect($redirectTo);
    }
}

/**
 * Require an authenticated customer (blocks unauthenticated users; redirects admins if needed).
 */
function requireCustomer(): void
{
    if (!isLoggedIn()) {
        setFlash('warning', 'Please sign in with your customer account to continue.');
        redirect('login.php');
    }

    if (isAdmin()) {
        setFlash('info', 'Admin accounts manage the store from the dashboard. Please use a customer account for shopping.');
        redirect('admin/dashboard.php');
    }
}

/**
 * Protect admin routes so only authenticated admins may access them.
 */
function requireAdmin(): void
{
    if (!isLoggedIn()) {
        setFlash('warning', 'Please sign in as an administrator to access the dashboard.');
        redirect('login.php');
    }

    if (!isAdmin()) {
        setFlash('danger', 'Access denied. Administrator privileges are required.');
        redirect('index.php');
    }
}
