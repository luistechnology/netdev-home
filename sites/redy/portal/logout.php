<?php
require __DIR__ . '/lib.php';
portal_session();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check()) {
    $_SESSION = [];
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', !empty($p['secure']), !empty($p['httponly']));
    session_destroy();
    header('Location: login.php'); exit;
}
header('Location: index.php'); exit;
