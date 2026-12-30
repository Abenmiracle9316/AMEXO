<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

function getCsrfToken(): string {
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?array $jsonBody = null): bool {
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        return false;
    }

    $provided = '';
    if (!empty($_SERVER['HTTP_X_CSRF_TOKEN'])) {
        $provided = (string)$_SERVER['HTTP_X_CSRF_TOKEN'];
    } elseif (!empty($_POST['csrf_token'])) {
        $provided = (string)$_POST['csrf_token'];
    } elseif (is_array($jsonBody) && !empty($jsonBody['csrf_token'])) {
        $provided = (string)$jsonBody['csrf_token'];
    }

    return $provided !== '' && hash_equals($_SESSION['csrf_token'], $provided);
}
