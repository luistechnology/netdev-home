<?php
require __DIR__ . '/lib.php';
if (!store()->ready()) portal_error_page(t('storage_error'));
if (store()->countUsers() === 0) { header('Location: setup.php'); exit; }
if (current_user()) { header('Location: index.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $pass = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm'] ?? '');
    if (!csrf_check()) $err = t('invalid_form');
    elseif (($err = validate_new_account($name, $email, $pass, $confirm)) === '') {
        $u = store()->createUser(['name'=>$name,'email'=>$email,
            'pass_hash'=>password_hash($pass, PASSWORD_DEFAULT),'role'=>'client','status'=>'active',
            'plan'=>'','monthly_amount'=>0,'balance'=>0,'due_date'=>'','payment_status'=>'pending']);
        if ($u) { do_login($u); header('Location: index.php'); exit; }
        $err = t('email_taken');
    }
}
$alt = h(t('have_account')) . ' <a href="login.php">' . h(t('sign_in')) . '</a>';
auth_form('register.php', t('register'), t('register_intro'), $err, true, t('create'), $alt);
