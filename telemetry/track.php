<?php
// First-party visit counter for Luis's sites. No cookies; raw IPs are never
// stored (only a salted hash for approximate unique-visitor counts).
require __DIR__ . '/auth.php';

$allowed = ['bowlink.net','flumedominicana.com','redesdelyaque.com','luiscgonzalez.com'];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$originHost = $origin ? strtolower((string)parse_url($origin, PHP_URL_HOST)) : '';
$originHost = preg_replace('/^www\./','', $originHost);
if ($origin && in_array($originHost, $allowed, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') { http_response_code(204); exit; }
if (($_SERVER['HTTP_DNT'] ?? '') === '1') { http_response_code(204); exit; }

$raw = file_get_contents('php://input');
$data = json_decode((string)$raw, true);
if (!is_array($data)) $data = $_REQUEST;
$site = strtolower(preg_replace('/^www\./','', trim((string)($data['site'] ?? $originHost))));
if (!in_array($site, $allowed, true)) { http_response_code(204); exit; }

$ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300);
if ($ua === '' || preg_match('/bot|crawl|spider|slurp|preview|monitor|uptime|curl|wget|python|headless|lighthouse|pingdom|statuscake|facebookexternalhit|whatsapp|telegrambot|discordbot/i', $ua)) {
    http_response_code(204); exit;
}
$path = (string)($data['path'] ?? '/');
$path = parse_url($path, PHP_URL_PATH) ?: '/';
$path = '/' . ltrim(substr(preg_replace('/[^A-Za-z0-9\-_\/\.]/','', $path), 0, 200), '/');
if (strpos($path, '/securelogin') === 0 || strpos($path, '/portal') === 0) { http_response_code(204); exit; }
$ref = (string)($data['ref'] ?? ($_SERVER['HTTP_REFERER'] ?? ''));
$refHost = $ref ? strtolower((string)parse_url($ref, PHP_URL_HOST)) : '';
$refHost = preg_replace('/^www\./','', $refHost);
if (in_array($refHost, $allowed, true)) $refHost = ''; // internal navigation is not a referrer

$salt = store()->getSetting('visit_salt', '');
if ($salt === '') { $salt = bin2hex(random_bytes(16)); store()->setSetting('visit_salt', $salt); }
$ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
$visitorHash = hash('sha256', $salt . '|' . $ip . '|' . $ua);
store()->recordVisit($site, $path, $refHost, $visitorHash, $ua);
http_response_code(204);
