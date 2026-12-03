<?php
/**
 * RetailHub - Session Flash Message Helpers
 */

/**
 * Store a flash notification for the next request.
 *
 * @param string $type    Bootstrap alert type: success, danger, warning, info
 * @param string $message Notification text
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieve and clear all queued flash messages.
 */
function getFlashes(): array
{
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $messages;
}

/**
 * Render queued flash messages as dismissible Bootstrap 5 alerts.
 */
function renderFlashMessages(): string
{
    $flashes = getFlashes();
    if (empty($flashes)) {
        return '';
    }

    $html = '<div class="rh-flash-container">';
    foreach ($flashes as $flash) {
        $allowed = ['success', 'danger', 'warning', 'info', 'primary'];
        $type = in_array($flash['type'], $allowed, true) ? $flash['type'] : 'info';
        $msg  = htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8');

        $html .= '<div class="alert alert-' . $type . ' alert-dismissible fade show shadow-sm border-0" role="alert">';
        $html .= '<span>' . $msg . '</span>';
        $html .= '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
        $html .= '</div>';
    }
    $html .= '</div>';

    return $html;
}
