<?php
// includes/auth.php - session, helpers, staff guard, CSRF (no HTML output here)

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Escape any value before printing it inside HTML. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Send the user to another page and stop the script. */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Only signed-in bank staff may open the page. */
function require_admin(): void
{
    if (!isset($_SESSION['admin_id'])) {
        flash_set('error', 'Please sign in as staff to continue.');
        redirect('login.php');
    }
}

/** CSRF token, stored in the session and sent with every form. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden input to place inside every POST form. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Stop the request if the form token does not match. */
function csrf_verify(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Your form has expired. Please go back, refresh the page and try again.');
    }
}

/** One-time message shown on the next page. */
function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}
