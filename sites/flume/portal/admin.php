<?php
require __DIR__ . '/lib.php';
$admin = require_admin();
$err = '';

function billing_fields(): array {
    $status = (string)($_POST['payment_status'] ?? 'pending');
    if (!in_array($status, ['pending','paid','overdue','partial','no_charge'], true)) $status = 'pending';
    $due = trim((string)($_POST['due_date'] ?? ''));
    if ($due !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $due)) $due = '';
    return [
        'plan' => trim((string)($_POST['plan'] ?? '')),
        'monthly_amount' => max(0.0, round((float)($_POST['monthly_amount'] ?? 0), 2)),
        'balance' => max(0.0, round((float)($_POST['balance'] ?? 0), 2)),
        'due_date' => $due,
        'payment_status' => $status,
        'notes' => trim((string)($_POST['notes'] ?? '')),
        'internal_notes' => trim((string)($_POST['internal_notes'] ?? '')),
        'status' => (($_POST['status'] ?? 'active') === 'inactive') ? 'inactive' : 'active',
    ];
}
function billing_form_fields(array $v): void {
    echo '<label>' . h(t('plan_select'))
        . '<select name="plan" data-plan-select>' . plan_options_html((string)($v['plan'] ?? '')) . '</select></label>'
        . '<div class="row"><label>' . h(t('monthly')) . ' (' . h(portal_config()['currency']) . ')'
        . '<input type="number" name="monthly_amount" data-monthly-amount step="0.01" min="0" value="' . h(number_format((float)($v['monthly_amount'] ?? 0), 2, '.', '')) . '"></label>'
        . '<label>' . h(t('balance')) . ' (' . h(portal_config()['currency']) . ')'
        . '<input type="number" name="balance" step="0.01" min="0" value="' . h(number_format((float)($v['balance'] ?? 0), 2, '.', '')) . '"></label></div>'
        . '<div class="row"><label>' . h(t('due')) . '<input type="date" name="due_date" value="' . h($v['due_date'] ?? '') . '"></label>'
        . '<label>' . h(t('status')) . '<select name="payment_status">';
    foreach (['pending','paid','overdue','partial','no_charge'] as $s) {
        echo '<option value="' . h($s) . '"' . ((($v['payment_status'] ?? 'pending') === $s) ? ' selected' : '') . '>' . h(status_label($s)) . '</option>';
    }
    echo '</select></label></div>'
        . '<label>' . h(t('client_notes')) . '<textarea name="notes" rows="2">' . h($v['notes'] ?? '') . '</textarea></label>'
        . '<label>' . h(t('internal_notes')) . '<textarea name="internal_notes" rows="2">' . h($v['internal_notes'] ?? '') . '</textarea></label>'
        . '<label>' . h(t('account')) . '<select name="status">'
        . '<option value="active"' . ((($v['status'] ?? 'active') === 'active') ? ' selected' : '') . '>' . h(t('active')) . '</option>'
        . '<option value="inactive"' . ((($v['status'] ?? 'active') === 'inactive') ? ' selected' : '') . '>' . h(t('inactive')) . '</option>'
        . '</select></label>';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) $err = t('invalid_form');
    else {
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'create_client') {
            $name = trim((string)($_POST['name'] ?? ''));
            $email = strtolower(trim((string)($_POST['email'] ?? '')));
            $pass = (string)($_POST['password'] ?? '');
            $err = validate_new_account($name, $email, $pass, $pass);
            if ($err === '') {
                $u = store()->createUser(array_merge(billing_fields(), ['name'=>$name,'email'=>$email,
                    'pass_hash'=>password_hash($pass, PASSWORD_DEFAULT),'role'=>'client']));
                if ($u) { flash(t('client_created') . ' ' . $email); header('Location: admin.php?edit=' . (int)$u['id']); exit; }
                $err = t('email_taken');
            }
        } elseif ($action === 'edit_billing') {
            $id = (int)($_POST['user_id'] ?? 0);
            $target = store()->findById($id);
            if (!$target) $err = t('invalid_login');
            else {
                $fields = billing_fields();
                $fields['name'] = trim((string)($_POST['name'] ?? $target['name'])) ?: $target['name'];
                $reset = (string)($_POST['reset_password'] ?? '');
                if ($reset !== '') {
                    if (strlen($reset) < 10) $err = t('short_pass');
                    else $fields['pass_hash'] = password_hash($reset, PASSWORD_DEFAULT);
                }
                if ($err === '' && store()->updateUser($id, $fields)) {
                    flash(t('saved')); header('Location: admin.php?edit=' . $id); exit;
                }
                if ($err === '') $err = t('storage_error');
            }
        } elseif ($action === 'record_payment') {
            $id = (int)($_POST['user_id'] ?? 0);
            $amount = round((float)($_POST['amount'] ?? 0), 2);
            $paidAt = trim((string)($_POST['paid_at'] ?? gmdate('Y-m-d')));
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $paidAt)) $paidAt = gmdate('Y-m-d');
            if (store()->recordPayment($id, $amount, $paidAt,
                    trim((string)($_POST['method'] ?? '')), trim((string)($_POST['reference'] ?? '')),
                    trim((string)($_POST['note'] ?? '')))) {
                flash(t('payment_recorded')); header('Location: admin.php?edit=' . $id); exit;
            }
            $err = t('storage_error');
        }
    }
}

$users = store()->listUsers();
$editId = (int)($_GET['edit'] ?? 0);
$edit = $editId ? store()->findById($editId) : null;

portal_head(t('admin_panel'));
echo '<h1>' . h(t('admin_panel')) . '</h1>';
if ($err !== '') echo '<div class="alert err">' . h($err) . '</div>';

// Client list
echo '<section class="card"><h2>' . h(t('clients')) . ' (' . count($users) . ')</h2><div class="table-wrap"><table>'
    . '<thead><tr><th>' . h(t('name')) . '</th><th>' . h(t('email')) . '</th><th>' . h(t('plan_select')) . '</th><th>'
    . h(t('monthly')) . '</th><th>' . h(t('balance')) . '</th><th>' . h(t('due')) . '</th><th>' . h(t('status')) . '</th><th></th></tr></thead><tbody>';
foreach ($users as $u) {
    echo '<tr><td>' . h($u['name']) . ($u['role'] === 'admin' ? ' <span class="badge">' . h(t('admin')) . '</span>' : '') . '</td>'
        . '<td>' . h($u['email']) . '</td><td>' . h($u['plan'] !== '' ? $u['plan'] : t('pending_plan')) . '</td>'
        . '<td>' . h(money($u['monthly_amount'])) . '</td><td>' . h(money($u['balance'])) . '</td>'
        . '<td>' . h($u['due_date'] !== '' ? $u['due_date'] : '—') . '</td>'
        . '<td><span class="badge st-' . h($u['payment_status']) . '">' . h(status_label($u['payment_status'])) . '</span></td>'
        . '<td><a class="btn small ghost" href="admin.php?edit=' . (int)$u['id'] . '">' . h(t('edit_billing')) . '</a></td></tr>';
}
echo '</tbody></table></div></section>';

echo '<div class="grid">';
// Create client
echo '<section class="card"><h2>' . h(t('create_client')) . '</h2><form method="post">'
    . '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '"><input type="hidden" name="action" value="create_client">'
    . '<label>' . h(t('name')) . '<input name="name" required></label>'
    . '<label>' . h(t('email')) . '<input type="email" name="email" required></label>'
    . '<label>' . h(t('initial_password')) . '<input type="text" name="password" required minlength="10" autocomplete="off"></label>';
billing_form_fields(['plan'=>'','monthly_amount'=>0,'balance'=>0,'due_date'=>'','payment_status'=>'pending','notes'=>'','internal_notes'=>'','status'=>'active']);
echo '<button class="btn wide" type="submit">' . h(t('create_client')) . '</button></form></section>';

// Edit + payment
if ($edit) {
    echo '<section class="card"><h2>' . h(t('edit_billing')) . ' — ' . h($edit['name']) . '</h2>'
        . '<p class="muted">' . h($edit['email']) . ' · <a href="invoice.php?user_id=' . (int)$edit['id'] . '">' . h(t('print_invoice')) . '</a></p>'
        . '<form method="post"><input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'
        . '<input type="hidden" name="action" value="edit_billing"><input type="hidden" name="user_id" value="' . (int)$edit['id'] . '">'
        . '<label>' . h(t('name')) . '<input name="name" required value="' . h($edit['name']) . '"></label>';
    billing_form_fields($edit);
    echo '<label>' . h(t('reset_password')) . '<input type="text" name="reset_password" minlength="10" autocomplete="off"></label>'
        . '<button class="btn wide" type="submit">' . h(t('save')) . '</button></form>'
        . '<h2>' . h(t('record_payment')) . '</h2><form method="post">'
        . '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'
        . '<input type="hidden" name="action" value="record_payment"><input type="hidden" name="user_id" value="' . (int)$edit['id'] . '">'
        . '<div class="row"><label>' . h(t('amount')) . ' (' . h(portal_config()['currency']) . ')'
        . '<input type="number" name="amount" step="0.01" min="0.01" required value="' . h(number_format((float)($edit['balance'] > 0 ? $edit['balance'] : $edit['monthly_amount']), 2, '.', '')) . '"></label>'
        . '<label>' . h(t('date')) . '<input type="date" name="paid_at" required value="' . h(gmdate('Y-m-d')) . '"></label></div>'
        . '<div class="row"><label>' . h(t('method')) . '<input name="method" placeholder="BanReservas / transfer / cash"></label>'
        . '<label>' . h(t('reference')) . '<input name="reference"></label></div>'
        . '<label>' . h(t('notes')) . '<input name="note"></label>'
        . '<button class="btn wide" type="submit">' . h(t('record_payment')) . '</button></form>';
    $payments = store()->listPayments((int)$edit['id']);
    echo '<h2>' . h(t('history')) . '</h2>';
    if (!$payments) echo '<p class="muted">' . h(t('no_payments')) . '</p>';
    else {
        echo '<div class="table-wrap"><table><thead><tr><th>' . h(t('date')) . '</th><th>' . h(t('amount')) . '</th><th>'
            . h(t('method')) . '</th><th>' . h(t('reference')) . '</th></tr></thead><tbody>';
        foreach ($payments as $p) {
            echo '<tr><td>' . h($p['paid_at']) . '</td><td>' . h(money($p['amount'])) . '</td><td>' . h($p['method'])
                . '</td><td>' . h($p['reference']) . '</td></tr>';
        }
        echo '</tbody></table></div>';
    }
    echo '</section>';
}
echo '</div>';
portal_foot();
