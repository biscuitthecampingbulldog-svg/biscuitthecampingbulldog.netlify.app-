<?php
/* One-time setup page for Biscuit's Paw Trails (added 2026-12-09).
   Jeffrey pastes his free openrouteservice key here on his phone instead of using cPanel.
   - The key is checked with openrouteservice first; only a working key is saved.
   - It is saved to ors-key.txt in the hosting home folder (outside public_html), readable only by the account.
   - Once a working key is saved, this page only says the planner is on. It never shows the key.
   - The page stops accepting keys after 2026-12-16 and allows 15 tries a day. */

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('Content-Type: text/html; charset=utf-8');

$home = dirname(rtrim($_SERVER['DOCUMENT_ROOT'], '/'));
$keyFile = $home . '/ors-key.txt';
$data = $home . '/route-planner-data';
if (!is_dir($data)) @mkdir($data, 0700, true);
$KEY_RE = '#^[A-Za-z0-9_\-\.=+/]{20,4096}$#';
if (!defined('ORS_BASE')) define('ORS_BASE', 'https://api.heigit.org');

function works($key) {
  $url = ORS_BASE . '/pelias/v1/search?' . http_build_query(array('text' => 'Knoxville, TN', 'size' => 1));
  $ch = curl_init($url);
  curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 8,
    CURLOPT_HTTPHEADER => array('Accept: application/json', 'Authorization: ' . $key)));
  $r = curl_exec($ch); $st = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  if ($r === false || $st === 0) return 'offline';
  if ($st === 200) return 'ok';
  if ($st === 401 || $st === 403) return 'bad';
  if ($st === 429) return 'busy';
  return 'offline';
}

$current = is_readable($keyFile) ? trim((string)@file_get_contents($keyFile)) : '';
$on = $current !== '' && preg_match($KEY_RE, $current);
$closed = gmdate('Y-m-d') > '2026-12-16';
$msg = ''; $good = false;

if (!$on && !$closed && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
  $tries = $data . '/setup-tries-' . gmdate('Y-m-d') . '.txt';
  $n = is_file($tries) ? (int)@file_get_contents($tries) : 0;
  if ($origin !== '' && !preg_match('#^https://(www\.)?biscuitthecampingbulldog\.com$#', $origin)) $msg = 'This page only works on Biscuit\'s website.';
  elseif ($n >= 15) $msg = 'Too many tries today. Please try again tomorrow.';
  else {
    @file_put_contents($tries, (string)($n + 1));
    $key = isset($_POST['k']) ? preg_replace('#\s+#', '', (string)$_POST['k']) : '';
    if ($key === '' || !preg_match($KEY_RE, $key)) $msg = "That doesn't look like a key. Copy the whole key from OpenRouteService and paste it again.";
    else {
      $w = works($key);
      if ($w === 'bad') $msg = "OpenRouteService says that key doesn't work. Copy it again from their page and paste the whole thing.";
      elseif ($w === 'busy') $msg = 'OpenRouteService is busy right now. Please try again in a minute.';
      elseif ($w !== 'ok') $msg = "I couldn't reach OpenRouteService just now. Please try again in a minute.";
      elseif (@file_put_contents($keyFile, $key, LOCK_EX) === false) $msg = "The key works, but I couldn't save it on the hosting. Tell Claude this message.";
      else { @chmod($keyFile, 0600); $on = true; $good = true; }
    }
    unset($key, $_POST['k']);
  }
}
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>Paw Trails setup | Biscuit the Camping Bulldog</title>
<style>
body{margin:0;background:#1A1712;color:#F1EDE1;font:17px/1.5 system-ui,sans-serif}
main{max-width:520px;margin:0 auto;padding:24px 18px}
h1{font-size:26px;color:#EFE0C4;margin:0 0 12px}
textarea{width:100%;box-sizing:border-box;min-height:120px;font:16px monospace;padding:12px;border-radius:10px;border:1px solid #C6A15B;background:#2A251D;color:#F1EDE1}
button{width:100%;margin-top:14px;padding:16px;border:0;border-radius:10px;background:#C41E5F;color:#fff;font:700 19px system-ui,sans-serif}
.ok{background:#3C5A46;border-radius:10px;padding:14px}.bad{background:#A8352A;border-radius:10px;padding:14px;margin-bottom:14px}
a{color:#E8C98A}
</style></head><body><main>
<h1>Biscuit's Paw Trails setup</h1>
<?php if ($on) { ?>
  <div class="ok"><?php echo $good ? '<b>Saved, and it works!</b> ' : ''; ?>Paw Trails is turned on. You can close this page and tell Claude.</div>
  <p><a href="/rv-route-planner">Open Paw Trails</a></p>
<?php } elseif ($closed) { ?>
  <p>This setup page is closed.</p>
<?php } else { ?>
  <?php if ($msg) echo '<div class="bad">' . htmlspecialchars($msg) . '</div>'; ?>
  <p>Paste your OpenRouteService key in the box, then tap Save. I'll check it works before saving it, and I never show it again.</p>
  <form method="post" autocomplete="off">
    <textarea name="k" aria-label="Your key" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" placeholder="Paste your key here"></textarea>
    <button type="submit">Save my key</button>
  </form>
<?php } ?>
</main></body></html>
