<?php
// Telemetry dashboard — auth + storage (SQLite via PDO, JSON fallback)
declare(strict_types=1);

function data_dir(): string {
    // Prefer outside docroot: ../telemetry-data ; fall back to ./data (denied via .htaccess)
    $candidates = [dirname(__DIR__) . '/telemetry-data', __DIR__ . '/data'];
    foreach ($candidates as $d) {
        if (is_dir($d) && is_writable($d)) return $d;
        if (!is_dir($d) && @mkdir($d, 0700, true) && is_writable($d)) return $d;
    }
    return __DIR__ . '/data';
}

class Store {
    private $pdo = null;
    private string $jsonFile;
    private array $json = ['users'=>[], 'logins'=>[], 'settings'=>[], 'visits'=>[]];
    public string $backend;

    public function __construct() {
        $dir = data_dir();
        $this->jsonFile = $dir . '/telemetry.json';
        if (extension_loaded('pdo_sqlite')) {
            try {
                $this->pdo = new PDO('sqlite:' . $dir . '/telemetry.sqlite');
                $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS users(id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT UNIQUE NOT NULL, pass_hash TEXT NOT NULL, created_at TEXT NOT NULL)");
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS logins(id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT NOT NULL, ip TEXT, ua TEXT, ok INTEGER NOT NULL, at TEXT NOT NULL)");
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS settings(k TEXT PRIMARY KEY, v TEXT)");
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS visits(id INTEGER PRIMARY KEY AUTOINCREMENT, site TEXT NOT NULL, path TEXT NOT NULL, ref_host TEXT, visitor_hash TEXT, ua TEXT, at TEXT NOT NULL)");
                $this->pdo->exec("CREATE INDEX IF NOT EXISTS idx_visits_at ON visits(at)");
                $this->pdo->exec("CREATE INDEX IF NOT EXISTS idx_visits_site_at ON visits(site,at)");
                $this->backend = 'sqlite';
                return;
            } catch (Throwable $e) { $this->pdo = null; }
        }
        $this->backend = 'json';
        if (is_file($this->jsonFile)) {
            $d = json_decode((string)file_get_contents($this->jsonFile), true);
            if (is_array($d)) $this->json = array_merge($this->json, $d);
        }
    }
    private function saveJson(): void {
        file_put_contents($this->jsonFile, json_encode($this->json), LOCK_EX);
        @chmod($this->jsonFile, 0600);
    }
    public function userCount(): int {
        if ($this->pdo) return (int)$this->pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        return count($this->json['users']);
    }
    public function createUser(string $u, string $hash): bool {
        try {
            if ($this->pdo) {
                $s = $this->pdo->prepare("INSERT INTO users(username,pass_hash,created_at) VALUES(?,?,?)");
                return $s->execute([$u, $hash, gmdate('c')]);
            }
            foreach ($this->json['users'] as $x) if ($x['username'] === $u) return false;
            $this->json['users'][] = ['username'=>$u,'pass_hash'=>$hash,'created_at'=>gmdate('c')];
            $this->saveJson(); return true;
        } catch (Throwable $e) { return false; }
    }
    public function getUser(string $u): ?array {
        if ($this->pdo) {
            $s = $this->pdo->prepare("SELECT username,pass_hash FROM users WHERE username=?");
            $s->execute([$u]); $r = $s->fetch(PDO::FETCH_ASSOC);
            return $r ?: null;
        }
        foreach ($this->json['users'] as $x) if ($x['username'] === $u) return $x;
        return null;
    }
    public function logLogin(string $u, bool $ok): void {
        $ip = $_SERVER['REMOTE_ADDR'] ?? ''; $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 200);
        if ($this->pdo) {
            $s = $this->pdo->prepare("INSERT INTO logins(username,ip,ua,ok,at) VALUES(?,?,?,?,?)");
            $s->execute([$u,$ip,$ua,$ok?1:0,gmdate('c')]);
        } else {
            $this->json['logins'][] = ['username'=>$u,'ip'=>$ip,'ua'=>$ua,'ok'=>$ok?1:0,'at'=>gmdate('c')];
            $this->json['logins'] = array_slice($this->json['logins'], -200);
            $this->saveJson();
        }
    }
    public function recentLogins(int $n = 10): array {
        if ($this->pdo) {
            $s = $this->pdo->prepare("SELECT username,ip,ok,at FROM logins ORDER BY id DESC LIMIT ?");
            $s->bindValue(1, $n, PDO::PARAM_INT); $s->execute();
            return $s->fetchAll(PDO::FETCH_ASSOC);
        }
        return array_slice(array_reverse($this->json['logins']), 0, $n);
    }
    public function getSetting(string $k, string $def = ''): string {
        if ($this->pdo) {
            $s = $this->pdo->prepare("SELECT v FROM settings WHERE k=?"); $s->execute([$k]);
            $v = $s->fetchColumn(); return $v === false ? $def : (string)$v;
        }
        return $this->json['settings'][$k] ?? $def;
    }
    public function setSetting(string $k, string $v): void {
        if ($this->pdo) {
            $s = $this->pdo->prepare("INSERT INTO settings(k,v) VALUES(?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v");
            $s->execute([$k,$v]);
        } else { $this->json['settings'][$k] = $v; $this->saveJson(); }
    }
    public function recordVisit(string $site, string $path, string $refHost, string $visitorHash, string $ua): void {
        $at = gmdate('c');
        try {
            if ($this->pdo) {
                $st = $this->pdo->prepare("INSERT INTO visits(site,path,ref_host,visitor_hash,ua,at) VALUES(?,?,?,?,?,?)");
                $st->execute([$site,$path,$refHost ?: null,$visitorHash ?: null,substr($ua,0,200),$at]);
                // Keep ~13 months so month/year comparisons stay available.
                $this->pdo->exec("DELETE FROM visits WHERE at < '" . gmdate('c', time() - 400*86400) . "'");
            } else {
                if (!isset($this->json['visits']) || !is_array($this->json['visits'])) $this->json['visits'] = [];
                $this->json['visits'][] = ['site'=>$site,'path'=>$path,'ref_host'=>$refHost,'visitor_hash'=>$visitorHash,'ua'=>substr($ua,0,200),'at'=>$at];
                $cut = time() - 400*86400;
                $this->json['visits'] = array_values(array_filter($this->json['visits'], fn($v) => strtotime($v['at'] ?? '') >= $cut));
                if (count($this->json['visits']) > 50000) $this->json['visits'] = array_slice($this->json['visits'], -50000);
                $this->saveJson();
            }
        } catch (Throwable $e) { /* tracking must never break a page */ }
    }
    public function visitStats(): array {
        $rows = [];
        try {
            if ($this->pdo) {
                $rows = $this->pdo->query("SELECT site,path,ref_host,visitor_hash,at FROM visits ORDER BY at ASC")->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $rows = $this->json['visits'] ?? [];
            }
        } catch (Throwable $e) { $rows = []; }
        $tz = new DateTimeZone('America/New_York');
        $now = new DateTimeImmutable('now', $tz);
        $today = $now->setTime(0,0,0);
        $weekStart = $today->modify('-' . ((int)$today->format('N') - 1) . ' days');
        $monthStart = $today->modify('first day of this month');
        $ranges = [
            'today'     => [$today, $today->modify('+1 day')],
            'yesterday' => [$today->modify('-1 day'), $today],
            'last7'     => [$today->modify('-6 days'), $today->modify('+1 day')],
            'this_week' => [$weekStart, $weekStart->modify('+7 days')],
            'last30'    => [$today->modify('-29 days'), $today->modify('+1 day')],
            'this_month'=> [$monthStart, $monthStart->modify('+1 month')],
            'last_month'=> [$monthStart->modify('-1 month'), $monthStart],
            'last90'    => [$today->modify('-89 days'), $today->modify('+1 day')],
            'this_year' => [$today->setDate((int)$today->format('Y'), 1, 1), $today->setDate((int)$today->format('Y') + 1, 1, 1)],
            'total'     => [null, null],
        ];
        $sites = ['bowlink.net','flumedominicana.com','redesdelyaque.com','luiscgonzalez.com'];
        $norm = [];
        foreach ($rows as $r) {
            $site = strtolower(preg_replace('/^www\./','', trim((string)($r['site'] ?? ''))));
            if (!in_array($site, $sites, true)) continue;
            $ts = strtotime((string)($r['at'] ?? ''));
            if (!$ts) continue;
            $norm[] = ['site'=>$site,'path'=>(string)($r['path'] ?? '/'),'ref_host'=>(string)($r['ref_host'] ?? ''),
                       'visitor_hash'=>(string)($r['visitor_hash'] ?? ''),'ts'=>$ts,
                       'local'=>(new DateTimeImmutable('@'.$ts))->setTimezone($tz)];
        }
        $metric = function(array $list, $from, $to): array {
            $n = 0; $uniq = [];
            foreach ($list as $v) {
                if ($from && $v['local'] < $from) continue;
                if ($to && $v['local'] >= $to) continue;
                $n++; if ($v['visitor_hash'] !== '') $uniq[$v['visitor_hash']] = true;
            }
            return ['visits'=>$n,'unique'=>count($uniq)];
        };
        $totals = [];
        foreach ($ranges as $k=>$r) $totals[$k] = $metric($norm, $r[0], $r[1]);
        $totals['avg_per_day_30'] = round($totals['last30']['visits'] / 30, 1);
        $bySite = [];
        foreach ($sites as $site) {
            $list = array_values(array_filter($norm, fn($v) => $v['site'] === $site));
            $bySite[$site] = [];
            foreach (['today','yesterday','last7','this_week','last30','this_month','total'] as $k)
                $bySite[$site][$k] = $metric($list, $ranges[$k][0], $ranges[$k][1]);
        }
        $daily = [];
        for ($i = 29; $i >= 0; $i--) {
            $d = $today->modify('-'.$i.' days');
            $m = $metric($norm, $d, $d->modify('+1 day'));
            $daily[] = ['date'=>$d->format('Y-m-d'),'label'=>$d->format('M j'),'visits'=>$m['visits'],'unique'=>$m['unique']];
        }
        $top = function(string $field) use ($norm, $ranges): array {
            $counts = [];
            foreach ($norm as $v) {
                if ($v['local'] < $ranges['last30'][0] || $v['local'] >= $ranges['last30'][1]) continue;
                $key = $field === 'page' ? ($v['site'] . $v['path']) : $v['ref_host'];
                if ($key === '' || $key === null) continue;
                $counts[$key] = ($counts[$key] ?? 0) + 1;
            }
            arsort($counts);
            $out = [];
            foreach (array_slice($counts, 0, 8, true) as $k=>$n) $out[] = ['name'=>$k,'visits'=>$n];
            return $out;
        };
        return ['timezone'=>'America/New_York','totals'=>$totals,'by_site'=>$bySite,'daily30'=>$daily,
                'top_pages_30'=>$top('page'),'top_referrers_30'=>$top('ref'),
                'first_seen'=> $norm ? $norm[0]['local']->format('Y-m-d') : null,
                'tracking_since_note'=>'Counts start when the tracker was deployed; earlier visits were not recorded.'];
    }

}

function store(): Store { static $s = null; if (!$s) $s = new Store(); return $s; }

function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$https,'httponly'=>true,'samesite'=>'Lax']);
    session_name('telemetry_session');
    session_start();
}
function csrf_token(): string {
    start_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_check(): bool {
    start_session();
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
}
function current_user(): ?string { start_session(); return $_SESSION['user'] ?? null; }
function require_auth_page(): void {
    if (store()->userCount() === 0) { header('Location: /securelogin/setup'); exit; }
    if (!current_user()) { header('Location: /securelogin/'); exit; }
}
function require_auth_api(): void {
    if (!current_user()) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['error'=>'unauthorized']); exit;
    }
}
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function page_head(string $title): void {
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
       . '<meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<title>' . h($title) . ' · Telemetry ⚡</title>'
       . '<link rel="icon" type="image/svg+xml" href="/favicon.svg">'
       . '<link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png">'
       . '<link rel="shortcut icon" href="/favicon.ico">'
       . '<link rel="apple-touch-icon" href="/apple-touch-icon.png">'
       . '<link rel="stylesheet" href="/style.css?v=9"></head><body>';
}
