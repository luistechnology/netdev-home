<?php
require __DIR__ . '/auth.php';
require_auth_api();
header('Content-Type: application/json');
header('Cache-Control: no-store');

function http_get(string $url, array $headers = [], int $timeout = 5, bool $verifyTls = true, array $resolve = []): array {
    $t0 = microtime(true);
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        $opts = [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => $timeout, CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5, CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => $verifyTls, CURLOPT_SSL_VERIFYHOST => $verifyTls ? 2 : 0,
            CURLOPT_USERAGENT => 'telemetry-dashboard/1.0',
            // HTTPS only — never follow a redirect down to plain HTTP.
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
        ];
        // Optional host:port:ip pins (CURLOPT_RESOLVE) — Host header and TLS SNI
        // still use the real hostname, only the TCP destination is overridden.
        if ($resolve && defined('CURLOPT_RESOLVE')) $opts[CURLOPT_RESOLVE] = $resolve;
        curl_setopt_array($ch, $opts);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch); $errno = curl_errno($ch);
        curl_close($ch);
        return ['status'=>$code, 'ms'=>round((microtime(true)-$t0)*1000), 'body'=>$body === false ? null : $body,
                'error'=>$err ?: null, 'errno'=>$errno ?: null];
    }
    $ctx = stream_context_create(['http'=>['timeout'=>$timeout,'header'=>implode("\r\n",$headers),'ignore_errors'=>true,'follow_location'=>1,'max_redirects'=>5],
        'ssl'=>['verify_peer'=>$verifyTls,'verify_peer_name'=>$verifyTls]]);
    $body = @file_get_contents($url, false, $ctx);
    $code = 0;
    foreach (($http_response_header ?? []) as $ln) if (preg_match('#^HTTP/\S+ (\d+)#', $ln, $m)) $code = (int)$m[1];
    return ['status'=>$code, 'ms'=>round((microtime(true)-$t0)*1000), 'body'=>$body === false ? null : $body,
            'error'=>$body === false ? 'request failed (no curl)' : null, 'errno'=>null];
}

// Diagnostic line for a failed call: endpoint, HTTP code, curl error. Never secrets.
function diag(string $label, array $r): string {
    $d = $label . ' → HTTP ' . $r['status'];
    if (!empty($r['error'])) $d .= ' — ' . $r['error'] . (!empty($r['errno']) ? ' (curl ' . $r['errno'] . ')' : '');
    elseif ($r['status'] !== 200 && $r['body']) $d .= ' — ' . substr(preg_replace('/\s+/', ' ', strip_tags((string)$r['body'])), 0, 120);
    return $d;
}
function attempt(string $label, array $r): array {
    return ['endpoint'=>$label,'http'=>$r['status'],'ms'=>$r['ms'],'error'=>$r['error'],'errno'=>$r['errno'] ?? null];
}

// ---- NAS ----
$load = [null,null,null];
if (is_readable('/proc/loadavg')) {
    $p = preg_split('/\s+/', trim((string)file_get_contents('/proc/loadavg')));
    $load = [(float)$p[0], (float)$p[1], (float)$p[2]];
}
$cores = 1;
if (is_readable('/proc/cpuinfo')) $cores = max(1, substr_count((string)file_get_contents('/proc/cpuinfo'), 'processor'));
$mem = ['total_kb'=>null,'available_kb'=>null,'used_pct'=>null];
if (is_readable('/proc/meminfo')) {
    $mi = (string)file_get_contents('/proc/meminfo');
    if (preg_match('/MemTotal:\s+(\d+)/', $mi, $m)) $mem['total_kb'] = (int)$m[1];
    if (preg_match('/MemAvailable:\s+(\d+)/', $mi, $m)) $mem['available_kb'] = (int)$m[1];
    if ($mem['total_kb'] && $mem['available_kb'] !== null)
        $mem['used_pct'] = round(100 * (1 - $mem['available_kb'] / $mem['total_kb']), 1);
}
$uptime = null;
if (is_readable('/proc/uptime')) $uptime = (int)floatval(explode(' ', trim((string)file_get_contents('/proc/uptime')))[0]);
$diskPath = is_dir('/volume1') ? '/volume1' : __DIR__;
$diskTotal = @disk_total_space($diskPath); $diskFree = @disk_free_space($diskPath);
$disk = ['path'=>$diskPath, 'total'=>$diskTotal ?: null, 'free'=>$diskFree ?: null,
         'used_pct'=>($diskTotal && $diskFree !== false) ? round(100*(1-$diskFree/$diskTotal),1) : null];

// ---- Sites ----
// Per Luis (2026-12-26): public IP + HTTPS only first. The dashboard runs ON
// the NAS, so a request to the home WAN IP can fail on routers without NAT
// hairpin even while the site is up for everyone else — that made healthy
// sites show red. So: try public-IP-pinned first, then the same HTTPS vhost
// pinned to the NAS LAN IP (Host/SNI still select the right site/cert), then
// normal public DNS. A site is up if ANY HTTPS path answers 2xx/3xx, and the
// dashboard labels which path proved it, with each attempt shown.
$publicIp = '108.27.174.165';
$nasLanIp = '10.10.1.68';
$siteUrls = ['https://bowlink.net','https://flumedominicana.com','https://redesdelyaque.com','https://luiscgonzalez.com','https://telemetry.bowlink.net'];
function site_check_pinned(array $urls, string $ip, string $via): array {
    $out = [];
    if (function_exists('curl_multi_init')) {
        $mh = curl_multi_init(); $handles = [];
        foreach ($urls as $url) {
            $host = parse_url($url, PHP_URL_HOST);
            $resolve = [$host . ':443:' . $ip];
            if (substr_count($host, '.') === 1) $resolve[] = 'www.' . $host . ':443:' . $ip;
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5, CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5,
                CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_USERAGENT => 'telemetry-dashboard/1.0',
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_RESOLVE => $resolve,
            ]);
            curl_multi_add_handle($mh, $ch); $handles[$url] = $ch;
        }
        do { $st = curl_multi_exec($mh, $running); if ($running) curl_multi_select($mh, 0.5); } while ($running && $st === CURLM_OK);
        foreach ($handles as $url => $ch) {
            $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $out[$url] = ['url'=>$url,'host'=>parse_url($url, PHP_URL_HOST),'status'=>$code,
                'ms'=>round(curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000),
                'ok'=>$code >= 200 && $code < 400,'error'=>curl_error($ch) ?: null,'via'=>$via];
            curl_multi_remove_handle($mh, $ch); curl_close($ch);
        }
        curl_multi_close($mh);
        return $out;
    }
    foreach ($urls as $url) {
        $host = parse_url($url, PHP_URL_HOST);
        $resolve = [$host . ':443:' . $ip];
        if (substr_count($host, '.') === 1) $resolve[] = 'www.' . $host . ':443:' . $ip;
        $r = http_get($url, [], 5, false, $resolve);
        $out[$url] = ['url'=>$url,'host'=>$host,'status'=>$r['status'],'ms'=>$r['ms'],
                      'ok'=>$r['status'] >= 200 && $r['status'] < 400,'error'=>$r['error'],'via'=>$via];
    }
    return $out;
}
$sitesByUrl = [];
$attemptsByUrl = [];
foreach ([['public-ip', $publicIp], ['nas-lan', $nasLanIp]] as [$via, $ip]) {
    $pending = array_values(array_filter($siteUrls, fn($u) => empty($sitesByUrl[$u]['ok'])));
    if (!$pending) break;
    foreach (site_check_pinned($pending, $ip, $via) as $url => $r) {
        $attemptsByUrl[$url][] = ['via'=>$via,'status'=>$r['status'],'ms'=>$r['ms'],'error'=>$r['error']];
        if ($r['ok'] || !isset($sitesByUrl[$url])) $sitesByUrl[$url] = $r;
    }
}
foreach ($siteUrls as $url) {
    if (!empty($sitesByUrl[$url]['ok'])) continue;
    $r = http_get($url, [], 5, true);
    $attemptsByUrl[$url][] = ['via'=>'public-dns','status'=>$r['status'],'ms'=>$r['ms'],'error'=>$r['error']];
    if (($r['status'] >= 200 && $r['status'] < 400) || !isset($sitesByUrl[$url])) {
        $sitesByUrl[$url] = ['url'=>$url,'host'=>parse_url($url, PHP_URL_HOST),'status'=>$r['status'],'ms'=>$r['ms'],
                             'ok'=>$r['status'] >= 200 && $r['status'] < 400,'error'=>$r['error'],'via'=>'public-dns'];
    }
}
$sites = [];
foreach ($siteUrls as $url) { $r = $sitesByUrl[$url]; $r['attempts'] = $attemptsByUrl[$url] ?? []; $sites[] = $r; }

// ---- UniFi ----
// Paths tried in order, HTTPS only, reachable if ANY works:
//  1. Cloud Site Manager API https://api.ui.com/v1/hosts (+devices/sites)
//     with X-API-KEY — primary public path, no port forwarding needed.
//  2. Direct to the configured host (default public IP https://108.27.174.165;
//     a saved unifi_host overrides), port 443 first then 8443.
//  3. LAN fallback https://10.10.1.1 (labeled as such) if not already tried.
// Direct ports are probed WITHOUT the API key first: UniFi answers
// 401/403/login-redirect unauthenticated, another service (e.g. the NAS,
// which WAN 443 forwards to) answers 404 — so the key is only sent to a
// port that looks like UniFi.
function unifi_probe(string $base, array &$attempts): bool {
    $probe = http_get($base . '/proxy/network/api/s/default/stat/device', ['Accept: application/json'], 4, false);
    $attempts[] = attempt('probe ' . $base . ' stat/device', $probe);
    return in_array($probe['status'], [200, 301, 302, 401, 403], true);
}
function unifi_candidates(string $host): array {
    $host = preg_replace('#^http://#i', 'https://', $host); // HTTPS only
    $parts = parse_url($host);
    $cands = [$host];
    if (!empty($parts['host'])) {
        $port = $parts['port'] ?? null;
        if ($port === null || $port === 443 || $port === 8443) {
            $alt = ($port === 8443) ? 443 : 8443;
            $cands[] = 'https://' . $parts['host'] . ':' . $alt;
        }
    }
    return $cands;
}
function unifi_direct(string $base, string $key, array &$attempts): array {
    $out = ['reachable'=>false,'via'=>null,'devices'=>[],'clients'=>null,'health'=>null,
            'integration_sites'=>null,'errors'=>[]];
    $hdr = ['X-API-KEY: ' . $key, 'Accept: application/json'];
    $dev = http_get($base . '/proxy/network/api/s/default/stat/device', $hdr, 5, false);
    $attempts[] = attempt($base . ' stat/device', $dev);
    if ($dev['status'] === 200 && $dev['body']) {
        $j = json_decode($dev['body'], true);
        if (isset($j['data']) && is_array($j['data'])) {
            $out['reachable'] = true; $out['via'] = 'network-api';
            foreach ($j['data'] as $d) {
                $out['devices'][] = [
                    'name'=>$d['name'] ?? ($d['hostname'] ?? ($d['mac'] ?? '?')),
                    'model'=>$d['model'] ?? null, 'type'=>$d['type'] ?? null,
                    'state'=>isset($d['state']) ? (int)$d['state'] : null,
                    'uptime'=>$d['uptime'] ?? null, 'ip'=>$d['ip'] ?? null,
                    'clients'=>$d['num_sta'] ?? null,
                    'mac'=>$d['mac'] ?? null, 'version'=>$d['version'] ?? null,
                    'wan_ip'=>$d['wan1']['ip'] ?? ($d['wan']['ip'] ?? null),
                    'tx_bytes'=>$d['tx_bytes'] ?? null, 'rx_bytes'=>$d['rx_bytes'] ?? null,
                ];
            }
        } else $out['errors'][] = diag('stat/device', $dev) . ' (unexpected JSON)';
    } else $out['errors'][] = diag('stat/device', $dev);
    $health = http_get($base . '/proxy/network/api/s/default/stat/health', $hdr, 5, false);
    $attempts[] = attempt($base . ' stat/health', $health);
    if ($health['status'] === 200 && $health['body']) {
        $j = json_decode($health['body'], true);
        if (isset($j['data']) && is_array($j['data'])) {
            $out['reachable'] = true; $out['via'] = $out['via'] ?? 'network-api';
            $h = [];
            foreach ($j['data'] as $sub) {
                $h[] = ['subsystem'=>$sub['subsystem'] ?? '?','status'=>$sub['status'] ?? null,
                        'wan_ip'=>$sub['wan_ip'] ?? null,'num_sta'=>$sub['num_sta'] ?? null,
                        'tx_bytes_r'=>$sub['tx_bytes-r'] ?? null,'rx_bytes_r'=>$sub['rx_bytes-r'] ?? null,
                        'latency'=>$sub['latency'] ?? null];
            }
            $out['health'] = $h;
        } else $out['errors'][] = diag('stat/health', $health) . ' (unexpected JSON)';
    } else $out['errors'][] = diag('stat/health', $health);
    if ($out['via'] === 'network-api') {
        $sta = http_get($base . '/proxy/network/api/s/default/stat/sta', $hdr, 5, false);
        $attempts[] = attempt($base . ' stat/sta', $sta);
        if ($sta['status'] === 200 && $sta['body']) {
            $j = json_decode($sta['body'], true); $list = $j['data'] ?? [];
            $bySsid = []; $byBand = []; $wired = 0; $rows = [];
            foreach ($list as $c) {
                $isWired = !empty($c['is_wired']);
                $band = null;
                if ($isWired) { $wired++; }
                else {
                    $ssid = $c['essid'] ?? '(unknown)'; $bySsid[$ssid] = ($bySsid[$ssid] ?? 0) + 1;
                    $band = ($c['radio_proto'] ?? '') === 'ng' || ($c['channel'] ?? 99) <= 14 ? '2.4 GHz' : '5 GHz';
                    if (isset($c['channel'])) $byBand[$band] = ($byBand[$band] ?? 0) + 1;
                }
                $rows[] = [
                    'name'=>$c['name'] ?? ($c['hostname'] ?? ($c['mac'] ?? '?')),
                    'hostname'=>$c['hostname'] ?? null, 'ip'=>$c['ip'] ?? null,
                    'mac'=>$c['mac'] ?? null, 'ssid'=>$isWired ? null : ($c['essid'] ?? null),
                    'wired'=>$isWired, 'band'=>$band, 'channel'=>$c['channel'] ?? null,
                    'signal'=>$c['signal'] ?? ($c['rssi'] ?? null),
                    'ap_mac'=>$c['ap_mac'] ?? null, 'sw_mac'=>$c['sw_mac'] ?? null,
                    'network'=>$c['network'] ?? null, 'uptime'=>$c['uptime'] ?? null,
                    'tx_bytes'=>$c['tx_bytes'] ?? null, 'rx_bytes'=>$c['rx_bytes'] ?? null,
                ];
            }
            $out['clients'] = ['total'=>count($list),'wired'=>$wired,'wireless'=>count($list)-$wired,
                               'by_ssid'=>$bySsid,'by_band'=>$byBand,'list'=>array_slice($rows, 0, 500)];
        }
    }
    if (!$out['reachable']) {
        $intSites = http_get($base . '/proxy/network/integration/v1/sites', $hdr, 5, false);
        $attempts[] = attempt($base . ' integration/v1/sites', $intSites);
        if ($intSites['status'] === 200 && $intSites['body']) {
            $j = json_decode($intSites['body'], true);
            $list = $j['data'] ?? (is_array($j) ? $j : []);
            if (is_array($list)) {
                $out['reachable'] = true; $out['via'] = 'integration-api';
                $out['integration_sites'] = array_map(fn($x) => $x['name'] ?? ($x['id'] ?? '?'), $list);
                $siteId = $list[0]['id'] ?? null;
                if ($siteId) {
                    $idev = http_get($base . '/proxy/network/integration/v1/sites/' . rawurlencode((string)$siteId) . '/devices', $hdr, 5, false);
                    $attempts[] = attempt($base . ' integration/v1/devices', $idev);
                    if ($idev['status'] === 200 && $idev['body']) {
                        $dj = json_decode($idev['body'], true);
                        foreach (($dj['data'] ?? []) as $d) {
                            $st = strtoupper((string)($d['state'] ?? ''));
                            $out['devices'][] = [
                                'name'=>$d['name'] ?? '?', 'model'=>$d['model'] ?? null,
                                'type'=>$d['type'] ?? null,
                                'state'=>($st === 'ONLINE' || $st === '1') ? 1 : 0,
                                'uptime'=>$d['uptimeSec'] ?? null, 'ip'=>$d['ipAddress'] ?? null,
                                'clients'=>null, 'wan_ip'=>null, 'tx_bytes'=>null, 'rx_bytes'=>null,
                                'mac'=>$d['macAddress'] ?? ($d['mac'] ?? null),
                                'version'=>$d['firmwareVersion'] ?? ($d['version'] ?? null),
                            ];
                        }
                    } else $out['errors'][] = diag('integration/v1/devices', $idev);
                }
            } else $out['errors'][] = diag('integration/v1/sites', $intSites) . ' (unexpected JSON)';
        } else $out['errors'][] = diag('integration/v1/sites', $intSites);
    }
    return $out;
}
function unifi_cloud(string $key, array &$attempts): array {
    $out = ['reachable'=>false,'via'=>null,'devices'=>[],'clients'=>null,'health'=>null,
            'cloud_hosts'=>null,'cloud_sites'=>null,'wan_ip'=>null,'errors'=>[]];
    $hdr = ['X-API-KEY: ' . $key, 'Accept: application/json'];
    $hosts = http_get('https://api.ui.com/v1/hosts?pageSize=100', $hdr, 8, true);
    $attempts[] = attempt('cloud https://api.ui.com/v1/hosts', $hosts);
    if ($hosts['status'] !== 200 || !$hosts['body']) {
        $out['errors'][] = diag('cloud /v1/hosts', $hosts)
            . (in_array($hosts['status'], [401, 403], true)
               ? ' — key rejected by Site Manager; create a Site Manager API key at unifi.ui.com → Settings → API Keys and save it in Settings (a console Integrations key may not work for cloud)' : '');
        return $out;
    }
    $j = json_decode($hosts['body'], true);
    if (!isset($j['data']) || !is_array($j['data'])) {
        $out['errors'][] = diag('cloud /v1/hosts', $hosts) . ' (unexpected JSON)';
        return $out;
    }
    $out['reachable'] = true; $out['via'] = 'site-manager-api';
    $out['cloud_hosts'] = [];
    foreach ($j['data'] as $h) {
        $rs = $h['reportedState'] ?? [];
        $name = $rs['name'] ?? ($rs['hostname'] ?? ($h['userData']['name'] ?? ($h['id'] ?? '?')));
        $out['cloud_hosts'][] = ['name'=>$name,'type'=>$h['type'] ?? null,
            'ip'=>$h['ipAddress'] ?? null,'last_change'=>$h['lastConnectionStateChange'] ?? null];
        if (!$out['wan_ip'] && !empty($h['ipAddress'])) $out['wan_ip'] = $h['ipAddress'];
    }
    $dev = http_get('https://api.ui.com/v1/devices?pageSize=100', $hdr, 8, true);
    $attempts[] = attempt('cloud https://api.ui.com/v1/devices', $dev);
    if ($dev['status'] === 200 && $dev['body']) {
        $dj = json_decode($dev['body'], true);
        foreach (($dj['data'] ?? []) as $group) {
            foreach (($group['devices'] ?? []) as $d) {
                $st = strtolower((string)($d['status'] ?? ''));
                $up = null;
                if (!empty($d['startupTime'])) { $t = strtotime((string)$d['startupTime']); if ($t) $up = max(0, time() - $t); }
                $out['devices'][] = [
                    'name'=>$d['name'] ?? ($d['mac'] ?? '?'),
                    'model'=>$d['model'] ?? ($d['shortname'] ?? null),
                    'type'=>$d['productLine'] ?? null,
                    'state'=>($st === 'online' || $st === 'connected') ? 1 : 0,
                    'uptime'=>$up, 'ip'=>$d['ip'] ?? null, 'clients'=>null,
                    'wan_ip'=>!empty($d['isConsole']) ? $out['wan_ip'] : null,
                    'tx_bytes'=>null, 'rx_bytes'=>null,
                    'mac'=>$d['mac'] ?? null,
                    'version'=>$d['version'] ?? ($d['firmwareVersion'] ?? null),
                    'is_console'=>!empty($d['isConsole']),
                ];
            }
        }
    } else $out['errors'][] = diag('cloud /v1/devices', $dev);
    $sites = http_get('https://api.ui.com/v1/sites?pageSize=100', $hdr, 8, true);
    $attempts[] = attempt('cloud https://api.ui.com/v1/sites', $sites);
    if ($sites['status'] === 200 && $sites['body']) {
        $sj = json_decode($sites['body'], true);
        $out['cloud_sites'] = [];
        foreach (($sj['data'] ?? []) as $site) {
            $meta = $site['meta'] ?? []; $stats = $site['statistics'] ?? [];
            $out['cloud_sites'][] = ['name'=>$meta['name'] ?? ($meta['desc'] ?? ($site['siteId'] ?? '?')),
                'clients'=>$stats['counts']['total_user'] ?? ($stats['total_user'] ?? null),
                'devices'=>$stats['counts']['total_device'] ?? ($stats['total_device'] ?? null)];
        }
    } else $out['errors'][] = diag('cloud /v1/sites', $sites);
    return $out;
}

$uHost = rtrim(trim(store()->getSetting('unifi_host', 'https://108.27.174.165')), '/');
if ($uHost === '') $uHost = 'https://108.27.174.165';
$uHost = preg_replace('#^http://#i', 'https://', $uHost); // HTTPS only
$uKey = trim(store()->getSetting('unifi_api_key', ''));
$uCloudKey = trim(store()->getSetting('unifi_cloud_api_key', ''));
if ($uCloudKey === '') $uCloudKey = $uKey; // fall back to the saved UniFi key
$unifi = ['configured'=>($uKey !== '' || $uCloudKey !== ''), 'host'=>$uHost,
          'key_set'=>$uKey !== '', 'cloud_key_set'=>trim(store()->getSetting('unifi_cloud_api_key', '')) !== '',
          'reachable'=>false, 'via'=>null, 'path'=>null, 'paths'=>[], 'hosts_tried'=>[],
          'devices'=>[], 'clients'=>null, 'health'=>null, 'cloud_hosts'=>null,
          'cloud_sites'=>null, 'wan_ip'=>null, 'error'=>null, 'attempts'=>[]];
if ($unifi['configured']) {
    $pathErrors = [];
    // 1) Cloud Site Manager (primary public path)
    if ($uCloudKey !== '') {
        $r = unifi_cloud($uCloudKey, $unifi['attempts']);
        $unifi['paths'][] = ['name'=>'cloud · Site Manager (api.ui.com)','ok'=>$r['reachable'],
                             'detail'=>$r['reachable'] ? count($r['cloud_hosts'] ?? []) . ' host(s)' : implode(' · ', $r['errors'])];
        if ($r['reachable']) {
            $unifi = array_merge($unifi, ['reachable'=>true,'via'=>$r['via'],
                'path'=>'cloud · Site Manager (api.ui.com)','host'=>'https://api.ui.com',
                'devices'=>$r['devices'],'cloud_hosts'=>$r['cloud_hosts'],
                'cloud_sites'=>$r['cloud_sites'],'wan_ip'=>$r['wan_ip']]);
            if ($r['errors']) $pathErrors[] = 'cloud partial: ' . implode(' · ', $r['errors']);
        } else $pathErrors[] = 'cloud: ' . implode(' · ', $r['errors']);
    }
    // 2) Direct to configured host (public IP by default), 443 then 8443
    // 3) LAN fallback, labeled, if the configured host is not already LAN
    $directTargets = [];
    if ($uKey !== '') {
        $cfgHost = parse_url($uHost, PHP_URL_HOST) ?? '';
        $isLan = (bool)preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)/', $cfgHost);
        $directTargets[] = ['label'=>($cfgHost === '108.27.174.165' ? 'public-ip direct' : ($isLan ? 'LAN direct' : 'direct')), 'host'=>$uHost];
        if (!$isLan) $directTargets[] = ['label'=>'LAN fallback', 'host'=>'https://10.10.1.1'];
    }
    foreach ($directTargets as $target) {
        if ($unifi['reachable']) break;
        $cands = unifi_candidates($target['host']);
        $unifi['hosts_tried'] = array_merge($unifi['hosts_tried'], $cands);
        $picked = null;
        foreach ($cands as $cand) if (unifi_probe($cand, $unifi['attempts'])) { $picked = $cand; break; }
        if ($picked === null) {
            $detail = 'no UniFi answer on ' . implode(' or ', $cands) . ' (HTTPS)';
            $unifi['paths'][] = ['name'=>$target['label'],'ok'=>false,'detail'=>$detail];
            $pathErrors[] = $target['label'] . ': ' . $detail;
            continue;
        }
        $r = unifi_direct($picked, $uKey, $unifi['attempts']);
        $unifi['paths'][] = ['name'=>$target['label'] . ' (' . $picked . ')','ok'=>$r['reachable'],
                             'detail'=>$r['reachable'] ? $r['via'] : implode(' · ', $r['errors'])];
        if ($r['reachable']) {
            $unifi = array_merge($unifi, ['reachable'=>true,'via'=>$r['via'],
                'path'=>$target['label'] . ' (' . $picked . ')','host'=>$picked,
                'devices'=>$r['devices'],'clients'=>$r['clients'],'health'=>$r['health'],
                'integration_sites'=>$r['integration_sites'] ?? null]);
            foreach (($r['health'] ?? []) as $sub) if (($sub['subsystem'] ?? '') === 'wan' && !empty($sub['wan_ip'])) $unifi['wan_ip'] = $sub['wan_ip'];
            if ($r['errors']) $pathErrors[] = $target['label'] . ' partial: ' . implode(' · ', $r['errors']);
        } else $pathErrors[] = $target['label'] . ': ' . implode(' · ', $r['errors']);
    }
    if ($pathErrors) $unifi['error'] = ($unifi['reachable'] ? 'Reachable via ' . $unifi['path'] . '. Other path(s): ' : '')
                                     . implode(' · ', $pathErrors);
}


// ---- UISP ----
// Normalize base: trim, drop trailing slash, drop a pasted /nms suffix.
$uispBase = preg_replace('#^http://#i', 'https://', rtrim(trim(store()->getSetting('uisp_base_url', '')), '/')); // HTTPS only
if (substr($uispBase, -4) === '/nms') $uispBase = substr($uispBase, 0, -4);
$uispToken = trim(store()->getSetting('uisp_api_token', ''));
$uisp = ['configured'=>($uispBase !== '' && $uispToken !== ''), 'base'=>$uispBase ?: null,
         'base_set'=>$uispBase !== '', 'token_set'=>$uispToken !== '',
         'reachable'=>false, 'devices'=>null, 'sites'=>null, 'error'=>null, 'attempts'=>[]];
if ($uisp['configured']) {
    $hdr = ['x-auth-token: ' . $uispToken, 'Accept: application/json'];
    $errors = [];
    $dev = http_get($uispBase . '/nms/api/v2.1/devices', $hdr, 8, true);
    $uisp['attempts'][] = attempt('nms/api/v2.1/devices', $dev);
    if ($dev['status'] === 200 && $dev['body']) {
        $list = json_decode($dev['body'], true);
        if (is_array($list)) {
            $uisp['reachable'] = true;
            $online = 0; $rows = [];
            foreach ($list as $d) {
                $id = $d['identification'] ?? []; $ov = $d['overview'] ?? [];
                $st = $ov['status'] ?? null;
                if ($st === 'active' || $st === 'online') $online++;
                $ip = $id['ip'] ?? ($ov['ipAddress'] ?? ($d['ipAddress'] ?? null));
                if ($ip === null && !empty($d['ipAddresses'][0]) && is_string($d['ipAddresses'][0])) $ip = $d['ipAddresses'][0];
                $rows[] = ['id'=>$id['id'] ?? null,
                           'name'=>$id['name'] ?? ($id['hostname'] ?? '?'),
                           'hostname'=>$id['hostname'] ?? null,
                           'model'=>$id['modelName'] ?? ($id['model'] ?? null),
                           'type'=>$id['type'] ?? null, 'role'=>$id['role'] ?? null,
                           'status'=>$st,'site'=>$id['site']['name'] ?? null,
                           'site_id'=>$id['site']['id'] ?? null,
                           'ip'=>$ip, 'mac'=>$id['mac'] ?? ($d['mac'] ?? null),
                           'version'=>$id['firmwareVersion'] ?? ($ov['firmwareVersion'] ?? null),
                           'last_seen'=>$ov['lastSeen'] ?? ($d['lastSeen'] ?? null)];
            }
            $uisp['devices'] = ['total'=>count($list),'online'=>$online,'offline'=>count($list)-$online,
                                'list'=>$rows];
        } else $errors[] = diag('devices', $dev) . ' (unexpected JSON — is the base URL the UISP server root?)';
    } else $errors[] = diag('devices', $dev);
    if ($uisp['reachable']) {
        $st = http_get($uispBase . '/nms/api/v2.1/sites', $hdr, 8, true);
        $uisp['attempts'][] = attempt('nms/api/v2.1/sites', $st);
        if ($st['status'] === 200 && $st['body']) {
            $list = json_decode($st['body'], true);
            if (is_array($list)) {
                $rows = [];
                foreach ($list as $site) {
                    $id = $site['identification'] ?? []; $q = $site['qos'] ?? [];
                    $rows[] = ['id'=>$id['id'] ?? null,'name'=>$id['name'] ?? '?',
                               'type'=>$id['type'] ?? null,'status'=>$id['status'] ?? null,
                               'outage_score'=>$q['outageScore'] ?? null];
                }
                $uisp['sites'] = ['total'=>count($list),'list'=>$rows];
            } else $errors[] = diag('sites', $st) . ' (unexpected JSON)';
        } else $errors[] = diag('sites', $st);
    }
    if ($errors) $uisp['error'] = ($uisp['reachable'] ? 'partial: ' : '') . implode(' · ', $errors);
}

echo json_encode([
    'time'=>gmdate('c'), 'server_time'=>date('Y-m-d H:i:s T'),
    'php'=>PHP_VERSION, 'backend'=>store()->backend,
    'hostname'=>gethostname() ?: null,
    'load'=>$load, 'cores'=>$cores,
    'cpu_pct'=>$load[0] !== null ? min(100, round(100 * $load[0] / $cores, 1)) : null,
    'memory'=>$mem, 'uptime_s'=>$uptime, 'disk'=>$disk,
    'public_ip'=>$publicIp, 'sites'=>$sites, 'visits'=>store()->visitStats(), 'unifi'=>$unifi, 'uisp'=>$uisp,
    'logins'=>store()->recentLogins(10),
]);
