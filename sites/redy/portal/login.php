<?php
require __DIR__ . '/lib.php';
if (!store()->ready()) portal_error_page(t('storage_error'));
if (store()->countUsers() === 0) { header('Location: setup.php'); exit; }
if (current_user()) { header('Location: index.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) $err = t('invalid_form');
    elseif (login_throttled()) $err = t('too_many');
    else {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $pass = (string)($_POST['password'] ?? '');
        $u = store()->findByEmail($email);
        $hash = $u['pass_hash'] ?? '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy';
        if ($u && $u['status'] === 'active' && password_verify($pass, $hash)) {
            do_login($u); header('Location: index.php'); exit;
        }
        login_failed(); $err = t('invalid_login');
    }
}
$alt = h(t('no_account')) . ' <a href="register.php">' . h(t('register')) . '</a><br>'
    . '<a href="' . h(wa_link(portal_config()['whatsapp_text'])) . '" target="_blank" rel="noopener">' . h(t('forgot')) . '</a>';
auth_form('login.php', t('login'), t('login_intro'), $err, false, t('sign_in'), $alt);
