<?php
// Test only (branch claude/dog-parks-preview, never on live-site): runs the real
// route-api.php dog park search on real routes. Route lines come from the public
// OSRM car router (Paw Trails uses openrouteservice, which needs the site's key).
putenv('PT_CACHE_DIR=' . __DIR__ . '/cache');
require __DIR__ . '/../route-api.php';
$routes = json_decode(file_get_contents(__DIR__ . '/routes.json'), true);
$out = [];
$T0 = microtime(true);
function get($u, $post = null, $to = 60) {
    $ch = curl_init($u);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $to, CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTPHEADER => ['User-Agent: BiscuitPawTrailsTest/1.0 (biscuit@biscuitthecampingbulldog.com)']]);
    if ($post !== null) { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, $post); }
    $b = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE); curl_close($ch);
    fwrite(STDERR, "  GET " . substr($u, 0, 60) . " -> $code\n");
    return $b === false ? null : json_decode($b, true);
}
function osrm($pts) {
    $c = implode(';', array_map(fn($p) => $p[1] . ',' . $p[0], $pts));
    $u = "https://router.project-osrm.org/route/v1/driving/$c?overview=full&geometries=geojson";
    for ($i = 0; $i < 4; $i++) { $j = get($u); if (!empty($j['routes'])) break; sleep(5); }
    return array_map(fn($x) => [$x[1], $x[0]], $j['routes'][0]['geometry']['coordinates']);
}
function overpass_line($pts) {
    // every mapped dog park (named or not) within 6 miles of the route line
    $th = []; $last = null;
    foreach ($pts as $p) { if (!$last || pt_hav_mi($last[0], $last[1], $p[0], $p[1]) > 3) { $th[] = $p; $last = $p; } }
    $th[] = end($pts);
    $line = implode(',', array_map(fn($p) => round($p[0], 4) . ',' . round($p[1], 4), $th));
    $q = "[out:json][timeout:120];(nwr(around:9656,$line)[leisure=dog_park];);out center tags;";
    global $T0;
    if (microtime(true) - $T0 > 1500) return null; // keep the whole test under ~30 min
    foreach (['https://overpass-api.de/api/interpreter', 'https://overpass.private.coffee/api/interpreter', 'https://maps.mail.ru/osm/tools/overpass/api/interpreter'] as $ep) {
        $j = get($ep, 'data=' . urlencode($q), 75);
        if (isset($j['elements'])) break;
    }
    if (!isset($j['elements'])) return null;
    $named = 0; $names = [];
    foreach ($j['elements'] as $e) { $n = $e['tags']['name'] ?? ''; if ($n !== '') { $named++; $names[] = $n; } }
    return ['all' => count($j['elements']), 'named' => $named, 'names' => $names];
}
foreach ($routes as $r) {
    $pts = osrm($r['pts']);
    $rid = substr(sha1($r['name']), 0, 24);
    file_put_contents(pt_route_cache_dir() . "/$rid.json", json_encode(['ts' => time(), 'response' => ['pts' => $pts]]));
    $t0 = microtime(true);
    $res = pt_do_along('dogpark', $rid);
    $secs = round(microtime(true) - $t0, 1);
    $mi = 0; for ($i = 1; $i < count($pts); $i++) $mi += pt_hav_mi($pts[$i-1][0], $pts[$i-1][1], $pts[$i][0], $pts[$i][1]);
    // name-only search (Dec 17 plan) on the same samples, for comparison
    $nameOnly = [];
    $samples = [$pts[0]]; $acc = 0;
    for ($i = 1; $i < count($pts); $i++) { $acc += pt_hav_mi($pts[$i-1][0], $pts[$i-1][1], $pts[$i][0], $pts[$i][1]); if ($acc >= 30) { $samples[] = $pts[$i]; $acc = 0; } }
    $samples[] = end($pts);
    if (getenv('NAME_ONLY')) foreach ($samples as $s) foreach (pt_photon_candidates(pt_photon_near('dog park', $s[0], $s[1])) as $c) {
        if ($c['name'] === '' || !preg_match('/dog|bark|paw/i', $c['name'])) continue;
        $best = INF; foreach ($pts as $p) $best = min($best, pt_hav_mi($c['lat'], $c['lng'], $p[0], $p[1]));
        if ($best <= 6) $nameOnly[pt_norm($c['name']) . round($c['lat'], 3)] = $c['name'] . ' [' . $c['osm_key'] . '=' . $c['osm_value'] . ']';
    }
    $near = [];
    foreach (($r['near'] ?? []) as $np) {
        $list = [];
        foreach ($res['items'] ?? [] as $it) { $d = pt_hav_mi($np[0], $np[1], $it['lat'], $it['lng']); if ($d <= 15) $list[] = [$it['title'], $it['label'], round($d, 1)]; }
        usort($list, fn($a, $b) => $a[2] <=> $b[2]);
        $near[] = ['at' => $np, 'parks' => $list];
    }
    $ov = getenv('OSM_COUNT') ? overpass_line($pts) : null;
    $out[] = ['route' => $r['name'], 'miles' => round($mi), 'samples' => count($samples), 'secs' => $secs,
        'ok' => $res['ok'] ?? false, 'detail' => $res['detail'] ?? '', 'count' => count($res['items'] ?? []),
        'items' => array_map(fn($i) => [$i['title'], $i['label'], round($i['lat'], 5), round($i['lng'], 5)], $res['items'] ?? []),
        'nameOnlyCount' => count($nameOnly), 'nameOnly' => array_values($nameOnly), 'near' => $near, 'overpass' => $ov,
        'pts' => array_map(fn($p) => [round($p[0], 4), round($p[1], 4)], array_values(array_filter($pts, fn($p, $k) => $k % 8 === 0, ARRAY_FILTER_USE_BOTH)))];
    fwrite(STDERR, $r['name'] . ': ' . count($res['items'] ?? []) . " parks, " . ($res['detail'] ?? '') . ", name-only " . count($nameOnly) . ", osm " . json_encode($ov ? [$ov['all'], $ov['named']] : null) . "\n");
    file_put_contents(__DIR__ . '/results.json', json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    sleep(2);
}
