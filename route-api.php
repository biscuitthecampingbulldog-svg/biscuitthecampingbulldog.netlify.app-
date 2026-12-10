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
      'lat' => (float)$f['geometry']['coordinates'][1], 'lng' => (float)$f['geometry']['coordinates'][0], 'phone' => isset($p['addendum']['osm']['phone']) ? $p['addendum']['osm']['phone'] : '',
      'layer' => isset($p['layer']) ? $p['layer'] : '', 'st' => isset($p['region_a']) ? strtoupper($p['region_a']) : '', 'cc' => isset($p['country_a']) ? strtoupper($p['country_a']) : '',
      'conf' => isset($p['confidence']) ? (float)$p['confidence'] : 0, 'county' => isset($p['county']) ? $p['county'] : '');
  }
  return $res;
}

// North America box, so a town name doesn't land in another country.
$NA = array('boundary.rect.min_lat' => 14, 'boundary.rect.max_lat' => 72, 'boundary.rect.min_lon' => -170, 'boundary.rect.max_lon' => -50);

// US states and Canadian provinces. The map search reads "SC" as a district of Belize and "OR" as a word,
// so a state code is sent as its full name and the answers are kept to that state.
$STATES = array('AL' => 'Alabama', 'AK' => 'Alaska', 'AZ' => 'Arizona', 'AR' => 'Arkansas', 'CA' => 'California', 'CO' => 'Colorado', 'CT' => 'Connecticut', 'DE' => 'Delaware',
  'DC' => 'District of Columbia', 'FL' => 'Florida', 'GA' => 'Georgia', 'HI' => 'Hawaii', 'ID' => 'Idaho', 'IL' => 'Illinois', 'IN' => 'Indiana', 'IA' => 'Iowa', 'KS' => 'Kansas',
  'KY' => 'Kentucky', 'LA' => 'Louisiana', 'ME' => 'Maine', 'MD' => 'Maryland', 'MA' => 'Massachusetts', 'MI' => 'Michigan', 'MN' => 'Minnesota', 'MS' => 'Mississippi',
  'MO' => 'Missouri', 'MT' => 'Montana', 'NE' => 'Nebraska', 'NV' => 'Nevada', 'NH' => 'New Hampshire', 'NJ' => 'New Jersey', 'NM' => 'New Mexico', 'NY' => 'New York',
  'NC' => 'North Carolina', 'ND' => 'North Dakota', 'OH' => 'Ohio', 'OK' => 'Oklahoma', 'OR' => 'Oregon', 'PA' => 'Pennsylvania', 'RI' => 'Rhode Island', 'SC' => 'South Carolina',
  'SD' => 'South Dakota', 'TN' => 'Tennessee', 'TX' => 'Texas', 'UT' => 'Utah', 'VT' => 'Vermont', 'VA' => 'Virginia', 'WA' => 'Washington', 'WV' => 'West Virginia',
  'WI' => 'Wisconsin', 'WY' => 'Wyoming', 'AB' => 'Alberta', 'BC' => 'British Columbia', 'MB' => 'Manitoba', 'NB' => 'New Brunswick', 'NL' => 'Newfoundland and Labrador',
  'NS' => 'Nova Scotia', 'ON' => 'Ontario', 'PE' => 'Prince Edward Island', 'QC' => 'Quebec', 'SK' => 'Saskatchewan', 'YT' => 'Yukon');

// National parks. The map search doesn't know them (it found a city park in California for "Yellowstone"),
// so each park lists the towns at its main entrances. Each town's spot was checked on Dec 10, 2026.
$PARKS = array(
  array(array('yellowstone'), 'Yellowstone National Park', array(
    array('West Entrance', 'West Yellowstone, MT', 44.662933, -111.107706), array('North Entrance', 'Gardiner, MT', 45.053111, -110.74212),
    array('Northeast Entrance', 'Cooke City, MT', 45.021594, -109.900059), array('East Entrance road', 'Cody, WY', 44.525266, -109.0398),
    array('South Entrance road', 'Moran, WY', 43.84161, -110.50771))),
  array(array('grand canyon', 'grand canyon south rim', 'south rim'), 'Grand Canyon National Park', array(
    array('South Rim', 'Tusayan, AZ', 35.961595, -112.140612), array('North Rim road', 'Jacob Lake, AZ', 36.71332, -112.21629))),
  array(array('grand canyon north rim', 'north rim'), 'Grand Canyon National Park', array(
    array('North Rim road', 'Jacob Lake, AZ', 36.71332, -112.21629))),
  array(array('glacier'), 'Glacier National Park', array(
    array('West Entrance', 'West Glacier, MT', 48.494931, -113.990874), array('St. Mary Entrance', 'St. Mary, MT', 48.74387, -113.42955))),
  array(array('great smoky mountains', 'smoky mountains', 'smokies', 'great smokies', 'smoky mountain', 'great smoky mountain'), 'Great Smoky Mountains National Park', array(
    array('Tennessee side', 'Gatlinburg, TN', 35.721528, -83.499431), array('North Carolina side', 'Cherokee, NC', 35.47694, -83.32028),
    array('Cades Cove side', 'Townsend, TN', 35.672186, -83.756306))),
  array(array('zion'), 'Zion National Park', array(array('South Entrance', 'Springdale, UT', 37.183991, -113.00222))),
  array(array('bryce canyon', 'bryce'), 'Bryce Canyon National Park', array(array('Main entrance', 'Bryce Canyon City, UT', 37.62832, -112.16769))),
  array(array('arches'), 'Arches National Park', array(array('Main entrance', 'Moab, UT', 38.572082, -109.551105))),
  array(array('canyonlands'), 'Canyonlands National Park', array(array('Island in the Sky road', 'Moab, UT', 38.572082, -109.551105))),
  array(array('capitol reef'), 'Capitol Reef National Park', array(array('Main entrance', 'Torrey, UT', 38.302052, -111.420647))),
  array(array('acadia'), 'Acadia National Park', array(array('Main entrance', 'Bar Harbor, ME', 44.381497, -68.208865))),
  array(array('badlands'), 'Badlands National Park', array(array('Ben Reifel Visitor Center side', 'Interior, SD', 43.756705, -101.898181), array('Pinnacles Entrance side', 'Wall, SD', 43.784585, -101.609694))),
  array(array('big bend'), 'Big Bend National Park', array(array('West side', 'Terlingua, TX', 29.300344, -103.574494))),
  array(array('biscayne'), 'Biscayne National Park', array(array('Main entrance', 'Homestead, FL', 25.460881, -80.443032))),
  array(array('everglades'), 'Everglades National Park', array(array('Main entrance', 'Homestead, FL', 25.460881, -80.443032), array('Gulf Coast side', 'Everglades City, FL', 25.8601, -81.38036))),
  array(array('dry tortugas'), 'Dry Tortugas National Park', array(array('Boat or seaplane from', 'Key West, FL', 24.560722, -81.769733))),
  array(array('black canyon of the gunnison', 'black canyon'), 'Black Canyon of the Gunnison National Park', array(array('South Rim road', 'Montrose, CO', 38.474573, -107.866048))),
  array(array('carlsbad caverns', 'carlsbad cavern'), 'Carlsbad Caverns National Park', array(array('Main entrance', 'Whites City, NM', 32.176082, -104.372477))),
  array(array('congaree'), 'Congaree National Park', array(array('Main entrance', 'Hopkins, SC', 33.897065, -80.860774))),
  array(array('crater lake'), 'Crater Lake National Park', array(array('West side', 'Prospect, OR', 42.747372, -122.486405))),
  array(array('cuyahoga valley', 'cuyahoga'), 'Cuyahoga Valley National Park', array(array('Main area', 'Peninsula, OH', 41.238175, -81.552472))),
  array(array('death valley'), 'Death Valley National Park', array(array('Visitor center area', 'Furnace Creek, CA', 36.425461, -116.875441))),
  array(array('denali'), 'Denali National Park', array(array('Main entrance area', 'Healy, AK', 63.906855, -149.0042))),
  array(array('gateway arch'), 'Gateway Arch National Park', array(array('Downtown', 'St. Louis, MO', 38.633024, -90.244086))),
  array(array('grand teton', 'tetons', 'grand tetons', 'teton'), 'Grand Teton National Park', array(array('South side', 'Moose, WY', 43.65577, -110.71826), array('Town nearby', 'Jackson, WY', 43.47675, -110.764021), array('North side', 'Moran, WY', 43.84161, -110.50771))),
  array(array('great basin'), 'Great Basin National Park', array(array('Main entrance', 'Baker, NV', 39.016164, -114.123464))),
  array(array('great sand dunes'), 'Great Sand Dunes National Park', array(array('Main entrance road', 'Mosca, CO', 37.64833, -105.87391))),
  array(array('guadalupe mountains'), 'Guadalupe Mountains National Park', array(array('Park area on US-62/180', 'Pine Springs, TX', 31.917, -104.867))),
  array(array('hawaii volcanoes'), 'Hawaii Volcanoes National Park', array(array('Main entrance', 'Volcano, HI', 19.481692, -155.250716))),
  array(array('hot springs national park'), 'Hot Springs National Park', array(array('Downtown', 'Hot Springs, AR', 34.496352, -93.04782))),
  array(array('indiana dunes'), 'Indiana Dunes National Park', array(array('Visitor center area', 'Chesterton, IN', 41.61059, -87.0642))),
  array(array('isle royale'), 'Isle Royale National Park', array(array('Ferry from', 'Houghton, MI', 47.116119, -88.563263))),
  array(array('joshua tree'), 'Joshua Tree National Park', array(array('North Entrance', 'Twentynine Palms, CA', 34.152585, -116.036405))),
  array(array('kenai fjords'), 'Kenai Fjords National Park', array(array('Main area', 'Seward, AK', 60.112415, -149.414462))),
  array(array('sequoia', 'sequoia and kings canyon'), 'Sequoia National Park', array(array('Main entrance', 'Three Rivers, CA', 36.43503, -118.892057))),
  array(array('kings canyon'), 'Kings Canyon National Park', array(array('Road from the west', 'Dunlap, CA', 36.73828, -119.12095))),
  array(array('lassen volcanic', 'lassen'), 'Lassen Volcanic National Park', array(array('Town nearby', 'Chester, CA', 40.299887, -121.233458))),
  array(array('mammoth cave'), 'Mammoth Cave National Park', array(array('Town nearby', 'Cave City, KY', 37.140227, -85.964843))),
  array(array('mesa verde'), 'Mesa Verde National Park', array(array('Town nearby', 'Cortez, CO', 37.350343, -108.581788))),
  array(array('mount rainier', 'mt rainier', 'rainier'), 'Mount Rainier National Park', array(array('Nisqually Entrance', 'Ashford, WA', 46.751901, -122.020478))),
  array(array('new river gorge'), 'New River Gorge National Park', array(array('Main area', 'Fayetteville, WV', 38.054225, -81.101566))),
  array(array('north cascades'), 'North Cascades National Park', array(array('West side', 'Marblemount, WA', 48.534423, -121.436344))),
  array(array('olympic'), 'Olympic National Park', array(array('Main visitor center town', 'Port Angeles, WA', 48.118648, -123.431689))),
  array(array('petrified forest'), 'Petrified Forest National Park', array(array('Town nearby', 'Holbrook, AZ', 34.903, -110.168087))),
  array(array('pinnacles'), 'Pinnacles National Park', array(array('West side', 'Soledad, CA', 36.432846, -121.324785))),
  array(array('redwood', 'redwoods'), 'Redwood National Park', array(array('North end', 'Crescent City, CA', 41.750265, -124.199322))),
  array(array('rocky mountain', 'rocky mountains national park'), 'Rocky Mountain National Park', array(array('East side', 'Estes Park, CO', 40.378722, -105.52014), array('West side', 'Grand Lake, CO', 40.252195, -105.829659))),
  array(array('saguaro'), 'Saguaro National Park', array(array('City nearby', 'Tucson, AZ', 32.19709, -110.828987))),
  array(array('shenandoah'), 'Shenandoah National Park', array(array('North Entrance', 'Front Royal, VA', 38.922574, -78.190846), array('Middle (Thornton Gap) side', 'Luray, VA', 38.666943, -78.457408))),
  array(array('theodore roosevelt'), 'Theodore Roosevelt National Park', array(array('South Unit', 'Medora, ND', 46.912889, -103.525034))),
  array(array('voyageurs'), 'Voyageurs National Park', array(array('Town nearby', 'International Falls, MN', 48.586088, -93.403169))),
  array(array('white sands'), 'White Sands National Park', array(array('Town nearby', 'Alamogordo, NM', 32.872326, -105.962671))),
  array(array('wind cave'), 'Wind Cave National Park', array(array('Town nearby', 'Hot Springs, SD', 43.432424, -103.478929))),
  array(array('wrangell st elias', 'wrangell'), 'Wrangell-St. Elias National Park', array(array('Town nearby', 'Glennallen, AK', 62.137028, -145.795769))),
  array(array('yosemite'), 'Yosemite National Park', array(
    array('Arch Rock Entrance (Highway 140)', 'El Portal, CA', 37.672229, -119.805803), array('South Entrance (Highway 41)', 'Oakhurst, CA', 37.34446, -119.652378),
    array('Big Oak Flat Entrance (Highway 120 west)', 'Groveland, CA', 37.832906, -120.239389), array('Tioga Pass (Highway 120 east)', 'Lee Vining, CA', 37.956233, -119.120077))),
  array(array('mount rushmore', 'mt rushmore'), 'Mount Rushmore National Memorial', array(array('Town nearby', 'Keystone, SD', 43.893774, -103.419512))),
  array(array('banff'), 'Banff National Park (Canada)', array(array('Main town', 'Banff, AB', 51.17539, -115.569257))),
  array(array('jasper'), 'Jasper National Park (Canada)', array(array('Main town', 'Jasper, AB', 52.87946, -118.08041)))
);

// Plain words of a place name, for comparing: lower case, no punctuation, "saint" for "st".
function plain_words($t) {
  $t = strtolower(preg_replace('#[^\p{L}\p{N}]+#u', ' ', (string)$t));
  $t = preg_replace('#\bst\b#', 'saint', $t); $t = preg_replace('#\bmt\b#', 'mount', $t); $t = preg_replace('#\bft\b#', 'fort', $t);
  return trim(preg_replace('#\s+#', ' ', $t));
}

// US street addresses: the U.S. Census Bureau's free address finder (no key, no account). The map search
// often knows only the street, so "105 County Rd 90, Tishomingo, MS" would land in the middle of town.
function census_find($q) {
  $url = 'https://geocoding.geo.census.gov/geocoder/locations/onelineaddress?' . http_build_query(array('address' => $q, 'benchmark' => 'Public_AR_Current', 'format' => 'json'));
  $resp = false;
  if (function_exists('curl_init')) {
    $ch = curl_init($url);
    curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 9, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_USERAGENT => 'BiscuitPawTrails/1.0'));
    $resp = curl_exec($ch); if ((int)curl_getinfo($ch, CURLINFO_HTTP_CODE) !== 200) $resp = false; curl_close($ch);
  } else {
    $resp = @file_get_contents($url, false, stream_context_create(array('http' => array('timeout' => 12, 'header' => 'User-Agent: BiscuitPawTrails/1.0'))));
  }
  $j = $resp ? json_decode($resp, true) : null;
  $res = array();
  if (!isset($j['result']['addressMatches']) || !is_array($j['result']['addressMatches'])) return $res;
  foreach (array_slice($j['result']['addressMatches'], 0, 6) as $m) {
    if (!isset($m['coordinates']['x'], $m['coordinates']['y'], $m['matchedAddress'])) continue;
    $parts = array_map('trim', explode(',', $m['matchedAddress']));
    $street = ucwords(strtolower($parts[0]));
    $town = isset($parts[1]) ? ucwords(strtolower($parts[1])) : '';
    $st = isset($parts[2]) ? strtoupper($parts[2]) : '';
    $zip = isset($parts[3]) ? $parts[3] : '';
    $res[] = array('title' => $street, 'label' => trim($street . ', ' . $town . ', ' . $st . ' ' . $zip, ' ,'), 'lat' => (float)$m['coordinates']['y'], 'lng' => (float)$m['coordinates']['x'],
      'phone' => '', 'layer' => 'address', 'st' => $st, 'cc' => 'USA', 'conf' => 1);
  }
  return $res;
}

// Apartment, lot, site or unit numbers: the address finders know the building or the park, not the unit.
function strip_unit($t) {
  $t = preg_replace('~[\s,]+(?:apt\.?|apartment|unit|lot|site|space|spc|ste\.?|suite|trlr|trailer|bldg|building|rm|room|no\.)\s*#?\s*(?:[A-Za-z]?\d+[A-Za-z]?|[A-Za-z])\b~i', '', $t);
  $t = preg_replace('~[\s,]+#\s*[A-Za-z0-9-]+\b~', '', $t);
  return trim(preg_replace('~\s+~', ' ', preg_replace('~\s*,\s*~', ', ', $t)), ' ,');
}

// A national park the person typed, by plain name or "... National Park", with or without its state.
// Returns the park's entrance towns, or null. A state they typed must be the park's own state.
$NEEDS_NP = array('jasper', 'banff', 'olympic', 'sequoia');   // also town names; only with "national park"
function park_match($q, $PARKS, $STATES, $NEEDS_NP) {
  $t0 = ' ' . strtolower(preg_replace('#[^\p{L}\p{N}]+#u', ' ', $q)) . ' ';
  $t0 = preg_replace('#\bmt\b#', 'mount', $t0);
  $said_np = (bool)preg_match('#\s(national|natl|np)\s#', $t0);
  $st = '';
  foreach ($STATES as $ab => $nm) {
    $re = '#\s(' . strtolower($ab) . '|' . preg_quote(strtolower($nm), '#') . ')\s*$#';
    if (preg_match($re, $t0) && trim(preg_replace($re, ' ', $t0)) !== '') { $st = $ab; $t0 = preg_replace($re, ' ', $t0); break; }
  }
  $t0 = trim(preg_replace('#\s+#', ' ', preg_replace('#^\s*the\s#', ' ', $t0)));
  $t = ' ' . $t0 . ' ';
  for ($i = 0; $i < 3; $i++) $t = preg_replace('#\s(national\s+parks?|national\s+memorial|natl\s+park|national|np|park|parks)\s#', ' ', $t);
  $t = trim(preg_replace('#\s+#', ' ', $t));
  foreach ($PARKS as $pk) {
    $states = array(); foreach ($pk[2] as $e) $states[substr($e[1], -2)] = 1;
    if ($st !== '' && !isset($states[$st])) continue;
    foreach ($pk[0] as $k) {
      $k = preg_replace('#\bmt\b#', 'mount', $k);
      if (in_array($k, $NEEDS_NP, true) && !$said_np) continue;
      if ($t0 === $k || ($t !== '' && ($t === $k || $t === 'great ' . $k))) {
        $res = array();
        foreach ($pk[2] as $e) $res[] = array('title' => $pk[1], 'label' => $e[0] . ' · ' . $e[1], 'lat' => $e[2], 'lng' => $e[3], 'phone' => '', 'layer' => 'park', 'st' => substr($e[1], -2), 'cc' => '');
        return $res;
      }
    }
  }
  return null;
}

// The state at the end of what they typed: "Prospect, OR", "Hopkins SC", "Cherokee, North Carolina", "Moab utah".
function split_state($q, $STATES) {
  // A ZIP code at the end is left on the text but doesn't hide the state before it.
  $zip = '';
  if (preg_match('#^(.+?)[\s,]+(\d{5}(-\d{4})?|[A-Za-z]\d[A-Za-z] ?\d[A-Za-z]\d)$#', $q, $m)) { $q = trim($m[1], ' ,'); $zip = ' ' . $m[2]; }
  list($b, $st) = split_state_only($q, $STATES);
  return array($b, $st, $zip);
}
function split_state_only($q, $STATES) {
  if (preg_match('#^(.+?)\s*,\s*([A-Za-z]{2})\.?$#', $q, $m) && isset($STATES[strtoupper($m[2])])) return array(trim($m[1]), strtoupper($m[2]));
  if (preg_match('#^(.+?)\s+([A-Z]{2})$#', $q, $m) && isset($STATES[$m[2]])) return array(trim($m[1]), $m[2]);
  foreach ($STATES as $ab => $nm) {
    if (preg_match('#^(.+?)[\s,]+' . preg_quote($nm, '#') . '$#i', $q, $m)) return array(trim($m[1], " ,"), $ab);
  }
  return array($q, '');
}

if ($a === 'find') {
  $q = isset($_GET['q']) ? preg_replace('#\s+#', ' ', trim((string)$_GET['q'])) : '';
  if ($q === '' || strlen($q) > 120) out(array('ok' => false, 'code' => 'bad_input'));
  $pk = park_match($q, $PARKS, $STATES, $NEEDS_NP);
  if ($pk) out(array('ok' => true, 'sure' => count($pk) === 1, 'items' => $pk));
  list($base, $st, $zip) = split_state($q, $STATES);
  $addr = (bool)preg_match('#^\s*\d+[A-Za-z]?\s+\S#', $base);   // starts with a house number
  $text = $st !== '' ? ($addr ? strip_unit($base) : $base) . ', ' . $STATES[$st] . $zip : ($addr ? strip_unit($q) : $q);
  $p = array('text' => $text, 'size' => 20) + $NA;
  $at = $latlng('at'); if ($at) { $p['focus.point.lat'] = $at[0]; $p['focus.point.lon'] = $at[1]; }
  $path = '/pelias/v1/search?' . http_build_query($p);
  $cacheFile = $data . '/f4-' . sha1($path) . '.json';
  if (is_file($cacheFile) && filemtime($cacheFile) > time() - 86400 && ($raw = @file_get_contents($cacheFile)) !== false) { echo $raw; exit; }
  if (!take($data, 'geo', 1)) out(array('ok' => false, 'code' => 'busy'));
  $CAN = array('AB','BC','MB','NB','NL','NS','ON','PE','QC','SK','YT');
  if ($addr && !in_array($st, $CAN, true)) {
    // Try it as typed, then without the unit or lot number, then street + ZIP (a town name the post office
    // doesn't use, like "Gatlinburg" for a Pigeon Forge address), then street + town without the ZIP.
    $clean = strip_unit($base);
    $parts = array_map('trim', explode(',', $clean)); $street = $parts[0]; $town = count($parts) > 1 ? $parts[1] : '';
    $tries = array($st !== '' ? $base . ', ' . $st . $zip : $q, $st !== '' ? $clean . ', ' . $st . $zip : strip_unit($q));
    if ($st !== '' && $zip !== '' && $town !== '') { $tries[] = $street . ', ' . $st . $zip; $tries[] = $street . ', ' . $town . ', ' . $st; }
    $tried = array();
    foreach ($tries as $tq) {
      if (isset($tried[$tq]) || count($tried) >= 4) continue; $tried[$tq] = 1;
      $cz = census_find($tq);
      if ($st !== '') { $f = array(); foreach ($cz as $it) if ($it['st'] === $st) $f[] = $it; $cz = $f; }
      if ($cz) { $enc = json_encode(array('ok' => true, 'sure' => count($cz) === 1, 'items' => $cz), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); @file_put_contents($cacheFile, $enc); echo $enc; exit; }
    }
  }
  list($status, $j) = ors($key, $path);
  if ($status !== 200 || !is_array($j)) out(array('ok' => false, 'code' => fail_for($status)));
  $all = places($j);
  $want = plain_words($base);
  $isTown = function ($it) { return in_array($it['layer'], array('locality', 'localadmin', 'borough', 'neighbourhood'), true); };
  $GLOBALS['__isTownLayer'] = $isTown;
  $named = function ($it) use ($want) { return $it['layer'] !== 'county' && $it['layer'] !== 'street' && plain_words($it['title']) === $want; };
  $fit = function ($list) use ($st) { $k = array(); foreach ($list as $it) { if ($it['cc'] !== 'USA' && $it['cc'] !== 'CAN') continue; if ($st !== '' && $it['st'] !== $st) continue; $k[] = $it; } return $k; };
  $keep = $fit($all);
  // A town in the state they typed that the plain search missed (it gave "Cherokee County" for "Cherokee, North Carolina").
  $hasNamed = false; foreach ($keep as $it) if ($named($it)) { $hasNamed = true; break; }
  if ($st !== '' && !$addr && !$hasNamed && take($data, 'geo', 1)) {
    $sp = array('locality' => $base, 'region' => $STATES[$st], 'country' => in_array($st, array('AB','BC','MB','NB','NL','NS','ON','PE','QC','SK','YT'), true) ? 'CAN' : 'USA', 'size' => 10);
    list($s2, $j2) = ors($key, '/pelias/v1/search/structured?' . http_build_query($sp));
    if ($s2 === 200 && is_array($j2)) $keep = array_merge($fit(places($j2)), $keep);
  }
  // Streets only when nothing else fits, or the person typed a street address.
  if (!preg_match('#\d#', $q)) { $ns = array(); foreach ($keep as $it) if ($it['layer'] !== 'street') $ns[] = $it; if ($ns) $keep = $ns; }
  // Keep places whose name holds every word they typed (not "Boat World, MN" for "Camping World Nashville").
  if (!$addr) {
    $stop = array('state', 'park', 'parks', 'national', 'campground', 'campgrounds', 'camp', 'rv', 'resort', 'the', 'of', 'and', 'at', 'near', 'in', 'a', 'usa', 'us');
    $words = array_values(array_diff(explode(' ', plain_words($base)), $stop, array('')));
    if ($words) {
      $wk = array();
      foreach ($keep as $it) { $hay = ' ' . plain_words($it['title'] . ' ' . $it['label']) . ' '; $all = true; foreach ($words as $w) { if (strpos($hay, ' ' . $w . ' ') === false) { $all = false; break; } } if ($all) $wk[] = $it; }
      $keep = $wk;
    }
  }
  // Places whose name is what they typed come first, towns before other places; drop repeats.
  $same = array(); $rest = array(); $seen = array();
  foreach ($keep as $it) {
    $sig = plain_words($it['label']) . '|' . round($it['lat'], 2) . ',' . round($it['lng'], 2); if (isset($seen[$sig])) continue; $seen[$sig] = 1;
    if ($named($it)) $same[] = $it; else $rest[] = $it;
  }
  usort($same, function ($x, $y) use ($isTown) { return ($isTown($y) ? 1 : 0) - ($isTown($x) ? 1 : 0); });
  // Sure only when every place by that name is in one state (or the state they typed). Otherwise the page asks which one.
  // When some of them are real towns, a same-named neighborhood or shop elsewhere doesn't count ("Gatlinburg" is also a street area in Texas).
  $towns = array_values(array_filter($same, $isTown)); $realTowns = array_values(array_filter($towns, function ($x) { return $x['layer'] !== 'neighbourhood'; }));
  if ($realTowns) { $same = array_merge($realTowns, array_values(array_filter($same, function ($x) use ($realTowns) { return !$GLOBALS['__isTownLayer']($x) && $x['st'] === $realTowns[0]['st']; }))); }
  $states = array(); foreach ($same as $it) $states[$it['st']] = 1;
  $sure = count($same) > 0 && count($states) === 1;
  // One thing left that holds every word they typed, like one Buc-ee's in Sevierville: use it.
  if (!$sure && !$addr && !$same && count($keep) === 1) $sure = true;
  // A street address: sure when the search found that exact house number with good confidence.
  if ($addr) {
    $hn = preg_match('#^\s*(\d+[A-Za-z]?)#', $base, $hm) ? strtolower($hm[1]) : '';
    $adds = array(); $others = array();
    foreach ($keep as $it) { if ($it['layer'] === 'address' && strpos(strtolower($it['title']), $hn . ' ') === 0) $adds[] = $it; else $others[] = $it; }
    $same = $adds; $rest = array();
    $sure = count($adds) === 1 && $adds[0]['conf'] >= 0.8 || count($adds) > 1 && $adds[0]['conf'] >= 0.9 && $adds[1]['conf'] < 0.8;
    // No such house found: never offer the town or the road instead, because that drops people in the middle of town.
    // Only a place whose name holds every word they typed ("3 Rivers Campground") can stand in.
    if (!$adds) {
      $words = array_values(array_diff(explode(' ', plain_words($base)), array('')));
      foreach ($others as $it) {
        if (in_array($it['layer'], array('street', 'locality', 'localadmin', 'county', 'region', 'neighbourhood', 'borough', 'postalcode', 'address'), true)) continue;
        $hay = ' ' . plain_words($it['title'] . ' ' . $it['label']) . ' '; $all = true;
        foreach ($words as $w) { if (strpos($hay, ' ' . $w . ' ') === false) { $all = false; break; } }
        if ($all) $same[] = $it;
      }
      if (!$same) out(array('ok' => true, 'sure' => false, 'items' => array(), 'addr' => true));
      $sure = count($same) === 1;
    }
  }
  // Towns with that name far apart in the same state (Texas has three Pine Springs) are not sure either.
  if ($sure) { foreach ($same as $it) { if ($isTown($it) && $isTown($same[0]) && (abs($it['lat'] - $same[0]['lat']) > 0.3 || abs($it['lng'] - $same[0]['lng']) > 0.3)) { $sure = false; break; } } }
  // In a pick list, one entry per place (things a few miles apart count as one).
  if (!$sure && count($same) > 1) { $one = array(); foreach ($same as $it) { $dup = false; foreach ($one as $o) { if ($o['st'] === $it['st'] && abs($o['lat'] - $it['lat']) < 0.3 && abs($o['lng'] - $it['lng']) < 0.3) { $dup = true; break; } } if (!$dup) $one[] = $it; } $same = $one; $rest = array(); }
  $keep = array_slice(array_merge($same, $rest), 0, 8);
  // Same name twice in a list: add the county so they can tell them apart.
  $cnt = array(); foreach ($keep as $it) { $cnt[$it['label']] = isset($cnt[$it['label']]) ? $cnt[$it['label']] + 1 : 1; }
  foreach ($keep as $i => $it) { if ($cnt[$it['label']] > 1 && !empty($it['county']) && stripos($it['label'], $it['county']) === false) $keep[$i]['label'] = $it['title'] . ', ' . $it['county'] . ', ' . $it['st']; }
  if (!$keep) out(array('ok' => true, 'sure' => false, 'items' => array()));
  $enc = json_encode(array('ok' => true, 'sure' => $sure, 'items' => $keep), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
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
