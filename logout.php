<?php
session_start();
$role = $_SESSION['role'] ?? '';

// tujuan login
$redirectTo = ($role === 'admin')
    ? '/projectspasi/loginadmin.php'
    : '/projectspasi/login.php';

// Bersihkan semua data session
$_SESSION = [];

// Hapus cookie session (kalau ada)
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

// Hancurkan session
session_destroy();

// Redirect
header("Location: " . $redirectTo);
exit;
