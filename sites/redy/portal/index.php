<?php
require __DIR__ . '/lib.php';
$u = require_login();
$cfg = portal_config();
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) $err = t('invalid_form');
    elseif (($_POST['action'] ?? '') === 'change_password') {
        $cur = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm'] ?? '');
        if (!password_verify($cur, $u['pass_hash'])) $err = t('wrong_current');
        elseif (strlen($new) < 10) $err = t('short_pass');
        elseif ($new !== $confirm) $err = t('pass_mismatch');
        elseif (store()->updateUser((int)$u['id'], ['pass_hash'=>password_hash($new, PASSWORD_DEFAULT)])) {
            flash(t('password_changed')); header('Location: index.php'); exit;
        } else $err = t('storage_error');
    }
}

$payments = store()->listPayments((int)$u['id']);
$plan = $u['plan'] !== '' ? $u['plan'] : t('pending_plan');
$receiptText = $cfg['receipt_text'] . ' ' . $u['email'] . ' · ' . money($u['balance'] > 0 ? $u['balance'] : $u['monthly_amount']);

portal_head(t('dashboard'));
echo '<h1>' . h(t('welcome')) . ', ' . h($u['name']) . '</h1>';
if ($err !== '') echo '<div class="alert err">' . h($err) . '</div>';
if ($u['role'] === 'admin') {
    echo '<p><a class="btn" href="admin.php">' . h(t('admin_panel')) . '</a></p>';
}
echo '<div class="grid">';

// Account
echo '<section class="card"><h2>' . h(t('account')) . '</h2><dl>'
    . '<dt>' . h(t('name')) . '</dt><dd>' . h($u['name']) . '</dd>'
    . '<dt>' . h(t('email')) . '</dt><dd>' . h($u['email']) . '</dd>'
    . '<dt>' . h(t('role')) . '</dt><dd>' . h($u['role'] === 'admin' ? t('admin') : t('client')) . '</dd>'
    . '<dt>' . h(t('member_since')) . '</dt><dd>' . h(substr((string)$u['created_at'], 0, 10)) . '</dd></dl></section>';

// Plan / monthly bill
echo '<section class="card"><h2>' . h(t('plan')) . '</h2><dl>'
    . '<dt>' . h(t('plan_select')) . '</dt><dd>' . h($plan) . '</dd>'
    . '<dt>' . h(t('monthly')) . '</dt><dd class="big">' . h(money($u['monthly_amount'])) . '</dd>'
    . '<dt>' . h(t('balance')) . '</dt><dd class="big">' . h(money($u['balance'])) . '</dd>'
    . '<dt>' . h(t('due')) . '</dt><dd>' . h($u['due_date'] !== '' ? $u['due_date'] : '—') . '</dd>'
    . '<dt>' . h(t('status')) . '</dt><dd><span class="badge st-' . h($u['payment_status']) . '">' . h(status_label($u['payment_status'])) . '</span></dd></dl>';
if ($u['notes'] !== '') echo '<p class="muted">' . nl2br(h($u['notes'])) . '</p>';
echo '<p><a class="btn" href="invoice.php">' . h(t('print_invoice')) . '</a></p></section>';

// How to pay + support
echo '<section class="card"><h2>' . h(t('pay_how')) . '</h2><p>' . nl2br(h($cfg['pay_instructions'])) . '</p>'
    . '<p><a class="btn wa" href="' . h(wa_link($receiptText)) . '" target="_blank" rel="noopener">' . h(t('send_receipt')) . '</a></p>'
    . '<h2>' . h(t('support')) . '</h2><p class="muted">' . h(t('support_text')) . '</p>'
    . '<p><a class="btn ghost" href="' . h(wa_link($cfg['whatsapp_text'])) . '" target="_blank" rel="noopener">' . h(t('whatsapp')) . '</a></p></section>';

// Change password
echo '<section class="card"><h2>' . h(t('change_password')) . '</h2>'
    . '<form method="post"><input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'
    . '<input type="hidden" name="action" value="change_password">'
    . '<label>' . h(t('current_password')) . '<input type="password" name="current_password" required autocomplete="current-password"></label>'
    . '<label>' . h(t('new_password')) . '<input type="password" name="new_password" required minlength="10" autocomplete="new-password"></label>'
    . '<label>' . h(t('confirm')) . '<input type="password" name="confirm" required minlength="10" autocomplete="new-password"></label>'
    . '<button class="btn" type="submit">' . h(t('save')) . '</button></form></section>';

echo '</div>';

// Payment history
echo '<section class="card"><h2>' . h(t('invoices')) . ' — ' . h(t('history')) . '</h2>';
if (!$payments) {
    echo '<p class="muted">' . h(t('no_payments')) . '</p>';
} else {
    echo '<div class="table-wrap"><table><thead><tr><th>' . h(t('date')) . '</th><th>' . h(t('amount')) . '</th><th>'
        . h(t('method')) . '</th><th>' . h(t('reference')) . '</th><th>' . h(t('notes')) . '</th></tr></thead><tbody>';
    foreach ($payments as $p) {
        echo '<tr><td>' . h($p['paid_at']) . '</td><td>' . h(money($p['amount'])) . '</td><td>' . h($p['method'])
            . '</td><td>' . h($p['reference']) . '</td><td>' . h($p['note']) . '</td></tr>';
    }
    echo '</tbody></table></div>';
}
echo '</section>';
portal_foot();
