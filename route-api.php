<?php
/* Biscuit's Paw Trails route helper (added 2026-12-09, switched to openrouteservice the same day).
   The page /rv-route-planner asks this file for places and RV-safe routes. This file adds the
   free openrouteservice (HeiGIT) key on the server, so the key never shows in the page
   (HeiGIT's FAQ asks for exactly this: requests go server-side, the key stays private).
   The key lives in a file OUTSIDE the website folder: ors-key.txt in the hosting account's home
   folder (one level above public_html). Jeffrey pastes it there himself. Until then, every answer
   is {"ok":false,"code":"not_ready"} and the page says the planner is almost ready.
   openrouteservice is always free (no paid plans). Daily limits below stay under its free amount:
   2,000 routes and 3,000 place searches a day. */

header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex');
header('Cache-Control: no-store');

function out($a) { echo json_encode($a, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); exit; }

// Only Biscuit's own pages may use this helper.
$origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
if ($origin !== '' && !preg_match('#^https://(www\.)?biscuitthecampingbulldog\.com$#', $origin)) { http_response_code(403); out(array('ok' => false, 'code' => 'forbidden')); }

$home = dirname(rtrim($_SERVER['DOCUMENT_ROOT'], '/'));
$keyFile = $home . '/ors-key.txt';
$key = is_readable($keyFile) ? trim((string)@file_get_contents($keyFile)) : '';
if ($key === '' || !preg_match('#^[A-Za-z0-9_\-\.=+/]{20,4096}$#', $key)) out(array('ok' => false, 'code' => 'not_ready'));

if (isset($_GET['a']) && $_GET['a'] === 'status') out(array('ok' => true));

// Small notebook for daily counts and saved answers, also outside the website folder.
$data = $home . '/route-planner-data';
if (!is_dir($data)) @mkdir($data, 0700, true);
if (!is_dir($data) || !is_writable($data)) { $data = sys_get_temp_dir() . '/biscuit-route-planner'; if (!is_dir($data)) @mkdir($data, 0700, true); }

define('ORS_BASE', 'https://api.heigit.org');

$a = isset($_GET['a']) ? $_GET['a'] : '';
$num = function ($k, $min, $max) { if (!isset($_GET[$k]) || !is_numeric($_GET[$k])) return null; $v = (float)$_GET[$k]; return ($v < $min || $v > $max) ? null : $v; };
$latlng = function ($k) { if (!isset($_GET[$k]) || !preg_match('#^(-?\d{1,2}(\.\d+)?),(-?\d{1,3}(\.\d+)?)$#', $_GET[$k], $m)) return null; $la = (float)$m[1]; $ln = (float)$m[3]; if ($la < -90 || $la > 90 || $ln < -180 || $ln > 180) return null; return array(round($la, 5), round($ln, 5)); };

// What may be searched for along a route (nothing else is passed on), and the names that count.
$ALONG = array(
  'truck' => array('q' => array('Travel Center', 'Flying J', 'Truck Stop'), 're' => "#travel ?cent|flying j|truck ?stop|petro|pilot|love'?s|\\bTA\\b#i"),
  'rest' => array('q' => array('Rest Area', 'Welcome Center'), 're' => '#rest (area|stop)|welcome center#i'),
  'bucees' => array('q' => array("Buc-ee's"), 're' => '#buc-?ee#i'),
  'cracker' => array('q' => array('Cracker Barrel'), 're' => '#cracker barrel#i'),
  'campingworld' => array('q' => array('Camping World'), 're' => '#camping world#i'),
  'basspro' => array('q' => array('Bass Pro Shops'), 're' => '#bass pro#i'),
  'cabelas' => array('q' => array("Cabela's"), 're' => '#cabela#i'),
  'loves' => array('q' => array("Love's Travel Stop"), 're' => "#love'?s#i")
);

function miles_between($a, $b) {
  $r = M_PI / 180; $dLa = ($b[0] - $a[0]) * $r; $dLn = ($b[1] - $a[1]) * $r;
  $x = sin($dLa / 2) * sin($dLa / 2) + cos($a[0] * $r) * cos($b[0] * $r) * sin($dLn / 2) * sin($dLn / 2);
  return 2 * 3958.8 * asin(min(1, sqrt($x)));
}

// Daily limits: routes, place searches and per visitor. Returns false when today's limit is reached.
function take($data, $kind, $n) {
  $day = gmdate('Y-m-d');
  $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'x';
  $fh = @fopen($data . '/count-' . $day . '.json', 'c+');
  if (!$fh) return true;
  flock($fh, LOCK_EX);
  $c = json_decode(stream_get_contents($fh), true); if (!is_array($c)) $c = array();
  if (!isset($c['geo'])) $c['geo'] = 0; if (!isset($c['route'])) $c['route'] = 0; if (!isset($c['ip'])) $c['ip'] = array();
  $ipk = substr(sha1($ip . $day), 0, 16);
  $mine = isset($c['ip'][$ipk]) ? $c['ip'][$ipk] : 0;
  $limit = $kind === 'route' ? 1800 : 2700;
  if ($c[$kind] + $n > $limit || $mine + $n > 400) { flock($fh, LOCK_UN); fclose($fh); return false; }
  $c[$kind] += $n; $c['ip'][$ipk] = $mine + $n;
  ftruncate($fh, 0); rewind($fh); fwrite($fh, json_encode($c)); fflush($fh); flock($fh, LOCK_UN); fclose($fh);
  if (mt_rand(1, 40) === 1) { foreach ((array)glob($data . '/*') as $f) { if (is_file($f) && filemtime($f) < time() - 3 * 86400) @unlink($f); } }
  return true;
}

// One call to openrouteservice. Returns array(status, decoded json or null).
function ors($key, $path, $body = null) {
  $url = ORS_BASE . $path;
  $hdr = array('Accept: application/json, application/geo+json', 'Authorization: ' . $key);
  if ($body !== null) $hdr[] = 'Content-Type: application/json';
  $resp = false; $status = 0;
  if (function_exists('curl_init')) {
    $ch = curl_init($url);
    $o = array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_HTTPHEADER => $hdr);
    if ($body !== null) { $o[CURLOPT_POST] = true; $o[CURLOPT_POSTFIELDS] = json_encode($body); }
    curl_setopt_array($ch, $o);
    $resp = curl_exec($ch); $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  } else {
    $http = array('timeout' => 25, 'ignore_errors' => true, 'header' => implode("\r\n", $hdr));
    if ($body !== null) { $http['method'] = 'POST'; $http['content'] = json_encode($body); }
    $resp = @file_get_contents($url, false, stream_context_create(array('http' => $http)));
    if (isset($http_response_header[0]) && preg_match('#\s(\d{3})\s#', $http_response_header[0], $m)) $status = (int)$m[1];
  }
  if ($resp === false || $status === 0) return array(0, null);
  return array($status, json_decode($resp, true));
}
function fail_for($status) {
  if ($status === 0) return 'offline';
  if ($status === 401 || $status === 403) return 'key_problem';
  if ($status === 429) return 'busy';
  return 'no_answer';
}

// Steep stretches of 7% or more from openrouteservice's steepness info (values -5..5:
// 3 = 7-10%, 4 = 10-16%, 5 = 16% or more; minus means downhill). Stretches next to each other
// going the same way are joined, and only those half a mile or longer are kept.
// Returns null when the route came back without steepness info.
function steep_stretches($f) {
  if (!isset($f['properties']['extras']['steepness']['values']) || !is_array($f['properties']['extras']['steepness']['values'])) return null;
  $c = $f['geometry']['coordinates']; $n = count($c);
  $cum = array(0.0);
  for ($i = 1; $i < $n; $i++) $cum[$i] = $cum[$i - 1] + miles_between(array($c[$i - 1][1], $c[$i - 1][0]), array($c[$i][1], $c[$i][0]));
  // Steep runs (7%+), then join runs going the same way with only a short gap between them.
  $runs = array();
  foreach ($f['properties']['extras']['steepness']['values'] as $seg) {
    if (!is_array($seg) || count($seg) < 3) continue;
    $a = (int)$seg[0]; $b = min((int)$seg[1], $n - 1); $val = (int)$seg[2];
    if ($a < 0 || $a >= $n || $b < $a) continue;
    $dir = $val >= 3 ? 'up' : ($val <= -3 ? 'down' : '');
    if ($dir === '') continue;
    $runs[] = array('a' => $a, 'b' => $b, 'dir' => $dir, 'lvl' => abs($val));
  }
  $out = array();
  foreach ($runs as $r) {
    $k = count($out) - 1;
    if ($k >= 0 && $out[$k]['dir'] === $r['dir'] && $cum[$r['a']] - $cum[$out[$k]['b']] <= 0.2) {
      $out[$k]['b'] = max($out[$k]['b'], $r['b']); $out[$k]['lvl'] = max($out[$k]['lvl'], $r['lvl']); continue;
    }
    $out[] = $r;
  }
  $total = $n ? $cum[$n - 1] : 0; $res = array();
  foreach ($out as $s) {
    $len = $cum[$s['b']] - $cum[$s['a']];
    // Keep a quarter mile or more, or any very steep bit (10%+) of a tenth of a mile.
    if ($len < 0.25 && !($s['lvl'] >= 4 && $len >= 0.1)) continue;
    $res[] = array('dir' => $s['dir'], 'lvl' => $s['lvl'], 'mi' => max(0.1, round($len, 1)), 'at' => round($cum[$s['a']]),
      'lat' => round($c[$s['a']][1], 5), 'lng' => round($c[$s['a']][0], 5), 'along' => $total > 0 ? round($cum[$s['a']] / $total, 4) : 0);
    if (count($res) >= 40) break;
  }
  return $res;
}

// Turn-by-turn steps: what to do, how far to the next step, and where.
function route_steps($f) {
  $c = $f['geometry']['coordinates']; $n = count($c); $res = array();
  $segs = (isset($f['properties']['segments']) && is_array($f['properties']['segments'])) ? $f['properties']['segments'] : array();
  foreach ($segs as $si => $sg) {
    foreach ((isset($sg['steps']) && is_array($sg['steps'])) ? $sg['steps'] : array() as $st) {
      $t = isset($st['instruction']) ? trim(strip_tags((string)$st['instruction'])) : '';
      if ($t === '') continue;
      $w = isset($st['way_points'][0]) ? min(max(0, (int)$st['way_points'][0]), $n - 1) : 0;
      $type = isset($st['type']) ? (int)$st['type'] : -1;
      if ($type === 10 && $si < count($segs) - 1) $t = 'You reach your stop';
      $res[] = array('t' => (function_exists('mb_substr') ? mb_substr($t, 0, 160) : substr($t, 0, 160)), 'm' => isset($st['distance']) ? (int)round($st['distance']) : 0,
        'lat' => round($c[$w][1], 5), 'lng' => round($c[$w][0], 5));
      if (count($res) >= 400) return $res;
    }
  }
  return $res;
}

// Country codes the route passes through, in order (from the routing service's country info).
function route_countries($f) {
  $res = array();
  if (!isset($f['properties']['extras']['countryinfo']['values']) || !is_array($f['properties']['extras']['countryinfo']['values'])) return $res;
  foreach ($f['properties']['extras']['countryinfo']['values'] as $v) if (is_array($v) && isset($v[2]) && !in_array((int)$v[2], $res, true)) $res[] = (int)$v[2];
  return $res;
}

// Place search results, kept to what the page needs.
function places($j) {
  $res = array();
  foreach ((isset($j['features']) && is_array($j['features'])) ? $j['features'] : array() as $f) {
    if (!isset($f['geometry']['coordinates'][1])) continue;
    $p = isset($f['properties']) ? $f['properties'] : array();
    $res[] = array('title' => isset($p['name']) ? $p['name'] : (isset($p['label']) ? $p['label'] : ''), 'label' => isset($p['label']) ? $p['label'] : '',
      'lat' => (float)$f['geometry']['coordinates'][1], 'lng' => (float)$f['geometry']['coordinates'][0], 'phone' => isset($p['addendum']['osm']['phone']) ? $p['addendum']['osm']['phone'] : '');
  }
  return $res;
}

// North America box, so a town name doesn't land in another country.
$NA = array('boundary.rect.min_lat' => 14, 'boundary.rect.max_lat' => 72, 'boundary.rect.min_lon' => -170, 'boundary.rect.max_lon' => -50);

if ($a === 'find') {
  $q = isset($_GET['q']) ? preg_replace('#\s+#', ' ', trim((string)$_GET['q'])) : '';
  if ($q === '' || strlen($q) > 120) out(array('ok' => false, 'code' => 'bad_input'));
  $p = array('text' => $q, 'size' => 6) + $NA;
  $at = $latlng('at'); if ($at) { $p['focus.point.lat'] = $at[0]; $p['focus.point.lon'] = $at[1]; }
  $path = '/pelias/v1/search?' . http_build_query($p);
  $cacheFile = $data . '/f-' . sha1($path) . '.json';
  if (is_file($cacheFile) && filemtime($cacheFile) > time() - 86400 && ($raw = @file_get_contents($cacheFile)) !== false) { echo $raw; exit; }
  if (!take($data, 'geo', 1)) out(array('ok' => false, 'code' => 'busy'));
  list($st, $j) = ors($key, $path);
  if ($st !== 200 || !is_array($j)) out(array('ok' => false, 'code' => fail_for($st)));
  $enc = json_encode(array('ok' => true, 'items' => places($j)), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
  @file_put_contents($cacheFile, $enc);
  echo $enc; exit;
}

if ($a === 'route') {
  $o = $latlng('o'); $d = $latlng('d'); $v = $latlng('v');
  $h = $num('h', 6, 14.5); $w = $num('w', 5, 9); $l = $num('l', 10, 80); $wt = $num('wt', 2000, 80000);
  if (!$o || !$d || $h === null || $w === null || $l === null || $wt === null) out(array('ok' => false, 'code' => 'bad_input'));
  if (isset($_GET['v']) && $_GET['v'] !== '' && !$v) out(array('ok' => false, 'code' => 'bad_input'));
  $coords = array(array($o[1], $o[0])); if ($v) $coords[] = array($v[1], $v[0]); $coords[] = array($d[1], $d[0]);
  $body = array(
    'coordinates' => $coords,
    'instructions' => true, 'language' => 'en', 'units' => 'm', 'radiuses' => array_fill(0, count($coords), 5000), 'extra_info' => array('steepness', 'countryinfo'),
    'options' => array('vehicle_type' => 'hgv', 'profile_params' => array('restrictions' => array(
      'height' => round($h * 0.3048, 2), 'width' => round($w * 0.3048, 2), 'length' => round($l * 0.3048, 2),
      'weight' => round($wt * 0.00045359237, 2), 'hazmat' => (isset($_GET['lpg']) && $_GET['lpg'] === '1'))))
  );
  $avoid = array();
  if (isset($_GET['nf']) && $_GET['nf'] === '1') $avoid[] = 'ferries';
  if (isset($_GET['nt']) && $_GET['nt'] === '1') $avoid[] = 'tollways';
  if ($avoid) $body['options']['avoid_features'] = $avoid;
  $rid = substr(sha1(json_encode($body) . 'v3'), 0, 24);
  $routeFile = $data . '/r-' . $rid . '.json';
  if (is_file($routeFile) && filemtime($routeFile) > time() - 86400 && ($raw = @file_get_contents($routeFile)) !== false) {
    $saved = json_decode($raw, true);
    if (is_array($saved)) out(array('ok' => true, 'rid' => $rid, 'pts' => $saved['show'], 'meters' => $saved['meters'], 'seconds' => $saved['seconds'], 'notices' => $saved['notices'], 'hills' => isset($saved['hills']) ? $saved['hills'] : null,
      'steps' => isset($saved['steps']) ? $saved['steps'] : array(), 'countries' => isset($saved['countries']) ? $saved['countries'] : array()));
  }
  if (!take($data, 'route', 1)) out(array('ok' => false, 'code' => 'busy'));
  list($st, $j) = ors($key, '/openrouteservice/v2/directions/driving-hgv/geojson', $body);
  if ($st === 404 || $st === 400 || $st === 500) {
    $code = isset($j['error']['code']) ? (int)$j['error']['code'] : 0;
    if ($code === 2004) out(array('ok' => false, 'code' => 'too_far'));
    if ($code === 2009 || $code === 2010 || $code === 2016) out(array('ok' => false, 'code' => 'no_route'));
  }
  if ($st !== 200 || !isset($j['features'][0]['geometry']['coordinates'])) out(array('ok' => false, 'code' => fail_for($st)));
  $f = $j['features'][0];
  $hills = steep_stretches($f);
  $steps = route_steps($f); $countries = route_countries($f);
  $pts = array(); $lastPt = null;
  foreach ($f['geometry']['coordinates'] as $c) {
    $p = array(round($c[1], 5), round($c[0], 5));
    if ($lastPt === null || miles_between($lastPt, $p) >= 0.1) { $pts[] = $p; $lastPt = $p; }
  }
  $endC = end($f['geometry']['coordinates']); $endP = array(round($endC[1], 5), round($endC[0], 5));
  if ($lastPt !== $endP) $pts[] = $endP;
  if (count($pts) < 2) out(array('ok' => false, 'code' => 'no_route'));
  $show = $pts; $max = 2500;
  if (count($pts) > $max) { $show = array(); $step = (count($pts) - 1) / ($max - 1); for ($i = 0; $i < $max; $i++) $show[] = $pts[(int)round($i * $step)]; }
  $sum = isset($f['properties']['summary']) ? $f['properties']['summary'] : array();
  $notes = array();
  if (!empty($f['properties']['warnings'])) foreach ($f['properties']['warnings'] as $wn) $notes[] = array('code' => 'ors' . (isset($wn['code']) ? $wn['code'] : ''), 'title' => isset($wn['message']) ? $wn['message'] : '');
  $meters = isset($sum['distance']) ? $sum['distance'] : 0; $seconds = isset($sum['duration']) ? $sum['duration'] : 0;
  @file_put_contents($routeFile, json_encode(array('pts' => $pts, 'show' => $show, 'meters' => $meters, 'seconds' => $seconds, 'notices' => $notes, 'hills' => $hills, 'steps' => $steps, 'countries' => $countries)));
  out(array('ok' => true, 'rid' => $rid, 'pts' => $show, 'meters' => $meters, 'seconds' => $seconds, 'notices' => $notes, 'hills' => $hills, 'steps' => $steps, 'countries' => $countries));
}

if ($a === 'along') {
  $t = isset($_GET['t']) ? $_GET['t'] : '';
  $rid = isset($_GET['rid']) ? $_GET['rid'] : '';
  if (!isset($ALONG[$t]) || !preg_match('#^[a-f0-9]{24}$#', $rid)) out(array('ok' => false, 'code' => 'bad_input'));
  $routeFile = $data . '/r-' . $rid . '.json';
  $saved = is_file($routeFile) ? json_decode((string)@file_get_contents($routeFile), true) : null;
  if (!is_array($saved) || empty($saved['pts'])) out(array('ok' => false, 'code' => 'no_answer'));
  $cacheFile = $data . '/a-' . $rid . '-' . $t . '.json';
  if (is_file($cacheFile) && filemtime($cacheFile) > time() - 86400 && ($raw = @file_get_contents($cacheFile)) !== false) { echo $raw; exit; }

  // Cut the route into pieces of about 150 miles and search a box around each piece.
  $pts = $saved['pts']; $chunks = array(); $cur = array(); $run = 0;
  for ($i = 0; $i < count($pts); $i++) {
    if ($i > 0) $run += miles_between($pts[$i - 1], $pts[$i]);
    $cur[] = $pts[$i];
    if ($run >= 150) { $chunks[] = $cur; $cur = array($pts[$i]); $run = 0; }
  }
  if (count($cur) > 1 || !$chunks) $chunks[] = $cur;
  $chunks = array_slice($chunks, 0, 14);
  $qs = $ALONG[$t]['q'];
  if (!take($data, 'geo', count($chunks) * count($qs))) out(array('ok' => false, 'code' => 'busy'));

  $found = array(); $seen = array(); $failed = false;
  foreach ($chunks as $ch) {
    $minLa = 90; $maxLa = -90; $minLn = 180; $maxLn = -180;
    foreach ($ch as $p) { $minLa = min($minLa, $p[0]); $maxLa = max($maxLa, $p[0]); $minLn = min($minLn, $p[1]); $maxLn = max($maxLn, $p[1]); }
    $pad = 0.08;
    foreach ($qs as $q) {
      $path = '/pelias/v1/search?' . http_build_query(array('text' => $q, 'size' => 40, 'layers' => 'venue',
        'boundary.rect.min_lat' => round($minLa - $pad, 4), 'boundary.rect.max_lat' => round($maxLa + $pad, 4),
        'boundary.rect.min_lon' => round($minLn - $pad, 4), 'boundary.rect.max_lon' => round($maxLn + $pad, 4)));
      list($st, $j) = ors($key, $path);
      if ($st !== 200 || !is_array($j)) { $failed = true; continue; }
      foreach (places($j) as $it) {
        if (!preg_match($ALONG[$t]['re'], $it['title'])) continue;
        $k = strtolower($it['title']) . round($it['lat'], 3) . round($it['lng'], 3);
        if (isset($seen[$k])) continue;
        $best = INF; foreach ($ch as $p) { $dd = miles_between($p, array($it['lat'], $it['lng'])); if ($dd < $best) $best = $dd; }
        if ($best > 5) continue; // within about 5 miles of the route
        $seen[$k] = 1; $found[] = $it;
      }
    }
  }
  if ($failed && !$found) out(array('ok' => false, 'code' => 'no_answer'));
  $enc = json_encode(array('ok' => true, 'items' => $found), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
  if (!$failed) @file_put_contents($cacheFile, $enc);
  echo $enc; exit;
}

out(array('ok' => false, 'code' => 'bad_input'));
