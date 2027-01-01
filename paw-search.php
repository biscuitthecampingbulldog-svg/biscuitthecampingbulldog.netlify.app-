<?php
/**
 * Biscuit's Paw Trails — place search engine (PHP port).
 *
 * This is a 1:1 port of the verified Python reference implementation
 * (search.py, Stage 1: 340/341 test cases handled correctly). Every
 * rule, table and threshold is identical; Python's round() is
 * round-half-to-even, so scoring uses pt_pyround() throughout to keep
 * the scores bit-identical.
 *
 * Design (see SEARCH.md):
 *  - Photon (photon.komoot.io, OpenStreetMap data) is the primary
 *    geocoder, queried WITHOUT a location bias. The old planner's bug
 *    came from a biased search whose first hit was a street with a
 *    matching name; an origin bias must never drag a famous
 *    destination to a nearer same-name town.
 *  - Nominatim is the fallback / tie-breaker: merged in for
 *    street-address queries (deeper address coverage), queried when
 *    Photon's best candidate is weak, and used to attach `importance`
 *    values when two same-name localities in different states compete.
 *  - The US Census (TIGER) geocoder is merged in for street-address
 *    queries only: its address-range interpolation resolves house
 *    addresses OSM has no points for, and returns no match for
 *    addresses that don't exist. Its candidates flow through the SAME
 *    scoring and the same wrong-town guard as every other source,
 *    and an address-level pick from ANY source must also agree on
 *    the street (suffix-insensitive) — house number + town on a
 *    different street is never claimed as the address.
 *  - Candidates are re-ranked locally: parks/POIs and famous places
 *    beat streets and same-name small towns.
 *  - Street addresses resolve to the address. A winning address
 *    candidate must match the town named in the query (or sit within
 *    30 miles of it) — a house-number match in the WRONG town never
 *    wins. If no address resolves, the result is the town itself,
 *    flagged level="town" with a warning, never a silent downgrade.
 *  - When two clearly different places (different states) score
 *    within a small margin for a bare place name, the result is
 *    flagged `ambiguous` and the UI must ask "which one did you
 *    mean?" instead of silently auto-picking.
 *
 * Fair use: Photon and Nominatim are free community services. All raw
 * responses are cached on disk in the cache dir (see pt_cache_dir()),
 * repeat queries never re-hit the network, and Nominatim requests
 * are throttled to 1/second. Every request carries an identifying
 * User-Agent.
 */

define('PT_UA', 'BiscuitPawTrails/1.1 (place search; contact: biscuit@biscuitthecampingbulldog.com)');

function pt_cache_dir() {
    $d = getenv('PT_CACHE_DIR');
    if (!$d) $d = __DIR__ . '/pt-cache';
    if (!is_dir($d)) @mkdir($d, 0775, true);
    return $d;
}

const PT_STATE_ABBR = [
    'alabama' => 'AL', 'alaska' => 'AK', 'arizona' => 'AZ', 'arkansas' => 'AR',
    'california' => 'CA', 'colorado' => 'CO', 'connecticut' => 'CT', 'delaware' => 'DE',
    'florida' => 'FL', 'georgia' => 'GA', 'hawaii' => 'HI', 'idaho' => 'ID',
    'illinois' => 'IL', 'indiana' => 'IN', 'iowa' => 'IA', 'kansas' => 'KS',
    'kentucky' => 'KY', 'louisiana' => 'LA', 'maine' => 'ME', 'maryland' => 'MD',
    'massachusetts' => 'MA', 'michigan' => 'MI', 'minnesota' => 'MN', 'mississippi' => 'MS',
    'missouri' => 'MO', 'montana' => 'MT', 'nebraska' => 'NE', 'nevada' => 'NV',
    'new hampshire' => 'NH', 'new jersey' => 'NJ', 'new mexico' => 'NM', 'new york' => 'NY',
    'north carolina' => 'NC', 'north dakota' => 'ND', 'ohio' => 'OH', 'oklahoma' => 'OK',
    'oregon' => 'OR', 'pennsylvania' => 'PA', 'rhode island' => 'RI',
    'south carolina' => 'SC', 'south dakota' => 'SD', 'tennessee' => 'TN', 'texas' => 'TX',
    'utah' => 'UT', 'vermont' => 'VT', 'virginia' => 'VA', 'washington' => 'WA',
    'west virginia' => 'WV', 'wisconsin' => 'WI', 'wyoming' => 'WY',
    'district of columbia' => 'DC',
];

/* Added Dec 27 (Claude, Muse's ask): Canadian provinces and territories,
 * so Paw Trails finds Canadian towns ("Winnipeg, MB", "Banff AB"). */
const PT_PROVINCE_ABBR = [
    'alberta' => 'AB', 'british columbia' => 'BC', 'manitoba' => 'MB',
    'new brunswick' => 'NB', 'newfoundland and labrador' => 'NL',
    'newfoundland' => 'NL', 'nova scotia' => 'NS',
    'northwest territories' => 'NT', 'nunavut' => 'NU', 'ontario' => 'ON',
    'prince edward island' => 'PE', 'quebec' => 'QC', 'saskatchewan' => 'SK',
    'yukon' => 'YT', 'yukon territory' => 'YT',
];

/** US state or Canadian province name -> 2-letter code (else unchanged). */
function pt_region_abbr($name) {
    $n = pt_norm($name);
    return PT_STATE_ABBR[$n] ?? (PT_PROVINCE_ABBR[$n] ?? $name);
}

/** Only US and Canadian places are searched. */
function pt_country_ok($code, $name) {
    $code = strtoupper((string)$code);
    if ($code !== '') return $code === 'US' || $code === 'CA';
    return $name === '' || $name === 'United States' || $name === 'Canada';
}

function pt_country_code($code, $name) {
    $code = strtoupper((string)$code);
    if ($code === 'US' || $code === 'CA') return $code;
    return $name === 'Canada' ? 'CA' : 'US';
}

/** Fold accents so "Montréal" and "Québec" compare like "Montreal". */
function pt_fold($s) {
    static $map = null;
    if ($map === null) {
        $map = [];
        $groups = ['a' => 'àáâäãåā', 'A' => 'ÀÁÂÄÃÅĀ', 'c' => 'çč', 'C' => 'ÇČ',
            'e' => 'èéêëē', 'E' => 'ÈÉÊËĒ', 'i' => 'ìíîïī', 'I' => 'ÌÍÎÏĪ',
            'n' => 'ñ', 'N' => 'Ñ', 'o' => 'òóôöõøō', 'O' => 'ÒÓÔÖÕØŌ',
            'u' => 'ùúûüū', 'U' => 'ÙÚÛÜŪ', 'y' => 'ýÿ', 'Y' => 'Ý'];
        foreach ($groups as $to => $chars) {
            foreach (preg_split('//u', $chars, -1, PREG_SPLIT_NO_EMPTY) as $ch) $map[$ch] = $to;
        }
        $map['œ'] = 'oe'; $map['Œ'] = 'Oe'; $map['æ'] = 'ae'; $map['Æ'] = 'Ae'; $map['ß'] = 'ss';
        $map['’'] = "'"; $map['‘'] = "'";
    }
    return strtr((string)$s, $map);
}

const PT_PARK_WORDS = ['national park', 'state park', 'national monument',
    'national recreation area', 'national forest', 'state forest',
    'national preserve', 'national seashore', 'national lakeshore',
    'state natural area', 'natural area'];
const PT_CAMP_WORDS = ['campground', 'rv park', 'rv resort', 'camp site',
    'campsite', 'resort'];
const PT_TOWN_WARN = "That street address wasn't found, so this is the town "
    . 'centre — check it\'s the right area before you plan.';
const PT_LOCALITY_VALUES = ['city', 'town', 'village', 'hamlet', 'borough',
    'municipality', 'township', 'suburb', 'census'];
const PT_CAMP_GENERIC = ['rv', 'park', 'campground', 'campgrounds', 'resort',
    'camp', 'camping', 'campsite', 'site', 's'];

/** Python round(): round-half-to-even, returns int. */
function pt_pyround($x) {
    $f = floor($x);
    $d = $x - $f;
    if ($d > 0.5) return (int)($f + 1);
    if ($d < 0.5) return (int)$f;
    return (int)(((int)$f % 2 === 0) ? $f : $f + 1);
}

/** Python round(x, n): round-half-to-even at n decimal places. */
function pt_pyround_dp($x, $n) {
    $m = pow(10, $n);
    return pt_pyround($x * $m) / $m;
}

function pt_hav_mi($a, $b, $c, $d) {
    $R = 3958.8;
    $r = M_PI / 180;
    $x = pow(sin(($c - $a) * $r / 2), 2)
        + cos($a * $r) * cos($c * $r) * pow(sin(($d - $b) * $r / 2), 2);
    return 2 * $R * asin(min(1, sqrt($x)));
}

/** Cached HTTP GET -> decoded JSON (throws on failure). */
function pt_fetch($url, $throttle = 0.0) {
    $dir = pt_cache_dir();
    $path = $dir . '/' . sha1($url) . '.json';
    if (is_file($path)) {
        $data = json_decode(file_get_contents($path), true);
        if ($data !== null) return $data;
    }
    $timeFile = $dir . '/.lastfetch';
    $lock = null;
    if ($throttle) {
        // One throttled call at a time across every visitor's request: stop lists
        // for one trip are asked for side by side, and calls that left together
        // were turned away by the map service (Jan 1 2027: western rest areas and
        // dog parks missing on a 2,000-mile trip).
        $lock = @fopen($dir . '/.fetchlock', 'c');
        if ($lock) flock($lock, LOCK_EX);
        $last = is_file($timeFile) ? (float)file_get_contents($timeFile) : 0.0;
        $wait = $throttle - (microtime(true) - $last);
        if ($wait > 0) usleep((int)($wait * 1000000));
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => ['User-Agent: ' . PT_UA],
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($throttle) @file_put_contents($timeFile, (string)microtime(true));
    if ($lock) { flock($lock, LOCK_UN); fclose($lock); }
    if ($body === false || $code < 200 || $code >= 300) {
        throw new Exception('fetch failed: ' . $code);
    }
    if (!$throttle) @file_put_contents($timeFile, (string)microtime(true));
    $data = json_decode($body, true);
    if ($data === null) throw new Exception('bad json');
    @file_put_contents($path, $body);
    return $data;
}

function pt_photon($query, $limit = 15) {
    $url = 'https://photon.komoot.io/api/?' . http_build_query(
        ['q' => $query, 'limit' => $limit, 'lang' => 'en']);
    try {
        $d = pt_fetch($url);
        return $d['features'] ?? [];
    } catch (Exception $e) {
        return [];
    }
}

function pt_nominatim($query, $limit = 8) {
    $url = 'https://nominatim.openstreetmap.org/search?' . http_build_query(
        ['q' => $query, 'format' => 'jsonv2', 'limit' => $limit,
         'addressdetails' => 1, 'countrycodes' => 'us,ca']);
    try {
        return pt_fetch($url, 1.05);
    } catch (Exception $e) {
        return [];
    }
}

const PT_CENSUS_SUFFIX = [
    'ST' => 'Street', 'AVE' => 'Avenue', 'AV' => 'Avenue', 'DR' => 'Drive',
    'RD' => 'Road', 'LN' => 'Lane', 'CT' => 'Court', 'PL' => 'Place',
    'BLVD' => 'Boulevard', 'PKWY' => 'Parkway', 'HWY' => 'Highway',
    'CIR' => 'Circle', 'TRL' => 'Trail', 'TER' => 'Terrace', 'ALY' => 'Alley',
    'SQ' => 'Square', 'CV' => 'Cove', 'PT' => 'Point', 'XING' => 'Crossing',
    'EXPY' => 'Expressway', 'FWY' => 'Freeway', 'RUN' => 'Run',
];
const PT_CENSUS_DIR = ['N' => 'North', 'S' => 'South', 'E' => 'East',
    'W' => 'West', 'NE' => 'Northeast', 'NW' => 'Northwest',
    'SE' => 'Southeast', 'SW' => 'Southwest'];

/** Python str.title() approximation (words split on space/-/', each
 * word's first letter upper, rest lower). */
function pt_title($s) {
    $parts = preg_split("/([\s\-']+)/", $s, -1, PREG_SPLIT_DELIM_CAPTURE);
    foreach ($parts as $i => $p) {
        if ($p !== '' && !preg_match("/^[\s\-']+$/", $p)) {
            $parts[$i] = strtoupper(substr($p, 0, 1)) . strtolower(substr($p, 1));
        }
    }
    return implode('', $parts);
}

/** '813 E PKWY' -> 'East Parkway' (number stripped, abbreviations
 * expanded so pt_name_sim compares like with like). */
function pt_census_street($firstPart, $number) {
    $toks = preg_split('/\s+/', trim($firstPart));
    if ($toks && $toks[0] === (string)$number) array_shift($toks);
    $out = [];
    $n = count($toks);
    foreach ($toks as $i => $t) {
        $u = strtoupper($t);
        if (isset(PT_CENSUS_SUFFIX[$u])) {
            $out[] = PT_CENSUS_SUFFIX[$u];
        } elseif (isset(PT_CENSUS_DIR[$u]) && ($i === 0 || $i === $n - 1)) {
            $out[] = PT_CENSUS_DIR[$u];
        } else {
            $out[] = pt_title($t);
        }
    }
    return implode(' ', $out);
}

/**
 * US Census (TIGER) geocoder — address-range interpolation over the
 * national address-range file. Free, keyless, US only. This is the
 * depth source for house addresses: it resolves addresses OSM has no
 * house points for, and returns NO match for addresses that don't
 * exist (so the honest town fallback still fires). A match counts
 * only when its address range actually contains the queried number.
 */
function pt_census($query, $info) {
    if (empty($info['is_address'])) return [];
    $url = 'https://geocoding.geo.census.gov/geocoder/locations/onelineaddress?'
        . http_build_query(['address' => $query,
                            'benchmark' => 'Public_AR_Current',
                            'format' => 'json']);
    try {
        $data = pt_fetch($url);
    } catch (Exception $e) {
        return [];
    }
    $matches = $data['result']['addressMatches'] ?? [];
    $out = [];
    $want = $info['housenumber'];
    foreach (array_slice($matches, 0, 3) as $m) {
        $comp = $m['addressComponents'] ?? [];
        $loRaw = trim((string)($comp['fromAddress'] ?? ''));
        $hiRaw = trim((string)($comp['toAddress'] ?? ''));
        if (!is_numeric($loRaw) || !is_numeric($hiRaw)) continue;
        $lo = (int)$loRaw; $hi = (int)$hiRaw;
        if (!((min($lo, $hi) <= (int)$want) && ((int)$want <= max($lo, $hi)))) continue;
        $matched = trim($m['matchedAddress'] ?? '');
        $first = strtoupper(trim(explode(',', $matched)[0]));
        if ($first === '') continue;
        $street = pt_census_street($first, $want);
        $coords = $m['coordinates'] ?? [];
        if (!isset($coords['x']) || $coords['x'] === null) continue;
        $out[] = [
            'name' => trim($want . ' ' . $street),
            'osm_key' => 'addr', 'osm_value' => 'address',
            'type' => 'address', 'addrtype' => '',
            'street' => $street, 'housenumber' => (string)$want,
            'city' => pt_title(strtolower($comp['city'] ?? '')),
            'county' => '',
            'state' => strtoupper($comp['state'] ?? ''),
            'postcode' => $comp['zip'] ?? '',
            'lat' => (float)$coords['y'], 'lng' => (float)$coords['x'],
            'importance' => null, 'source' => 'census', 'country' => 'US',
        ];
    }
    return $out;
}

/* ---------------------------------------------------------------- parsing */

const PT_ORDINALS = ['first' => '1', 'second' => '2', 'third' => '3',
    'fourth' => '4', 'fifth' => '5', 'sixth' => '6', 'seventh' => '7',
    'eighth' => '8', 'ninth' => '9', 'tenth' => '10', 'eleventh' => '11',
    'twelfth' => '12'];

function pt_norm($s) {
    $s = strtolower(pt_fold($s ?? ''));
    $s = preg_replace('/(\d+)(st|nd|rd|th)\b/', '$1', $s);   // 5th -> 5
    $s = preg_replace('/[^a-z0-9 ]/', ' ', $s);
    $toks = [];
    foreach (preg_split('/\s+/', trim($s)) as $t) {
        if ($t === '') continue;
        $toks[] = PT_ORDINALS[$t] ?? $t;
    }
    return implode(' ', $toks);
}

/** Split a typed query into hints: state, house number, city part... */
function pt_parse_query($q) {
    $raw = trim($q);
    $info = ['raw' => $raw, 'state' => null, 'housenumber' => null,
             'city' => null, 'street' => null];
    $abbrSet = array_flip(array_merge(array_values(PT_STATE_ABBR), array_values(PT_PROVINCE_ABBR)));
    $provSet = array_flip(array_values(PT_PROVINCE_ABBR));
    if (preg_match('/,\s*([A-Za-z]{2})\s*$/', $raw, $m, PREG_OFFSET_CAPTURE)
        && isset($abbrSet[strtoupper($m[1][0])])) {
        $info['state'] = strtoupper($m[1][0]);
        $raw = trim(substr($raw, 0, $m[0][1]));
    } elseif (preg_match('/,\s*([A-Za-z ]+)\s*$/', $raw, $m, PREG_OFFSET_CAPTURE)
        && isset(PT_PROVINCE_ABBR[pt_norm($m[1][0])])) {
        $info['state'] = PT_PROVINCE_ABBR[pt_norm($m[1][0])];
        $raw = trim(substr($raw, 0, $m[0][1]));
    } elseif (preg_match('/\S\s+([A-Za-z]{2})\s*$/', $raw, $m, PREG_OFFSET_CAPTURE)
        && isset($provSet[strtoupper($m[1][0])])) {
        // "Toronto ON", "Banff AB": a trailing province code with no comma.
        $info['state'] = strtoupper($m[1][0]);
        $raw = trim(substr($raw, 0, $m[1][1]));
    } elseif (preg_match('/,\s*([A-Za-z ]+)\s*$/', $raw, $m, PREG_OFFSET_CAPTURE)
        && isset(PT_STATE_ABBR[pt_norm($m[1][0])])) {
        $info['state'] = PT_STATE_ABBR[pt_norm($m[1][0])];
        if (pt_norm($m[1][0]) === 'new york' && preg_match('/^\d+\s/', $raw)) {
            $info['city'] = 'New York';
        }
        $raw = trim(substr($raw, 0, $m[0][1]));
    }
    $low = pt_norm($raw);
    if (!$info['state']) {
        foreach (PT_STATE_ABBR as $name => $ab) {
            if (str_ends_with($low, ' ' . $name)) {
                $info['state'] = $ab;
                // "350 Fifth Avenue, New York": the trailing state name IS
                // the city when a house number leads — keep it as the city.
                if ($name === 'new york' && preg_match('/^\d+\s/', $raw)) {
                    $info['city'] = 'New York';
                }
                $raw = trim(substr($raw, 0, -strlen($name)), ' ,');
                break;
            }
        }
    }
    if (preg_match('/^(\d+)\s+(.*)$/', $raw, $m)) {
        $info['housenumber'] = $m[1];
        $rest = $m[2];
        $info['street'] = $rest;
        if (str_contains($rest, ',')) {
            $parts = array_map('trim', explode(',', $rest));
            $info['street'] = $parts[0];
            if (count($parts) > 1) $info['city'] = $parts[1];
        }
    } elseif (str_contains($raw, ',')) {
        $parts = array_map('trim', explode(',', $raw));
        if (count($parts) >= 2 && !$info['city']) {
            $info['city'] = end($parts);
        }
    }
    $info['is_address'] = !empty($info['housenumber']);
    $nq = pt_norm($q);
    $info['is_park'] = false;
    foreach (PT_PARK_WORDS as $w) if (str_contains($nq, $w)) { $info['is_park'] = true; break; }
    $info['is_camp'] = false;
    foreach (PT_CAMP_WORDS as $w) if (str_contains($nq, $w)) { $info['is_camp'] = true; break; }
    $info['core'] = pt_norm(!$info['is_address'] ? $raw : $info['street']);
    return $info;
}

/** 0..40 similarity between the typed name and a candidate's name. */
function pt_name_sim($queryCore, $candName) {
    $a = pt_norm($queryCore);
    $b = pt_norm($candName);
    if ($a === '' || $b === '') return 0;
    if ($a === $b) return 40;
    if (str_starts_with($b, $a . ' ') || str_starts_with($a, $b . ' ')) return 29;
    $ta = array_values(array_unique(explode(' ', $a)));
    $tb = array_values(array_unique(explode(' ', $b)));
    if ($ta && count(array_diff($ta, $tb)) === 0) return 26;
    if ($ta && $tb) {
        return pt_pyround(22 * count(array_intersect($ta, $tb))
            / count(array_unique(array_merge($ta, $tb))));
    }
    return 0;
}

/* ------------------------------------------------------------- candidates */

function pt_photon_candidates($features) {
    $out = [];
    foreach ($features as $f) {
        $p = $f['properties'] ?? [];
        $coords = $f['geometry']['coordinates'] ?? [null, null];
        if ($coords[0] === null) continue;
        $country = $p['country'] ?? '';
        $cc = $p['countrycode'] ?? '';
        if (!pt_country_ok($cc, $country)) continue;
        $state = $p['state'] ?? '';
        $out[] = [
            'name' => $p['name'] ?? '',
            'osm_key' => $p['osm_key'] ?? '',
            'osm_value' => $p['osm_value'] ?? '',
            'type' => $p['type'] ?? '',
            'addrtype' => '',
            'street' => $p['street'] ?? '',
            'housenumber' => (string)($p['housenumber'] ?? ''),
            'city' => ($p['city'] ?? '') !== '' ? $p['city'] : ($p['district'] ?? ''),
            'county' => $p['county'] ?? '',
            'state' => pt_region_abbr($state),
            'postcode' => $p['postcode'] ?? '',
            'lat' => $coords[1], 'lng' => $coords[0],
            'importance' => null, 'source' => 'photon',
            'country' => pt_country_code($cc, $country),
        ];
    }
    return $out;
}

function pt_nominatim_candidates($rows) {
    $out = [];
    foreach ($rows as $r) {
        $addr = $r['address'] ?? [];
        $name = trim($r['name'] ?? '');
        $noName = $name === '';
        if ($noName) {
            $name = trim(explode(',', $r['display_name'] ?? '')[0]);
        }
        $state = $addr['state'] ?? ($addr['territory'] ?? '');
        $ncc = strtoupper($addr['country_code'] ?? '');
        if (!pt_country_ok($ncc, '')) continue;
        $city = '';
        foreach (['city', 'town', 'village', 'hamlet'] as $k) {
            if (!empty($addr[$k])) { $city = $addr[$k]; break; }
        }
        $out[] = [
            'name' => $name,
            'osm_key' => ($r['class'] ?? '') !== '' ? $r['class'] : ($r['category'] ?? ''),
            'osm_value' => $r['type'] ?? '',
            'type' => $r['type'] ?? '',
            'addrtype' => $r['addresstype'] ?? '',
            'street' => $addr['road'] ?? '',
            'housenumber' => (string)($addr['house_number'] ?? ''),
            'city' => $city,
            'county' => $addr['county'] ?? '',
            'state' => pt_region_abbr($state),
            'postcode' => $addr['postcode'] ?? '',
            'lat' => (float)$r['lat'], 'lng' => (float)$r['lon'],
            'importance' => $r['importance'] ?? null, 'source' => 'nominatim',
            'country' => pt_country_code($ncc, ''),
            // true when the place has no name of its own and the road name stands in for it
            'noname' => $noName,
        ];
    }
    return $out;
}

function pt_is_locality($c) {
    if (!empty($c['addrtype'])) {
        return in_array($c['addrtype'], PT_LOCALITY_VALUES, true);
    }
    return in_array($c['osm_key'], ['place', 'boundary'], true)
        && (in_array($c['osm_value'], PT_LOCALITY_VALUES, true)
            || in_array($c['type'], PT_LOCALITY_VALUES, true));
}

/**
 * Name similarity for campground queries, ignoring generic words
 * (RV Park / Campground / Resort...) on both sides and possessive
 * residue ('Ruby's' -> 'ruby'). 'Ruby's Inn RV Park' vs
 * 'Ruby's RV Park & Campground' must score as the same business.
 */
function pt_camp_name_sim($info, $candName) {
    $toks = function ($s) {
        $out = [];
        foreach (explode(' ', pt_norm($s)) as $t) {
            if ($t !== '' && !in_array($t, PT_CAMP_GENERIC, true)) $out[] = $t;
        }
        return $out;
    };
    $a = $toks($info['raw']);
    $b = $toks($candName);
    if (!$a || !$b) return 0;
    $sa = array_unique($a);
    $sb = array_unique($b);
    if (count(array_diff($sa, $sb)) === 0 && count(array_diff($sb, $sa)) === 0) return 40;
    if (count(array_diff($sa, $sb)) === 0 || count(array_diff($sb, $sa)) === 0) return 30;
    return pt_pyround(24 * count(array_intersect($sa, $sb))
        / count(array_unique(array_merge($sa, $sb))));
}

function pt_kind_score($c, $info, $sim) {
    $k = $c['osm_key']; $v = $c['osm_value']; $t = $c['type'];
    if ($info['is_camp']) {
        if ($k === 'tourism' && in_array($v, ['camp_site', 'caravan_site'], true)) {
            return $sim >= 20 ? 34 : ($sim >= 10 ? 12 : 0);
        }
        if ($k === 'tourism') return 10;
        if ($k === 'highway') return 2;  // loop roads inside a campground carry its name
        if ($k === 'leisure') return 8;
    }
    if ($info['is_park']) {
        $parkBonus = 0;
        if (($k === 'boundary' && in_array($v, ['national_park', 'protected_area'], true))) {
            $parkBonus = 36;
        } elseif ($k === 'leisure' && $v === 'nature_reserve') {
            $parkBonus = 34;
        } elseif ($k === 'leisure' && $v === 'park') {
            $parkBonus = 30;
        }
        if ($parkBonus) return $sim >= 20 ? $parkBonus : 8;
        if ($k === 'tourism') return 10;
        if ($k === 'highway') return -40;
        if ($k === 'amenity' && $v === 'parking') return -30;
        if ($k === 'place') return 4;
        return 0;
    }
    $at = $c['addrtype'] ?? '';
    if ($at !== '') {  // Nominatim candidate: addresstype is the cleanest kind signal
        $table = ['city' => 30, 'town' => 26, 'village' => 18, 'hamlet' => 10,
                  'borough' => 20, 'county' => -15, 'state' => -20,
                  'suburb' => 14, 'neighbourhood' => 8];
        return $table[$at] ?? 6;
    }
    if ($k === 'place') {
        $table = ['city' => 30, 'town' => 26, 'village' => 18, 'hamlet' => 10,
                  'suburb' => 14, 'county' => -15, 'state' => -20, 'house' => -5];
        return $table[$v] ?? 8;
    }
    if ($k === 'boundary') {
        $table = ['city' => 24, 'town' => 20, 'village' => 14, 'county' => -12,
                  'census' => 14, 'state' => -20];
        return $table[$t] ?? 6;
    }
    if ($k === 'highway') return -40;
    if ($k === 'amenity' && $v === 'parking') return -30;
    if ($k === 'amenity') return -12;
    if (in_array($k, ['leisure', 'tourism', 'natural'], true)) return 8;
    return 0;
}

function pt_city_hit($c, $info) {
    if (empty($info['city'])) return false;
    return pt_norm($c['city']) === pt_norm($info['city'])
        || pt_norm($c['name']) === pt_norm($info['city']);
}

/** Total score + resolution level for one candidate. Returns [score, level]. */
function pt_score_candidate($c, $info) {
    if ($info['is_address']) {
        $s = 0;
        if ($c['housenumber'] !== '' && $c['housenumber'] === $info['housenumber']) {
            $s += 35;
        }
        $streetName = $c['street'] !== '' ? $c['street']
            : ($c['osm_key'] === 'highway' ? $c['name'] : '');
        if ($streetName !== '') {
            $s += pt_pyround(pt_name_sim($info['street'], $streetName) * 0.65);
        }
        if (pt_city_hit($c, $info)) $s += 30;
        if (pt_is_locality($c)) {
            return [pt_city_hit($c, $info) ? 26 : 0, 'town'];
        }
        $lvl = ($c['housenumber'] !== '' && $c['housenumber'] === $info['housenumber'])
            ? 'address' : ($s >= 30 ? 'street' : 'place');
        return [$s, $lvl];
    }
    $sim = pt_name_sim($info['core'], $c['name']);
    if ($info['is_camp']) {
        $sim = max($sim, pt_camp_name_sim($info, $c['name']));
    }
    $s = $sim + pt_kind_score($c, $info, $sim);
    if ($info['state']) {
        if ($c['state'] === $info['state']) $s += 25;
        elseif ($c['state'] !== '') $s -= 25;
    }
    if (($c['importance'] ?? null) !== null) {
        $s += pt_pyround($c['importance'] * 8);
    }
    return [$s, $c['osm_key'] === 'highway' ? 'street' : 'place'];
}

function pt_dedupe($cands) {
    $out = [];
    foreach ($cands as $c) {
        $dup = false;
        foreach ($out as $o) {
            if (pt_norm($c['name']) === pt_norm($o['name'])
                && $c['state'] === $o['state']
                && pt_hav_mi($c['lat'], $c['lng'], $o['lat'], $o['lng']) < 15) {
                $dup = true; break;
            }
        }
        if (!$dup) $out[] = $c;
    }
    return $out;
}

function pt_label_for($c) {
    $bits = [];
    if ($c['housenumber'] !== '' && $c['street'] !== '') {
        $bits[] = $c['housenumber'] . ' ' . $c['street'];
    } elseif ($c['name'] !== '') {
        $bits[] = $c['name'];
    }
    $city = $c['city'];
    if ($city !== '' && pt_norm($city) !== pt_norm($c['name'])) $bits[] = $city;
    if ($c['state'] !== '') $bits[] = $c['state'];
    $bits[] = (($c['country'] ?? 'US') === 'CA') ? 'Canada' : 'USA';
    return implode(', ', $bits);
}

function pt_to_item($c, $score, $level) {
    $label = pt_label_for($c);
    return [
        'title' => $c['name'] !== '' ? $c['name'] : explode(',', $label)[0],
        'label' => $label,
        'lat' => pt_pyround_dp($c['lat'], 6),
        'lng' => pt_pyround_dp($c['lng'], 6),
        'kind' => trim($c['osm_key'] . '/' . $c['osm_value'], '/'),
        'state' => $c['state'], 'level' => $level, 'score' => $score,
        'source' => $c['source'], 'country' => $c['country'] ?? 'US',
    ];
}

/**
 * Merge Nominatim results into a scored pool; attach importance to
 * near-duplicate Photon candidates instead of double-listing them.
 * $scored is a list of ['s'=>int,'lvl'=>string,'c'=>candidate].
 * Returns true if Nominatim returned anything.
 */
function pt_merge_nominatim(&$scored, $query, $limit = 8) {
    $nom = pt_nominatim_candidates(pt_nominatim($query, $limit));
    $used = false;
    foreach ($nom as $c) {
        $used = true;
        $twin = null;
        foreach ($scored as $i => $entry) {
            if (pt_hav_mi($c['lat'], $c['lng'], $entry['c']['lat'], $entry['c']['lng']) < 15) {
                $twin = $i; break;
            }
        }
        if ($twin !== null) {
            if (($scored[$twin]['c']['importance'] ?? null) === null) {
                $scored[$twin]['c']['importance'] = $c['importance'];
            }
            continue;
        }
        $scored[] = ['s' => 0, 'lvl' => 'place', 'c' => $c];  // scored by caller afterwards
    }
    return $used;
}

function pt_rescore($scored, $info) {
    $out = [];
    foreach ($scored as $entry) {
        [$s, $lvl] = pt_score_candidate($entry['c'], $info);
        $out[] = ['s' => $s, 'lvl' => $lvl, 'c' => $entry['c']];
    }
    usort($out, function ($a, $b) { return $b['s'] <=> $a['s']; });  // stable in PHP >= 8.0
    return $out;
}

function pt_items_from($scored, $limit = 6) {
    $items = [];
    $seen = [];
    foreach ($scored as $entry) {
        $c = $entry['c'];
        $key = pt_norm($c['name']) . '|' . $c['state'] . '|'
            . pt_pyround_dp($c['lat'], 1) . '|' . pt_pyround_dp($c['lng'], 1);
        if (isset($seen[$key])) continue;
        $seen[$key] = true;
        $items[] = pt_to_item($c, $entry['s'], $entry['lvl']);
        if (count($items) >= $limit) break;
    }
    return $items;
}

function pt_wrap($pool) {
    $out = [];
    foreach ($pool as $c) $out[] = ['s' => 0, 'lvl' => 'place', 'c' => $c];
    return $out;
}

/* ------------------------------------------------------------ place search */

function pt_place_search($query) {
    $info = pt_parse_query($query);
    $scored = pt_rescore(pt_wrap(pt_photon_candidates(pt_photon($query))), $info);
    $usedNom = false;
    $top = $scored[0] ?? null;
    $weak = (!$scored || $top['s'] < 50
        || ($top && $top['c']['osm_key'] === 'highway' && !$info['is_camp']));
    if ($weak && $info['is_camp']) {
        // Campground names in OSM often differ from the typed name
        // ("Ruby's Inn RV Park" is listed as "Ruby's RV Park &
        // Campground"). Retry with variants and merge the pools.
        $variants = [$query . ' Campground',
                     str_replace("' ", ' ', str_replace("'", '', $query))];
        $extra = [];
        foreach ($variants as $v) {
            if (pt_norm($v) !== pt_norm($query)) {
                $extra = array_merge($extra, pt_photon_candidates(pt_photon($v)));
            }
        }
        if ($extra) {
            $have = [];
            foreach ($scored as $e) {
                $have[pt_pyround_dp($e['c']['lat'], 3) . ',' . pt_pyround_dp($e['c']['lng'], 3)] = true;
            }
            foreach ($extra as $c) {
                $k = pt_pyround_dp($c['lat'], 3) . ',' . pt_pyround_dp($c['lng'], 3);
                if (!isset($have[$k])) $scored[] = ['s' => 0, 'lvl' => 'place', 'c' => $c];
            }
            $scored = pt_rescore($scored, $info);
            $top = $scored[0] ?? null;
            $weak = (!$scored || $top['s'] < 50
                || ($top && $top['c']['osm_key'] === 'highway'));
        }
    }
    if ($weak || $info['is_park']) {
        // Park queries always merge Nominatim too: multi-unit parks
        // (Gulf Islands, Channel Islands...) may have units in several
        // states and the primary pool often carries only one of them.
        $usedNom = pt_merge_nominatim($scored, $query);
        if ($usedNom) {
            $scored = pt_rescore($scored, $info);
            $top = $scored[0] ?? null;
        }
    }
    if (!$scored) {
        return ['query' => $query, 'pick' => null, 'items' => [],
                'ambiguous' => false, 'level' => null, 'warn' => 'No results',
                'sources' => ['photon']];
    }
    $sources = ['photon'];
    if ($usedNom) $sources[] = 'nominatim';

    // ---- ambiguity inside park/camp results: same name, different
    // states, far apart (multi-unit parks, twin campgrounds) -> ask.
    if (($info['is_park'] || $info['is_camp']) && count($scored) >= 2) {
        $s1 = $scored[0]['s']; $c1 = $scored[0]['c'];
        $n = count($scored);
        for ($i = 1; $i < $n; $i++) {
            $s2 = $scored[$i]['s']; $l2 = $scored[$i]['lvl']; $c2 = $scored[$i]['c'];
            if ($c2['state'] !== $c1['state']
                && pt_name_sim($info['core'], $c2['name']) >= 30
                && pt_hav_mi($c1['lat'], $c1['lng'], $c2['lat'], $c2['lng']) > 200
                && ($s1 - $s2) <= 15) {
                return ['query' => $query, 'pick' => null,
                        'items' => [pt_to_item($c1, $s1, 'place'), pt_to_item($c2, $s2, $l2)],
                        'ambiguous' => true, 'level' => 'place', 'warn' => null,
                        'sources' => $sources];
            }
        }
    }

    // ---- ambiguity: same-name localities, different states, close race
    if (!$info['is_park'] && !$info['is_camp'] && !$info['state']) {
        $locPool = [];
        foreach ($scored as $e) {
            if (pt_is_locality($e['c']) && pt_name_sim($info['core'], $e['c']['name']) >= 38) {
                $locPool[] = $e['c'];
            }
        }
        $locs = pt_dedupe($locPool);
        $locScored = [];
        foreach ($locs as $c) {
            [$s] = pt_score_candidate($c, $info);
            $locScored[] = ['s' => $s, 'c' => $c];
        }
        usort($locScored, function ($a, $b) { return $b['s'] <=> $a['s']; });
        if (count($locScored) >= 2) {
            $s1 = $locScored[0]['s']; $c1 = $locScored[0]['c'];
            $rivals = [];
            foreach (array_slice($locScored, 1) as $e) {
                if ($e['c']['state'] !== $c1['state']) $rivals[] = $e;
            }
            if ($rivals) {
                if (($c1['importance'] ?? null) === null
                    || ($rivals[0]['c']['importance'] ?? null) === null) {
                    // Deep fetch: attach importance AND add same-name
                    // localities the primary pool missed (Jackson, WY is
                    // #4 for "Jackson" — invisible at shallow limits).
                    $nom = pt_nominatim_candidates(pt_nominatim($info['raw'], 40));
                    if ($nom) {
                        $sources[] = 'nominatim';
                        foreach ($nom as $nc) {
                            if (!pt_is_locality($nc)) continue;
                            $twin = null;
                            foreach ($locScored as $e) {
                                if (pt_hav_mi($nc['lat'], $nc['lng'], $e['c']['lat'], $e['c']['lng']) < 40) {
                                    $twin = $e['c']; break;
                                }
                            }
                            if ($twin !== null) {
                                // attach importance to the twin in $locs
                                foreach ($locs as $li => $lc) {
                                    if ($lc['lat'] === $twin['lat'] && $lc['lng'] === $twin['lng']
                                        && ($lc['importance'] ?? null) === null) {
                                        $locs[$li]['importance'] = $nc['importance'];
                                        break;
                                    }
                                }
                            } elseif (pt_name_sim($info['core'], $nc['name']) >= 38) {
                                $locs[] = $nc;
                            }
                        }
                        $locScored = [];
                        foreach ($locs as $c) {
                            [$s] = pt_score_candidate($c, $info);
                            $locScored[] = ['s' => $s, 'c' => $c];
                        }
                        usort($locScored, function ($a, $b) { return $b['s'] <=> $a['s']; });
                        $s1 = $locScored[0]['s']; $c1 = $locScored[0]['c'];
                        $rivals = [];
                        foreach (array_slice($locScored, 1) as $e) {
                            if ($e['c']['state'] !== $c1['state']) $rivals[] = $e;
                        }
                    }
                }
                if ($rivals) {
                    $rs = $rivals[0]['s']; $rc = $rivals[0]['c'];
                    $impGap = null;
                    if (($c1['importance'] ?? null) !== null && ($rc['importance'] ?? null) !== null) {
                        $impGap = abs($c1['importance'] - $rc['importance']);
                    }
                    // A close race between a US town and a Canadian one
                    // (Vancouver WA / Vancouver BC) always asks, so a
                    // US trip is never quietly sent across the border.
                    $xBorder = (($c1['country'] ?? 'US') !== ($rc['country'] ?? 'US'));
                    if (($s1 - $rs) <= 10 && ($xBorder || $impGap === null || $impGap < 0.17)) {
                        $amb = []; $seenStates = [];
                        foreach ($locScored as $e) {
                            if (isset($seenStates[$e['c']['state']])) continue;
                            $seenStates[$e['c']['state']] = true;
                            $amb[] = pt_to_item($e['c'], $e['s'], 'place');
                            if (count($amb) >= 6) break;
                        }
                        return ['query' => $query, 'pick' => null, 'items' => $amb,
                                'ambiguous' => true, 'level' => 'place',
                                'warn' => null, 'sources' => $sources];
                    }
                }
            }
        }
    }
    $top = $scored[0];
    return ['query' => $query, 'pick' => pt_to_item($top['c'], $top['s'], $top['lvl']),
            'items' => pt_items_from($scored), 'ambiguous' => false,
            'level' => $top['lvl'], 'warn' => null, 'sources' => $sources];
}

/* ---------------------------------------------------------- address search */

const PT_SUFFIX_TOKENS = [
    'street', 'avenue', 'ave', 'av', 'drive', 'dr', 'road', 'rd',
    'lane', 'ln', 'court', 'ct', 'place', 'pl', 'boulevard', 'blvd',
    'parkway', 'pkwy', 'highway', 'hwy', 'circle', 'cir', 'trail',
    'trl', 'terrace', 'ter', 'alley', 'aly', 'square', 'sq', 'cove',
    'cv', 'point', 'pt', 'crossing', 'xing', 'way', 'loop', 'expy',
    'fwy', 'run', 'pass',
];

function pt_core_tokens($s) {
    $set = array_flip(PT_SUFFIX_TOKENS);
    $out = [];
    foreach (explode(' ', pt_norm($s)) as $t) {
        if ($t !== '' && !isset($set[$t])) $out[] = $t;
    }
    return implode(' ', $out);
}

/**
 * Street-name similarity ignoring suffix words (Street/Avenue/
 * Court...): 'Maple Avenue' vs 'Maple Court' agree (same street,
 * suffix differs between data sources); 'Elm Street' vs 'South
 * Street' do not.
 */
function pt_street_core_sim($a, $b) {
    $ca = pt_core_tokens($a);
    $cb = pt_core_tokens($b);
    if ($ca === '' || $cb === '') return 0;
    return pt_name_sim($ca, $cb);
}

function pt_street_agrees($info, $c) {
    $streetName = $c['street'] !== '' ? $c['street']
        : ($c['osm_key'] === 'highway' ? $c['name'] : '');
    if ($streetName === '' || empty($info['street'])) return false;
    return pt_street_core_sim($info['street'], $streetName) >= 20;
}

/** Coordinates of the town named in an address query, if resolvable. */
function pt_city_anchor($info, $pool) {
    if (empty($info['city'])) return null;
    foreach ($pool as $c) {
        if (pt_is_locality($c) && pt_norm($c['name']) === pt_norm($info['city'])) {
            if (!$info['state'] || $c['state'] === $info['state']) return $c;
        }
    }
    $q = $info['city'] . ($info['state'] ? ', ' . $info['state'] : '');
    foreach (pt_photon_candidates(pt_photon($q)) as $c) {
        if (pt_is_locality($c) && pt_norm($c['name']) === pt_norm($info['city'])) {
            return $c;
        }
    }
    return null;
}

function pt_address_search($query) {
    $info = pt_parse_query($query);
    $pool = pt_photon_candidates(pt_photon($query));
    $scored = pt_rescore(pt_wrap($pool), $info);
    pt_merge_nominatim($scored, $query);  // Nominatim address coverage is deeper
    $scored = pt_rescore($scored, $info);
    $sources = ['photon', 'nominatim'];
    $cen = pt_census($query, $info);  // Census/TIGER: house-address depth (US)
    if ($cen) {
        foreach ($cen as $c) $scored[] = ['s' => 0, 'lvl' => 'place', 'c' => $c];
        $scored = pt_rescore($scored, $info);
        $sources[] = 'census';
    }
    $poolC = [];
    foreach ($scored as $e) $poolC[] = $e['c'];
    $anchor = pt_city_anchor($info, $poolC);
    foreach ($scored as $e) {
        $s = $e['s']; $lvl = $e['lvl']; $c = $e['c'];
        if (!in_array($lvl, ['address', 'street'], true) || $s < 45) continue;
        if ($lvl === 'address' && !pt_street_agrees($info, $c)) {
            // House number + town match but a DIFFERENT street: not
            // this address, whatever the score says. Never claim it.
            continue;
        }
        if (pt_city_hit($c, $info)) {
            return ['query' => $query, 'pick' => pt_to_item($c, $s, $lvl),
                    'items' => pt_items_from($scored), 'ambiguous' => false,
                    'level' => $lvl, 'warn' => null,
                    'sources' => $sources];
        }
        if ($anchor !== null && pt_hav_mi($c['lat'], $c['lng'],
                                          $anchor['lat'], $anchor['lng']) <= 30) {
            return ['query' => $query, 'pick' => pt_to_item($c, $s, $lvl),
                    'items' => pt_items_from($scored), 'ambiguous' => false,
                    'level' => $lvl, 'warn' => null,
                    'sources' => $sources];
        }
        if (empty($info['city'])) {
            return ['query' => $query, 'pick' => pt_to_item($c, $s, $lvl),
                    'items' => pt_items_from($scored), 'ambiguous' => false,
                    'level' => $lvl, 'warn' => null,
                    'sources' => $sources];
        }
    }
    return null;  // caller falls back to the town, honestly flagged
}

/**
 * Main entry. $near is accepted for contract compatibility with the
 * live endpoint but is deliberately NOT used to bias ranking — origin
 * bias is what caused the original bug.
 */
function pt_search($query, $near = null) {
    $info = pt_parse_query($query);
    if ($info['is_address']) {
        $res = pt_address_search($query);
        if ($res) return $res;
        if (!empty($info['city'])) {
            $cityQ = $info['city'] . ($info['state'] ? ', ' . $info['state'] : '');
            $sub = pt_place_search($cityQ);
            $sub['query'] = $query;
            $sub['level'] = 'town';
            $sub['warn'] = PT_TOWN_WARN;
            if ($sub['pick']) {
                $sub['pick']['level'] = 'town';
            }
            return $sub;
        }
        return ['query' => $query, 'pick' => null, 'items' => [],
                'ambiguous' => false, 'level' => null, 'warn' => PT_TOWN_WARN,
                'sources' => ['photon']];
    }
    return pt_park_guard($info, pt_place_search($query));
}

/**
 * Added Dec 11 (Claude): a bare park name ("Yellowstone", "Zion",
 * "Everglades") must never land silently on a small town that shares
 * the name. If a "<name> National Park" exists and the pick is far from
 * it, ask "which one?" with the park listed first.
 */
function pt_park_guard($info, $res) {
    if ($info['is_park'] || $info['is_camp'] || $info['state'] || $info['core'] === '') return $res;
    $want = $info['core'] . ' national park';
    $park = null;
    foreach (pt_photon_candidates(pt_photon($want, 8)) as $c) {
        if (str_starts_with(pt_norm($c['name']), $want) && $c['state'] !== '') { $park = $c; break; }
    }
    if (!$park) {
        // Photon misses some big parks (Everglades); ask Nominatim too (cached, 1 per second).
        foreach (pt_nominatim_candidates(pt_nominatim($want, 5)) as $c) {
            if (str_starts_with(pt_norm($c['name']), $want) && $c['state'] !== '') { $park = $c; break; }
        }
    }
    if (!$park) return $res;
    $parkItem = pt_to_item($park, 100, 'place');
    $near = function ($it) use ($park) {
        return pt_hav_mi($park['lat'], $park['lng'], $it['lat'], $it['lng']) <= 75;
    };
    if (!empty($res['pick'])) {
        if ($near($res['pick'])) return $res;
        $items = [$parkItem, $res['pick']];
    } else {
        $items = $res['items'] ?? [];
        foreach ($items as $it) if ($near($it)) return $res;
        array_unshift($items, $parkItem);
        $items = array_slice($items, 0, 6);
    }
    $res['pick'] = null;
    $res['items'] = $items;
    $res['ambiguous'] = true;
    $res['level'] = 'place';
    $res['warn'] = null;
    return $res;
}
