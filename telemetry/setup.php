<?php
require __DIR__ . '/auth.php';
start_session();
if (store()->userCount() > 0) { header('Location: /securelogin/'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) $err = 'Invalid form token. Try again.';
    else {
        $u = trim((string)($_POST['username'] ?? ''));
        $p = (string)($_POST['password'] ?? '');
        $p2 = (string)($_POST['password2'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_.\-]{3,40}$/', $u)) $err = 'Username: 3–40 chars, letters/numbers/._- only.';
        elseif (strlen($p) < 10) $err = 'Password must be at least 10 characters.';
        elseif ($p !== $p2) $err = 'Passwords do not match.';
        elseif (store()->createUser($u, password_hash($p, PASSWORD_DEFAULT))) {
            session_regenerate_id(true);
            $_SESSION['user'] = $u;
            store()->logLogin($u, true);
            header('Location: /dashboard'); exit;
        } else $err = 'Could not create account.';
    }
}
page_head('Setup');
?>
<main class="auth-card">
  <div class="bolt">⚡</div>
  <h1>Telemetry setup</h1>
  <p class="muted">First run — create the admin account. Setup locks after this.</p>
  <?php if ($err): ?><div class="alert"><?=h($err)?></div><?php endif; ?>
  <form method="post" autocomplete="off">
    <input type="hidden" name="csrf" value="<?=h(csrf_token())?>">
    <label>Username<input name="username" required autofocus></label>
    <label>Password (min 10 chars)<input type="password" name="password" required minlength="10"></label>
    <label>Confirm password<input type="password" name="password2" required minlength="10"></label>
    <button type="submit">Create admin &amp; sign in</button>
  </form>
</main>
</body></html>
