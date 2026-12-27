<?php
require __DIR__ . '/auth.php';
start_session();
if (store()->userCount() === 0) { header('Location: /securelogin/setup'); exit; }
if (current_user()) { header('Location: /dashboard'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) $err = 'Invalid form token. Try again.';
    else {
        $u = trim((string)($_POST['username'] ?? ''));
        $p = (string)($_POST['password'] ?? '');
        $user = store()->getUser($u);
        if ($user && password_verify($p, $user['pass_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = $u;
            store()->logLogin($u, true);
            header('Location: /dashboard'); exit;
        }
        store()->logLogin($u, false);
        $err = 'Invalid username or password.';
    }
}
page_head('Sign in');
?>
<main class="auth-card">
  <div class="bolt">⚡</div>
  <h1>Telemetry</h1>
  <p class="muted">Sign in to view your system.</p>
  <?php if ($err): ?><div class="alert"><?=h($err)?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?=h(csrf_token())?>">
    <label>Username<input name="username" required autofocus autocomplete="username"></label>
    <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
    <button type="submit">Sign in</button>
  </form>
</main>
</body></html>
