<?php
require __DIR__ . '/auth.php';
require_auth_page();
$msg = ''; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) $err = 'Invalid form token.';
    else {
        $host = trim((string)($_POST['unifi_host'] ?? ''));
        if ($host !== '' && !preg_match('#^https://[A-Za-z0-9.\-]+(:\d+)?$#', $host)) $err = 'UniFi host must be HTTPS, like https://108.27.174.165';
        $base = trim((string)($_POST['uisp_base_url'] ?? ''));
        if (!$err && $base !== '' && !preg_match('#^https://[A-Za-z0-9.\-]+(:\d+)?(/.*)?$#', $base)) $err = 'UISP base URL must be HTTPS.';
        if (!$err) {
            store()->setSetting('unifi_host', $host !== '' ? rtrim($host,'/') : 'https://108.27.174.165');
            $k = trim((string)($_POST['unifi_api_key'] ?? ''));
            if ($k !== '') store()->setSetting('unifi_api_key', $k);
            if (!empty($_POST['unifi_clear'])) store()->setSetting('unifi_api_key', '');
            $ck = trim((string)($_POST['unifi_cloud_api_key'] ?? ''));
            if ($ck !== '') store()->setSetting('unifi_cloud_api_key', $ck);
            if (!empty($_POST['unifi_cloud_clear'])) store()->setSetting('unifi_cloud_api_key', '');
            $baseNorm = rtrim($base,'/');
            if (substr($baseNorm,-4) === '/nms') $baseNorm = substr($baseNorm,0,-4);
            store()->setSetting('uisp_base_url', $baseNorm);
            $t = trim((string)($_POST['uisp_api_token'] ?? ''));
            if ($t !== '') store()->setSetting('uisp_api_token', $t);
            if (!empty($_POST['uisp_clear'])) store()->setSetting('uisp_api_token', '');
            // Confirm by re-reading what actually persisted (never echo secret values).
            $msg = 'Settings saved ✓ UniFi host: ' . store()->getSetting('unifi_host','')
                 . ' · UniFi API key: ' . (store()->getSetting('unifi_api_key','') !== '' ? 'saved' : 'not set')
                 . ' · Site Manager cloud key: ' . (store()->getSetting('unifi_cloud_api_key','') !== '' ? 'saved' : 'not set (falls back to UniFi key)')
                 . ' · UISP base: ' . (store()->getSetting('uisp_base_url','') ?: 'not set')
                 . ' · UISP token: ' . (store()->getSetting('uisp_api_token','') !== '' ? 'saved' : 'not set') . '.';
        }
    }
}
$uHost = store()->getSetting('unifi_host', 'https://108.27.174.165');
$uKeySet = store()->getSetting('unifi_api_key','') !== '';
$uCloudKeySet = store()->getSetting('unifi_cloud_api_key','') !== '';
$uispBase = store()->getSetting('uisp_base_url','');
$uispSet = store()->getSetting('uisp_api_token','') !== '';
page_head('Settings');
?>
<header class="top"><div class="brand">⚡ Telemetry</div>
<nav><a href="/dashboard">Dashboard</a><a href="/settings" class="active">Settings</a>
<span class="muted"><?=h(current_user())?></span><a href="/logout">Sign out</a></nav></header>
<main class="wrap narrow">
  <h1>Settings</h1>
  <?php if ($msg): ?><div class="alert ok"><?=h($msg)?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert"><?=h($err)?></div><?php endif; ?>
  <form method="post" class="panel" autocomplete="off">
    <input type="hidden" name="csrf" value="<?=h(csrf_token())?>">
    <h2>UniFi Network</h2>
    <p class="muted">Create an API key in UniFi <b>Settings → Control Plane → Integrations</b>, then paste it here. Stored in the dashboard database, never shown back.</p>
    <p class="muted">All telemetry is <b>HTTPS only</b>. UniFi paths, in order: <b>1)</b> Cloud Site Manager API (https://api.ui.com) — primary public path; <b>2)</b> direct to the host below (default public IP <b>https://108.27.174.165</b>, port 443 then 8443; a saved host overrides the default, clear + save to reset); <b>3)</b> LAN fallback https://10.10.1.1. Reachable if any path works; the dashboard shows which. Note: WAN 443 forwards to the NAS and 8443 is not forwarded, so direct public-IP UniFi will not answer until 8443 is forwarded to the gateway — cloud needs no forwarding.</p>
    <label>UniFi host<input name="unifi_host" value="<?=h($uHost)?>" placeholder="https://108.27.174.165"></label>
    <label>API key <?= $uKeySet ? '<span class="badge ok">saved</span>' : '<span class="badge">not set</span>' ?>
      <input type="password" name="unifi_api_key" placeholder="<?= $uKeySet ? '•••••••• (leave blank to keep)' : 'Paste API key' ?>"></label>
    <?php if ($uKeySet): ?><label class="check"><input type="checkbox" name="unifi_clear" value="1"> Remove saved UniFi API key</label><?php endif; ?>
    <label>Site Manager cloud API key <?= $uCloudKeySet ? '<span class="badge ok">saved</span>' : '<span class="badge">not set</span>' ?>
      <input type="password" name="unifi_cloud_api_key" placeholder="<?= $uCloudKeySet ? '•••••••• (leave blank to keep)' : 'Paste Site Manager key (unifi.ui.com → Settings → API Keys)' ?>"></label>
    <p class="muted">Optional but recommended: the cloud path uses this key, falling back to the UniFi API key above if empty. A console Integrations key may be rejected by Site Manager — if the dashboard shows cloud 401, create a Site Manager key and paste it here.</p>
    <?php if ($uCloudKeySet): ?><label class="check"><input type="checkbox" name="unifi_cloud_clear" value="1"> Remove saved Site Manager cloud key</label><?php endif; ?>
    <h2>UISP</h2>
    <p class="muted">UISP base URL (e.g. https://uisp.ui.com or your self-hosted server) + API token from UISP settings.</p>
    <label>UISP base URL<input name="uisp_base_url" value="<?=h($uispBase)?>" placeholder="https://uisp.ui.com"></label>
    <label>API token <?= $uispSet ? '<span class="badge ok">saved</span>' : '<span class="badge">not set</span>' ?>
      <input type="password" name="uisp_api_token" placeholder="<?= $uispSet ? '•••••••• (leave blank to keep)' : 'Paste API token' ?>"></label>
    <?php if ($uispSet): ?><label class="check"><input type="checkbox" name="uisp_clear" value="1"> Remove saved UISP token</label><?php endif; ?>
    <button type="submit">Save settings</button>
  </form>
</main>
</body></html>
