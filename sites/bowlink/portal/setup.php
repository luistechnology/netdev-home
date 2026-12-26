<?php
require __DIR__ . '/lib.php';
if (!store()->ready()) portal_error_page(t('storage_error'));
if (store()->countUsers() > 0) {
    // Locked forever once the first (admin) account exists.
    if (current_user()) { header('Location: index.php'); exit; }
    portal_head(t('setup'));
    echo '<div class="card narrow"><h1>' . h(t('setup')) . '</h1><div class="alert ok">' . h(t('setup_locked')) . '</div>'
        . '<p class="center"><a class="btn" href="login.php">' . h(t('sign_in')) . '</a></p></div>';
    portal_foot(); exit;
}
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $pass = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm'] ?? '');
    if (!csrf_check()) $err = t('invalid_form');
    elseif (($err = validate_new_account($name, $email, $pass, $confirm)) === '') {
        // Re-check right before creating so setup cannot mint a second admin.
        if (store()->countUsers() > 0) { header('Location: login.php'); exit; }
        $u = store()->createUser(['name'=>$name,'email'=>$email,
            'pass_hash'=>password_hash($pass, PASSWORD_DEFAULT),'role'=>'admin','status'=>'active',
            'plan'=>'','monthly_amount'=>0,'balance'=>0,'due_date'=>'','payment_status'=>'no_charge']);
        if ($u) { do_login($u); header('Location: admin.php'); exit; }
        $err = t('email_taken');
    }
}
auth_form('setup.php', t('setup'), t('setup_intro'), $err, true, t('create'), '');
