<?php
// Client portal — shared library (email login, billing, SQLite/JSON storage)
declare(strict_types=1);

function portal_config(): array {
    static $cfg = null;
    if ($cfg === null) $cfg = require __DIR__ . '/config.php';
    return $cfg;
}
function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function t(string $key): string {
    static $dict = [
        'en' => [
            'portal'=>'Client Portal','login'=>'Client Login','register'=>'Create account','setup'=>'Admin setup',
            'email'=>'Email','password'=>'Password','name'=>'Full name','confirm'=>'Confirm password',
            'sign_in'=>'Sign in','sign_out'=>'Sign out','create'=>'Create account','dashboard'=>'Dashboard',
            'welcome'=>'Welcome','account'=>'Account','plan'=>'Plan / Service','support'=>'Support',
            'invoices'=>'Invoices & payments','monthly'=>'Monthly amount','balance'=>'Balance due',
            'due'=>'Due date','status'=>'Payment status','history'=>'Payment history','no_payments'=>'No payments recorded yet.',
            'pay_how'=>'How to pay','print_invoice'=>'Print / download invoice','send_receipt'=>'Send receipt on WhatsApp',
            'member_since'=>'Member since','role'=>'Role','admin'=>'Admin','client'=>'Client',
            'change_password'=>'Change password','current_password'=>'Current password','new_password'=>'New password',
            'save'=>'Save','back_site'=>'← Back to website','no_account'=>'New client?','have_account'=>'Already have an account?',
            'forgot'=>'Forgot your password? Contact support on WhatsApp and we will help you reset it.',
            'setup_intro'=>'Create the first admin account. This page locks automatically once the admin exists. Clients then register with their email.',
            'register_intro'=>'Register with your email. Your plan and monthly bill are assigned by our team.',
            'login_intro'=>'Sign in with your email to see your plan, monthly bill and payment history.',
            'invalid_login'=>'Invalid email or password.','invalid_form'=>'Invalid form token. Try again.',
            'email_taken'=>'That email already has an account. Sign in instead.',
            'bad_email'=>'Enter a valid email address.','bad_name'=>'Enter your name.',
            'short_pass'=>'Password must be at least 10 characters.','pass_mismatch'=>'Passwords do not match.',
            'too_many'=>'Too many attempts. Wait a few minutes and try again.',
            'storage_error'=>'Portal storage is not writable. Ask the site admin to give the web server write access to portal/data/.',
            'pending_plan'=>'Pending assignment','active'=>'Active','inactive'=>'Inactive',
            'st_pending'=>'Pending','st_paid'=>'Paid','st_overdue'=>'Overdue','st_partial'=>'Partially paid','st_no_charge'=>'No charge',
            'date'=>'Date','amount'=>'Amount','method'=>'Method','reference'=>'Reference','notes'=>'Notes',
            'admin_panel'=>'Admin — clients & billing','clients'=>'Clients','create_client'=>'Create client',
            'edit_billing'=>'Edit billing','record_payment'=>'Record payment','initial_password'=>'Initial password (share with client)',
            'reset_password'=>'Reset password (optional)','internal_notes'=>'Internal notes (admin only)',
            'client_notes'=>'Billing notes (shown to client)','plan_select'=>'Plan','custom_plan'=>'Custom / other',
            'invoice'=>'Invoice','billed_to'=>'Billed to','issued'=>'Issued','total_due'=>'Total due',
            'password_changed'=>'Password changed.','saved'=>'Saved.','payment_recorded'=>'Payment recorded.',
            'client_created'=>'Client created.','wrong_current'=>'Current password is incorrect.',
            'support_text'=>'Questions about your bill or service? Message us on WhatsApp.',
            'whatsapp'=>'WhatsApp support','setup_locked'=>'Setup is locked — the admin account already exists.',
        ],
        'es' => [
            'portal'=>'Portal de clientes','login'=>'Portal clientes','register'=>'Crear cuenta','setup'=>'Configuración admin',
            'email'=>'Correo electrónico','password'=>'Contraseña','name'=>'Nombre completo','confirm'=>'Confirmar contraseña',
            'sign_in'=>'Iniciar sesión','sign_out'=>'Cerrar sesión','create'=>'Crear cuenta','dashboard'=>'Mi cuenta',
            'welcome'=>'Bienvenido','account'=>'Cuenta','plan'=>'Plan / Servicio','support'=>'Soporte',
            'invoices'=>'Facturas y pagos','monthly'=>'Monto mensual','balance'=>'Balance pendiente',
            'due'=>'Fecha de vencimiento','status'=>'Estado de pago','history'=>'Historial de pagos','no_payments'=>'Aún no hay pagos registrados.',
            'pay_how'=>'Cómo pagar','print_invoice'=>'Imprimir / descargar factura','send_receipt'=>'Enviar comprobante por WhatsApp',
            'member_since'=>'Cliente desde','role'=>'Rol','admin'=>'Admin','client'=>'Cliente',
            'change_password'=>'Cambiar contraseña','current_password'=>'Contraseña actual','new_password'=>'Nueva contraseña',
            'save'=>'Guardar','back_site'=>'← Volver al sitio web','no_account'=>'¿Cliente nuevo?','have_account'=>'¿Ya tienes cuenta?',
            'forgot'=>'¿Olvidaste tu contraseña? Escríbenos por WhatsApp y te ayudamos a restablecerla.',
            'setup_intro'=>'Crea la primera cuenta admin. Esta página se bloquea automáticamente cuando el admin exista. Luego los clientes se registran con su correo.',
            'register_intro'=>'Regístrate con tu correo. Nuestro equipo asigna tu plan y tu factura mensual.',
            'login_intro'=>'Inicia sesión con tu correo para ver tu plan, tu factura mensual y tu historial de pagos.',
            'invalid_login'=>'Correo o contraseña incorrectos.','invalid_form'=>'Token de formulario inválido. Inténtalo de nuevo.',
            'email_taken'=>'Ese correo ya tiene una cuenta. Inicia sesión.',
            'bad_email'=>'Escribe un correo válido.','bad_name'=>'Escribe tu nombre.',
            'short_pass'=>'La contraseña debe tener al menos 10 caracteres.','pass_mismatch'=>'Las contraseñas no coinciden.',
            'too_many'=>'Demasiados intentos. Espera unos minutos e inténtalo de nuevo.',
            'storage_error'=>'El almacenamiento del portal no tiene permisos de escritura. Pide al admin que dé acceso de escritura a portal/data/.',
            'pending_plan'=>'Por asignar','active'=>'Activo','inactive'=>'Inactivo',
            'st_pending'=>'Pendiente','st_paid'=>'Pagado','st_overdue'=>'Vencido','st_partial'=>'Pago parcial','st_no_charge'=>'Sin cargo',
            'date'=>'Fecha','amount'=>'Monto','method'=>'Método','reference'=>'Referencia','notes'=>'Notas',
            'admin_panel'=>'Admin — clientes y facturación','clients'=>'Clientes','create_client'=>'Crear cliente',
            'edit_billing'=>'Editar facturación','record_payment'=>'Registrar pago','initial_password'=>'Contraseña inicial (compartir con el cliente)',
            'reset_password'=>'Restablecer contraseña (opcional)','internal_notes'=>'Notas internas (solo admin)',
            'client_notes'=>'Notas de facturación (visibles al cliente)','plan_select'=>'Plan','custom_plan'=>'Personalizado / otro',
            'invoice'=>'Factura','billed_to'=>'Facturado a','issued'=>'Emitida','total_due'=>'Total a pagar',
            'password_changed'=>'Contraseña cambiada.','saved'=>'Guardado.','payment_recorded'=>'Pago registrado.',
            'client_created'=>'Cliente creado.','wrong_current'=>'La contraseña actual es incorrecta.',
            'support_text'=>'¿Preguntas sobre tu factura o servicio? Escríbenos por WhatsApp.',
            'whatsapp'=>'Soporte por WhatsApp','setup_locked'=>'Configuración bloqueada — la cuenta admin ya existe.',
        ],
    ];
    $lang = portal_config()['lang'] ?? 'en';
    return $dict[$lang][$key] ?? $dict['en'][$key] ?? $key;
}
function money($amount): string {
    $cfg = portal_config();
    return ($cfg['currency_symbol'] ?? '$') . number_format((float)$amount, 2);
}
function status_label(string $s): string {
    $map = ['pending'=>'st_pending','paid'=>'st_paid','overdue'=>'st_overdue','partial'=>'st_partial','no_charge'=>'st_no_charge'];
    return t($map[$s] ?? 'st_pending');
}
function wa_link(string $text): string {
    return 'https://wa.me/' . portal_config()['whatsapp'] . '?text=' . rawurlencode($text);
}

class PortalStore {
    private $pdo = null;
    private string $backend = 'unavailable';
    private string $dir;
    private string $jsonFile;
    public string $error = '';

    public function __construct() {
        $this->dir = __DIR__ . '/data';
        $this->jsonFile = $this->dir . '/portal.json';
        if (!is_dir($this->dir)) @mkdir($this->dir, 0775, true);
        if (!is_dir($this->dir) || !is_writable($this->dir)) { $this->error = 'data dir not writable'; return; }
        if (extension_loaded('pdo_sqlite')) {
            try {
                $this->pdo = new PDO('sqlite:' . $this->dir . '/portal.sqlite');
                $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS users(
                    id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, email TEXT NOT NULL UNIQUE,
                    pass_hash TEXT NOT NULL, role TEXT NOT NULL DEFAULT 'client', status TEXT NOT NULL DEFAULT 'active',
                    plan TEXT NOT NULL DEFAULT '', monthly_amount REAL NOT NULL DEFAULT 0, balance REAL NOT NULL DEFAULT 0,
                    due_date TEXT NOT NULL DEFAULT '', payment_status TEXT NOT NULL DEFAULT 'pending',
                    notes TEXT NOT NULL DEFAULT '', internal_notes TEXT NOT NULL DEFAULT '',
                    created_at TEXT NOT NULL, last_login TEXT NOT NULL DEFAULT '')");
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS payments(
                    id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL, amount REAL NOT NULL,
                    paid_at TEXT NOT NULL, method TEXT NOT NULL DEFAULT '', reference TEXT NOT NULL DEFAULT '',
                    note TEXT NOT NULL DEFAULT '', created_at TEXT NOT NULL)");
                // Migrations for older installs
                $cols = [];
                foreach ($this->pdo->query("PRAGMA table_info(users)") as $r) $cols[] = $r['name'];
                $add = ['status'=>"TEXT NOT NULL DEFAULT 'active'",'plan'=>"TEXT NOT NULL DEFAULT ''",
                    'monthly_amount'=>'REAL NOT NULL DEFAULT 0','balance'=>'REAL NOT NULL DEFAULT 0',
                    'due_date'=>"TEXT NOT NULL DEFAULT ''",'payment_status'=>"TEXT NOT NULL DEFAULT 'pending'",
                    'notes'=>"TEXT NOT NULL DEFAULT ''",'internal_notes'=>"TEXT NOT NULL DEFAULT ''",
                    'last_login'=>"TEXT NOT NULL DEFAULT ''"];
                foreach ($add as $c => $def) if (!in_array($c, $cols, true)) $this->pdo->exec("ALTER TABLE users ADD COLUMN $c $def");
                $this->backend = 'sqlite';
                return;
            } catch (Throwable $e) { $this->pdo = null; }
        }
        $this->backend = 'json';
        if (!file_exists($this->jsonFile)) $this->jsonWrite(['users'=>[], 'payments'=>[], 'next_user'=>1, 'next_payment'=>1]);
    }
    public function ready(): bool { return $this->backend !== 'unavailable'; }
    public function backend(): string { return $this->backend; }

    private function defaults(array $u): array {
        return array_merge(['id'=>0,'name'=>'','email'=>'','pass_hash'=>'','role'=>'client','status'=>'active',
            'plan'=>'','monthly_amount'=>0,'balance'=>0,'due_date'=>'','payment_status'=>'pending',
            'notes'=>'','internal_notes'=>'','created_at'=>'','last_login'=>''], $u);
    }
    private function jsonRead(): array {
        $raw = @file_get_contents($this->jsonFile);
        $d = $raw ? json_decode($raw, true) : null;
        if (!is_array($d)) $d = ['users'=>[], 'payments'=>[], 'next_user'=>1, 'next_payment'=>1];
        $d += ['users'=>[], 'payments'=>[], 'next_user'=>1, 'next_payment'=>1];
        return $d;
    }
    private function jsonWrite(array $d): bool {
        $fp = @fopen($this->jsonFile, 'c+');
        if (!$fp) return false;
        flock($fp, LOCK_EX); ftruncate($fp, 0); rewind($fp);
        fwrite($fp, json_encode($d, JSON_PRETTY_PRINT)); fflush($fp);
        flock($fp, LOCK_UN); fclose($fp);
        @chmod($this->jsonFile, 0660);
        return true;
    }
    private function jsonMutate(callable $fn) {
        $fp = @fopen($this->jsonFile, 'c+');
        if (!$fp) return null;
        flock($fp, LOCK_EX);
        $raw = stream_get_contents($fp);
        $d = $raw ? json_decode($raw, true) : null;
        if (!is_array($d)) $d = ['users'=>[], 'payments'=>[], 'next_user'=>1, 'next_payment'=>1];
        $d += ['users'=>[], 'payments'=>[], 'next_user'=>1, 'next_payment'=>1];
        $result = $fn($d);
        ftruncate($fp, 0); rewind($fp);
        fwrite($fp, json_encode($d, JSON_PRETTY_PRINT)); fflush($fp);
        flock($fp, LOCK_UN); fclose($fp);
        @chmod($this->jsonFile, 0660);
        return $result;
    }

    public function countUsers(): int {
        if ($this->backend === 'sqlite') return (int)$this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($this->backend === 'json') return count($this->jsonRead()['users']);
        return 0;
    }
    public function findByEmail(string $email): ?array {
        $email = strtolower(trim($email));
        if ($this->backend === 'sqlite') {
            $s = $this->pdo->prepare('SELECT * FROM users WHERE email=?'); $s->execute([$email]);
            $r = $s->fetch(PDO::FETCH_ASSOC); return $r ? $this->defaults($r) : null;
        }
        foreach ($this->jsonRead()['users'] as $u) if (strtolower($u['email']) === $email) return $this->defaults($u);
        return null;
    }
    public function findById(int $id): ?array {
        if ($this->backend === 'sqlite') {
            $s = $this->pdo->prepare('SELECT * FROM users WHERE id=?'); $s->execute([$id]);
            $r = $s->fetch(PDO::FETCH_ASSOC); return $r ? $this->defaults($r) : null;
        }
        foreach ($this->jsonRead()['users'] as $u) if ((int)$u['id'] === $id) return $this->defaults($u);
        return null;
    }
    public function listUsers(int $limit = 200): array {
        if ($this->backend === 'sqlite') {
            $s = $this->pdo->prepare('SELECT * FROM users ORDER BY role DESC, name ASC LIMIT ?');
            $s->bindValue(1, $limit, PDO::PARAM_INT); $s->execute();
            return array_map(fn($r) => $this->defaults($r), $s->fetchAll(PDO::FETCH_ASSOC));
        }
        $users = array_map(fn($u) => $this->defaults($u), $this->jsonRead()['users']);
        usort($users, fn($a,$b) => strcmp($a['name'], $b['name']));
        return array_slice($users, 0, $limit);
    }
    public function createUser(array $f): ?array {
        $now = gmdate('Y-m-d H:i:s');
        $u = $this->defaults(array_merge($f, ['email'=>strtolower(trim($f['email'])), 'created_at'=>$now]));
        unset($u['id']);
        if ($this->backend === 'sqlite') {
            try {
                $cols = array_keys($u);
                $sql = 'INSERT INTO users(' . implode(',', $cols) . ') VALUES(' . implode(',', array_fill(0, count($cols), '?')) . ')';
                $this->pdo->prepare($sql)->execute(array_values($u));
                return $this->findById((int)$this->pdo->lastInsertId());
            } catch (Throwable $e) { return null; }
        }
        return $this->jsonMutate(function (&$d) use ($u) {
            foreach ($d['users'] as $x) if (strtolower($x['email']) === $u['email']) return null;
            $u['id'] = (int)$d['next_user']++;
            $d['users'][] = $u;
            return $u;
        });
    }
    public function updateUser(int $id, array $fields): bool {
        unset($fields['id'], $fields['email'], $fields['created_at']);
        if (!$fields) return true;
        if ($this->backend === 'sqlite') {
            $set = implode(',', array_map(fn($c) => "$c=?", array_keys($fields)));
            try { $this->pdo->prepare("UPDATE users SET $set WHERE id=?")->execute([...array_values($fields), $id]); return true; }
            catch (Throwable $e) { return false; }
        }
        return (bool)$this->jsonMutate(function (&$d) use ($id, $fields) {
            foreach ($d['users'] as &$u) if ((int)$u['id'] === $id) { $u = array_merge($u, $fields); return true; }
            return false;
        });
    }
    public function listPayments(int $userId, int $limit = 100): array {
        if ($this->backend === 'sqlite') {
            $s = $this->pdo->prepare('SELECT * FROM payments WHERE user_id=? ORDER BY paid_at DESC, id DESC LIMIT ?');
            $s->bindValue(1, $userId, PDO::PARAM_INT); $s->bindValue(2, $limit, PDO::PARAM_INT); $s->execute();
            return $s->fetchAll(PDO::FETCH_ASSOC);
        }
        $p = array_values(array_filter($this->jsonRead()['payments'], fn($x) => (int)$x['user_id'] === $userId));
        usort($p, fn($a,$b) => strcmp($b['paid_at'], $a['paid_at']));
        return array_slice($p, 0, $limit);
    }
    public function recordPayment(int $userId, float $amount, string $paidAt, string $method, string $reference, string $note): bool {
        $user = $this->findById($userId);
        if (!$user || $amount <= 0) return false;
        $now = gmdate('Y-m-d H:i:s');
        if ($this->backend === 'sqlite') {
            try {
                $this->pdo->beginTransaction();
                $this->pdo->prepare('INSERT INTO payments(user_id,amount,paid_at,method,reference,note,created_at) VALUES(?,?,?,?,?,?,?)')
                    ->execute([$userId, $amount, $paidAt, $method, $reference, $note, $now]);
                $balance = max(0.0, round((float)$user['balance'] - $amount, 2));
                $status = $balance <= 0 ? 'paid' : 'partial';
                $this->pdo->prepare('UPDATE users SET balance=?, payment_status=? WHERE id=?')->execute([$balance, $status, $userId]);
                $this->pdo->commit(); return true;
            } catch (Throwable $e) { if ($this->pdo->inTransaction()) $this->pdo->rollBack(); return false; }
        }
        return (bool)$this->jsonMutate(function (&$d) use ($userId, $amount, $paidAt, $method, $reference, $note, $now) {
            foreach ($d['users'] as &$u) {
                if ((int)$u['id'] !== $userId) continue;
                $d['payments'][] = ['id'=>(int)$d['next_payment']++, 'user_id'=>$userId, 'amount'=>$amount,
                    'paid_at'=>$paidAt, 'method'=>$method, 'reference'=>$reference, 'note'=>$note, 'created_at'=>$now];
                $u['balance'] = max(0.0, round((float)($u['balance'] ?? 0) - $amount, 2));
                $u['payment_status'] = $u['balance'] <= 0 ? 'paid' : 'partial';
                return true;
            }
            return false;
        });
    }
}
function store(): PortalStore { static $s = null; if ($s === null) $s = new PortalStore(); return $s; }

function portal_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name(portal_config()['session_name'] ?? 'portal_session');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/portal/','secure'=>$https,'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
function csrf_token(): string {
    portal_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_check(): bool {
    portal_session();
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
}
function current_user(): ?array {
    portal_session();
    if (empty($_SESSION['uid'])) return null;
    $u = store()->findById((int)$_SESSION['uid']);
    if (!$u || $u['status'] !== 'active') return null;
    return $u;
}
function require_login(): array {
    if (!store()->ready()) { portal_error_page(t('storage_error')); }
    if (store()->countUsers() === 0) { header('Location: setup.php'); exit; }
    $u = current_user();
    if (!$u) { header('Location: login.php'); exit; }
    return $u;
}
function require_admin(): array {
    $u = require_login();
    if ($u['role'] !== 'admin') { header('Location: index.php'); exit; }
    return $u;
}
function flash(string $msg): void { portal_session(); $_SESSION['flash'] = $msg; }
function take_flash(): string { portal_session(); $m = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']); return (string)$m; }
function login_throttled(): bool {
    portal_session();
    $now = time();
    $_SESSION['attempts'] = array_values(array_filter($_SESSION['attempts'] ?? [], fn($x) => $x > $now - 600));
    return count($_SESSION['attempts']) >= 8;
}
function login_failed(): void { portal_session(); $_SESSION['attempts'][] = time(); }
function do_login(array $u): void {
    portal_session();
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    $_SESSION['attempts'] = [];
    store()->updateUser((int)$u['id'], ['last_login'=>gmdate('Y-m-d H:i:s')]);
}
function validate_new_account(string $name, string $email, string $pass, string $confirm): string {
    if (trim($name) === '') return t('bad_name');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return t('bad_email');
    if (strlen($pass) < 10) return t('short_pass');
    if ($pass !== $confirm) return t('pass_mismatch');
    if (store()->findByEmail($email)) return t('email_taken');
    return '';
}
function plan_options_html(string $selected): string {
    $out = '<option value="" data-amount="">— ' . h(t('pending_plan')) . ' —</option>';
    $found = false;
    foreach (portal_config()['plans'] ?? [] as $p) {
        $sel = ($selected === $p['name']) ? ' selected' : '';
        if ($sel) $found = true;
        $out .= '<option value="' . h($p['name']) . '" data-amount="' . h($p['amount']) . '"' . $sel . '>'
            . h($p['name']) . ' — ' . h(money($p['amount'])) . '</option>';
    }
    if ($selected !== '' && !$found) {
        $out .= '<option value="' . h($selected) . '" data-amount="" selected>' . h($selected) . ' (' . h(t('custom_plan')) . ')</option>';
    }
    return $out;
}

function portal_head(string $title): void {
    $cfg = portal_config();
    $u = current_user();
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store');
    echo '<!DOCTYPE html><html lang="' . h($cfg['lang']) . '"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<meta name="robots" content="noindex,nofollow">'
        . '<title>' . h($title) . ' · ' . h($cfg['brand']) . '</title>'
        . '<link rel="icon" href="../favicon.svg" type="image/svg+xml">'
        . '<link rel="stylesheet" href="style.css"><style>:root{'
        . '--bg:' . h($cfg['colors']['bg']) . ';--panel:' . h($cfg['colors']['panel']) . ';--ink:' . h($cfg['colors']['ink'])
        . ';--muted:' . h($cfg['colors']['muted']) . ';--accent:' . h($cfg['colors']['accent'])
        . ';--accent2:' . h($cfg['colors']['accent2']) . ';--line:' . h($cfg['colors']['line']) . '}</style></head><body>'
        . '<header class="top"><div class="wrap nav">';
    if (!empty($cfg['logo'])) echo '<a class="logo" href="../"><img src="' . h($cfg['logo']) . '" alt="' . h($cfg['brand']) . '"></a>';
    else echo '<a class="logo text-logo" href="../">' . h($cfg['brand_html'] ?? $cfg['brand']) . '</a>';
    echo '<nav class="links"><a href="../">' . h(t('back_site')) . '</a>';
    if ($u) {
        echo '<a href="index.php">' . h(t('dashboard')) . '</a>';
        if ($u['role'] === 'admin') echo '<a href="admin.php">' . h(t('admin_panel')) . '</a>';
        echo '<form method="post" action="logout.php" class="inline"><input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'
            . '<button class="btn small ghost" type="submit">' . h(t('sign_out')) . '</button></form>';
    } else {
        echo '<a href="login.php">' . h(t('sign_in')) . '</a><a class="btn small" href="register.php">' . h(t('register')) . '</a>';
    }
    echo '</nav></div></header><main class="wrap main">';
    $f = take_flash();
    if ($f !== '') echo '<div class="alert ok">' . h($f) . '</div>';
}
function portal_foot(): void {
    echo '</main><footer class="wrap foot">' . h(portal_config()['brand']) . ' · ' . h(t('portal')) . '</footer>'
        . '<script>document.querySelectorAll("select[data-plan-select]").forEach(function(s){s.addEventListener("change",function(){'
        . 'var a=s.options[s.selectedIndex].getAttribute("data-amount");var f=s.form.querySelector("[data-monthly-amount]");'
        . 'if(f&&a){f.value=Number(a).toFixed(2);}});});</script></body></html>';
}
function portal_error_page(string $msg): void {
    portal_head(t('portal'));
    echo '<div class="card narrow"><h1>' . h(t('portal')) . '</h1><div class="alert err">' . h($msg) . '</div></div>';
    portal_foot(); exit;
}
function auth_form(string $action, string $title, string $intro, string $err, bool $withName, string $submit, string $altHtml): void {
    portal_head($title);
    echo '<div class="card narrow"><h1>' . h($title) . '</h1><p class="muted">' . h($intro) . '</p>';
    if ($err !== '') echo '<div class="alert err">' . h($err) . '</div>';
    echo '<form method="post" action="' . h($action) . '"><input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
    if ($withName) echo '<label>' . h(t('name')) . '<input name="name" required autocomplete="name" value="' . h($_POST['name'] ?? '') . '"></label>';
    echo '<label>' . h(t('email')) . '<input type="email" name="email" required autocomplete="email" value="' . h($_POST['email'] ?? '') . '"></label>'
        . '<label>' . h(t('password')) . '<input type="password" name="password" required minlength="10" autocomplete="'
        . ($withName ? 'new-password' : 'current-password') . '"></label>';
    if ($withName) echo '<label>' . h(t('confirm')) . '<input type="password" name="confirm" required minlength="10" autocomplete="new-password"></label>';
    echo '<button class="btn wide" type="submit">' . h($submit) . '</button></form>'
        . '<p class="muted center">' . $altHtml . '</p></div>';
    portal_foot();
}
