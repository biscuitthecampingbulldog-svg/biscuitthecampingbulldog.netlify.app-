<?php
/**
 * Biscuit's Paw Trails — route API (rebuild, Dec 2026).
 *
 * Drop-in replacement for /route-api.php. Same contract as the live
 * endpoint:
 *   ?a=status
 *   ?a=find&q=<place>&at=<lat,lng>          (at accepted, unused — see below)
 *   ?a=route&o=<lat,lng>&v=<lat,lng>&d=<lat,lng>&h=&w=&l=&wt=&lpg=&nf=&nt=
 *   ?a=along&t=<truck|rest|bucees|cracker|campingworld|basspro|cabelas|loves|dogpark>&rid=<route id>
 *
 * a=find is backed by paw-search.php (Photon + Nominatim with local
 * re-ranking) instead of the old biased geocoder search. The response
 * keeps the live shape ({ok, items:[{title,label,lat,lng,...}]}) and
 * adds the search engine's richer fields (pick, ambiguous, level,
 * warn, sources, sure). items[0] is the pick when there is one; when
 * `ambiguous` is true the pick is null and items are the choices —
 * the UI must ask, never silently auto-pick.
 *
 * a=route calls openrouteservice (driving-hgv) with the rig's real
 * dimensions. The API key is read from the key file at request time
 * and is never written to any response, log or cache file.
 *
 * Requires PHP >= 8.0 (stable usort) with the curl extension.
 */

require_once __DIR__ . '/paw-search.php';

/* ------------------------------------------------------------- config */

function pt_key_file() {
    return getenv('PT_ORS_KEY_FILE') ?: '/home/bisciupk/ors-key.txt';
}

function pt_ors_key() {
    $f = pt_key_file();
    // Same key file, found from the website folder if the account's home path differs (read only).
    if (!is_file($f) && !empty($_SERVER['DOCUMENT_ROOT'])) $f = dirname(rtrim($_SERVER['DOCUMENT_ROOT'], '/')) . '/ors-key.txt';
    if (!is_file($f)) return null;
    $k = trim((string)@file_get_contents($f));
    return $k === '' ? null : $k;
}

function pt_route_cache_dir() {
    $d = pt_cache_dir() . '/routes';
    if (!is_dir($d)) @mkdir($d, 0775, true);
    return $d;
}

const PT_ROUTE_TTL = 86400;   // route + along caches live for a day

/* ------------------------------------------------------------ helpers */

function pt_json_out($arr) {
    header('Content-Type: application/json');
    echo json_encode($arr);
}

function pt_parse_latlng($s) {
    if (!is_string($s) || !preg_match('/^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*$/', $s, $m)) {
        return null;
    }
    $lat = (float)$m[1]; $lng = (float)$m[2];
    if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) return null;
    return [$lat, $lng];
}

function pt_err($code) {
    return ['ok' => false, 'code' => $code];
}

/** Even thinning to at most $n points, first and last kept. */
function pt_thin($pts, $n) {
    $count = count($pts);
    if ($count <= $n) return $pts;
    $out = [];
    $step = ($count - 1) / ($n - 1);
    for ($i = 0; $i < $n; $i++) $out[] = $pts[(int)round($i * $step)];
    return $out;
}

/* ------------------------------------------------------- find (search) */

/** Pelias-style layer name for the compat fields (cosmetic). */
function pt_layer_for($item) {
    if (($item['level'] ?? '') === 'address') return 'address';
    $kind = $item['kind'] ?? '';
    if (str_starts_with($kind, 'highway/')) return 'street';
    if (str_starts_with($kind, 'place/') || str_starts_with($kind, 'boundary/')) return 'locality';
    return 'venue';
}

function pt_compat($item) {
    if ($item === null) return null;
    $item['st'] = $item['state'];
    $item['cc'] = (($item['country'] ?? 'US') === 'CA') ? 'CAN' : 'USA';
    $item['layer'] = pt_layer_for($item);
    $item['phone'] = '';
    $item['conf'] = round(max(0, min(100, $item['score'])) / 100, 2);
    return $item;
}

function pt_do_find($q) {
    $q = trim((string)$q);
    if ($q === '' || strlen($q) > 200) return pt_err('bad_input');
    $r = pt_search($q);
    $items = array_map('pt_compat', $r['items']);
    return [
        'ok' => true,
        'query' => $r['query'],
        'pick' => pt_compat($r['pick']),
        'items' => $items,
        'ambiguous' => $r['ambiguous'],
        'level' => $r['level'],
        'warn' => $r['warn'],
        'sources' => $r['sources'],
        'sure' => $r['pick'] !== null && !$r['ambiguous'],
    ];
}

/* ------------------------------------------------------------- routing */

/**
 * One call to the map service. Jan 2 2027: when the map service said "busy" (too many calls in a
 * minute, as when two trips are planned at once), Sacramento to Yosemite Valley fell back to the
 * dirt-road route instead of stopping short on paved road. So wait and ask again, up to two more
 * times; if it is still busy, mark the trip so its answer isn't kept for the next visitor.
 */
function pt_ors_post($profile, $key, $body, $timeout) {
    $resp = false; $code = 0;
    foreach ([0, 3, 6] as $wait) {
        if ($wait) sleep($wait);
        $ch = curl_init('https://api.heigit.org/openrouteservice/v2/directions/' . $profile . '/geojson');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => [
                'Authorization: ' . $key,
                'Content-Type: application/json',
                'Accept: application/json, application/geo+json',  // the geojson address refuses plain json (406, error 2007)
            ],
            CURLOPT_POSTFIELDS => json_encode($body),
        ]);
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($code !== 429) return [$resp, $code];
    }
    $GLOBALS['pt_ors_busy'] = true;
    return [$resp, $code];
}

function pt_ors_call($coords, $rig, $key, $radius = 5000, $capKm2 = 0) {
    // $coords: list of [lat, lng]; ORS wants [lng, lat].
    $orsCoords = array_map(function ($p) { return [$p[1], $p[0]]; }, $coords);
    $restrictions = [
        'length' => round($rig['l_m'], 3),
        'width' => round($rig['w_m'], 3),
        'height' => round($rig['h_m'], 3),
        'weight' => round($rig['wt_t'], 3),
    ];
    if ($rig['lpg']) $restrictions['hazmat'] = true;
    $options = [
        'vehicle_type' => 'hgv',
        'profile_params' => ['restrictions' => $restrictions],
    ];
    $avoid = [];
    if ($rig['nf']) $avoid[] = 'ferries';
    if ($rig['nt']) $avoid[] = 'tollways';
    if ($avoid) $options['avoid_features'] = $avoid;
    $wa = empty($GLOBALS['pt_no_avoid']) ? pt_winter_avoid($coords, $rig['h_m'] / 0.3048, $capKm2) : null;
    if ($wa !== null) $options['avoid_polygons'] = $wa;
    $body = [
        'coordinates' => $orsCoords,
        'instructions' => true,
        'language' => 'en',
        'elevation' => true,
        // Only names openrouteservice accepts (an unknown name makes it refuse the whole route).
        'extra_info' => empty($GLOBALS['pt_no_wc'])
            ? ['steepness', 'countryinfo', 'waytype', 'waycategory', 'roadaccessrestrictions', 'tollways', 'surface']
            : ['steepness', 'countryinfo', 'waytype', 'roadaccessrestrictions', 'tollways'],
        // Look up to 5 km for a road from each point, as the old verified planner did.
        'radiuses' => array_fill(0, count($orsCoords), $radius),
        'options' => $options,
    ];
    [$resp, $code] = pt_ors_post('driving-hgv', $key, $body, 60);
    if ($resp === false) { $GLOBALS['pt_ors_diag'] = 'no reply'; return [null, 'no_answer']; }
    $data = json_decode($resp, true);
    $GLOBALS['pt_ors_diag'] = 'http ' . $code . (isset($data['error']['code']) ? ', error ' . (int)$data['error']['code'] : '');
    $GLOBALS['pt_ors_msg'] = is_string($data['error']['message'] ?? null) ? $data['error']['message'] : '';
    if ($code === 403) return [null, 'key_problem'];
    if ($code === 429) return [null, 'busy'];
    if ($code < 200 || $code >= 300 || !isset($data['features'][0])) {
        $ec = $data['error']['code'] ?? null;
        // Too much closed-road area for the map service: try again with only the nearest closures.
        if (empty($GLOBALS['pt_no_wc']) && preg_match('/extra_info|waycategory/i', $GLOBALS['pt_ors_msg'])) {
            $GLOBALS['pt_no_wc'] = true;  // the map service didn't take the way categories: ask again without them
            return pt_ors_call($coords, $rig, $key, $radius, $capKm2);
        }
        if ($wa !== null && $capKm2 === 0 && preg_match('/polygon|area|extent/i', $GLOBALS['pt_ors_msg'])) {
            return pt_ors_call($coords, $rig, $key, $radius, 180);
        }
        if ($ec === 2009) return [null, 'no_route'];
        if ($ec === 2003 || $ec === 2004) return [null, 'too_far'];
        if ($code === 404) return [null, 'no_route'];
        return [null, 'no_answer'];
    }
    return [$data['features'][0], null];
}

/**
 * A route, kept off the winter-closed roads. The map service takes closed-road
 * areas only on trips under 150 km in a straight line (error 2004 otherwise), so a
 * longer trip near a closure is planned without them; if that route goes through a
 * closed road, the part around it (under 140 km) is planned again with the closure
 * and put in its place. Jan 1 2027: Cosby, TN to Yellowstone said "too long".
 */
/* Propane and the Eisenhower Tunnel (Jan 2 2027, Muse's answer, checked on 2 CCR 601-8-3.02 and PHMSA's
 * hazmat FAQ): Colorado sends only vehicles hauling placarded quantities of hazardous materials over
 * Loveland Pass, and an RV's own propane for its own use isn't a placarded load. The map service's
 * hazmat setting kept "Propane on board" trips off I-70 at the tunnel and sent them over the
 * 11,990 ft pass. When a propane trip goes over Loveland Pass, plan it again without that setting;
 * use the new route only if it goes through the tunnel and every tunnel it adds is that one. */
const PT_LOVELAND_BOX = [39.645, -105.885, 39.672, -105.866];   // US 6 over the pass (south of I-70)
const PT_EJMT_BOX = [39.674, -105.940, 39.684, -105.905];       // I-70 in the Eisenhower-Johnson tunnels
function pt_feat_in_box($f, $b) {
    foreach (($f['geometry']['coordinates'] ?? []) as $p) {
        if ($p[1] > $b[0] && $p[1] < $b[2] && $p[0] > $b[1] && $p[0] < $b[3]) return true;
    }
    return false;
}
function pt_tunnel_mids($f) {
    $wc = pt_extra_values($f['properties'] ?? [], ['waycategory']);
    if ($wc === null) return null;
    $g = $f['geometry']['coordinates']; $out = [];
    foreach ($wc as $seg) {
        if (!(((int)$seg[2]) & 32)) continue;
        $m = intdiv((int)$seg[0] + (int)$seg[1], 2);
        if (isset($g[$m])) $out[] = [(float)$g[$m][1], (float)$g[$m][0], (int)$seg[0], (int)$seg[1]];
    }
    return $out;
}
function pt_propane_ejmt($fB, $coords, $rig, $key) {
    if (empty($rig['lpg']) || !pt_feat_in_box($fB, PT_LOVELAND_BOX)) return null;
    $tB = pt_tunnel_mids($fB);
    if ($tB === null) return null;
    $keep = [];
    foreach (['pt_dirt_boxes', 'pt_dirt_note', 'pt_dirt_end', 'pt_dirt_dbg', 'pt_ors_diag', 'pt_ors_msg'] as $gk) $keep[$gk] = $GLOBALS[$gk] ?? null;
    $undo = function () use ($keep) { foreach ($keep as $gk => $gv) $GLOBALS[$gk] = $gv; return null; };
    $r0 = $rig; $r0['lpg'] = 0;
    [$fA, $eA] = pt_ors_request($coords, $r0, $key);
    if ($eA !== null || !pt_feat_in_box($fA, PT_EJMT_BOX) || pt_feat_in_box($fA, PT_LOVELAND_BOX)) return $undo();
    $tA = pt_tunnel_mids($fA);
    if ($tA === null) return $undo();
    $b = PT_EJMT_BOX;
    foreach ($tA as [$la, $ln]) {
        if ($la > $b[0] && $la < $b[2] && $ln > $b[1] && $ln < $b[3]) continue;
        $same = false;
        foreach ($tB as [$lb, $nb]) { if (pt_hav_mi($la, $ln, $lb, $nb) < 0.6) { $same = true; break; } }
        if (!$same) return $undo();   // another tunnel the propane setting had kept this trip out of
    }
    return $fA;
}

/**
 * Plan the route, then keep it off dirt and gravel. Jan 1 2027: Sacramento to Yosemite Valley went
 * over Bull Creek Road and Old Yosemite Coulterville Road, a dirt Forest Service road with 4WD
 * climbs that is closed Dec 15 to Apr 15. Any stretch of 1 mi or more that the map marks unpaved,
 * away from the two ends, gets a small square the route has to go around. If the way around is
 * much longer or there is none, the first route stays with a plain warning.
 */
function pt_ors_request($coords, $rig, $key, $radius = 5000, $capKm2 = 0) {
    $GLOBALS['pt_dirt_boxes'] = [];
    $GLOBALS['pt_dirt_note'] = null;
    $GLOBALS['pt_dirt_end'] = null;
    $GLOBALS['pt_dirt_dbg'] = [];
    [$f, $err] = pt_ors_plan($coords, $rig, $key, $radius, $capKm2);
    if ($err !== null) return [$f, $err];
    $firstRuns = pt_dirt_runs($f);
    if (!$firstRuns) return [$f, null];
    $best = $f; $runs = $firstRuns; $lastErr = null;
    for ($round = 0; $round < 3 && $runs; $round++) {
        // A square every mile along each dirt stretch, so the route can't slip past one square
        // on the same road (Jan 1: one square in the middle of Old Yosemite Coulterville Road wasn't enough).
        foreach ($runs as $r) {
            foreach ($r['pts'] as [$la, $ln]) {
                $GLOBALS['pt_dirt_boxes'][] = ['box' => [$la - 0.006, $ln - 0.008, $la + 0.006, $ln + 0.008], 'on' => true, 'note' => null, 'dirt' => 1];
            }
        }
        [$g, $e2] = pt_ors_plan($coords, $rig, $key, $radius, $capKm2);
        $d0 = $f['properties']['summary']['distance'] ?? 0;
        $GLOBALS['pt_dirt_dbg'][] = ['round' => $round, 'boxes' => count($GLOBALS['pt_dirt_boxes']), 'err' => $e2,
            'diag' => $GLOBALS['pt_ors_diag'] ?? '', 'msg' => substr((string)($GLOBALS['pt_ors_msg'] ?? ''), 0, 200),
            'd0' => $d0, 'd' => $g['properties']['summary']['distance'] ?? null, 'runs' => $g ? count(pt_dirt_runs($g)) : null];
        if ($e2 !== null || !$g || ($g['properties']['summary']['distance'] ?? 0) > $d0 * 1.5 + 30000) { $best = null; $lastErr = $e2; break; }
        $best = $g;
        $runs = pt_dirt_runs($g);
    }
    if ($best !== null && !$runs) {
        $names = [];
        foreach ($firstRuns as $r) if ($r['name'] !== '' && !in_array($r['name'], $names)) $names[] = $r['name'];
        $mi = 0; foreach ($firstRuns as $r) $mi += $r['mi'];
        $GLOBALS['pt_dirt_note'] = 'The map offered a shorter way over about ' . max(1, (int)round($mi)) . ' mi of dirt or gravel road'
            . ($names ? ' (' . implode(', ', array_slice($names, 0, 2)) . ')' : '') . ', so this route stays on paved roads instead.';
        return [$best, null];
    }
    // No big-rig way at all without the dirt road: the paved roads in are closed to big trucks on the map
    // (Jan 1 2027: every paved road into Yosemite Valley, so the only big-rig way the map had was Old Yosemite
    // Coulterville Road). Stop short on paved roads instead, at the last point of the normal car way in that a
    // big rig can reach; the short-end notice then says how far is left and on which roads.
    if ($lastErr === 'no_route' && empty($GLOBALS['pt_dirt_probe'])) {
        $short = pt_dirt_stop_short($coords, $rig, $key, $firstRuns);
        if ($short !== null) return [$short, null];
    }
    // No paved way that isn't much longer: keep the first route and say where it leaves the pavement.
    $GLOBALS['pt_dirt_boxes'] = [];
    $names = []; $mi = 0;
    foreach ($firstRuns as $r) { $mi += $r['mi']; if ($r['name'] !== '' && !in_array($r['name'], $names)) $names[] = $r['name']; }
    $GLOBALS['pt_dirt_note'] = 'About ' . max(1, (int)round($mi)) . ' mi of this route is on dirt or gravel road'
        . ($names ? ' (' . implode(', ', array_slice($names, 0, 2)) . ')' : '')
        . ', as the map shows it. Check that road\'s conditions before you take a big rig on it.';
    return [$f, null];
}

/** Route to the last point of the plain car way in that a big rig can reach without the dirt stretches
 *  (dirt squares stay in place). Returns the feature, or null. */
function pt_dirt_stop_short($coords, $rig, $key, $firstRuns) {
    $GLOBALS['pt_dirt_probe'] = 1;
    $out = null;
    $car = pt_ors_car($coords, $key);
    if ($car !== null && count($car['pts']) > 1) {
        $cp = $car['pts']; $m = count($cp);
        $fromStart = [0.0];
        for ($k = 1; $k < $m; $k++) $fromStart[$k] = $fromStart[$k - 1] + pt_hav_mi($cp[$k - 1][0], $cp[$k - 1][1], $cp[$k][0], $cp[$k][1]);
        $tot = $fromStart[$m - 1];
        $inDirt = function ($p) {
            foreach (($GLOBALS['pt_dirt_boxes'] ?? []) as $b) {
                [$bs, $bw, $bn, $be] = $b['box'];
                if ($p[0] > $bs - 0.01 && $p[0] < $bn + 0.01 && $p[1] > $bw - 0.015 && $p[1] < $be + 0.015) return true;
            }
            return false;
        };
        $carNames = [];
        foreach ($car['steps'] as $st) { if ($st[0] !== '' && $st[0] !== '-' && !in_array($st[0], $carNames, true)) $carNames[] = $st[0]; }
        $GLOBALS['pt_dirt_dbg'][] = ['car_mi' => (int)round($tot), 'car_roads' => array_slice($carNames, -8)];
        // Jan 1 2027: from Lee Vining in winter the normal car way in is CA 140 and El Portal Road,
        // which the map doesn't open to big trucks for the last ~30 mi, so look farther back too.
        foreach ([4, 10, 18, 28, 40, 55, 75] as $back) {
            if ($tot - $back < 5) break;
            $k = $m - 1;
            while ($k > 0 && $tot - $fromStart[$k] < $back) $k--;
            if ($inDirt($cp[$k])) continue;
            $try = $coords; $try[count($try) - 1] = $cp[$k];
            [$g, $e] = pt_ors_plan($try, $rig, $key, 1500);
            $GLOBALS['pt_dirt_dbg'][] = ['probe' => $back, 'err' => $e, 'diag' => $GLOBALS['pt_ors_diag'] ?? '',
                'd' => $g['properties']['summary']['distance'] ?? null, 'runs' => $g ? count(pt_dirt_runs($g)) : null];
            if ($e === null && $g && !pt_dirt_runs($g)
                && ($g['properties']['summary']['distance'] ?? 0) <= $fromStart[$k] * 1609.344 * 1.5 + 30000) { $out = $g; break; }
            if ($e !== null && $e !== 'no_route') break;
        }
    }
    unset($GLOBALS['pt_dirt_probe']);
    if ($out !== null) {
        $names = []; $mi = 0;
        foreach ($firstRuns as $r) { $mi += $r['mi']; if ($r['name'] !== '' && !in_array($r['name'], $names)) $names[] = $r['name']; }
        $GLOBALS['pt_dirt_note'] = 'The only big-rig way the map shows for the last part goes over about ' . max(1, (int)round($mi))
            . ' mi of dirt or gravel road' . ($names ? ' (' . implode(', ', array_slice($names, 0, 2)) . ')' : '')
            . ', so this route leaves that road out and stays on paved roads.';
        // how far the normal way in goes on past the new end, and on which roads
        $names2 = [];
        foreach ($car['steps'] as $i => $st) {
            $nextFrom = $car['steps'][$i + 1][1] ?? $m;
            if ($nextFrom <= $k || $st[0] === '' || $st[0] === '-') continue;
            foreach (explode(',', $st[0]) as $nm) { $nm = trim($nm); if ($nm !== '' && !in_array($nm, $names2, true) && count($names2) < 3) $names2[] = $nm; }
        }
        $GLOBALS['pt_dirt_end'] = ['mi' => max(1, (int)round($tot - $fromStart[$k])), 'dirtMi' => max(1, (int)round($mi)),
            'dirt' => array_slice($names, 0, 2), 'roads' => $names2];
    }
    return $out;
}

/** Stretches of 1 mi or more that the map marks unpaved, more than 2 mi from either end of the trip. */
function pt_dirt_runs($f) {
    $vals = $f['properties']['extras']['surface']['values'] ?? [];
    $geo = $f['geometry']['coordinates'] ?? [];
    $n = count($geo);
    if (!$vals || $n < 2) return [];
    $cum = [0.0];
    for ($i = 1; $i < $n; $i++) $cum[$i] = $cum[$i - 1] + pt_hav_mi($geo[$i - 1][1], $geo[$i - 1][0], $geo[$i][1], $geo[$i][0]);
    $tot = $cum[$n - 1];
    $unpaved = [2, 8, 9, 10, 11, 12, 15, 16, 17, 18];
    $spans = [];
    foreach ($vals as $v) {
        if (!in_array((int)$v[2], $unpaved, true)) continue;
        $a = max(0, min($n - 1, (int)$v[0])); $b = max(0, min($n - 1, (int)$v[1]));
        if ($spans && $a <= $spans[count($spans) - 1][1] + 1) $spans[count($spans) - 1][1] = $b;
        else $spans[] = [$a, $b];
    }
    $steps = [];
    foreach (($f['properties']['segments'] ?? []) as $seg) foreach (($seg['steps'] ?? []) as $st) $steps[] = $st;
    $out = [];
    foreach ($spans as [$a, $b]) {
        $mi = $cum[$b] - $cum[$a];
        if ($mi < 1 || $cum[$a] < 2 || $tot - $cum[$b] < 2) continue;
        $half = $cum[$a] + $mi / 2; $m = $a;
        while ($m < $b && $cum[$m] < $half) $m++;
        $name = '';
        foreach ($steps as $st) {
            $w = $st['way_points'] ?? [0, 0];
            if ($w[0] <= $m && $w[1] >= $m) { $name = trim((string)($st['name'] ?? '')); break; }
        }
        if ($name === '-') $name = '';
        $pts = []; $next = $cum[$a] + 0.5;
        for ($i = $a; $i <= $b && count($pts) < 20; $i++) {
            if ($cum[$i] >= $next) { $pts[] = [(float)$geo[$i][1], (float)$geo[$i][0]]; $next = $cum[$i] + 1.0; }
        }
        if (!$pts) $pts[] = [(float)$geo[$m][1], (float)$geo[$m][0]];
        $out[] = ['mi' => $mi, 'mid' => [(float)$geo[$m][1], (float)$geo[$m][0]], 'name' => $name, 'pts' => $pts];
    }
    return $out;
}

function pt_ors_plan($coords, $rig, $key, $radius = 5000, $capKm2 = 0) {
    $hFt = $rig['h_m'] / 0.3048;
    $approxKm = 0.0;
    for ($i = 1; $i < count($coords); $i++) $approxKm += pt_hav_mi($coords[$i - 1][0], $coords[$i - 1][1], $coords[$i][0], $coords[$i][1]) * 1.609344;
    $closures = pt_closures_for($coords, $hFt);
    if (!$closures || $approxKm < 140) {
        $r = pt_ors_call($coords, $rig, $key, $radius, $capKm2);
        if ($r[1] !== 'too_far' || !$closures) return $r;
    }
    $GLOBALS['pt_no_avoid'] = true;
    [$f, $err] = pt_ors_call($coords, $rig, $key, $radius, $capKm2);
    unset($GLOBALS['pt_no_avoid']);
    if ($err !== null) return [null, $err];
    for ($round = 0; $round < 6; $round++) {
        $geo = $f['geometry']['coordinates'];
        $n = count($geo);
        $hit = null;
        foreach ($closures as $cl) {
            [$bs, $bw, $bn, $be] = $cl['box'];
            for ($i = 0; $i < $n; $i++) {
                if ($geo[$i][1] > $bs && $geo[$i][1] < $bn && $geo[$i][0] > $bw && $geo[$i][0] < $be) {
                    if ($hit === null || $i < $hit[0]) {
                        $j = $i;
                        while ($j + 1 < $n && $geo[$j + 1][1] > $bs && $geo[$j + 1][1] < $bn && $geo[$j + 1][0] > $bw && $geo[$j + 1][0] < $be) $j++;
                        $hit = [$i, $j, ($bs + $bn) / 2, ($bw + $be) / 2];
                    }
                    break;
                }
            }
        }
        if ($hit === null) return [$f, null];
        [$i0, $i1, $cla, $cln] = $hit;
        $km = function ($a, $b) use ($geo) { return pt_hav_mi($geo[$a][1], $geo[$a][0], $geo[$b][1], $geo[$b][0]) * 1.609344; };
        $toBox = function ($a) use ($geo, $cla, $cln) { return pt_hav_mi($geo[$a][1], $geo[$a][0], $cla, $cln) * 1.609344; };
        if ($toBox($n - 1) <= 125) {
            $iC = $n - 1; $iA = $i0;
            while ($iA > 0 && $km($iA - 1, $iC) <= 135) $iA--;
        } elseif ($toBox(0) <= 125) {
            $iA = 0; $iC = $i1;
            while ($iC < $n - 1 && $km($iA, $iC + 1) <= 135) $iC++;
        } else {
            $iA = $i0; $iC = $i1;
            while ($iA > 0 && $toBox($iA - 1) <= 65) $iA--;
            while ($iC < $n - 1 && $toBox($iC + 1) <= 65) $iC++;
        }
        if ($iA === $i0 && $iA > 0) $iA--;        // start and end the part outside the closed road
        if ($iC === $i1 && $iC < $n - 1) $iC++;
        // keep any stop of the trip that falls inside the part planned again
        $part = [[(float)$geo[$iA][1], (float)$geo[$iA][0]]];
        foreach (($f['properties']['way_points'] ?? []) as $wpi) {
            if ($wpi > $iA && $wpi < $iC) $part[] = [(float)$geo[$wpi][1], (float)$geo[$wpi][0]];
        }
        $part[] = [(float)$geo[$iC][1], (float)$geo[$iC][0]];
        if ($iA === 0) $part[0] = $coords[0];
        if ($iC === $n - 1) $part[count($part) - 1] = $coords[count($coords) - 1];
        [$d, $e2] = pt_ors_call($part, $rig, $key, $radius, $capKm2);
        if ($e2 !== null) return [null, $e2 === 'no_route' ? 'no_route' : 'too_far'];
        $f = pt_stitch($f, $iA, $d, $iC);
    }
    return [null, 'too_far'];  // still through a closed road: say so rather than send it
}

/** Route $f with its points $iA..$iC replaced by the route $d. */
function pt_stitch($f, $iA, $d, $iC) {
    $gf = $f['geometry']['coordinates']; $gd = $d['geometry']['coordinates'];
    $nF = count($gf); $nD = count($gd);
    $len = function ($g, $a, $b) { $m = 0.0; for ($i = $a + 1; $i <= $b; $i++) $m += pt_hav_mi($g[$i - 1][1], $g[$i - 1][0], $g[$i][1], $g[$i][0]); return $m; };
    $tot = max(1e-9, $len($gf, 0, $nF - 1));
    $headShare = $len($gf, 0, $iA) / $tot;
    $tailShare = $len($gf, $iC, $nF - 1) / $tot;
    $tailMap = function ($i) use ($iA, $iC, $nD) { return $i - $iC + $iA + $nD - 1; };
    $geo = array_merge(array_slice($gf, 0, $iA), $gd, array_slice($gf, $iC + 1));
    $pf = $f['properties']; $pd = $d['properties'];
    $extras = [];
    foreach (($pf['extras'] ?? []) as $name => $ex) {
        if (!isset($pd['extras'][$name]['values'])) continue;
        $vals = [];
        foreach ($ex['values'] as $v) if ($v[0] < $iA) $vals[] = [$v[0], min($v[1], $iA), $v[2]];
        foreach ($pd['extras'][$name]['values'] as $v) $vals[] = [$v[0] + $iA, $v[1] + $iA, $v[2]];
        foreach ($ex['values'] as $v) if ($v[1] > $iC) $vals[] = [$tailMap(max($v[0], $iC)), $tailMap($v[1]), $v[2]];
        $extras[$name] = ['values' => $vals];
    }
    $steps = [];
    foreach (($pf['segments'] ?? []) as $seg) foreach (($seg['steps'] ?? []) as $st) {
        $w = $st['way_points'] ?? [0, 0];
        if ($w[0] < $iA) { $st['way_points'] = [$w[0], min($w[1], $iA)]; $steps[] = $st; }
    }
    $dsteps = [];
    foreach (($pd['segments'] ?? []) as $seg) foreach (($seg['steps'] ?? []) as $st) {
        $w = $st['way_points'] ?? [0, 0];
        $st['way_points'] = [$w[0] + $iA, $w[1] + $iA];
        $dsteps[] = $st;
    }
    if ($iC < $nF - 1 && $dsteps && (int)($dsteps[count($dsteps) - 1]['type'] ?? -1) === 10) array_pop($dsteps);  // "arrive" in the middle
    $steps = array_merge($steps, $dsteps);
    foreach (($pf['segments'] ?? []) as $seg) foreach (($seg['steps'] ?? []) as $st) {
        $w = $st['way_points'] ?? [0, 0];
        if ($w[1] > $iC || ($w[0] >= $iC && $w[0] === $w[1] && $iC < $nF - 1)) { $st['way_points'] = [$tailMap(max($w[0], $iC)), $tailMap($w[1])]; $steps[] = $st; }
    }
    $dist = ($pf['summary']['distance'] ?? 0) * ($headShare + $tailShare) + ($pd['summary']['distance'] ?? 0);
    $dur = ($pf['summary']['duration'] ?? 0) * ($headShare + $tailShare) + ($pd['summary']['duration'] ?? 0);
    $wps = [];
    foreach (($pf['way_points'] ?? []) as $w) { if ($w <= $iA) $wps[] = $w; elseif ($w >= $iC) $wps[] = $tailMap($w); }
    foreach (($pd['way_points'] ?? []) as $k => $w) if ($k > 0 && $k < count($pd['way_points']) - 1) $wps[] = $w + $iA;
    sort($wps);
    $pf['extras'] = $extras;
    $pf['segments'] = [['distance' => $dist, 'duration' => $dur, 'steps' => $steps]];
    $pf['summary'] = ['distance' => $dist, 'duration' => $dur];
    $pf['way_points'] = $wps;
    $pf['warnings'] = array_merge($pf['warnings'] ?? [], $pd['warnings'] ?? []);
    $f['geometry']['coordinates'] = $geo;
    $f['properties'] = $pf;
    unset($f['bbox']);
    return $f;
}

/** Values of an ORS "extras" block, tolerating key spelling variants. */
function pt_extra_values($props, $names) {
    foreach ($names as $n) {
        if (isset($props['extras'][$n]['values'])) return $props['extras'][$n]['values'];
    }
    return null;
}

/**
 * Steep-hill detection over the ORS steepness extra.
 * ORS steepness bands: 3 = 7–10%, 4 = 10–16%, 5 = 16%+ (sign = up/down).
 * A hill is a run of same-sign segments with |band| >= 3 that is at
 * least 0.25 mi long, or |band| >= 4 for at least 0.1 mi.
 */
/**
 * Height at a point of the route, smoothed: the middle value of the heights
 * within about 0.15 mi each way. Map height data dips into the valley under a
 * bridge and jumps at cliffs beside the road; a middle value ignores a short
 * dip or jump like that but keeps a real hill (Jan 1 2027: I-24 at Clarksville,
 * I-15 in the Virgin River Gorge and US-20 in Idaho were called 16%+ grades).
 */
function pt_smooth_ele($ele, $cum, $i) {
    if ($ele === null || !isset($ele[$i])) return null;
    $win = 240;  // meters each way
    $vals = [];
    $n = count($ele);
    for ($j = $i; $j >= 0 && $cum[$i] - $cum[$j] <= $win; $j--) if ($ele[$j] !== null) $vals[] = $ele[$j];
    for ($j = $i + 1; $j < $n && $cum[$j] - $cum[$i] <= $win; $j++) if ($ele[$j] !== null) $vals[] = $ele[$j];
    if (!$vals) return null;
    sort($vals);
    return $vals[intdiv(count($vals), 2)];
}

function pt_hills($coords, $steepValues, $totalMeters, $ele = null, $wayCat = null) {
    if ($steepValues === null) return null;
    $n = count($coords);
    $cum = [0.0];
    for ($i = 1; $i < $n; $i++) {
        $cum[$i] = $cum[$i - 1] + pt_hav_mi($coords[$i - 1][0], $coords[$i - 1][1],
                                           $coords[$i][0], $coords[$i][1]) * 1609.344;
    }
    $totalMi = $totalMeters / 1609.344;
    $hills = [];
    $run = null;  // ['sign'=>, 'lvl'=>, 'from'=>idx, 'len'=>meters]
    // How much of a stretch is in a tunnel (bit 32) or on a freeway (bit 1), from the map's way categories.
    $share = function ($from, $to, $bit) use ($wayCat, $cum) {
        if ($wayCat === null || $to <= $from) return 0.0;
        $in = 0.0;
        foreach ($wayCat as $seg) {
            if (!(((int)$seg[2]) & $bit)) continue;
            $a = max($from, (int)$seg[0]); $b = min($to, (int)$seg[1]);
            if ($b > $a) $in += $cum[$b] - $cum[$a];
        }
        $len = $cum[$to] - $cum[$from];
        return $len > 0 ? $in / $len : 0.0;
    };
    $flush = function () use (&$run, &$hills, $cum, $coords, $totalMi, $ele, $share) {
        if ($run === null) return;
        $lenMi = $run['len'] / 1609.344;
        // Map heights measure the mountain above a tunnel, not the road in it (Jan 1 2027:
        // I-70 at the Hanging Lake Tunnel in Glenwood Canyon showed a 16%+ grade).
        if ($share($run['from'], $run['to'], 32) > 0.3) { $run = null; return; }
        // Freeways and major highways (the map's "highway" class) are built no steeper than
        // about 7 to 8%, so a stretch of them the heights call steeper shows as 7 to 10% at most.
        if ($run['lvl'] > 3 && $share($run['from'], $run['to'], 1) > 0.5) $run['lvl'] = 3;
        // Check the grade against the smoothed heights at both ends of the stretch
        // (at least 0.2 mi apart). Keep the map's grade only when the heights agree.
        if ($ele !== null && $run['len'] > 0) {
            $a = $run['from']; $b = $run['to'];
            while ($b < count($cum) - 1 && $cum[$b] - $cum[$a] < 320) $b++;
            while ($a > 0 && $cum[$b] - $cum[$a] < 320) $a--;
            $ea = pt_smooth_ele($ele, $cum, $a); $eb = pt_smooth_ele($ele, $cum, $b);
            $span = $cum[$b] - $cum[$a];
            if ($ea !== null && $eb !== null && $span > 0) {
                $g = abs($eb - $ea) / $span * 100;
                $lvl = $g >= 16 ? 5 : ($g >= 10 ? 4 : ($g >= 7 ? 3 : 0));
                if ($lvl === 0 || ($eb - $ea > 0 ? 1 : -1) !== $run['sign']) { $run = null; return; }
                $run['lvl'] = min($run['lvl'], $lvl);
            }
            // Also check a wider stretch (at least 0.5 mi) around the hill. Map heights
            // in canyons and road cuts can jump for a short way (I-80 east of Laramie
            // showed "10 to 16%" where the real grade is about 5%). Real steep grades
            // stay steep over the longer stretch.
            if ($run !== null) {
                $w = max(800, $run['len']);
                $mid = ($cum[$run['from']] + $cum[$run['to']]) / 2;
                $a = $run['from']; $b = $run['to'];
                while ($a > 0 && $cum[$a] > $mid - $w / 2) $a--;
                while ($b < count($cum) - 1 && $cum[$b] < $mid + $w / 2) $b++;
                $ea = pt_smooth_ele($ele, $cum, $a); $eb = pt_smooth_ele($ele, $cum, $b);
                $span = $cum[$b] - $cum[$a];
                if ($ea !== null && $eb !== null && $span >= 400) {
                    $g = abs($eb - $ea) / $span * 100;
                    $lvl = $g >= 16 ? 5 : ($g >= 10 ? 4 : ($g >= 7 ? 3 : 0));
                    if ($lvl === 0 || ($eb - $ea > 0 ? 1 : -1) !== $run['sign']) { $run = null; return; }
                    $run['lvl'] = min($run['lvl'], $lvl);
                }
            }
        }
        if (($run['lvl'] >= 4 && $lenMi >= 0.1) || ($run['lvl'] === 3 && $lenMi >= 0.25)) {
            $startMi = $cum[$run['from']] / 1609.344;
            $hills[] = [
                'dir' => $run['sign'] > 0 ? 'up' : 'down',
                'lvl' => $run['lvl'],
                'mi' => round($lenMi, 1),
                'at' => (int)round($startMi),
                'lat' => round($coords[$run['from']][0], 5),
                'lng' => round($coords[$run['from']][1], 5),
                'along' => pt_pyround_dp($totalMi > 0 ? $startMi / $totalMi : 0, 4),
            ];
        }
        $run = null;
    };
    foreach ($steepValues as $seg) {
        [$from, $to, $val] = $seg;
        $from = max(0, min($n - 1, (int)$from));
        $to = max(0, min($n - 1, (int)$to));
        $segLen = abs($cum[$to] - $cum[$from]);
        $sign = $val > 0 ? 1 : ($val < 0 ? -1 : 0);
        if ($sign === 0 || abs($val) < 3) { $flush(); continue; }
        if ($run !== null && $run['sign'] === $sign) {
            $run['lvl'] = max($run['lvl'], abs($val));
            $run['len'] += $segLen;
            $run['to'] = $to;
        } else {
            $flush();
            $run = ['sign' => $sign, 'lvl' => abs($val), 'from' => $from, 'to' => $to, 'len' => $segLen];
        }
    }
    $flush();
    return $hills;
}

/** Turn an ORS GeoJSON feature into the endpoint's route response body. */
function pt_parse_ors($feature, $rig) {
    $props = $feature['properties'] ?? [];
    $rawCoords = $feature['geometry']['coordinates'] ?? [];
    $coords = [];  // [lat, lng] pairs, full resolution
    $ele = [];     // height in meters at each point (the route asks for elevation)
    foreach ($rawCoords as $c) { $coords[] = [(float)$c[1], (float)$c[0]]; $ele[] = isset($c[2]) ? (float)$c[2] : null; }
    if (!array_filter($ele, function ($e) { return $e !== null; })) $ele = null;
    $meters = $props['summary']['distance'] ?? 0;
    $seconds = $props['summary']['duration'] ?? 0;

    $steps = [];
    foreach (($props['segments'] ?? []) as $seg) {
        foreach (($seg['steps'] ?? []) as $st) {
            $wp = $st['way_points'][0] ?? 0;
            $p = $coords[min($wp, count($coords) - 1)] ?? [0, 0];
            $steps[] = [
                't' => $st['instruction'] ?? '',
                'm' => (int)round($st['distance'] ?? 0),
                'lat' => round($p[0], 6),
                'lng' => round($p[1], 6),
            ];
        }
    }

    $hills = pt_hills($coords, pt_extra_values($props, ['steepness']), $meters, $ele, pt_extra_values($props, ['waycategory']));

    $notices = [];
    foreach (($props['warnings'] ?? []) as $w) {
        $notices[] = ['code' => 'ors' . ($w['code'] ?? ''), 'title' => $w['message'] ?? ''];
    }
    $waytype = pt_extra_values($props, ['waytype', 'waytypes']);
    if ($waytype !== null && empty($rig['nf'])) {
        foreach ($waytype as $seg) {
            if ((int)$seg[2] === 9) {  // ferry segment
                $notices[] = ['code' => 'violatedAvoidFerry', 'title' => 'Ferry'];
                break;
            }
        }
    }
    $roadEnv = pt_extra_values($props, ['roadenvironment', 'road_environment']);
    if ($roadEnv !== null && !empty($rig['lpg'])) {
        foreach ($roadEnv as $seg) {
            if ((int)$seg[2] === 3) {  // tunnel segment
                $notices[] = ['code' => 'violatedAvoidTunnel', 'title' => 'Tunnel'];
                break;
            }
        }
    }

    $countries = [];
    $ci = pt_extra_values($props, ['countryinfo', 'country_info']);
    if ($ci !== null) {
        foreach ($ci as $seg) {
            $id = (int)$seg[2];
            if (!in_array($id, $countries, true)) $countries[] = $id;
        }
    }

    $pts = array_map(function ($p) {
        return [round($p[0], 6), round($p[1], 6)];
    }, pt_thin($coords, 2500));

    return ['pts' => $pts, 'meters' => $meters, 'seconds' => $seconds,
            'steps' => $steps, 'hills' => $hills, 'notices' => $notices,
            'countries' => $countries];
}

/** Visitor centers and entrances within about 45 mi of a point that has no road,
 *  best first: close to the spot and on the side you come from. */
/* Main visitor centers of big parks whose middle has no big-rig road (the parks where December
 * 2026 trips failed), so a trip there works even when the place-search services are down.
 * Spots checked on OpenStreetMap, Jan 1, 2027. */
const PT_PARK_DOORS = [
    ['Grand Canyon Visitor Center (South Rim)', 36.0591, -112.1093],
    ['Desert View Visitor Center (Grand Canyon)', 36.0418, -111.8271],
    ['Sugarlands Visitor Center', 35.6857, -83.5366],
    ['Oconaluftee Visitor Center', 35.5131, -83.3061],
    ['Apgar Visitor Center', 48.5231, -113.9885],
    ['Saint Mary Visitor Center', 48.7473, -113.4390],
    ['Zion Canyon Visitor Center', 37.2001, -112.9869],
    ['West Yellowstone Visitor Center', 44.6583, -111.0993],
    // Jan 2 2027: the map names the Valley's old visitor center building "Yosemite Exploration Center", so the
    // search for a visitor center found nothing and "Yosemite National Park" trips failed. NPS: Welcome Center in Yosemite Village, open all year.
    ['Yosemite Village in Yosemite Valley', 37.7487, -119.5872],
];

function pt_park_doors($pt, $other) {
    $out = [];
    foreach (PT_PARK_DOORS as $pd) {
        $d = pt_hav_mi($pt[0], $pt[1], $pd[1], $pd[2]);
        if ($d <= 45) $out[] = ['name' => $pd[0], 'lat' => $pd[1], 'lng' => $pd[2], 'd' => $d,
                                'k' => pt_hav_mi($other[0], $other[1], $pd[1], $pd[2])];
    }
    if ($out) {
        usort($out, function ($a, $b) { return (2 * $a['d'] + $a['k']) <=> (2 * $b['d'] + $b['k']); });
        return array_slice(pt_winter_doors($pt, $out), 0, 4);
    }
    $cands = [];
    foreach (['visitor center', 'park entrance'] as $q) {
        foreach (pt_photon_candidates(pt_photon_near($q, $pt[0], $pt[1], 15)) as $c) $cands[] = $c;
    }
    if (!$cands) {
        $pad = 0.6;
        foreach (pt_nominatim_candidates(pt_nominatim_box('visitor center', $pt[0] - $pad, $pt[1] - $pad, $pt[0] + $pad, $pt[1] + $pad, 20)) as $c) $cands[] = $c;
    }
    $out = [];
    foreach ($cands as $c) {
        if (($c['name'] ?? '') === '' || !is_numeric($c['lat']) || !is_numeric($c['lng'])) continue;
        $info = ($c['osm_key'] === 'tourism' && $c['osm_value'] === 'information');
        if (!$info && !preg_match('/visitor (center|centre)|entrance|welcome center/i', $c['name'])) continue;
        if ($c['osm_key'] === 'highway' || $c['osm_key'] === 'boundary') continue;
        $d = pt_hav_mi($pt[0], $pt[1], $c['lat'], $c['lng']);
        if ($d > 45) continue;
        foreach ($out as $o) if (pt_hav_mi($o['lat'], $o['lng'], $c['lat'], $c['lng']) < 1) continue 2;
        $out[] = ['name' => $c['name'], 'lat' => (float)$c['lat'], 'lng' => (float)$c['lng'], 'd' => $d,
                  'k' => pt_hav_mi($other[0], $other[1], $c['lat'], $c['lng'])];
    }
    // nearest to the park spot first, then the side you come from (Jan 1 2027: counting both the
    // same sent Knoxville to Smokies trips to a visitor center in Knoxville, 31 mi from the park)
    usort($out, function ($a, $b) { return (2 * $a['d'] + $a['k']) <=> (2 * $b['d'] + $b['k']); });
    return array_slice(pt_winter_doors($pt, $out), 0, 4);
}

/** Park entrances that are closed to cars in winter (Park Service road pages, checked Jan 1, 2027).
 *  Yellowstone: most roads and the West, South and East entrances close Nov 1; only the road from the
 *  North Entrance (Gardiner) to the Northeast Entrance stays open, and the Beartooth Highway east of it
 *  is closed until late May, so winter trips go to the North Entrance. Roads reopen in late April.
 *  Grand Canyon: Highway 67 to the North Rim closes by Dec 1 and the gate stays shut until May 15. */
function pt_winter_doors($pt, $out) {
    $md = (int)date('n') * 100 + (int)date('j');
    if (pt_hav_mi($pt[0], $pt[1], 44.6, -110.5) < 70 && ($md >= 1101 || $md <= 430)) {
        $gate = [45.0295, -110.7088];  // Roosevelt Arch, North Entrance, Gardiner MT
        return [['name' => 'the North Entrance in Gardiner, MT', 'lat' => $gate[0], 'lng' => $gate[1],
                 'd' => pt_hav_mi($pt[0], $pt[1], $gate[0], $gate[1]), 'k' => 0,
                 'why' => 'Most Yellowstone roads are closed to cars from Nov 1 to late April. The road from the North Entrance stays open.']];
    }
    if (pt_hav_mi($pt[0], $pt[1], 36.1, -112.1) < 60 && ($md >= 1201 || $md <= 514)) {
        $keep = [];
        foreach ($out as $o) if ($o['lat'] < 36.12) $keep[] = $o;
        if (count($keep) < count($out)) foreach ($keep as &$o) $o['why'] = 'The road to the North Rim is closed from about Dec 1 to May 15.';
        unset($o);
        return $keep;
    }
    return $out;
}

/** Spots inside a park whose roads close to cars for the winter, even though a road
 *  reaches them on the map (Park Service pages, checked Jan 1, 2027):
 *  Yellowstone: roads inside the park close Nov 1 to late April, except Gardiner-Mammoth-Cooke City.
 *  Glacier: Going-to-the-Sun Road is plowed only from West Glacier to Lake McDonald Lodge, and is
 *  gated 1.5 mi west of the St. Mary Visitor Center on the east side.
 *  Grand Canyon: Highway 67 to the North Rim is closed from about Dec 1 to May 15.
 *  Returns where to go instead, or null. */
/**
 * Small squares over mountain roads that close for winter, for openrouteservice
 * to route around. Its map data doesn't know all of them: Jan 1 2027 it sent
 * Red Lodge to Cooke City over the 9 mi of US 212 east of Cooke City, which is
 * closed to cars in winter (snowmobiles only, Yellowstone's road page). Each
 * square is kept small (openrouteservice refuses big ones) and sits on one
 * closed road only. Returns a GeoJSON MultiPolygon or null.
 */
/** Roads the map still shows open that are closed in winter (or too low for a tall rig).
 *  Each: box [s, w, n, e], 'on' = closed today for this rig, 'note' = notice text or null. */
function pt_road_closures($hFt = 0) {
    $md = (int)date('n') * 100 + (int)date('j');
    $in = function ($from, $to) use ($md) { return $from <= $to ? ($md >= $from && $md <= $to) : ($md >= $from || $md <= $to); };
    $ys = $in(1101, 430);
    $stevensWinter = $in(1101, 531);
    $stevensLow = $hFt > 12.5;
    return [
        ['box' => [44.960, -109.880, 45.000, -109.800], 'on' => $in(1101, 514), 'note' => null],   // US 212 Cooke City to Pilot Creek (own notice)
        ['box' => [44.940, -109.520, 45.000, -109.420], 'on' => $in(1015, 524), 'note' => null],   // Beartooth Pass
        ['box' => [44.620, -110.900, 44.670, -110.820], 'on' => $ys, 'note' => null],   // Yellowstone West Entrance road near Madison
        ['box' => [44.440, -110.180, 44.490, -110.100], 'on' => $ys, 'note' => null],   // Yellowstone East Entrance road, Sylvan Pass
        ['box' => [44.150, -110.720, 44.250, -110.620], 'on' => $ys, 'note' => null],   // Yellowstone South Entrance road
        ['box' => [44.790, -110.760, 44.850, -110.700], 'on' => $ys, 'note' => null],   // Yellowstone Mammoth to Norris
        ['box' => [44.760, -110.480, 44.810, -110.410], 'on' => $ys, 'note' => null],   // Yellowstone Tower to Canyon, Dunraven Pass
        // Mount Rainier: Stevens Canyon Road (closed in winter; its tunnel is 12 ft 6 in tall all year)
        ['box' => [46.745, -121.660, 46.785, -121.600], 'on' => $stevensWinter || $stevensLow,
         'note' => $stevensWinter
            ? 'Stevens Canyon Road and SR 123 in Mount Rainier National Park are closed for winter, so this route doesn\'t use them. The road from Longmire up to Paradise is open in winter but gated at night (the park lists 9 am to about 4 pm), and the park requires tire chains on every vehicle from Nov 1 to May 1.'
            : 'The tunnel on Stevens Canyon Road in Mount Rainier National Park is 12 ft 6 in tall, lower than your rig, so this route doesn\'t use that road.'],
        // Mount Rainier: Cayuse Pass and Chinook Pass (SR 123 / SR 410)
        ['box' => [46.850, -121.560, 46.890, -121.490], 'on' => $in(1101, 531),
         'r' => 8, 'note' => 'Cayuse Pass and Chinook Pass (SR 123 and SR 410 at Mount Rainier) are closed for winter, so this route goes around them.'],
        // North Cascades Highway, SR 20 at Rainy Pass and Washington Pass
        ['box' => [48.500, -120.760, 48.550, -120.620], 'on' => $in(1115, 515),
         'note' => 'The North Cascades Highway (SR 20) is closed for winter between Ross Dam and Mazama, so this route goes around it. It usually opens again in April or early May.'],
        // Independence Pass, CO 82
        ['box' => [39.090, -106.600, 39.130, -106.530], 'on' => $in(1101, 531),
         'note' => 'Independence Pass (CO 82 between Twin Lakes and Aspen) is closed for winter, so this route goes around it. It usually opens again around Memorial Day.'],
        // Lassen Volcanic: park highway between the southwest and northwest entrances
        ['box' => [40.455, -121.520, 40.485, -121.480], 'on' => $in(1115, 615),
         'note' => 'The road through Lassen Volcanic National Park is closed for winter between the Kohm Yah-mah-nee Visitor Center and Manzanita Lake, so this route doesn\'t go through the park. You can drive to either end.'],
        // Sierra Nevada passes that Caltrans closes for winter (Nov 20 and Nov 23, 2026 notices)
        ['box' => [37.890, -119.300, 37.950, -119.220], 'on' => $in(1115, 615), 'r' => 6, 'rEnd' => 30,
         'note' => 'Tioga Road (CA 120 across Yosemite over Tioga Pass, from Crane Flat to the Lee Vining gate) is closed for winter, so this route doesn\'t use it. It usually opens again in late May or June.'],
        // Tioga Road inside the park: NPS closes it from Tuolumne Grove to the Tioga Pass Entrance in winter
        ['box' => [37.790, -119.560, 37.840, -119.500], 'on' => $in(1115, 615), 'note' => null],
        ['box' => [38.300, -119.680, 38.360, -119.600], 'on' => $in(1115, 531), 'r' => 4, 'rEnd' => 30,
         'note' => 'Sonora Pass (CA 108) is closed for winter, so this route doesn\'t use it.'],
        ['box' => [38.520, -119.840, 38.570, -119.780], 'on' => $in(1115, 531), 'r' => 4, 'rEnd' => 30,
         'note' => 'Ebbetts Pass (CA 4) is closed for winter, so this route doesn\'t use it.'],
        ['box' => [38.655, -119.660, 38.685, -119.600], 'on' => $in(1115, 531), 'r' => 4, 'rEnd' => 30,
         'note' => 'Monitor Pass (CA 89) is closed for winter, so this route doesn\'t use it.'],
        // Crater Lake: North Entrance Road
        ['box' => [43.020, -122.150, 43.060, -122.070], 'on' => $in(1101, 630),
         'note' => 'Crater Lake\'s North Entrance Road and Rim Drive are closed to cars from Nov 1, so this route comes in on Highway 62, which the park plows daily.'],
    ];
}

/** The closures that matter for this trip: closed today, near the trip, and not holding one of its points. */
function pt_closures_for($coords, $hFt = 0) {
    $s = 90; $n = -90; $w = 180; $e = -180;
    foreach ($coords as $c) { $s = min($s, $c[0]); $n = max($n, $c[0]); $w = min($w, $c[1]); $e = max($e, $c[1]); }
    $out = [];
    foreach (array_merge(pt_road_closures($hFt), $GLOBALS['pt_dirt_boxes'] ?? []) as $cl) {
        if (!$cl['on']) continue;
        [$bs, $bw, $bn, $be] = $cl['box'];
        $cla = ($bs + $bn) / 2; $cln = ($bw + $be) / 2;
        if ($cla < $s - 2.5 || $cla > $n + 2.5 || $cln < $w - 3.5 || $cln > $e + 3.5) continue;
        $holds = false;
        foreach ($coords as $c) {
            if ($c[0] > $bs - 0.02 && $c[0] < $bn + 0.02 && $c[1] > $bw - 0.03 && $c[1] < $be + 0.03) { $holds = true; break; }
        }
        if (!$holds) $out[] = $cl;
    }
    return $out;
}

function pt_winter_avoid($coords = [], $hFt = 0, $capKm2 = 0) {
    $sq = [];
    $list = pt_closures_for($coords, $hFt);
    if ($capKm2 > 0) {
        // Nearest closures first, until the map service's size limit.
        $dist = function ($cl) use ($coords) {
            $m = 1e9; $la = ($cl['box'][0] + $cl['box'][2]) / 2; $ln = ($cl['box'][1] + $cl['box'][3]) / 2;
            foreach ($coords as $c) $m = min($m, pt_hav_mi($c[0], $c[1], $la, $ln));
            return $m;
        };
        usort($list, function ($x, $y) use ($dist) { return $dist($x) <=> $dist($y); });
        $keep = []; $tot = 0;
        foreach ($list as $cl) {
            [$s, $w, $n, $e] = $cl['box'];
            $km2 = ($n - $s) * 111 * ($e - $w) * 111 * cos(deg2rad(($s + $n) / 2));
            if ($tot + $km2 > $capKm2) continue;
            $tot += $km2; $keep[] = $cl;
        }
        $list = $keep;
    }
    foreach ($list as $cl) {
        [$s, $w, $n, $e] = $cl['box'];
        $sq[] = [[[$w, $s], [$e, $s], [$e, $n], [$w, $n], [$w, $s]]];
    }
    return $sq ? ['type' => 'MultiPolygon', 'coordinates' => $sq] : null;
}

/** Notices for closures the route was sent around, when the route passes near them. */
function pt_winter_notes($coords, $pts = [], $hFt = 0, $orig = []) {
    $md = (int)date('n') * 100 + (int)date('j');
    $out = [];
    if ($md >= 1101 || $md <= 514) {
        foreach (array_merge($coords, $orig) as $c) {
            if (pt_hav_mi($c[0], $c[1], 45.0205, -109.9329) < 20) {
                $out[] = ['code' => 'winterRoad', 'title' => 'In winter, the 9 miles of road from Cooke City east to Pilot Creek are closed to wheeled vehicles (snowmobiles only), and the Beartooth Highway is closed too. So the only road to Cooke City in winter comes through Yellowstone from the North Entrance in Gardiner.'];
                break;
            }
        }
    }
    $seen = [];
    foreach (pt_closures_for($coords, $hFt) as $cl) {
        if ($cl['note'] === null || isset($seen[$cl['note']])) continue;
        $cla = ($cl['box'][0] + $cl['box'][2]) / 2; $cln = ($cl['box'][1] + $cl['box'][3]) / 2;
        if (isset($cl['rEnd']) && count($coords) >= 2) {
            // A trip that starts or ends near the pass and would go over it on the direct line.
            $o = $coords[0]; $d = $coords[count($coords) - 1];
            $via = pt_hav_mi($o[0], $o[1], $cla, $cln) + pt_hav_mi($cla, $cln, $d[0], $d[1]);
            $direct = $via <= pt_hav_mi($o[0], $o[1], $d[0], $d[1]) * 1.15 + 5;
            foreach ($direct ? array_merge($coords, $orig) : [] as $c) {
                if (pt_hav_mi($c[0], $c[1], $cla, $cln) < $cl['rEnd']) {
                    $out[] = ['code' => 'winterRoad', 'title' => $cl['note']];
                    $seen[$cl['note']] = 1;
                    continue 2;
                }
            }
        }
        $step = max(1, (int)floor(count($pts) / 400));
        for ($i = 0; $i < count($pts); $i += $step) {
            if (pt_hav_mi($pts[$i][0], $pts[$i][1], $cla, $cln) < ($cl['r'] ?? 25)) {
                $out[] = ['code' => 'winterRoad', 'title' => $cl['note']];
                $seen[$cl['note']] = 1;
                break;
            }
        }
    }
    return $out;
}

function pt_winter_move($pt) {
    $md = (int)date('n') * 100 + (int)date('j');
    [$la, $ln] = $pt;
    $mk = function ($name, $lat, $lng, $why) use ($la, $ln) {
        return ['name' => $name, 'lat' => $lat, 'lng' => $lng, 'd' => pt_hav_mi($la, $ln, $lat, $lng), 'k' => 0,
                'why' => $why, 'winter' => true];
    };
    if (($md >= 1101 || $md <= 514) && $la > 44.85 && $la < 45.08 && $ln > -110.69 && $ln < -109.85) {
        // Mammoth to Cooke City: open to cars all winter, but the big-rig map has no road there.
        $e = $mk('the North Entrance in Gardiner, MT', 45.0295, -110.7088, null);
        $e['nemap'] = true; unset($e['winter']);
        return $e;
    }
    if ($md >= 1101 || $md <= 430) {
        if ($la > 44.13 && $la < 44.87 && $ln > -111.05 && $ln < -110.00) {
            return $mk('the North Entrance in Gardiner, MT', 45.0295, -110.7088,
                'Most Yellowstone roads are closed to cars from Nov 1 to late April. The road from the North Entrance stays open.');
        }
        if ($la > 48.625 && $la < 48.80 && $ln > -113.95 && $ln < -113.70) {
            return $mk('Apgar Visitor Center', 48.5231, -113.9885,
                'In winter, Going-to-the-Sun Road is open only from West Glacier to Lake McDonald Lodge.');
        }
        if ($la > 48.62 && $la < 48.75 && $ln >= -113.70 && $ln < -113.47) {
            return $mk('Saint Mary Visitor Center', 48.7473, -113.4390,
                'In winter, Going-to-the-Sun Road is closed 1.5 mi west of the St. Mary Visitor Center.');
        }
    }
    if (($md >= 1201 || $md <= 514) && $la > 36.15 && $la < 36.70 && $ln > -112.25 && $ln < -111.95) {
        return $mk('Grand Canyon Visitor Center (South Rim)', 36.0591, -112.1093,
            'The road to the North Rim is closed from about Dec 1 to May 15.');
    }
    return null;
}

/** Plain car route (no rig limits) through the same points. Used only to find
 *  the last stretch into a place that big-rig roads on the map don't reach.
 *  Returns ['pts' => [[lat,lng],...], 'steps' => [[name, fromIdx], ...]] or null. */
function pt_ors_car($coords, $key) {
    $body = [
        'coordinates' => array_map(function ($p) { return [$p[1], $p[0]]; }, $coords),
        'instructions' => true, 'language' => 'en',
        'radiuses' => array_fill(0, count($coords), 5000),
    ];
    $km = 0.0;
    for ($i = 1; $i < count($coords); $i++) $km += pt_hav_mi($coords[$i - 1][0], $coords[$i - 1][1], $coords[$i][0], $coords[$i][1]) * 1.609344;
    $wa = $km < 140 ? pt_winter_avoid($coords) : null;  // the map service takes closed-road areas only on shorter trips
    if ($wa !== null) $body['options'] = ['avoid_polygons' => $wa];
    [$resp, $code] = pt_ors_post('driving-car', $key, $body, 40);
    if ($resp === false || $code < 200 || $code >= 300) return null;
    $data = json_decode($resp, true);
    $f = $data['features'][0] ?? null;
    if (!$f || empty($f['geometry']['coordinates'])) return null;
    $pts = array_map(function ($c) { return [(float)$c[1], (float)$c[0]]; }, $f['geometry']['coordinates']);
    $steps = [];
    foreach (($f['properties']['segments'] ?? []) as $seg) {
        foreach (($seg['steps'] ?? []) as $st) {
            $steps[] = [(string)($st['name'] ?? ''), (int)($st['way_points'][0] ?? 0)];
        }
    }
    return ['pts' => $pts, 'steps' => $steps];
}

/**
 * When a route stops well short of where you're going (the last roads aren't open
 * to big trucks on the map), openrouteservice ends it on whatever big-rig road is
 * closest in a straight line, which can be a steep side street. Jan 1 2027: the
 * route to Sugarlands Visitor Center in the Smokies ended up Ski Mountain Road and
 * Zurich Drive in Gatlinburg. Instead, end the route where it leaves the normal way
 * in (found with a plain car route) and say how far is left and on which roads.
 * Returns [feature, notice] ($feature unchanged when nothing better is found).
 */
function pt_short_end($feature, $coords, $rig, $key, $destName) {
    $geo = $feature['geometry']['coordinates'] ?? [];
    $n = count($geo);
    if ($n < 2) return [$feature, null];
    $d = $coords[count($coords) - 1];
    $e = [(float)$geo[$n - 1][1], (float)$geo[$n - 1][0]];
    $gap = pt_hav_mi($e[0], $e[1], $d[0], $d[1]);
    if ($gap < 0.6) return [$feature, null];
    $generic = ['code' => 'shortEnd', 'title' => 'Big-rig roads on the map stop about ' . max(1, (int)round($gap))
        . ' mi from ' . $destName . ', so this route ends there. Check the last stretch and the posted signs before you drive it.'];
    $car = pt_ors_car($coords, $key);
    if ($car === null) return [$feature, $generic];
    // big-rig route points near the destination (the last 40 mi of it)
    $near = [];
    for ($i = $n - 1; $i >= 0; $i--) {
        $p = [(float)$geo[$i][1], (float)$geo[$i][0]];
        if (pt_hav_mi($p[0], $p[1], $d[0], $d[1]) > 40) break;
        $near[] = $p;
    }
    $cp = $car['pts'];
    $m = count($cp);
    $j = -1;
    for ($k = $m - 1; $k >= 0; $k--) {
        if (pt_hav_mi($cp[$k][0], $cp[$k][1], $d[0], $d[1]) > 25) break;
        foreach ($near as $p) {
            if (pt_hav_mi($cp[$k][0], $cp[$k][1], $p[0], $p[1]) < 0.03) { $j = $k; break 2; }
        }
    }
    if ($j < 0) return [$feature, $generic];
    $left = 0.0;
    for ($k = $j + 1; $k < $m; $k++) $left += pt_hav_mi($cp[$k - 1][0], $cp[$k - 1][1], $cp[$k][0], $cp[$k][1]);
    if ($left < 0.3 || $left > 20) return [$feature, $generic];
    $names = [];
    foreach ($car['steps'] as $i => $st) {
        $nextFrom = $car['steps'][$i + 1][1] ?? $m;
        if ($nextFrom <= $j || $st[0] === '' || $st[0] === '-') continue;
        foreach (explode(',', $st[0]) as $nm) { $nm = trim($nm); if ($nm !== '' && !in_array($nm, $names, true) && count($names) < 3) $names[] = $nm; }
    }
    $s = $cp[$j];
    $try = $coords; $try[count($try) - 1] = $s;
    if (pt_hav_mi($s[0], $s[1], $e[0], $e[1]) > 0.1) {
        $keepNote = $GLOBALS['pt_dirt_note'] ?? null; $keepEnd = $GLOBALS['pt_dirt_end'] ?? null;
        [$f2, $e2] = pt_ors_request($try, $rig, $key);
        if (empty($GLOBALS['pt_dirt_note'])) $GLOBALS['pt_dirt_note'] = $keepNote;
        if (empty($GLOBALS['pt_dirt_end'])) $GLOBALS['pt_dirt_end'] = $keepEnd;
        if ($e2 !== null) return [$feature, $generic];
        $feature = $f2;
    }
    $mi = $left < 1 ? 'less than a mile' : 'about ' . (int)round($left) . ' mi';
    $on = '';
    if ($names) $on = count($names) === 1 ? $names[0] : implode(', ', array_slice($names, 0, -1)) . ' and ' . $names[count($names) - 1];
    return [$feature, ['code' => 'shortEnd', 'title' => 'Big-rig roads on the map stop short of ' . $destName
        . ', so this route ends ' . $mi . ' before it. The last stretch' . ($on !== '' ? ', on ' . $on . ',' : '')
        . ' isn\'t marked open to big trucks on the map, so I couldn\'t check it for your rig. Follow the posted signs there.']];
}

function pt_do_route($g) {
    $o = pt_parse_latlng($g['o'] ?? null);
    $d = pt_parse_latlng($g['d'] ?? null);
    $v = (isset($g['v']) && $g['v'] !== '') ? pt_parse_latlng($g['v']) : null;
    if ($o === null || $d === null || (isset($g['v']) && $g['v'] !== '' && $v === null)) {
        return pt_err('bad_input');
    }
    foreach (['h' => [6, 14.5], 'w' => [5, 9], 'l' => [10, 80], 'wt' => [2000, 80000]] as $k => $range) {
        if (!isset($g[$k]) || !is_numeric($g[$k])) return pt_err('bad_input');
        $val = (float)$g[$k];
        if ($val < $range[0] || $val > $range[1]) return pt_err('bad_input');
    }
    $rig = [
        'h_m' => (float)$g['h'] * 0.3048,
        'w_m' => (float)$g['w'] * 0.3048,
        'l_m' => (float)$g['l'] * 0.3048,
        'wt_t' => (float)$g['wt'] * 0.45359237 / 1000,
        'lpg' => ($g['lpg'] ?? '0') === '1',
        'nf' => ($g['nf'] ?? '0') === '1',
        'nt' => ($g['nt'] ?? '0') === '1',
    ];
    $legMi = pt_hav_mi($o[0], $o[1], $d[0], $d[1]);
    if ($v !== null) {
        $legMi = pt_hav_mi($o[0], $o[1], $v[0], $v[1]) + pt_hav_mi($v[0], $v[1], $d[0], $d[1]);
    }
    if ($legMi > 2600) return pt_err('too_far');

    $params = [$o, $v, $d, $g['h'], $g['w'], $g['l'], $g['wt'],
               $rig['lpg'] ? 1 : 0, $rig['nf'] ? 1 : 0, $rig['nt'] ? 1 : 0, 'w22'];
    $rid = substr(sha1(json_encode($params)), 0, 24);
    $cacheFile = pt_route_cache_dir() . '/' . $rid . '.json';
    if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < PT_ROUTE_TTL) {
        $cached = json_decode(file_get_contents($cacheFile), true);
        if (isset($cached['response'])) return $cached['response'];
    }

    $key = pt_ors_key();
    if ($key === null) return pt_err('not_ready');
    $coords = $v !== null ? [$o, $v, $d] : [$o, $d];
    $moved = [];
    $origCoords = $coords;
    foreach ($coords as $i => $c) {
        $wm = pt_winter_move($c);
        if ($wm !== null) { $coords[$i] = [$wm['lat'], $wm['lng']]; $moved[$i] = $wm; }
    }
    [$feature, $err] = pt_ors_request($coords, $rig, $key);
    // Error 2010: no road within 5 km of a point (the middle of a big park,
    // like Yellowstone). Try again letting it look farther for the nearest road.
    foreach ([-1, 50000] as $wider) {
        if ($err === null || !preg_match('/error 20(10|03)$/', $GLOBALS['pt_ors_diag'] ?? '')) break;
        [$feature, $err] = pt_ors_request($coords, $rig, $key, $wider);
    }
    // Still no road near a point: it's inside a big park where the roads are closed
    // to big rigs (Yellowstone, Zion, Grand Canyon, the Smokies, Glacier). Route to the
    // park's nearest visitor center or entrance instead, on the side you come from.
    for ($tries = 0; $tries < 2 && $err !== null && preg_match('/error 2010$/', $GLOBALS['pt_ors_diag'] ?? ''); $tries++) {
        $idx = count($coords) - 1;
        if (preg_match('/coordinate (\d+)/', $GLOBALS['pt_ors_msg'] ?? '', $mm) && (int)$mm[1] < count($coords)) $idx = (int)$mm[1];
        if (isset($moved[$idx])) break;
        $other = $idx === 0 ? $coords[count($coords) - 1] : $coords[0];
        $fixed = false;
        foreach (pt_park_doors($coords[$idx], $other) as $alt) {
            $try = $coords; $try[$idx] = [$alt['lat'], $alt['lng']];
            [$f2, $e2] = pt_ors_request($try, $rig, $key);
            if ($e2 === null) { $feature = $f2; $err = null; $coords = $try; $moved[$idx] = $alt; $fixed = true; break; }
            if (!preg_match('/error 2010$/', $GLOBALS['pt_ors_diag'] ?? '')) { $err = $e2; break; }
            // a different point may be the one without a road now
            if (preg_match('/coordinate (\d+)/', $GLOBALS['pt_ors_msg'] ?? '', $m2) && (int)$m2[1] !== $idx) { $coords = $try; $moved[$idx] = $alt; $fixed = true; $err = $e2; break; }
        }
        if (!$fixed) break;
    }
    if ($err !== null) {
        $e = pt_err($err);
        if (!empty($GLOBALS['pt_ors_diag'])) $e['detail'] = $GLOBALS['pt_ors_diag'];
        return $e;
    }

    $ejmt = pt_propane_ejmt($feature, $coords, $rig, $key);
    if ($ejmt !== null) $feature = $ejmt;
    $last = count($coords) - 1;
    [$feature, $shortNote] = pt_short_end($feature, $coords, $rig, $key,
        isset($moved[$last]) ? $moved[$last]['name'] : 'where you\'re going');
    $parsed = pt_parse_ors($feature, $rig);
    foreach ($moved as $idx => $alt) {
        $what = $idx === 0 ? 'where you start' : ($idx === $last ? 'where you\'re going' : 'your stop');
        if (!empty($alt['nemap'])) {
            $parsed['notices'][] = ['code' => 'movedPoint', 'title' => 'Big-rig roads on the map stop at the North Entrance in Gardiner, MT, so this route '
                . ($idx === 0 ? 'starts' : 'ends') . ' there, about ' . max(1, (int)round($alt['d'])) . ' mi in a straight line from ' . $what . '. '
                . 'The road from Gardiner through Mammoth and Tower Junction to Cooke City is the one Yellowstone road open to regular vehicles all winter, '
                . 'but it isn\'t marked open to big trucks on the map, so I couldn\'t check it for your rig. Follow the posted signs there.'];
            continue;
        }
        $parsed['notices'][] = ['code' => 'movedPoint', 'title' => (!empty($alt['winter']) ? 'The park roads to ' . $what . ' are closed for winter' : 'Big-rig roads don\'t reach the exact spot for ' . $what)
            . ', so this route goes to ' . $alt['name'] . ', about ' . max(1, (int)round($alt['d'])) . ' mi from it in a straight line.'
            . (isset($alt['why']) ? ' ' . $alt['why'] : '')];
    }
    // Route stopped short because the only big-rig way in was a dirt road: one note that
    // says so, with road miles left and the road names (Jan 1 2027, Yosemite Valley).
    if (!empty($GLOBALS['pt_dirt_end'])) {
        $de = $GLOBALS['pt_dirt_end'];
        $dn = isset($moved[$last]) ? $moved[$last]['name'] : 'where you\'re going';
        $on = '';
        if ($de['roads']) $on = count($de['roads']) === 1 ? $de['roads'][0] : implode(', ', array_slice($de['roads'], 0, -1)) . ' and ' . $de['roads'][count($de['roads']) - 1];
        $shortNote = ['code' => 'shortEnd', 'title' => 'The only big-rig way in that the map shows goes over about ' . $de['dirtMi']
            . ' mi of dirt or gravel road' . ($de['dirt'] ? ' (' . implode(', ', $de['dirt']) . ')' : '')
            . ', so this route leaves that road out and stops short of ' . $dn . ', on paved road about ' . $de['mi'] . ' mi by road before it. The last stretch'
            . ($on !== '' ? ', on ' . $on . ',' : '') . ' isn\'t marked open to big trucks on the map, so I couldn\'t check it for your rig. Follow the posted signs there.'];
        $GLOBALS['pt_dirt_note'] = null;
    }
    if ($shortNote !== null) $parsed['notices'][] = $shortNote;
    foreach (pt_winter_notes($coords, $parsed['pts'], $rig['h_m'] / 0.3048, $origCoords) as $wn) $parsed['notices'][] = $wn;
    if (!empty($GLOBALS['pt_dirt_note'])) $parsed['notices'][] = ['code' => 'winterRoad', 'title' => $GLOBALS['pt_dirt_note']];
    if ($ejmt !== null) $parsed['notices'][] = ['code' => 'winterRoad', 'title' => 'This route goes through the Eisenhower Tunnel on I-70. Colorado sends only trucks hauling placarded hazardous materials over Loveland Pass, and an RV\'s own propane tanks don\'t count, so your rig can use the tunnel.'];
    // Yosemite's own size limits on its park roads (NPS Vehicle Restrictions page, checked Jan 2 2027). Note only.
    $yoseBox = [37.49, -119.89, 38.19, -119.20];
    $inYose = false;
    foreach (array_merge($origCoords, $parsed['pts']) as $yp) {
        if ($yp[0] > $yoseBox[0] && $yp[0] < $yoseBox[2] && $yp[1] > $yoseBox[1] && $yp[1] < $yoseBox[3]) { $inYose = true; break; }
    }
    if ($inYose) $parsed['notices'][] = ['code' => 'winterRoad', 'title' => 'Yosemite\'s park roads have their own size limits: Big Oak Flat Road (Highway 120 from the west) 45 ft for a single vehicle; El Portal Road (Highway 140) 45 ft for a single vehicle or 60 ft combined, and 13 ft tall; Wawona Road (Highway 41) 45 ft for a single vehicle. Check the Park Service\'s vehicle restrictions page before you go.'];
    $response = array_merge(['ok' => true, 'rid' => $rid], $parsed);
    if (empty($GLOBALS['pt_ors_busy'])) @file_put_contents($cacheFile, json_encode(
        ['ts' => time(), 'response' => $response]));
    if (!empty($_GET['dbg']) && !empty($GLOBALS['pt_dirt_dbg'])) $response['dirtdbg'] = $GLOBALS['pt_dirt_dbg'];
    return $response;
}

/* -------------------------------------------------- stops along a route */

const PT_ALONG_QUERIES = [
    'truck' => ['truck stop', 'travel center'],
    'rest' => ['rest area', 'welcome center'],
    'bucees' => ["Buc-ee's"],
    'cracker' => ['Cracker Barrel'],
    'campingworld' => ['Camping World'],
    'basspro' => ['Bass Pro Shops'],
    'cabelas' => ["Cabela's"],
    'loves' => ["Love's Travel Stop"],
    'dogpark' => ['dog park'],
];

/* Types searched by OpenStreetMap tag instead of by name, so a park called
 * "Bark Park" or "Paws Place" is found as long as it is mapped as a dog
 * park (Photon osm_tag filter; Nominatim answers "dog park" with that tag). */
// Dog parks whose names say they're for residents or patients only
const PT_DOGPARK_PRIVATE_RE = '/\\b(apartments?|apts|private|residents?|residential|residences|townhomes?|townhouses?|condos?|condominiums?|villas?|lofts|hospital)\\b/i';
const PT_ALONG_TAGS = [
    'dogpark' => 'leisure:dog_park',
];

const PT_ALONG_NAME_RE = [
    'truck' => '/truck stop|travel cent|travel plaza|pilot|love\'?s|flying j|petro/i',
    'rest' => '/rest area|welcome cent/i',
    'bucees' => '/buc-?ee/i',
    'cracker' => '/cracker barrel/i',
    'campingworld' => '/camping world/i',
    'basspro' => '/bass pro/i',
    'cabelas' => '/cabela/i',
    'loves' => '/love\'?s/i',
    'dogpark' => '/dog|bark|paw|pup|canine|k-?9/i',
];

/** Photon search biased to a point (proximity search for stops — bias is
 *  correct here; it is only destination search that must stay unbiased). */
function pt_photon_near($query, $lat, $lng, $limit = 10, $tag = '') {
    $params = ['q' => $query, 'limit' => $limit, 'lang' => 'en',
               'lat' => round($lat, 4), 'lon' => round($lng, 4)];
    if ($tag !== '') $params['osm_tag'] = $tag;
    $url = 'https://photon.komoot.io/api/?' . http_build_query($params);
    try {
        $d = pt_fetch($url);
        $GLOBALS['pt_photon_ok'] = ($GLOBALS['pt_photon_ok'] ?? 0) + 1;
        return $d['features'] ?? [];
    } catch (Exception $e) {
        $GLOBALS['pt_photon_fail'] = ($GLOBALS['pt_photon_fail'] ?? 0) + 1;
        return [];
    }
}

/** Nominatim search kept inside a box (used for stops when Photon is not
 *  answering this server). Throttled to one call a second, cached. */
function pt_nominatim_box($query, $s, $w, $n, $e, $limit = 40) {
    $url = 'https://nominatim.openstreetmap.org/search?' . http_build_query(
        ['q' => $query, 'format' => 'jsonv2', 'limit' => $limit,
         'addressdetails' => 1, 'countrycodes' => 'us', 'bounded' => 1,
         'viewbox' => round($w, 4) . ',' . round($n, 4) . ',' . round($e, 4) . ',' . round($s, 4)]);
    // one second try after a short pause: the service turns away bursts
    for ($try = 0; $try < 2; $try++) {
        try {
            $d = pt_fetch($url, $try ? 2.5 : 1.05);
            $GLOBALS['pt_nom_ok'] = ($GLOBALS['pt_nom_ok'] ?? 0) + 1;
            return is_array($d) ? $d : [];
        } catch (Exception $e) {
        }
    }
    $GLOBALS['pt_nom_fail'] = ($GLOBALS['pt_nom_fail'] ?? 0) + 1;
    return [];
}

function pt_along_accept($type, $c) {
    $k = $c['osm_key']; $v = $c['osm_value'];
    $nameMatch = preg_match(PT_ALONG_NAME_RE[$type], $c['name']) === 1;
    if ($type === 'dogpark') {
        // only places mapped as dog parks; the name alone is not enough
        return $k === 'leisure' && $v === 'dog_park';
    }
    if ($type === 'truck') {
        if ($k === 'highway' && $v === 'services') return true;
        if ($k === 'amenity' && $v === 'fuel') return true;
        return $nameMatch && $k !== 'highway';
    }
    if ($type === 'rest') {
        if ($v === 'rest_area') return true;
        if ($k === 'highway' && $v === 'services') return true;
        if (preg_match('/rest area/i', $c['name']) === 1 && $k !== 'highway') return true;
        // welcome centres count when they are visitor-information stops,
        // not when the words are part of an unrelated building's name
        return $k === 'tourism' && $nameMatch;
    }
    // brand stores: the page re-filters by name; keep real venues only
    return $nameMatch && $k !== 'highway' && $k !== 'place' && $k !== 'boundary';
}

function pt_do_along($t, $rid) {
    if (!isset(PT_ALONG_QUERIES[$t]) || !preg_match('/^[a-f0-9]{24}$/', (string)$rid)) {
        return pt_err('bad_input');
    }
    $routeFile = pt_route_cache_dir() . '/' . $rid . '.json';
    if (!is_file($routeFile)) return pt_err('no_answer');
    $alongFile = pt_route_cache_dir() . '/' . $rid . '-along6-' . $t . '.json';
    if (is_file($alongFile) && (time() - filemtime($alongFile)) < PT_ROUTE_TTL) {
        $cached = json_decode(file_get_contents($alongFile), true);
        if (isset($cached['items'])) return ['ok' => true, 'items' => $cached['items']];
    }
    $route = json_decode(file_get_contents($routeFile), true);
    $pts = $route['response']['pts'] ?? [];
    if (count($pts) < 2) return pt_err('no_answer');

    // sample the route about every 30 miles
    $cum = [0.0];
    for ($i = 1; $i < count($pts); $i++) {
        $cum[$i] = $cum[$i - 1] + pt_hav_mi($pts[$i - 1][0], $pts[$i - 1][1], $pts[$i][0], $pts[$i][1]);
    }
    $samples = [$pts[0]];
    $lastMark = 0.0;
    for ($i = 1; $i < count($pts); $i++) {
        if ($cum[$i] - $lastMark >= 30) { $samples[] = $pts[$i]; $lastMark = $cum[$i]; }
    }
    $samples[] = $pts[count($pts) - 1];

    $found = [];  // dedupe key => ['item'=>, 'idx'=>]
    $consider = function ($c) use ($t, $pts, &$found) {
        if ($c['name'] === '' || !pt_along_accept($t, $c)) return;
        // a place with no name of its own (Jan 1 2027: an unnamed gas station showed as
        // pet break "Outer Road, Odessa, MO") isn't a stop we can point anyone to
        if (!empty($c['noname'])) return;
        if ($t === 'dogpark' && preg_match(PT_DOGPARK_PRIVATE_RE, $c['name'])) return;
        $key = pt_norm($c['name']) . '|' . round($c['lat'], 3) . '|' . round($c['lng'], 3);
        if (isset($found[$key])) return;
        // distance to the route itself (nearest polyline point)
        $best = INF; $bestIdx = 0;
        foreach ($pts as $i => $p) {
            $dd = pt_hav_mi($c['lat'], $c['lng'], $p[0], $p[1]);
            if ($dd < $best) { $best = $dd; $bestIdx = $i; }
        }
        if ($best > 6) return;
        $item = pt_to_item($c, 80, 'place');
        // every stop card already shows the name, so the line under it starts at the town
        // (Jan 1 2027: a pet break read "CDOT Rest Area: No Name · CDOT Rest Area: No Name, CO, USA")
        if (strpos($item['label'], $item['title'] . ', ') === 0) $item['label'] = substr($item['label'], strlen($item['title']) + 2);
        $found[$key] = [
            'idx' => $bestIdx,
            'item' => [
                'title' => $item['title'],
                'label' => $item['label'],
                'lat' => $item['lat'],
                'lng' => $item['lng'],
                'phone' => '',
                'layer' => 'venue',
                'st' => $c['state'],
                'cc' => 'USA',
                'conf' => 0.8,
            ],
        ];
    };

    $GLOBALS['pt_photon_ok'] = 0; $GLOBALS['pt_photon_fail'] = 0;
    foreach ($samples as $s) {
        foreach (PT_ALONG_QUERIES[$t] as $q) {
            $tag = PT_ALONG_TAGS[$t] ?? '';
            foreach (pt_photon_candidates(pt_photon_near($q, $s[0], $s[1], $tag !== '' ? 15 : 10, $tag)) as $c) $consider($c);
        }
        // Photon mostly not answering this server: stop asking it, use the backup
        if ($GLOBALS['pt_photon_fail'] >= 2 && $GLOBALS['pt_photon_fail'] > $GLOBALS['pt_photon_ok']) break;
    }
    $usedBackup = false;
    if ($GLOBALS['pt_photon_fail'] > $GLOBALS['pt_photon_ok']) {
        // Backup: OpenStreetMap's Nominatim, one boxed search per stretch of road
        $usedBackup = true;
        $total = $cum[count($cum) - 1];
        $chunkMi = max(120, $total / 8);
        $start = 0;
        while ($start < count($pts) - 1) {
            $end = $start;
            while ($end < count($pts) - 1 && $cum[$end] - $cum[$start] < $chunkMi) $end++;
            $s = 90; $n = -90; $w = 180; $e = -180;
            for ($i = $start; $i <= $end; $i++) {
                $s = min($s, $pts[$i][0]); $n = max($n, $pts[$i][0]);
                $w = min($w, $pts[$i][1]); $e = max($e, $pts[$i][1]);
            }
            $pad = 0.09;
            foreach (PT_ALONG_QUERIES[$t] as $q) {
                $rows = pt_nominatim_box($q, $s - $pad, $w - $pad, $n + $pad, $e + $pad);
                foreach (pt_nominatim_candidates($rows) as $c) $consider($c);
            }
            $start = $end;
        }
    }
    $rows = array_values($found);
    usort($rows, function ($a, $b) { return $a['idx'] <=> $b['idx']; });
    // Keep stops from the whole trip, not just its first part (Jan 1 2027: on a
    // 2,000-mile trip the first 60 dog parks and rest areas all came before mile 600).
    $cap = max(60, (int)ceil($cum[count($cum) - 1] / 8));
    if (count($rows) > $cap) {
        $bins = [];
        $tot = max(1e-9, $cum[count($cum) - 1]);
        foreach ($rows as $r) $bins[min($cap - 1, (int)floor($cum[$r['idx']] / $tot * $cap))][] = $r;
        ksort($bins);
        $keep = [];
        for ($round = 0; count($keep) < $cap; $round++) {
            $any = false;
            foreach ($bins as $b) { if (isset($b[$round]) && count($keep) < $cap) { $keep[] = $b[$round]; $any = true; } }
            if (!$any) break;
        }
        usort($keep, function ($a, $b) { return $a['idx'] <=> $b['idx']; });
        $rows = $keep;
    }
    $items = array_map(function ($r) { return $r['item']; }, $rows);
    $lookupsFailed = $usedBackup ? (($GLOBALS['pt_nom_fail'] ?? 0) > 0) : ($GLOBALS['pt_photon_fail'] > 0);
    // never keep an answer that may be missing stops because a map service didn't answer
    if (!$lookupsFailed) {
        @file_put_contents($alongFile, json_encode(['ts' => time(), 'items' => $items]));
    }
    $out = ['ok' => true, 'items' => $items];
    // tell the page some stretches went unsearched, so it can ask once more
    if ($lookupsFailed) $out['partial'] = true;
    $out['detail'] = 'photon ' . $GLOBALS['pt_photon_ok'] . '/' . $GLOBALS['pt_photon_fail']
        . ($usedBackup ? ', backup ' . ($GLOBALS['pt_nom_ok'] ?? 0) . '/' . ($GLOBALS['pt_nom_fail'] ?? 0) : '');
    return $out;
}

/* ---------------------------------------------------------------- main */

function pt_main() {
    $a = $_GET['a'] ?? '';
    switch ($a) {
        case 'status':
            pt_json_out(pt_ors_key() !== null ? ['ok' => true] : pt_err('not_ready'));
            break;
        case 'find':
            pt_json_out(pt_do_find($_GET['q'] ?? ''));
            break;
        case 'route':
            pt_json_out(pt_do_route($_GET));
            break;
        case 'along':
            pt_json_out(pt_do_along($_GET['t'] ?? '', $_GET['rid'] ?? ''));
            break;
        default:
            pt_json_out(pt_err('bad_input'));
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    pt_main();
}
