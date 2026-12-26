<?php
require __DIR__ . '/lib.php';
$me = require_login();
$cfg = portal_config();
$target = $me;
if (!empty($_GET['user_id']) && $me['role'] === 'admin') {
    $found = store()->findById((int)$_GET['user_id']);
    if ($found) $target = $found;
}
$payments = store()->listPayments((int)$target['id'], 12);
$invoiceNo = strtoupper(substr(preg_replace('/[^a-z]/i', '', $cfg['brand']), 0, 4)) . '-' . (int)$target['id'] . '-' . gmdate('Ym');
$plan = $target['plan'] !== '' ? $target['plan'] : t('pending_plan');
$receiptText = $cfg['receipt_text'] . ' ' . $target['email'] . ' · ' . $invoiceNo . ' · '
    . money($target['balance'] > 0 ? $target['balance'] : $target['monthly_amount']);

portal_head(t('invoice') . ' ' . $invoiceNo);
echo '<div class="card invoice"><div class="invoice-head"><div><h1>' . h(t('invoice')) . '</h1>'
    . '<p class="muted">' . h($invoiceNo) . '</p></div><div class="right"><strong>' . h($cfg['brand']) . '</strong>'
    . '<p class="muted">' . h($cfg['invoice_from']) . '</p></div></div>'
    . '<div class="row"><div><h2>' . h(t('billed_to')) . '</h2><p>' . h($target['name']) . '<br>' . h($target['email']) . '</p></div>'
    . '<div><dl><dt>' . h(t('issued')) . '</dt><dd>' . h(gmdate('Y-m-d')) . '</dd>'
    . '<dt>' . h(t('due')) . '</dt><dd>' . h($target['due_date'] !== '' ? $target['due_date'] : '—') . '</dd>'
    . '<dt>' . h(t('status')) . '</dt><dd><span class="badge st-' . h($target['payment_status']) . '">' . h(status_label($target['payment_status'])) . '</span></dd></dl></div></div>'
    . '<div class="table-wrap"><table><thead><tr><th>' . h(t('plan')) . '</th><th>' . h(t('monthly')) . '</th><th>'
    . h(t('balance')) . '</th></tr></thead><tbody><tr><td>' . h($plan) . '</td><td>' . h(money($target['monthly_amount']))
    . '</td><td>' . h(money($target['balance'])) . '</td></tr></tbody></table></div>'
    . '<p class="total">' . h(t('total_due')) . ': <strong>' . h(money($target['balance'] > 0 ? $target['balance'] : $target['monthly_amount'])) . '</strong></p>';
if ($target['notes'] !== '') echo '<p class="muted">' . nl2br(h($target['notes'])) . '</p>';
echo '<h2>' . h(t('pay_how')) . '</h2><p>' . nl2br(h($cfg['pay_instructions'])) . '</p>';
if ($payments) {
    echo '<h2>' . h(t('history')) . '</h2><div class="table-wrap"><table><thead><tr><th>' . h(t('date')) . '</th><th>'
        . h(t('amount')) . '</th><th>' . h(t('method')) . '</th><th>' . h(t('reference')) . '</th></tr></thead><tbody>';
    foreach ($payments as $p) {
        echo '<tr><td>' . h($p['paid_at']) . '</td><td>' . h(money($p['amount'])) . '</td><td>' . h($p['method'])
            . '</td><td>' . h($p['reference']) . '</td></tr>';
    }
    echo '</tbody></table></div>';
}
echo '<p class="no-print"><button class="btn" onclick="window.print()">' . h(t('print_invoice')) . '</button> '
    . '<a class="btn wa" href="' . h(wa_link($receiptText)) . '" target="_blank" rel="noopener">' . h(t('send_receipt')) . '</a></p></div>';
portal_foot();
