<?php
/* Lighter pages (added 2026-12-11, Jeffrey's "fix the website first" list, item 2).
   Every page used to carry the whole site (all pages' layouts plus the app's code, about 630 KB)
   inside its own HTML, so each page address downloaded it again. page.php now leaves those two
   parts out of the page and adds one script tag pointing here. This file reads them straight
   from index.html and hands them to the browser as one script, which phones keep and reuse for
   every page until index.html changes (the ?v= number is index.html's fingerprint).
   Keep editing index.html exactly as before; nothing here needs updating by hand. */

/* Splits index.html into: the page without the two big parts, the layouts (after </helmet>),
   and the app code (inside <script type="text/x-dc" data-dc-script>). Returns null if the
   file doesn't look as expected, and then page.php serves the full page as before. */
function biscuit_app_parts($html) {
  $h = strpos($html, '</helmet>');
  $x = strpos($html, '</x-dc>');
  $open = '<script type="text/x-dc" data-dc-script>';
  $d = strpos($html, $open);
  if ($h === false || $x === false || $d === false || !($h < $x && $x < $d)) return null;
  if (substr_count($html, '<x-dc>') !== 1 || substr_count($html, $open) !== 1) return null;
  $h += strlen('</helmet>');
  $ds = $d + strlen($open);
  $e = strpos($html, '</script>', $ds);
  if ($e === false) return null;
  $tpl = substr($html, $h, $x - $h);
  $code = substr($html, $ds, $e - $ds);
  $rest = substr($html, 0, $h) . substr($html, $x, $ds - $x) . substr($html, $e);
  return array($rest, $tpl, $code);
}
/* Lighter download (added 2026-12-17, Campfire's page-weight item). Many style="..." blocks repeat hundreds
   of times in the layouts. Each repeat is swapped for a short marker here, and a few lines in the browser swap
   every marker back before the page is drawn, so the page gets exactly the same layouts, letter for letter.
   If anything doesn't check out (for example the marker character shows up in index.html), nothing is packed. */
function biscuit_app_pack($tpl) {
  $mk = "\u{00A4}";
  if (strpos($tpl, $mk) !== false) return null;
  if (!preg_match_all('/ style="[^"]*"/', $tpl, $m)) return null;
  $cnt = array_count_values($m[0]);
  $keys = array();
  foreach ($cnt as $k => $n) { if ($n >= 2 && strlen($k) >= 12 && ($n - 1) * strlen($k) > 40) $keys[] = $k; }
  if (!$keys) return null;
  usort($keys, function ($a, $b) { return (strlen($b) - strlen($a)) ?: strcmp($a, $b); });
  $map = array();
  foreach ($keys as $i => $k) $map[$k] = $mk . dechex($i) . $mk;
  $packed = strtr($tpl, $map);
  /* Check: unpacking must give back the original exactly. */
  $back = preg_replace_callback('/\x{00A4}([0-9a-f]+)\x{00A4}/u', function ($x) use ($keys) { return $keys[hexdec($x[1])]; }, $packed);
  if ($back !== $tpl) return null;
  return array($packed, $keys);
}
function biscuit_app_js($tpl, $code, $pack = false) {
  $f = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
  $pk = $pack ? biscuit_app_pack($tpl) : null;
  $t = json_encode($pk ? $pk[0] : $tpl, $f); $c = json_encode($code, $f);
  $d = $pk ? json_encode($pk[1], $f) : '';
  if ($t === false || $c === false || $d === false) return null;
  /* U+2028/2029 are fine in modern browsers, but escape them for older phones. */
  $t = str_replace(array("\xE2\x80\xA8", "\xE2\x80\xA9"), array('\u2028', '\u2029'), $t);
  $c = str_replace(array("\xE2\x80\xA8", "\xE2\x80\xA9"), array('\u2028', '\u2029'), $c);
  $d = str_replace(array("\xE2\x80\xA8", "\xE2\x80\xA9"), array('\u2028', '\u2029'), $d);
  $tv = $pk ? $t . ".replace(/\u00a4([0-9a-f]+)\u00a4/g,function(m,i){return D[parseInt(i,16)];})" : $t;
  return "/* Biscuit the Camping Bulldog: the site's page layouts and app code (see site-app.php). */\n"
    . "(function(){var x=document.querySelector('x-dc'),s=document.querySelector('script[data-dc-script]')" . ($pk ? ",D=" . $d : "") . ";"
    . "if(x&&!x.getAttribute('data-filled')){x.setAttribute('data-filled','1');x.insertAdjacentHTML('beforeend'," . $tv . ");}"
    . "if(s&&!s.textContent.replace(/\\s/g,''))s.textContent=" . $c . ";})();\n";
}
/* The ?v= number changes when index.html or this file changes. */
function biscuit_app_version() {
  $v = @md5_file(__DIR__ . '/index.html');
  return $v ? substr(md5($v . @md5_file(__FILE__)), 0, 12) : '';
}

if (basename($_SERVER['SCRIPT_FILENAME']) === 'site-app.php') {
  $html = @file_get_contents(__DIR__ . '/index.html');
  $parts = $html === false ? null : biscuit_app_parts($html);
  $js = $parts ? biscuit_app_js($parts[1], $parts[2], true) : null;
  header('Content-Type: application/javascript; charset=utf-8');
  if ($js === null) { http_response_code(500); header('Cache-Control: no-store'); echo "/* site-app: could not read index.html */\n"; exit; }
  $ver = substr(md5(md5($html) . @md5_file(__FILE__)), 0, 12);
  /* The right version can be kept for a year (a new index.html gets a new ?v=); any other is checked every time. */
  header('Cache-Control: ' . ((isset($_GET['v']) && $_GET['v'] === $ver) ? 'public, max-age=31536000, immutable' : 'no-cache'));
  $etag = md5($js);
  header('ETag: "' . $etag . '"');
  $inm = isset($_SERVER['HTTP_IF_NONE_MATCH']) ? $_SERVER['HTTP_IF_NONE_MATCH'] : '';
  if ($inm !== '' && strpos($inm, $etag) !== false) { http_response_code(304); exit; }
  echo $js;
}
