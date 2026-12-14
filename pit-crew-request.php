<?php
/**
 * Biscuit's Pit Crew: "Request an update" form handler (Dec 14, 2026, Campfire's request).
 * Takes a listing update or removal request from the Pit Crew page and emails it to
 * biscuit@biscuitthecampingbulldog.com only. It never changes any listing; a person
 * checks every change against the business's own website first.
 * Answers JSON: {"ok":true} or {"ok":false,"error":"..."}.
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

function pc_out($ok, $err = '') { echo json_encode($ok ? ['ok' => true] : ['ok' => false, 'error' => $err]); exit; }

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); pc_out(false, 'Please use the form on the Pit Crew page.'); }

// Only from Biscuit's own site.
$from = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
if ($from !== '' && !preg_match('#^https?://(www\.)?biscuitthecampingbulldog\.com(/|$)#i', $from) && !preg_match('#^https?://(127\.0\.0\.1|localhost)(:\d+)?(/|$)#', $from)) {
  http_response_code(403); pc_out(false, 'Please use the form on the Pit Crew page.');
}

function pc_field($k, $max) {
  $v = isset($_POST[$k]) ? (string)$_POST[$k] : '';
  $v = str_replace(["\r\n", "\r"], "\n", $v);
  $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v);
  $v = trim($v);
  if (function_exists('mb_substr')) $v = mb_substr($v, 0, $max); else $v = substr($v, 0, $max);
  return $v;
}
function pc_line($v) { return trim(preg_replace('/\s+/u', ' ', $v)); } // one line, no header tricks

// Spam traps: a hidden box people never fill, and a form filled in under 3 seconds.
if (pc_field('website_url', 200) !== '') pc_out(true);
$t = (int)pc_field('t', 20);
if ($t > 0 && (time() * 1000 - $t) < 3000) pc_out(false, 'That was quick! Please check the form and send it again.');

$kind     = pc_field('kind', 10) === 'remove' ? 'remove' : 'update';
$business = pc_line(pc_field('business', 150));
$listing  = pc_line(pc_field('listing', 200));
$cname    = pc_line(pc_field('contact_name', 100));
$email    = pc_line(pc_field('contact_email', 150));
$phone    = pc_line(pc_field('listing_phone', 40));
$changes  = pc_field('changes', 3000);
$works    = pc_field('works_here', 5) === 'yes';

if ($business === '') pc_out(false, 'Please type the business name.');
if ($cname === '') pc_out(false, 'Please type your name.');
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) pc_out(false, 'Please type an email address we can reply to.');
if ($kind === 'update' && $changes === '') pc_out(false, 'Please tell us what needs changing.');

// A few requests per hour from one connection is plenty.
$base = !empty($_SERVER['DOCUMENT_ROOT']) ? dirname(rtrim($_SERVER['DOCUMENT_ROOT'], '/')) : sys_get_temp_dir();
$dir = $base . '/pit-crew-requests';
if (!is_dir($dir)) @mkdir($dir, 0700, true);
if (!is_dir($dir) || !is_writable($dir)) { $dir = sys_get_temp_dir() . '/pit-crew-requests'; if (!is_dir($dir)) @mkdir($dir, 0700, true); }
$rf = $dir . '/' . md5('pc' . ($_SERVER['REMOTE_ADDR'] ?? '')) . '.txt';
$now = time(); $hits = [];
if (is_file($rf)) foreach (explode(',', (string)@file_get_contents($rf)) as $h) { $h = (int)$h; if ($h > $now - 3600) $hits[] = $h; }
if (count($hits) >= 5) pc_out(false, "You've sent several requests already. Please email biscuit@biscuitthecampingbulldog.com instead.");
$hits[] = $now; @file_put_contents($rf, implode(',', $hits), LOCK_EX);

$to = 'biscuit@biscuitthecampingbulldog.com';
$subject = 'Pit Crew ' . ($kind === 'remove' ? 'REMOVAL request: ' : 'update request: ') . $business;
if (preg_match('/[^\x20-\x7E]/', $subject)) $subject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

$body  = "A Pit Crew listing request came in from biscuitthecampingbulldog.com/rv-tech-finder.\n";
$body .= "Nothing on the website has changed. Check the business's own website before changing the listing.\n\n";
$body .= "Request: " . ($kind === 'remove' ? 'REMOVE this listing' : 'Update this listing') . "\n";
$body .= "Business name: $business\n";
if ($listing !== '' && $listing !== $business) $body .= "Listing they tapped: $listing\n";
$body .= "Phone on the listing: " . ($phone !== '' ? $phone : '(not given)') . "\n";
$body .= "Contact name: $cname\n";
$body .= "Contact email: $email\n";
$body .= "Works for this business: " . ($works ? 'Yes (they ticked the box)' : 'No (box not ticked)') . "\n\n";
$body .= ($kind === 'remove' ? "Reason / notes:\n" : "What needs changing:\n") . ($changes !== '' ? $changes : '(nothing typed)') . "\n\n";
$body .= "Sent " . gmdate('M j, Y g:i A') . " UTC.\n";

$headers  = "From: Biscuit's Pit Crew <pitcrew@biscuitthecampingbulldog.com>\r\n";
$headers .= "Reply-To: " . $email . "\r\n";
$headers .= "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
$headers .= "Content-Transfer-Encoding: 8bit\r\n";


$ok = @mail($to, $subject, $body, $headers, '-fpitcrew@biscuitthecampingbulldog.com');
if (!$ok) $ok = @mail($to, $subject, $body, $headers);
if (!$ok) pc_out(false, "Sorry, the form couldn't send just now. Please email biscuit@biscuitthecampingbulldog.com instead.");
pc_out(true);
