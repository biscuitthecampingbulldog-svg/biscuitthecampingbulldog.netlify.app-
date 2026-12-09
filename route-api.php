<?php
/* Biscuit's RV route planner helper (added 2026-12-09).
   The page /rv-route-planner asks this file for places and RV-safe routes. This file adds the
   HERE map key on the server, so the key never shows in the page.
   The key lives in a file OUTSIDE the website folder: here-key.txt in the hosting account's home
   folder (one level above public_html). Jeffrey pastes it there himself. Until then, every answer
   is {"ok":false,"code":"not_ready"} and the page says the planner is almost ready.
   Daily limits keep it inside HERE's free amount. */

header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex');
header('Cache-Control: no-store');

function out($a) { echo json_encode($a, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); exit; }

// Only Biscuit's own pages may use this helper.
$origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
if ($origin !== '' && !preg_match('#^https://(www\.)?biscuitthecampingbulldog\.com$#', $origin)) { http_response_code(403); out(array('ok' => false, 'code' => 'forbidden')); }

$home = dirname(rtrim($_SERVER['DOCUMENT_ROOT'], '/'));
$keyFile = $home . '/here-key.txt';
$key = is_readable($keyFile) ? trim((string)@file_get_contents($keyFile)) : '';
if ($key === '' || !preg_match('#^[A-Za-z0-9_\-]{20,80}$#', $key)) out(array('ok' => false, 'code' => 'not_ready'));

// Small notebook for daily counts and saved answers, also outside the website folder.
if (isset($_GET['a']) && $_GET['a'] === 'status') out(array('ok' => true));

$data = $home . '/route-planner-data';
if (!is_dir($data)) @mkdir($data, 0700, true);
if (!is_dir($data) || !is_writable($data)) { $data = sys_get_temp_dir() . '/biscuit-route-planner'; if (!is_dir($data)) @mkdir($data, 0700, true); }

$a = isset($_GET['a']) ? $_GET['a'] : '';
$num = function ($k, $min, $max) { if (!isset($_GET[$k]) || !is_numeric($_GET[$k])) return null; $v = (float)$_GET[$k]; return ($v < $min || $v > $max) ? null : $v; };
$latlng = function ($k) { if (!isset($_GET[$k]) || !preg_match('#^(-?\d{1,2}(\.\d+)?),(-?\d{1,3}(\.\d+)?)$#', $_GET[$k], $m)) return null; $la = (float)$m[1]; $ln = (float)$m[3]; if ($la < -90 || $la > 90 || $ln < -180 || $ln > 180) return null; return round($la, 5) . ',' . round($ln, 5); };

// What may be searched for along a route (nothing else is passed to HERE).
$ALONG = array(
  'truck' => 'truck stop', 'rest' => 'rest area',
  'bucees' => "Buc-ee's", 'cracker' => 'Cracker Barrel', 'campingworld' => 'Camping World',
  'basspro' => 'Bass Pro Shops', 'cabelas' => "Cabela's", 'loves' => "Love's Travel Stop"
);

if ($a === 'find') {
  $q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
  $q = preg_replace('#\s+#', ' ', $q);
  if ($q === '' || strlen($q) > 120) out(array('ok' => false, 'code' => 'bad_input'));
  $at = $latlng('at'); if (!$at) $at = '39.5,-98.35';
  $url = 'https://discover.search.hereapi.com/v1/discover?' . http_build_query(array('q' => $q, 'at' => $at, 'limit' => 6, 'lang' => 'en-US'));
  $kind = 'find';
} elseif ($a === 'route') {
  $o = $latlng('o'); $d = $latlng('d');
  $h = $num('h', 6, 14.5); $w = $num('w', 5, 9); $l = $num('l', 10, 80); $wt = $num('wt', 2000, 80000);
  if (!$o || !$d || $h === null || $w === null || $l === null || $wt === null) out(array('ok' => false, 'code' => 'bad_input'));
  $p = array('transportMode' => 'truck', 'origin' => $o, 'destination' => $d, 'return' => 'polyline,summary', 'spans' => 'notices',
    'vehicle[height]' => (int)round($h * 30.48), 'vehicle[width]' => (int)round($w * 30.48), 'vehicle[length]' => (int)round($l * 30.48),
    'vehicle[grossWeight]' => (int)round($wt * 0.45359237), 'vehicle[trailerCount]' => (isset($_GET['tr']) && $_GET['tr'] === '1') ? 1 : 0);
  if (isset($_GET['lpg']) && $_GET['lpg'] === '1') $p['vehicle[shippedHazardousGoods]'] = 'gas';
  if (isset($_GET['nf']) && $_GET['nf'] === '1') $p['avoid[features]'] = 'ferry';
  $url = 'https://router.hereapi.com/v8/routes?' . http_build_query($p);
  $kind = 'route';
} elseif ($a === 'along') {
  $t = isset($_GET['t']) ? $_GET['t'] : '';
  $r = isset($_GET['r']) ? $_GET['r'] : '';
  $at = $latlng('at');
  if (!isset($ALONG[$t]) || !$at || !preg_match('#^[A-Za-z0-9_\-]{4,6000}$#', $r)) out(array('ok' => false, 'code' => 'bad_input'));
  $url = 'https://discover.search.hereapi.com/v1/discover?' . http_build_query(array('q' => $ALONG[$t], 'at' => $at, 'limit' => 25, 'lang' => 'en-US')) . '&route=' . $r . ';w=8000';
  $kind = 'along';
} else {
  out(array('ok' => false, 'code' => 'bad_input'));
}

// Saved answers: the same question within a day is answered without asking HERE again.
$cacheFile = $data . '/c-' . sha1($url) . '.json';
if (is_file($cacheFile) && filemtime($cacheFile) > time() - 86400) { $raw = @file_get_contents($cacheFile); if ($raw !== false) { echo $raw; exit; } }

// Daily limits (HERE's free amount): all calls, routes, and per visitor.
$day = gmdate('Y-m-d');
$ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'x';
$countFile = $data . '/count-' . $day . '.json';
$fh = @fopen($countFile, 'c+');
if ($fh) {
  flock($fh, LOCK_EX);
  $c = json_decode(stream_get_contents($fh), true); if (!is_array($c)) $c = array('all' => 0, 'route' => 0, 'ip' => array());
  $ipk = substr(sha1($ip . $day), 0, 16);
  $mine = isset($c['ip'][$ipk]) ? $c['ip'][$ipk] : 0;
  if ($c['all'] >= 900 || ($kind === 'route' && $c['route'] >= 150) || $mine >= 120) { flock($fh, LOCK_UN); fclose($fh); out(array('ok' => false, 'code' => 'busy')); }
  $c['all']++; if ($kind === 'route') $c['route']++; $c['ip'][$ipk] = $mine + 1;
  ftruncate($fh, 0); rewind($fh); fwrite($fh, json_encode($c)); fflush($fh); flock($fh, LOCK_UN); fclose($fh);
  if (mt_rand(1, 40) === 1) { foreach ((array)glob($data . '/*') as $f) { if (is_file($f) && filemtime($f) < time() - 3 * 86400) @unlink($f); } }
}

$full = $url . '&apiKey=' . rawurlencode($key);
$body = false; $status = 0;
if (function_exists('curl_init')) {
  $ch = curl_init($full);
  curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_HTTPHEADER => array('Accept: application/json')));
  $body = curl_exec($ch); $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
} else {
  $ctx = stream_context_create(array('http' => array('timeout' => 20, 'ignore_errors' => true)));
  $body = @file_get_contents($full, false, $ctx);
  if (isset($http_response_header[0]) && preg_match('#\s(\d{3})\s#', $http_response_header[0], $m)) $status = (int)$m[1];
}
if ($body === false || $status === 0) out(array('ok' => false, 'code' => 'offline'));
$j = json_decode($body, true);
if ($status === 401 || $status === 403) out(array('ok' => false, 'code' => 'key_problem'));
if ($status === 429) out(array('ok' => false, 'code' => 'busy'));
if ($status >= 400 || !is_array($j)) out(array('ok' => false, 'code' => 'no_answer'));

// Keep only what the page needs.
$place = function ($it) {
  $ph = '';
  if (isset($it['contacts'][0]['phone'][0]['value'])) $ph = $it['contacts'][0]['phone'][0]['value'];
  return array('title' => isset($it['title']) ? $it['title'] : '', 'label' => isset($it['address']['label']) ? $it['address']['label'] : '',
    'lat' => isset($it['position']['lat']) ? $it['position']['lat'] : null, 'lng' => isset($it['position']['lng']) ? $it['position']['lng'] : null, 'phone' => $ph);
};
if ($kind === 'route') {
  if (empty($j['routes'][0]['sections'])) {
    $res = array('ok' => false, 'code' => 'no_route', 'notices' => isset($j['notices']) ? array_map(function ($n) { return isset($n['code']) ? $n['code'] : ''; }, $j['notices']) : array());
  } else {
    $secs = array(); $len = 0; $dur = 0; $notes = array();
    foreach ($j['routes'][0]['sections'] as $s) {
      $secs[] = isset($s['polyline']) ? $s['polyline'] : '';
      if (isset($s['summary']['length'])) $len += $s['summary']['length'];
      if (isset($s['summary']['duration'])) $dur += $s['summary']['duration'];
      if (!empty($s['notices'])) foreach ($s['notices'] as $n) $notes[] = array('code' => isset($n['code']) ? $n['code'] : '', 'title' => isset($n['title']) ? $n['title'] : '', 'severity' => isset($n['severity']) ? $n['severity'] : '');
    }
    $res = array('ok' => true, 'polylines' => $secs, 'meters' => $len, 'seconds' => $dur, 'notices' => $notes);
  }
} else {
  $items = isset($j['items']) && is_array($j['items']) ? $j['items'] : array();
  $res = array('ok' => true, 'items' => array_values(array_filter(array_map($place, $items), function ($p) { return $p['lat'] !== null; })));
}
$enc = json_encode($res, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
if (!empty($res['ok'])) @file_put_contents($cacheFile, $enc);
echo $enc;
