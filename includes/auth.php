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
 * Log a user in securely by regenerating the session ID and initializing activity tracking.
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
    $_SESSION['last_activity'] = time();
}

/**
 * Check whether an authenticated session has exceeded the idle timeout.
 */
function isSessionTimedOut(?int $now = null, int $timeout = SESSION_IDLE_TIMEOUT): bool
{
    if (!isLoggedIn()) {
        return false;
    }

    $currentTime = $now ?? time();
    if (!isset($_SESSION['last_activity'])) {
        return false;
    }

    return ($currentTime - (int) $_SESSION['last_activity']) > $timeout;
}

/**
 * Enforce idle session timeout on authenticated requests and refresh activity timestamp.
 */
function enforceSessionIdleTimeout(int $timeout = SESSION_IDLE_TIMEOUT): void
{
    if (!isLoggedIn()) {
        return;
    }

    $now = time();
    if (isSessionTimedOut($now, $timeout)) {
        logoutUser();

        // Start a clean fresh session to pass the timeout notice to login.php
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_regenerate_id(true);
        setFlash('warning', 'Your session expired after 30 minutes of inactivity. Please sign in again.');
        redirect('login.php');
    }

    $_SESSION['last_activity'] = $now;
}

/**
 * Check whether login attempts are currently in cooldown.
 *
 * @return array{locked: bool, remaining_seconds: int}
 */
function getLoginRateLimitStatus(?int $now = null): array
{
    $currentTime = $now ?? time();
    $rate = $_SESSION['login_rate'] ?? ['failures' => [], 'locked_until' => 0];

    $lockedUntil = (int) ($rate['locked_until'] ?? 0);
    if ($lockedUntil > $currentTime) {
        return [
            'locked'            => true,
            'remaining_seconds' => $lockedUntil - $currentTime,
        ];
    }

    // Prune expired failures outside the 15-minute sliding window
    $cutoff   = $currentTime - LOGIN_WINDOW_SECONDS;
    $failures = array_values(array_filter(
        $rate['failures'] ?? [],
        static fn ($ts) => (int) $ts > $cutoff
    ));

    $_SESSION['login_rate'] = [
        'failures'     => $failures,
        'locked_until' => 0,
    ];

    return [
        'locked'            => false,
        'remaining_seconds' => 0,
    ];
}

/**
 * Record a failed login attempt and activate cooldown once the limit is reached.
 *
 * @return array{locked: bool, remaining_attempts: int, remaining_seconds: int}
 */
function recordFailedLoginAttempt(?int $now = null): array
{
    $currentTime = $now ?? time();
    getLoginRateLimitStatus($currentTime); // Ensures stale entries are pruned

    $failures   = $_SESSION['login_rate']['failures'] ?? [];
    $failures[] = $currentTime;

    if (count($failures) >= LOGIN_MAX_ATTEMPTS) {
        $lockedUntil = $currentTime + LOGIN_COOLDOWN_SECONDS;
        $_SESSION['login_rate'] = [
            'failures'     => $failures,
            'locked_until' => $lockedUntil,
        ];

        return [
            'locked'             => true,
            'remaining_attempts' => 0,
            'remaining_seconds'  => LOGIN_COOLDOWN_SECONDS,
        ];
    }

    $_SESSION['login_rate'] = [
        'failures'     => $failures,
        'locked_until' => 0,
    ];

    return [
        'locked'             => false,
        'remaining_attempts' => LOGIN_MAX_ATTEMPTS - count($failures),
        'remaining_seconds'  => 0,
    ];
}

/**
 * Clear failed login attempt history after a successful authentication.
 */
function clearLoginRateLimit(): void
{
    unset($_SESSION['login_rate']);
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
