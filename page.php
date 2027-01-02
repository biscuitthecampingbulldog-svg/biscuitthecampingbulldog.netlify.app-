<?php
/* Biscuit the Camping Bulldog: per-page share previews (added 2026-10-02).
   Every page address is still served from index.html. This file only swaps in that
   page's own title, description, picture and address, so links shared on Facebook,
   Instagram, texts and search engines show the right preview for each page.
   To add a new page: add one line to $PAGES below, and add the address to .htaccess. */
$SITE = 'https://biscuitthecampingbulldog.com';
$NAME = 'Biscuit the Camping Bulldog';
$IMG  = $SITE . '/images/';
$PAGES = array(
  '/' => array("Biscuit the Camping Bulldog \u{2014} vet-first travel for every pet", "Emergency and regular vets in the US and Canada, pet-friendly campgrounds, a pet heat guide and honest RV gear reviews from Biscuit, a full-time RV service dog.", 'biscuit-hero-smokies.jpg'),
  '/gear' => array("Biscuit's Road-Tested Gear | Biscuit the Camping Bulldog", "The RV and pet gear Biscuit's family actually uses on the road, with discount codes from BLUETTI, Necto, RVLock, CRAVOT, Prime RV, Blu Tech and many more.", 'picks/pick-blu-tech.jpg'),
  '/vets' => array('Find a Vet Near You | Biscuit the Camping Bulldog', "Find emergency 24-hour vets, regular vets and pet-friendly campgrounds in all 50 states and Canada, checked by hand for RVers. Call or get directions fast.", 'biscuit-hero-smokies.jpg'),
  '/heat' => array('Pet Heat Safety Guide | Biscuit the Camping Bulldog', "How hot is too hot for your dog or cat? A temperature-by-temperature pet heat guide for RV travelers, plus how fast a parked car or camper heats up inside.", 'biscuit-about.jpg'),
  '/pet-papers' => array('Pet Travel Papers Checklist | Biscuit the Camping Bulldog', "Keep your pet's microchip, rabies and vet info on one offline card, plus a checklist for taking your dog into Canada and back to the U.S. Saved on your device.", 'biscuit-about-2.jpg'),
  '/reviews' => array('Gear Reviews | Biscuit the Camping Bulldog', "Honest, first-hand reviews of the RV and pet gear Biscuit uses every day, rated in pink paws: dog fence, water filter, temperature monitor and keyless lock.", 'review-fxw-fence-upright.jpg'),
  '/fxw-dog-fence-review' => array('FXW Dog Fence Review | Biscuit the Camping Bulldog', "Our FXW portable dog fence review: how it gives Biscuit her own yard at every campground, the 10 minute setup, what we like and what to know before you buy.", 'review-fxw-fence-upright.jpg'),
  '/blu-tech-review' => array('Blu Technology Review | Biscuit the Camping Bulldog', 'The leak alarm, water filter and softener that keep our camper water clean and our floor dry: what each one does and why we use it, with a video from Biscuit.', 'picks/pick-blu-tech.jpg'),
  '/necto-temperature-monitor-review' => array('Necto Temperature Monitor Review | Biscuit the Camping Bulldog', 'Why Biscuit stays home safely in the camper: the Necto cell-connected temperature monitor, 2 years of monitoring included, alerts straight to our phones.', 'picks/pick-necto.jpg'),
  '/rvlock-keyless-entry-review' => array('RVLock Keyless Door Lock Review | Biscuit the Camping Bulldog', 'Our RVLock keyless RV door lock review: unlock the camper from a keychain remote, no fumbling for keys with full hands. 5 paws, plus a November 2026 update.', 'picks/pick-rvlock-2.jpg'),
  '/blu-waterstop-review' => array('Blu Technology WATERSTOP Review | Biscuit the Camping Bulldog', 'A blown water pump seal, a tiny leak puck and an automatic shut-off: why the Blu Technology WATERSTOP kept our RV underbelly dry. Specs, setup and 5 paws.', 'picks/pick-blu-tech.jpg'),
  '/govee-vs-blu-waterstop' => array('Why We Swapped Our Govee Leak Alarm for the Blu WATERSTOP | Biscuit the Camping Bulldog', "Our Govee leak alarm could sound off, but it couldn't stop the water. Here's why we swapped it for the Blu Technology WATERSTOP automatic shut-off in our RV.", 'picks/pick-blu-tech.jpg'),
  '/victron-battery-monitor-review' => array('Victron Battery Monitor Review | Biscuit the Camping Bulldog', 'How the Victron BMV-712 Smart battery monitor showed us our battery during 6 days off-grid at Raystown Lake with no solar coming in. Specs and 5 paws.', 'reviews/victron-battery-bay-new-camper.jpg'),
  '/prime-rv-tank-treatment-review' => array('Prime RV Tank Treatment Review | Biscuit the Camping Bulldog', 'Blue tablets left our RV gray tank smelling. Liquified (now Prime RV) tank treatment fixed it in two tankfuls. What we use, prices and 5 paws from Biscuit.', 'picks/pick-prime-rv-2.jpg'),
  '/prime-rv-gravity-sewer-hose-review' => array('Prime RV Gravity Sewer Hose Review | Biscuit the Camping Bulldog', "We heard about Prime RV's Gravity sewer hose at the RV show. It's a tough 24 mil hose that doesn't crush or crack, and we use all 20 feet. Specs and 5 paws.", 'reviews/prime-rv-gravity-hose-kit.jpg'),
  '/shop' => array('Shop What We Use | Biscuit the Camping Bulldog', "Over 85 things our full-time RV family actually bought and uses, from dog gear, solar and RV parts to plumbing, camp kitchen and campsite favorites on Amazon.", 'biscuit-hero-smokies.jpg'),
  '/gift-guide' => array("Biscuit's Christmas Gift Guide | Biscuit the Camping Bulldog", "Biscuit's Christmas gift guide for campers and their dogs: stocking stuffers, great gifts and splurges, picked by a full-time RV bulldog and her family.", 'biscuit-hero-smokies.jpg'),
  '/cold' => array('Pet Cold Weather Guide | Biscuit the Camping Bulldog', "How cold is too cold for your dog? A temperature-by-temperature guide for RVers with pets, plus keeping the camper warm, paw care and antifreeze safety.", 'biscuit-hero-smokies.jpg'),
  '/spring' => array('Spring Pet Safety Guide | Biscuit the Camping Bulldog', "Spring pet safety for RV travelers: tick checks and removal, mud and puddles, pollen allergies, snakes and busy campgrounds, plus the gear Biscuit uses.", 'biscuit-hero-smokies.jpg'),
  '/fall' => array('Fall Pet Safety Guide | Biscuit the Camping Bulldog', "Fall pet safety for RV travelers: bright colors in hunting season, mouse bait dangers as campers close up, shorter days, cooler nights and the gear that helps.", 'biscuit-hero-smokies.jpg'),
  '/winter-kit' => array('Biscuit\'s Winter Kit: Cold-Weather RV Gear | Biscuit the Camping Bulldog', "Biscuit's Winter Kit: Xtreme Heaters that keep our RV pipes from freezing, our Veritas Starlink Mini Mount, the Peakdo battery we use, and Prime RV tank care.", 'picks/pick-veritas-mini-mount.jpg'),
  '/winter-rv-gear-for-dogs' => array('Winter RV Gear for Dogs: 5 Things We Actually Use | Biscuit the Camping Bulldog', "Winter RV gear for dogs we really use: a pet temperature monitor, dog sweaters, a heated water hose, a leak shut-off and a smart battery monitor for winter.", 'picks/pick-necto.jpg'),
  '/campground-pet-rules' => array('Campground Pet Rules: Will They Take My Dog? | Biscuit the Camping Bulldog', "Will the campground take my dog? Breed lists, weight limits, pet counts and leaving pets in the RV, plus the questions to ask an RV park before you book.", 'adv-service-dog-biscuit.jpg'),
  '/vet-ready-rv-towns' => array('Vet-Ready RV Towns: Nearest 24-Hour Vet | Biscuit the Camping Bulldog', 'How far is the nearest 24-hour emergency vet? 77 popular RV towns ranked by distance to an open-24/7 vet, with phone numbers, from Biscuit\'s vet finder.', 'biscuit-hero-smokies.jpg'),
  '/national-parks-with-dogs' => array('National Parks with Your Dog: Where Dogs Can Go | Biscuit the Camping Bulldog', 'Where dogs can go in 15 national parks: trails, campgrounds, leash rules and B.A.R.K. Ranger, read on each park\'s own pet page, plus the closest emergency vet.', 'biscuit-about-2.jpg'),
  '/rving-with-a-cat' => array('RVing with a Cat: Litter Box, Escapes and Travel Days | Biscuit the Camping Bulldog', 'Taking your cat RVing: where the litter box goes, stopping escapes at the camper door, safe travel days, harness training, and what to do if your cat gets out.', 'biscuit-about-2.jpg'),
  '/crossing-the-border-with-pets' => array('Crossing the Border with Pets | Biscuit the Camping Bulldog', "Taking a dog or cat into Canada or Mexico by RV and back home: rabies papers, Mexico's 2026 screwworm certificates, the CDC Dog Import Form and a checklist.", 'biscuit-hero-smokies.jpg'),
  '/pet-weather-safety' => array('Pet Weather Safety in an RV | Biscuit the Camping Bulldog', "Pet weather safety for RVers, season by season: storms and thunder fear, tornadoes, flash floods, wildfire smoke, heat, cold, and when to call a vet right away.", 'biscuit-hero-smokies.jpg'),
  '/leaving-pet-in-rv' => array('Leaving Your Pet in the RV | Biscuit the Camping Bulldog', "How to leave your dog or cat in the RV safely: a before-you-leave checklist, a plan if campground power goes out, and what to look for in a temp monitor.", 'biscuit-hero-smokies.jpg'),
  '/start-here' => array('Start Here: Your First RV Trip with a Pet | Biscuit the Camping Bulldog', "New to RVing with a dog or cat? Biscuit's five steps, in order: pet papers, a first-aid kit, a packing list, heat and cold safety, and finding the closest vet.", 'start-here-biscuit-nap-2026.jpg'),
  '/checklist' => array('Pet Camping & RV Packing Checklist | Biscuit the Camping Bulldog', "A free packing checklist for camping and RVing with your dog or cat: papers, food, first aid, walks and safety in the rig. Read it online or print it, no email.", 'biscuit-hero-smokies.jpg'),
  '/pet-first-aid-kit' => array('RV Pet First-Aid Kit Checklist | Biscuit the Camping Bulldog', "What goes in an RV pet first-aid kit: a printable checklist for dogs and cats, when to use each item, and who to call, from vets to the pet poison hotlines.", 'biscuit-hero-smokies.jpg'),
  '/stories' => array("Biscuit's Stories | Biscuit the Camping Bulldog", 'Stories from the road with Biscuit, an English Bulldog service dog living full-time in an RV in the Great Smoky Mountains of Tennessee with her mama and daddy.', 'adv-service-dog-biscuit.jpg'),
  '/gatlinburg-christmas-parade' => array('My First Gatlinburg Christmas Parade | Biscuit the Camping Bulldog', "Biscuit's first Gatlinburg Christmas parade: lights on every light post, snowmen all over town, scary sirens at the start, great bands and lots of new friends.", 'adv-service-dog-biscuit.jpg'),
  '/why-i-switched-to-the-farmers-dog' => array("Why I Switched to The Farmer's Dog | Biscuit the Camping Bulldog", "Biscuit tells how she switched to The Farmer's Dog fresh food: a pack with her name on it, the long wait for dinner and a licked-clean bowl. Plus Instant Fresh.", 'story-farmers-dog-clean-bowl-2026.jpg'),
  '/first-major-camping-trip' => array('My First Major Camping Trip | Biscuit the Camping Bulldog', "Biscuit's first major camping trip: a four-month-old puppy going from Pennsylvania to Anchor Down RV Resort on Douglas Lake, Tennessee, in April 2025.", 'story-first-trip-lake-2025.jpg'),
  '/too-many-buttons-new-camper' => array('Too Many Buttons | Biscuit the Camping Bulldog', "Biscuit watches mama and daddy learn the new camper: a new fireplace, water heater, thermostats and lots of touch buttons, while she supervises from her bed.", 'story-fireplace-nap-2026.jpg'),
  '/goodbye-old-camper' => array('Goodbye, Old Camper | Biscuit the Camping Bulldog', "Biscuit says goodbye to her old camper: recliner cuddles with daddy, a Christmas bear in Cades Cove, one last sniff of every corner, and a new chapter ahead.", 'adv-roadtrip.jpg'),
  '/my-nose-knows-service-dog' => array('My Nose Knows: What This Service Dog Actually Does | Biscuit the Camping Bulldog', "People see the vest and think I'm playing dress-up. I am not. What a diabetic alert service dog actually does on the road and at home, told by Biscuit herself.", 'adv-service-dog-biscuit.jpg'),
  '/about' => array('About Biscuit | Biscuit the Camping Bulldog', "Meet Biscuit, an English Bulldog service dog who lives full-time in an RV in the Great Smoky Mountains with her mama Denise and daddy Jeffrey. Big heart!", 'adv-roadtrip.jpg'),
  '/install' => array("Get Biscuit's App | Biscuit the Camping Bulldog", "Add Biscuit's free app to your phone's home screen. It opens to her home page with the 24-hour vet button on top, and the vet list works with no signal.", 'biscuit-hero-smokies.jpg'),
  '/pack-photo-wall' => array("The Pack Photo Wall | Biscuit the Camping Bulldog", "Pets on the road from Biscuit's Pack: RVers and campers who travel with their dogs, cats and other pets. Email a photo of your pet to be on the wall.", 'biscuit-about.jpg'),
  '/qr' => array("Biscuit's QR Codes | Biscuit the Camping Bulldog", "Scan Biscuit the Camping Bulldog's QR codes to open her website, her Facebook page and The Pack, her Facebook group for RVers who travel with dogs and pets.", 'biscuit-hero-smokies.jpg'),
  '/giveaway' => array("Win a Veritas Starlink Mini Mount | Biscuit the Camping Bulldog", "Enter Biscuit's giveaway to win a Veritas Starlink Mini Mount, prize sponsored by Veritas. Entries Jan 12 to Mar 13, 2027. No purchase necessary. U.S. residents.", 'biscuit-hero-smokies.jpg'),
  '/terms' => array('Terms of Use | Biscuit the Camping Bulldog', "Terms of use and copyright for biscuitthecampingbulldog.com, the vet-first pet travel website from Biscuit, an English Bulldog service dog living in an RV.", 'biscuit-hero-smokies.jpg'),
  '/privacy-policy' => array('Privacy Policy | Biscuit the Camping Bulldog', "How biscuitthecampingbulldog.com uses visit counts, Pack emails, location and partner links, in plain words. No accounts, and we never sell your information.", 'biscuit-hero-smokies.jpg')
);
$uri = parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
$path = rtrim($uri, '/');
if ($path === '' || $path === '/index.html') $path = '/';
if ($path === '/page.php') $path = isset($_GET['p']) ? rtrim($_GET['p'], '/') : '/';
if ($path === '') $path = '/';
/* Veritas Mini Mount giveaway (added 2026-12-18): /giveaway shows from Jan 5, 2027 ET. Before that it goes home,
   except a private preview with ?gwpreview=1 (kept out of search). index.html follows the same dates. */
$GW_PREVIEW = ($path === '/giveaway' && isset($_GET['gwpreview']) && $_GET['gwpreview'] === '1');
if ($path === '/giveaway' && time() < strtotime('2027-01-05T00:00:00-05:00') && !$GW_PREVIEW) {
  header('Cache-Control: no-cache, no-store, must-revalidate');
  header('Location: /', true, 302);
  exit;
}
/* One page per state for search engines (added 2026-10-26): /vets/tennessee, /vets/new-york ...
   Each gets its own title, description and address, plus a list of that state's vets and
   campgrounds (read straight from vet-data.js, so new areas show up by themselves). */
$STATES = array('AL'=>'Alabama','AK'=>'Alaska','AZ'=>'Arizona','AR'=>'Arkansas','CA'=>'California','CO'=>'Colorado','CT'=>'Connecticut','DE'=>'Delaware','FL'=>'Florida','GA'=>'Georgia','HI'=>'Hawaii','ID'=>'Idaho','IL'=>'Illinois','IN'=>'Indiana','IA'=>'Iowa','KS'=>'Kansas','KY'=>'Kentucky','LA'=>'Louisiana','ME'=>'Maine','MD'=>'Maryland','MA'=>'Massachusetts','MI'=>'Michigan','MN'=>'Minnesota','MS'=>'Mississippi','MO'=>'Missouri','MT'=>'Montana','NE'=>'Nebraska','NV'=>'Nevada','NH'=>'New Hampshire','NJ'=>'New Jersey','NM'=>'New Mexico','NY'=>'New York','NC'=>'North Carolina','ND'=>'North Dakota','OH'=>'Ohio','OK'=>'Oklahoma','OR'=>'Oregon','PA'=>'Pennsylvania','RI'=>'Rhode Island','SC'=>'South Carolina','SD'=>'South Dakota','TN'=>'Tennessee','TX'=>'Texas','UT'=>'Utah','VT'=>'Vermont','VA'=>'Virginia','WA'=>'Washington','WV'=>'West Virginia','WI'=>'Wisconsin','WY'=>'Wyoming','BC'=>'British Columbia','YT'=>'Yukon','AB'=>'Alberta','SK'=>'Saskatchewan','MB'=>'Manitoba','ON'=>'Ontario','QC'=>'Quebec','NB'=>'New Brunswick','NS'=>'Nova Scotia','PE'=>'Prince Edward Island','NL'=>'Newfoundland and Labrador'); /* Canadian provinces added 2026-12-05 */
$STATE_KEY = '';
$AREA = ''; $AREA_SLUG = '';
if (preg_match('#^/vets/([a-z-]+)(?:/([a-z0-9-]+))?$#', $path, $sm)) {
  foreach ($STATES as $k => $nm) {
    if (trim(preg_replace('/[^a-z]+/', '-', strtolower($nm)), '-') === $sm[1]) { $STATE_KEY = $k; break; }
  }
  if ($STATE_KEY === '') { $path = '/vets'; }
  elseif (!empty($sm[2])) { $AREA_SLUG = $sm[2]; }
}
/* Merged duplicate RV areas (2026-12-06): old area addresses go to the area that now holds all their vets. */
$MOVED_AREAS = array('alaska/denali' => 'denali-park', 'arkansas/near-little-rock' => 'little-rock', 'colorado/gunnison' => 'gunnison-crested-butte', 'hawaii/honolulu' => 'honolulu-oahu', 'hawaii/oahu' => 'honolulu-oahu', 'idaho/sun-valley' => 'sun-valley-ketchum', 'louisiana/lafayette' => 'lafayette-cajun-country', 'montana/glacier-national-park-whitefish' => 'kalispell-glacier-national-park-whitefish', 'montana/bozeman-big-sky-west-yellowstone' => 'bozeman', 'south-dakota/custer' => 'custer-southern-black-hills');
if ($STATE_KEY !== '' && $AREA_SLUG !== '' && isset($MOVED_AREAS[$sm[1] . '/' . $AREA_SLUG])) {
  $qs = isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';
  header('Location: /vets/' . $sm[1] . '/' . $MOVED_AREAS[$sm[1] . '/' . $AREA_SLUG] . $qs, true, 301);
  exit;
}
/* One page per RV area (added 2026-11-03): /vets/florida/stuart-jupiter. The area part is the
   area's label without its ", ST" ending. index.html uses the same rule (areaSlug). */
function biscuit_area_slug($label) {
  return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(strtr(preg_replace('/,\s*[A-Z]{2}$/', '', $label), array('à'=>'a','â'=>'a','ä'=>'a','ç'=>'c','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','î'=>'i','ï'=>'i','ô'=>'o','ö'=>'o','ù'=>'u','û'=>'u','ü'=>'u','ÿ'=>'y','À'=>'A','Â'=>'A','Ç'=>'C','É'=>'E','È'=>'E','Ê'=>'E','Î'=>'I','Ô'=>'O','Û'=>'U')))), '-'); /* French accents folded (2026-12-05) */
}
/* Every area label in one state, as slug => label (read from vet-data.js). */
function biscuit_state_areas($key) {
  $js = @file_get_contents(__DIR__ . '/vet-data.js');
  $out = array();
  if ($js === false) return $out;
  $js = str_replace("\r\n", "\n", $js);
  foreach (explode("\nCAMPS: {", $js, 2) as $part) {
    if (preg_match('#\n' . $key . ': \[\n(.*?)\n\]#s', $part, $m)) {
      if (preg_match_all("#\bcity: '((?:\\\\.|[^'\\\\])*)'#", $m[1], $cm)) foreach ($cm[1] as $c) { $c = stripslashes($c); $out[biscuit_area_slug($c)] = $c; }
    }
  }
  ksort($out);
  return $out;
}
/* Pull one state's listings out of vet-data.js (one listing per line). With $city, only that area's. */
function biscuit_state_listings($key, $city = '') {
  $js = @file_get_contents(__DIR__ . '/vet-data.js');
  if ($js === false) return array(array(), array());
  $js = str_replace("\r\n", "\n", $js);
  $parts = explode("\nCAMPS: {", $js, 2);
  $out = array();
  foreach ($parts as $part) {
    $list = array();
    if (preg_match('#\n' . $key . ': \[\n(.*?)\n\]#s', $part, $m)) {
      foreach (explode("\n", $m[1]) as $line) {
        $row = array();
        foreach (array('name', 'where', 'city', 'phone', 'tag', 'note', 'pets') as $f) {
          if (preg_match("#\b$f: '((?:\\\\.|[^'\\\\])*)'#", $line, $fm)) $row[$f] = stripslashes($fm[1]);
        }
        if ($city !== '' && (!isset($row['city']) || $row['city'] !== $city)) continue;
        $ph = preg_replace('/[^0-9]/', '', isset($row['phone']) ? $row['phone'] : '');
        if (isset($row['tag']) && $row['tag'] === 'National Park') $ph = ''; /* park campgrounds share one phone line; keep them apart by name (2026-12-15) */
        if (!empty($row['name'])) $list[strtolower($ph ?: $row['name'])] = $row;
      }
    }
    $out[] = array_values($list);
  }
  return array(isset($out[0]) ? $out[0] : array(), isset($out[1]) ? $out[1] : array());
}
$STATE_AREAS = array();
if ($STATE_KEY !== '') {
  $STATE_AREAS = biscuit_state_areas($STATE_KEY);
  $stPath = '/vets/' . trim(preg_replace('/[^a-z]+/', '-', strtolower($STATES[$STATE_KEY])), '-');
  if ($AREA_SLUG !== '') {
    if (isset($STATE_AREAS[$AREA_SLUG])) { $AREA = $STATE_AREAS[$AREA_SLUG]; }
    else { $path = $stPath; $AREA_SLUG = ''; } /* unknown area: show the state page */
  }
}
if ($STATE_KEY !== '') {
  $nm = $STATES[$STATE_KEY];
  list($SV, $SC) = biscuit_state_listings($STATE_KEY, $AREA);
  $er = 0; foreach ($SV as $v) { if (isset($v['tag']) && ($v['tag'] === 'Open 24/7' || $v['tag'] === 'Emergency')) $er++; }
  if ($AREA !== '') {
    $an = preg_replace('/,\s*[A-Z]{2}$/', '', $AREA);
    $d = "Vets near $an, $nm for RV travelers: " . ($er ? "$er emergency vet" . ($er > 1 ? 's' : '') . ', ' : '') . (count($SV) - $er) . ' regular vet' . (count($SV) - $er === 1 ? '' : 's') . ' and ' . count($SC) . ' pet-friendly campground' . (count($SC) === 1 ? '' : 's') . ', checked by hand. Call or get directions in one tap.';
    /* Keep Google's summary at 160 characters or less so it isn't cut off (11/20/26). */
    /* An area with campgrounds only (like a national park): don't say "0 regular vets" (2026-12-15). */
    /* Kauai (2026-12-30): no public campground allows pets or RVs, so the summary says that instead of "0 pet-friendly campgrounds". */
    if (count($SC) === 0 && $STATE_KEY === 'HI' && stripos($AREA, 'Kauai') !== false) $d = "Vets near $an, $nm: " . count($SV) . ' regular vet' . (count($SV) === 1 ? '' : 's') . ", checked by hand. Kauai's public campgrounds don't allow pets or RVs, so plan a pet-friendly rental.";
    if (count($SV) === 0 && count($SC) > 0) $d = count($SC) . ' pet-friendly campground' . (count($SC) === 1 ? '' : 's') . " near $an, $nm, checked by hand for RV travelers, plus the nearest vets in Biscuit's directory. Call or get directions in one tap.";
    if (strlen($d) > 160) $d = str_replace(' Call or get directions in one tap.', '', $d);
    if (strlen($d) > 160) $d = str_replace(' for RV travelers:', ':', $d);
    $PAGES[$path] = array("Vets & Pet-Friendly Campgrounds near $AREA | Biscuit the Camping Bulldog", $d, 'biscuit-hero-smokies.jpg');
  } else {
    $d = "$er emergency (24-hour) vets, " . (count($SV) - $er) . " regular vets and " . count($SC) . " pet-friendly campgrounds and " . (in_array($STATE_KEY, array('BC','YT','AB','SK','MB','ON','QC','NB','NS','PE','NL')) ? 'provincial' : 'state') . " parks in $nm, checked by hand for RVers. Call or get directions in one tap.";
    /* Keep Google's summary at 160 characters or less so it isn't cut off (11/20/26). */
    if (strlen($d) > 160) $d = str_replace(' Call or get directions in one tap.', '', $d);
    if (strlen($d) > 160) $d = str_replace(' for RV travelers.', '.', $d);
    /* Too short for Google's 150-160 range? Add a short true line that fits (12/04/26). */
    foreach (array(' Free to use, no sign-up.', ' Free, no sign-up.', ' Free to use.') as $add) { if (strlen($d) < 150 && strlen($d . $add) <= 160) { $d .= $add; break; } }
    $PAGES[$path] = array("$nm Vets & Pet-Friendly Campgrounds | Biscuit the Camping Bulldog", $d, 'biscuit-hero-smokies.jpg');
  }
}
/* Vet directory "last updated" date, read from the vet-data.js?v=YYYYMMDD version in index.html (added 2026-12-04). */
$VET_UPDATED = '';
$VET_SRC = '';
$ix = @file_get_contents(__DIR__ . '/index.html');
if ($ix !== false && preg_match("#'(vet-data\.js\?v=(20\d{2})(\d{2})(\d{2})[a-z0-9]*)'#", $ix, $vm)) {
  $VET_SRC = $vm[1];
  $VET_UPDATED = date('F j, Y', mktime(12, 0, 0, (int)$vm[3], (int)$vm[4], (int)$vm[2]));
}
unset($ix);
/* The closest other RV areas to one area, in any state, by straight-line miles (added 2026-12-04). */
function biscuit_nearby_areas($label, $max = 6, $within = 150) {
  global $STATES;
  $js = @file_get_contents(__DIR__ . '/vet-data.js');
  if ($js === false) return array();
  /* An area's spot is the middle of its campgrounds (its vets can be far away); areas with no campground use their vets. */
  $pts = array();
  $parts = explode("\nCAMPS: {", str_replace("\r\n", "\n", $js), 2);
  foreach (array_reverse($parts) as $part) {
    $seen = array();
    if (preg_match_all("#\bcity: '((?:\\\\.|[^'\\\\])*)'.*?\blat: (-?[0-9.]+), lng: (-?[0-9.]+)#", $part, $mm, PREG_SET_ORDER)) {
      foreach ($mm as $x) {
        $c = stripslashes($x[1]);
        if (isset($pts[$c]) && !isset($seen[$c])) continue;
        $seen[$c] = 1;
        if (!isset($pts[$c])) $pts[$c] = array(0, 0, 0);
        $pts[$c][0] += (float)$x[2]; $pts[$c][1] += (float)$x[3]; $pts[$c][2]++;
      }
    }
  }
  if (!isset($pts[$label])) return array();
  $la = $pts[$label][0] / $pts[$label][2]; $lo = $pts[$label][1] / $pts[$label][2];
  $out = array();
  foreach ($pts as $c => $v) {
    if ($c === $label || !preg_match('/,\s*([A-Z]{2})$/', $c, $st) || !isset($STATES[$st[1]])) continue;
    $b = $v[0] / $v[2]; $g = $v[1] / $v[2];
    $dl = deg2rad($b - $la); $dg = deg2rad($g - $lo);
    $h = sin($dl / 2) * sin($dl / 2) + cos(deg2rad($la)) * cos(deg2rad($b)) * sin($dg / 2) * sin($dg / 2);
    $mi = 3959 * 2 * atan2(sqrt($h), sqrt(1 - $h));
    if ($mi > $within || $mi < 1) continue; /* under a mile apart = same listings under another name */
    $out[] = array('label' => $c, 'miles' => (int)round($mi), 'url' => '/vets/' . trim(preg_replace('/[^a-z]+/', '-', strtolower($STATES[$st[1]])), '-') . '/' . biscuit_area_slug($c));
  }
  usort($out, function ($a, $b) { return $a['miles'] - $b['miles']; });
  return array_slice($out, 0, $max);
}
/* Pull one page's visible words out of index.html as plain HTML for the crawler version (added 2026-11-09). */
function biscuit_page_text($html, $flag) {
  $start = strpos($html, '<sc-if value="{{ ' . $flag . ' }}"');
  if ($start === false) return '';
  $depth = 0; $end = false;
  if (!preg_match_all('#<sc-if\b|</sc-if>#', $html, $m, PREG_OFFSET_CAPTURE, $start)) return '';
  foreach ($m[0] as $hit) {
    $depth += ($hit[0] === '<sc-if') ? 1 : -1;
    if ($depth === 0) { $end = $hit[1]; break; }
  }
  if ($end === false) return '';
  $b = substr($html, $start, $end - $start);
  $b = preg_replace('#^<sc-if[^>]*>#', '', $b);
  $now = time();
  $on = array(
    'hhSaleOn' => $now < strtotime('2027-01-13T00:00:00-05:00'),
    'hhSaleOff' => $now >= strtotime('2027-01-13T00:00:00-05:00'),
    'giftBoxOn' => $now < strtotime('2026-12-26T00:00:00-05:00'),
  );
  /* "Reviewed by a vet" (idea 12): same list as window.BISCUIT_VET_REVIEW in index.html. Shown only when that page has a name AND a date. */
  $vr = array('name' => '', 'date' => '');
  if (preg_match('#window\.BISCUIT_VET_REVIEW = (\{.*?\});#', $html, $vm)) {
    $all = json_decode($vm[1], true);
    $key = lcfirst(substr($flag, 2));
    if (is_array($all) && isset($all[$key]) && is_array($all[$key])) {
      $vr['name'] = trim((string)(isset($all[$key]['name']) ? $all[$key]['name'] : ''));
      $vr['date'] = trim((string)(isset($all[$key]['date']) ? $all[$key]['date'] : ''));
    }
  }
  $on['vetRevOn'] = ($vr['name'] !== '' && $vr['date'] !== '');
  for ($i = 0; $i < 40; $i++) {
    $n = preg_replace('#<sc-for\b[^>]*>(?:(?!<sc-for\b).)*?</sc-for>#s', '', $b);
    $n = preg_replace_callback('#<sc-if value="\{\{ ([^}]*) \}\}"[^>]*>((?:(?!<sc-if\b).)*?)</sc-if>#s', function ($x) use ($on) {
      return !empty($on[$x[1]]) ? $x[2] : '';
    }, $n);
    if ($n === $b) break;
    $b = $n;
  }
  $b = preg_replace('#<(script|style|svg|button|select|textarea|label|iframe|video|noscript)\b.*?</\1>#is', ' ', $b);
  $b = preg_replace('#<(input|img|source|hr)\b[^>]*>#i', ' ', $b);
  if (!empty($on['vetRevOn'])) $b = str_replace(array('{{ vetRevName }}', '{{ vetRevDate }}'), array(htmlspecialchars($vr['name']), htmlspecialchars($vr['date'])), $b);
  $b = preg_replace('#\{\{[^}]*\}\}#', '', $b);
  $b = preg_replace_callback('#<(/?)([a-zA-Z][a-zA-Z0-9-]*)\b([^>]*)>#', function ($x) {
    $t = strtolower($x[2]); $close = $x[1] === '/';
    if ($t === 'h1') $t = 'h2';
    if (in_array($t, array('h2', 'h3', 'h4', 'p', 'ul', 'ol', 'li', 'strong', 'em', 'table', 'tr', 'td', 'th'), true)) return '<' . ($close ? '/' : '') . $t . '>';
    if ($t === 'br') return '<br>';
    if ($t === 'a') {
      if ($close) return '</a>';
      $h = preg_match('#\shref="([^"]*)"#', $x[3], $hm) ? $hm[1] : '';
      $r = preg_match('#\srel="([^"]*)"#', $x[3], $rm) ? ' rel="' . $rm[1] . '"' : '';
      if ($h === '' || $h[0] === '#') return '<a>';
      return '<a href="' . $h . '"' . $r . '>';
    }
    if ($t === 'div' || $t === 'section' || $t === 'article') return "\n<br>";
    return ' ';
  }, $b);
  $b = preg_replace('#<a>(.*?)</a>#s', '$1', $b);
  $b = preg_replace('#[ \t]+#', ' ', $b);
  $b = preg_replace('#(\s*<br>\s*)+#', '<br>', $b);
  $b = preg_replace('#<(p|li|h2|h3|h4|strong|em)>\s*(<br>\s*)*</\1>#', '', $b);
  $b = preg_replace('#\s*\n\s*#', "\n", $b);
  return trim(preg_replace('#^(<br>)+|(<br>)+$#', '', trim($b)));
}
$html = @file_get_contents(__DIR__ . '/index.html');
if ($html === false) { http_response_code(500); exit('Site file missing.'); }
if (isset($PAGES[$path])) {
  $p = $PAGES[$path];
  $e = function ($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); };
  $title = $e($p[0]); $desc = $e($p[1]); $img = $e($IMG . $p[2]); $url = $e($SITE . ($path === '/' ? '/' : $path));
  $set = function ($html, $attr, $key, $val) {
    $re = '#(<meta\s+' . $attr . '="' . preg_quote($key, '#') . '"\s+content=")[^"]*(")#';
    return preg_replace_callback($re, function ($m) use ($val) { return $m[1] . $val . $m[2]; }, $html, 1);
  };
  $html = preg_replace_callback('#<title>.*?</title>#s', function ($m) use ($title) { return '<title>' . $title . '</title>'; }, $html, 1);
  $html = $set($html, 'name', 'description', $desc);
  $ogType = ($path === '/my-nose-knows-service-dog' || $path === '/goodbye-old-camper' || $path === '/too-many-buttons-new-camper' || $path === '/gatlinburg-christmas-parade' || $path === '/first-major-camping-trip' || $path === '/why-i-switched-to-the-farmers-dog' || $path === '/fxw-dog-fence-review' || $path === '/blu-tech-review' || $path === '/necto-temperature-monitor-review' || $path === '/rvlock-keyless-entry-review' || $path === '/victron-battery-monitor-review' || $path === '/blu-waterstop-review' || $path === '/govee-vs-blu-waterstop' || $path === '/prime-rv-tank-treatment-review' || $path === '/prime-rv-gravity-sewer-hose-review' || $path === '/winter-rv-gear-for-dogs' || $path === '/winter-kit') ? 'article' : 'website';
  $html = $set($html, 'property', 'og:type', $ogType);
  $html = $set($html, 'property', 'og:title', $title);
  $html = $set($html, 'property', 'og:description', $desc);
  $html = $set($html, 'property', 'og:image', $img);
  $html = $set($html, 'property', 'og:url', $url);
  $html = $set($html, 'name', 'twitter:title', $title);
  $html = $set($html, 'name', 'twitter:description', $desc);
  $html = $set($html, 'name', 'twitter:image', $img);
  $head = "\n<title>$title</title>\n<link rel=\"canonical\" href=\"$url\">\n<meta name=\"description\" content=\"$desc\">\n"
    . "<meta property=\"og:type\" content=\"" . ($path === '/my-nose-knows-service-dog' || $path === '/goodbye-old-camper' || $path === '/too-many-buttons-new-camper' || $path === '/gatlinburg-christmas-parade' || $path === '/first-major-camping-trip' || $path === '/why-i-switched-to-the-farmers-dog' || $path === '/goodbye-old-camper' || $path === '/too-many-buttons-new-camper' || $path === '/gatlinburg-christmas-parade' || $path === '/first-major-camping-trip' || $path === '/why-i-switched-to-the-farmers-dog' || $path === '/fxw-dog-fence-review' || $path === '/blu-tech-review' || $path === '/necto-temperature-monitor-review' || $path === '/rvlock-keyless-entry-review' || $path === '/victron-battery-monitor-review' || $path === '/blu-waterstop-review' || $path === '/govee-vs-blu-waterstop' || $path === '/prime-rv-tank-treatment-review' || $path === '/prime-rv-gravity-sewer-hose-review' || $path === '/winter-rv-gear-for-dogs' || $path === '/winter-kit' ? 'article' : 'website') . "\">\n"
    . "<meta property=\"og:site_name\" content=\"$NAME\">\n<meta property=\"og:title\" content=\"$title\">\n<meta property=\"og:description\" content=\"$desc\">\n"
    . "<meta property=\"og:image\" content=\"$img\">\n<meta property=\"og:url\" content=\"$url\">\n"
    . "<meta name=\"twitter:card\" content=\"summary_large_image\">\n<meta name=\"twitter:title\" content=\"$title\">\n<meta name=\"twitter:description\" content=\"$desc\">\n<meta name=\"twitter:image\" content=\"$img\">\n";
  if ($path === '/giveaway' && $GW_PREVIEW && time() < strtotime('2027-01-05T00:00:00-05:00')) $head .= "<meta name=\"robots\" content=\"noindex, nofollow\">\n";
  $html = preg_replace_callback('#<head><meta charset="utf-8">\s*#i', function ($m) use ($head) { return '<head>' . $head; }, $html, 1);
}
/* Review and story schema written into the page itself, so search engines and AI tools see it without running JavaScript (added 2026-10-06).
   Keep this in sync with window.BISCUIT_REVIEW_SCHEMA in index.html. */
$LD = array();
$LD['/my-nose-knows-service-dog'] = <<<'JSON'
{"@context":"https://schema.org","@type":"BlogPosting","headline":"My Nose Knows: What This Service Dog Actually Does","url":"https://biscuitthecampingbulldog.com/my-nose-knows-service-dog","datePublished":"2026-09-28","image":"https://biscuitthecampingbulldog.com/images/adv-service-dog-biscuit.jpg","author":{"@type":"Organization","name":"Biscuit the Camping Bulldog"},"publisher":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"}}
JSON;
$LD['/gatlinburg-christmas-parade'] = <<<'JSON'
{"@context":"https://schema.org","@type":"BlogPosting","headline":"My First Gatlinburg Christmas Parade","url":"https://biscuitthecampingbulldog.com/gatlinburg-christmas-parade","datePublished":"2026-12-08","image":"https://biscuitthecampingbulldog.com/images/adv-service-dog-biscuit.jpg","author":{"@type":"Organization","name":"Biscuit the Camping Bulldog"},"publisher":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"}}
JSON;
$LD['/why-i-switched-to-the-farmers-dog'] = <<<'JSON'
{"@context":"https://schema.org","@type":"BlogPosting","headline":"Dinner Has My Name on It: Why I Switched to The Farmer's Dog","url":"https://biscuitthecampingbulldog.com/why-i-switched-to-the-farmers-dog","datePublished":"2026-12-16","image":"https://biscuitthecampingbulldog.com/images/story-farmers-dog-clean-bowl-2026.jpg","author":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"},"publisher":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"}}
JSON;
$LD['/first-major-camping-trip'] = <<<'JSON'
{"@context":"https://schema.org","@type":"BlogPosting","headline":"My First Major Camping Trip: Anchor Down on Douglas Lake","url":"https://biscuitthecampingbulldog.com/first-major-camping-trip","datePublished":"2026-12-15","image":"https://biscuitthecampingbulldog.com/images/story-first-trip-lake-2025.jpg","author":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"},"publisher":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"}}
JSON;
$LD['/too-many-buttons-new-camper'] = <<<'JSON'
{"@context":"https://schema.org","@type":"BlogPosting","headline":"Too Many Buttons: Mama and Daddy vs. the New Camper","url":"https://biscuitthecampingbulldog.com/too-many-buttons-new-camper","datePublished":"2026-11-15","image":"https://biscuitthecampingbulldog.com/images/story-fireplace-nap-2026.jpg","author":{"@type":"Organization","name":"Biscuit the Camping Bulldog"},"publisher":{"@type":"Organization","name":"Biscuit the Camping Bulldog"}}
JSON;
$LD['/goodbye-old-camper'] = <<<'JSON'
{"@context":"https://schema.org","@type":"BlogPosting","headline":"Goodbye, Old Camper: Thank You for Holding My Pack","url":"https://biscuitthecampingbulldog.com/goodbye-old-camper","datePublished":"2026-11-04","image":"https://biscuitthecampingbulldog.com/images/story-cades-cove-bear-2026.jpg","author":{"@type":"Organization","name":"Biscuit the Camping Bulldog"},"publisher":{"@type":"Organization","name":"Biscuit the Camping Bulldog"}}
JSON;
$LD['/fxw-dog-fence-review'] = <<<'JSON'
{"@context":"https://schema.org","@type":"Product","name":"FXW Dog Fence","brand":{"@type":"Brand","name":"FXW"},"review":{"@type":"Review","name":"FXW Dog Fence Review: Our Portable Fence for Campground Life","url":"https://biscuitthecampingbulldog.com/fxw-dog-fence-review","datePublished":"2026-09-24","reviewRating":{"@type":"Rating","ratingValue":5,"bestRating":5,"worstRating":1},"author":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"},"publisher":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"}}}
JSON;
$LD['/blu-tech-review'] = <<<'JSON'
{"@context":"https://schema.org","@type":"Product","name":"Blu Technology RV water products (WaterStop, PURBLU AR3 filter, Portable RV Water Softener with Smart Cap)","brand":{"@type":"Brand","name":"Blu Technology"},"review":{"@type":"Review","name":"Blu Technology Review: Clean Water and a Dry Floor in Our Camper","url":"https://biscuitthecampingbulldog.com/blu-tech-review","datePublished":"2026-10-13","reviewRating":{"@type":"Rating","ratingValue":5,"bestRating":5,"worstRating":1},"author":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"},"publisher":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"}}}
JSON;
$LD['/necto-temperature-monitor-review'] = <<<'JSON'
{"@context":"https://schema.org","@type":"Product","name":"Necto Temperature Monitor","brand":{"@type":"Brand","name":"Necto"},"review":{"@type":"Review","name":"Necto Temperature Monitor Review: Peace of Mind When I Stay Home","url":"https://biscuitthecampingbulldog.com/necto-temperature-monitor-review","datePublished":"2026-10-19","reviewRating":{"@type":"Rating","ratingValue":5,"bestRating":5,"worstRating":1},"author":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"},"publisher":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"}}}
JSON;
$LD['/rvlock-keyless-entry-review'] = <<<'JSON'
{"@context":"https://schema.org","@type":"Product","name":"RVLock Keyless RV Door Lock","brand":{"@type":"Brand","name":"RVLock"},"review":{"@type":"Review","name":"RVLock Keyless Door Lock Review: No More Fumbling for Keys","url":"https://biscuitthecampingbulldog.com/rvlock-keyless-entry-review","datePublished":"2026-10-19","reviewRating":{"@type":"Rating","ratingValue":5,"bestRating":5,"worstRating":1},"author":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"},"publisher":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"}}}
JSON;
$LD['/victron-battery-monitor-review'] = <<<'JSON'
{"@context":"https://schema.org","@type":"Product","name":"Victron BMV-712 Smart Battery Monitor","brand":{"@type":"Brand","name":"Victron Energy"},"review":{"@type":"Review","name":"Victron BMV-712 Battery Monitor Review: No More Guessing Off-Grid","url":"https://biscuitthecampingbulldog.com/victron-battery-monitor-review","datePublished":"2026-11-19","reviewRating":{"@type":"Rating","ratingValue":5,"bestRating":5,"worstRating":1},"author":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"},"publisher":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"}}}
JSON;
$LD['/blu-waterstop-review'] = <<<'JSON'
{"@context":"https://schema.org","@type":"Product","name":"Blu Technology WATERSTOP RV Leak Detection and Automatic Water Shut-Off","brand":{"@type":"Brand","name":"Blu Technology"},"review":{"@type":"Review","name":"Blu Technology WATERSTOP Review: The Little Blue Box That Saved Our Underbelly","url":"https://biscuitthecampingbulldog.com/blu-waterstop-review","datePublished":"2026-11-02","reviewRating":{"@type":"Rating","ratingValue":5,"bestRating":5,"worstRating":1},"author":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"},"publisher":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"}}}
JSON;
$LD['/govee-vs-blu-waterstop'] = <<<'JSON'
{"@context":"https://schema.org","@type":"BlogPosting","headline":"Why We Swapped Our Govee Leak Alarm for the Blu WATERSTOP","url":"https://biscuitthecampingbulldog.com/govee-vs-blu-waterstop","datePublished":"2026-11-15","image":"https://biscuitthecampingbulldog.com/images/reviews/waterstop-leak-puck.jpg","author":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com"},"publisher":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com"}}
JSON;
$LD['/winter-kit'] = <<<'JSON'
{"@context":"https://schema.org","@type":"BlogPosting","headline":"Biscuit's Winter Kit","url":"https://biscuitthecampingbulldog.com/winter-kit","datePublished":"2026-12-29","image":"https://biscuitthecampingbulldog.com/images/picks/pick-veritas-mini-mount.jpg","author":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"},"publisher":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"}}
JSON;
$LD['/winter-rv-gear-for-dogs'] = <<<'JSON'
{"@context":"https://schema.org","@type":"BlogPosting","headline":"Winter RV Gear for Dogs: 5 Things We Actually Use","url":"https://biscuitthecampingbulldog.com/winter-rv-gear-for-dogs","datePublished":"2026-11-10","image":"https://biscuitthecampingbulldog.com/images/picks/pick-necto.jpg","author":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"},"publisher":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"}}
JSON;
$LD['/prime-rv-gravity-sewer-hose-review'] = <<<'JSON'
{"@context":"https://schema.org","@type":"Product","name":"Prime RV Gravity 20' Premium Sewer Hose Kit","brand":{"@type":"Brand","name":"Prime RV"},"image":"https://biscuitthecampingbulldog.com/images/reviews/prime-rv-gravity-hose-kit.jpg","review":{"@type":"Review","name":"Prime RV Gravity Sewer Hose Review: Tough Enough for All 20 Feet","url":"https://biscuitthecampingbulldog.com/prime-rv-gravity-sewer-hose-review","datePublished":"2026-11-27","reviewRating":{"@type":"Rating","ratingValue":5,"bestRating":5,"worstRating":1},"author":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"},"publisher":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"}}}
JSON;
$LD['/prime-rv-tank-treatment-review'] = <<<'JSON'
{"@context":"https://schema.org","@type":"Product","name":"Liquified RV Tank Treatments","brand":{"@type":"Brand","name":"Prime RV"},"review":{"@type":"Review","name":"Prime RV (Liquified) Tank Treatment Review: Goodbye, Gray Tank Smell","url":"https://biscuitthecampingbulldog.com/prime-rv-tank-treatment-review","datePublished":"2026-10-27","reviewRating":{"@type":"Rating","ratingValue":5,"bestRating":5,"worstRating":1},"author":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"},"publisher":{"@type":"Organization","name":"Biscuit the Camping Bulldog","url":"https://biscuitthecampingbulldog.com/"}}}
JSON;
if ($STATE_KEY !== '') {
  $items = array(); $pos = 1;
  foreach ($SV as $v) {
    $it = array('@type' => 'VeterinaryCare', 'name' => $v['name']);
    if (!empty($v['where'])) $it['address'] = $v['where'];
    if (!empty($v['phone'])) $it['telephone'] = $v['phone'];
    $items[] = array('@type' => 'ListItem', 'position' => $pos++, 'item' => $it);
  }
  foreach ($SC as $v) {
    $it = array('@type' => 'Campground', 'name' => $v['name']);
    if (!empty($v['pets'])) $it['petsAllowed'] = true; /* only where Biscuit confirmed the pet rules (2026-12-15) */
    if (!empty($v['where'])) $it['address'] = $v['where'];
    if (!empty($v['phone'])) $it['telephone'] = $v['phone'];
    $items[] = array('@type' => 'ListItem', 'position' => $pos++, 'item' => $it);
  }
  $crumbs = array('@type' => 'BreadcrumbList', 'itemListElement' => array(
    array('@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $SITE . '/'),
    array('@type' => 'ListItem', 'position' => 2, 'name' => 'Find a vet', 'item' => $SITE . '/vets'),
    array('@type' => 'ListItem', 'position' => 3, 'name' => $STATES[$STATE_KEY], 'item' => $SITE . $stPath)));
  if ($AREA !== '') $crumbs['itemListElement'][] = array('@type' => 'ListItem', 'position' => 4, 'name' => $AREA, 'item' => $SITE . $path);
  $LD[$path] = json_encode(array('@context' => 'https://schema.org', '@graph' => array($crumbs, array('@type' => 'ItemList', 'name' => ($AREA !== '' ? 'Vets and pet-friendly campgrounds near ' . $AREA : $STATES[$STATE_KEY] . ' vets and pet-friendly campgrounds'), 'url' => $SITE . $path) + ($VET_UPDATED !== '' ? array('dateModified' => date('Y-m-d', strtotime($VET_UPDATED))) : array()) + array('numberOfItems' => count($items), 'itemListElement' => $items))), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}
/* Extra schema (added 2026-10-27): breadcrumbs on every subpage, FAQ on the heat guide and pet papers
   (questions answered on those pages), and the gear list. Keep the FAQ answers matching the page text. */
$LD2 = array();
$CRUMB_NAMES = array('/giveaway' => 'Veritas Mini Mount giveaway', '/winter-kit' => "Biscuit's Winter Kit", '/start-here' => 'Start here', '/qr' => 'QR codes', '/pack-photo-wall' => 'Pack photo wall', '/gear' => 'Gear', '/vets' => 'Find a vet', '/heat' => 'Pet heat safety guide', '/pet-papers' => 'Pet papers', '/checklist' => 'Packing checklist', '/pet-first-aid-kit' => 'Pet first-aid kit checklist', '/reviews' => 'Reviews', '/shop' => 'Shop', '/gift-guide' => 'Christmas gift guide', '/cold' => 'Pet cold weather guide', '/spring' => 'Spring pet safety guide', '/fall' => 'Fall pet safety guide', '/pet-weather-safety' => 'Pet weather safety', '/crossing-the-border-with-pets' => 'Crossing the border with pets', '/campground-pet-rules' => 'Campground pet rules', '/vet-ready-rv-towns' => 'Vet-ready RV towns', '/national-parks-with-dogs' => 'National parks with your dog', '/rving-with-a-cat' => 'RVing with a cat', '/leaving-pet-in-rv' => 'Leaving your pet in the RV', '/stories' => 'Stories', '/about' => 'About Biscuit', '/install' => "Get Biscuit's app", '/terms' => 'Terms of use', '/privacy-policy' => 'Privacy policy');
$CRUMB_PARENT = array('/fxw-dog-fence-review' => '/reviews', '/blu-tech-review' => '/reviews', '/necto-temperature-monitor-review' => '/reviews', '/rvlock-keyless-entry-review' => '/reviews', '/victron-battery-monitor-review' => '/reviews', '/blu-waterstop-review' => '/reviews', '/govee-vs-blu-waterstop' => '/reviews', '/prime-rv-tank-treatment-review' => '/reviews', '/prime-rv-gravity-sewer-hose-review' => '/reviews', '/winter-rv-gear-for-dogs' => '/reviews', '/winter-kit' => '/reviews', '/my-nose-knows-service-dog' => '/stories', '/goodbye-old-camper' => '/stories', '/too-many-buttons-new-camper' => '/stories', '/gatlinburg-christmas-parade' => '/stories', '/first-major-camping-trip' => '/stories', '/why-i-switched-to-the-farmers-dog' => '/stories');
if ($path !== '/' && $STATE_KEY === '' && isset($PAGES[$path])) {
  $cl = array(array('@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $SITE . '/'));
  if (isset($CRUMB_PARENT[$path])) { $pp = $CRUMB_PARENT[$path]; $cl[] = array('@type' => 'ListItem', 'position' => 2, 'name' => $CRUMB_NAMES[$pp], 'item' => $SITE . $pp); }
  $cl[] = array('@type' => 'ListItem', 'position' => count($cl) + 1, 'name' => isset($CRUMB_NAMES[$path]) ? $CRUMB_NAMES[$path] : preg_replace('/ \| Biscuit the Camping Bulldog$/', '', $PAGES[$path][0]), 'item' => $SITE . $path);
  $LD2[] = array('@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $cl);
}
$faq = function ($qa) { $m = array(); foreach ($qa as $q => $a) $m[] = array('@type' => 'Question', 'name' => $q, 'acceptedAnswer' => array('@type' => 'Answer', 'text' => $a)); return array('@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $m); };
if ($path === '/heat') $LD2[] = $faq(array(
  'How much hotter does a parked camper or car get than the air outside?' => 'A parked car can climb about 20 degrees F in 10 minutes and more than 40 degrees F in an hour, and a closed-up camper or trailer with no air conditioning heats up the same way. On an 85 degree F day, the inside of a parked car hits about 104 degrees F in 10 minutes and 114 degrees F in 20.',
  'Which pets overheat soonest?' => 'Flat-faced dogs, cats, rabbits and birds overheat sooner than people expect. Cut every temperature in the guide by ten degrees for bulldogs, frenchies, pugs, boxers and Persian cats.',
  'What are the signs a pet is overheating?' => 'Loud raspy breathing, thick ropey drool, bright red or purple gums, wobbling, or refusing to move. Wet your pet with cool (not ice-cold) water, get into air conditioning and call the nearest emergency vet.',
  'What if the RV air conditioning stops working?' => 'Treat power loss as an emergency. If the trailer air conditioning quits in summer, a pet shut inside has minutes, not hours. Know where the nearest cooled building is before you settle in for the night.'));
if ($path === '/crossing-the-border-with-pets') $LD2[] = $faq(array(
  'What does my dog or cat need to go into Canada?' => 'Dogs and cats over 3 months old need a rabies certificate from a licensed vet, in English or French, showing a rabies shot that is still current. Puppies and kittens under 3 months need proof of age. No health certificate is needed for one or two pet dogs traveling with their owner, a service dog with its handler, or a pet cat.',
  'What does my dog need to go into Mexico?' => 'Since August 3, 2026, Mexico wants a screwworm inspection certificate for every pet dog, signed by a USDA-accredited vet no more than 5 days before you cross. Cats do not need a health certificate or screwworm paper. Pets must be free of fleas and ticks, with no fresh or healing wounds.',
  'What does my dog need to come back into the U.S. from Mexico?' => 'Every dog needs a screwworm certificate, even a dog born and raised in the U.S. It must say your dog was checked for screwworm within 5 days before crossing and is free of it, signed by a vet in Mexico. The dog also needs the CDC rules: at least 6 months old, a microchip, the free CDC Dog Import Form receipt, and looking healthy.',
  'Does my dog need the CDC Dog Import Form to come back from Canada?' => 'Yes. Fill in the free CDC Dog Import Form online before you reach the border, one per dog. The receipt is good for 6 months of crossings from the same country. Your dog must also be at least 6 months old, have a microchip a universal scanner can read, and look healthy.'));
if ($path === '/rving-with-a-cat') $LD2[] = $faq(array(
  'Where should my cat ride on RV travel days?' => 'Your cat rides with you, in a carrier that is strapped in. Never in a trailer being towed. A towed trailer or fifth wheel can get too hot and fill with exhaust, and nobody can see your cat back there. Buckle the carrier to the seat and keep it out of direct sun.',
  'How do I stop my cat from escaping out the RV door?' => 'Make it a family habit that everyone knows where the cat is before the door opens. Latch the screen door, block the entry with a baby gate or small pen, toss treats to a cat tree or chair away from the door when you come and go, and keep a collar tag with your cell number on your cat, even indoors.',
  'What should I do if my cat gets out at the campground?' => 'Search your own rig first, then search close by on foot, starting with the sites right around yours, under nearby campers and trucks, decks, steps and bushes. Search again late at night and early in the morning. Tell the campground office and your neighbors, ask local shelters about a humane trap, call the shelters and animal control, and make sure the microchip company has your current cell number.',
  'Does my cat need papers to go into Canada?' => 'Cats over 3 months old need a rabies certificate from a licensed vet, showing a shot that is still current, the date and the kind of vaccine. No health certificate is needed for a pet cat.'));
/* schema:/national-parks-with-dogs */
if ($path === '/national-parks-with-dogs') {
  $LD2[] = $faq(array(
    'Where can dogs go in Great Smoky Mountains National Park?' => 'Dogs can go: Campgrounds, picnic areas and along roads. Only two trails allow dogs: the Gatlinburg Trail and the Oconaluftee River Trail. Dogs can\'t go: Every other trail and the backcountry. 6-foot leash at all times. Never leave your pet in a vehicle or RV.',
    'Where can dogs go in Grand Canyon National Park?' => 'Dogs can go: South Rim: trails above the rim and developed areas. North Rim: only the bridle trail (greenway) to the North Kaibab Trail and the Arizona Trail north to the entrance station. Tuweep: roads and the campground. Dogs can\'t go: Below the rim, on park shuttles, and in lodging, except the pet rooms at Yavapai Lodge. 6-foot leash. Don’t leave pets tied up or alone outside or in a vehicle.',
    'Where can dogs go in Zion National Park?' => 'Dogs can go: The Pa’rus Trail, which is flat and paved. It’s the only trail open to pets. Dogs can\'t go: Every other trail. Keep dogs out of the water: the park warns about toxic cyanobacteria in the Virgin River. Leashed at all times. Don’t leave a pet in a vehicle when it could be dangerous. The park’s own words: Zion is hot!',
    'Where can dogs go in Yellowstone National Park?' => 'Dogs can go: Developed areas only: within 100 feet of roads, parking areas and campgrounds. Dogs can\'t go: Boardwalks, trails, the backcountry and thermal areas, even if you carry your pet. 6-foot leash, or inside your car or a crate. Never alone or tied up. There are no kennels in the park.',
    'Where can dogs go in Rocky Mountain National Park?' => 'Dogs can go: Roads, parking areas, established campgrounds and picnic areas. Dogs can\'t go: All trails, the tundra and meadows, and visitor centers. 6-foot leash. Don’t tie a pet up and leave it, and don’t leave it in a vehicle when that’s dangerous.',
    'Where can dogs go in Yosemite National Park?' => 'Dogs can go: Paved roads, sidewalks and bike paths, including the paved Bridalveil Fall, Lower Yosemite Fall and Cook’s Meadow trails and the paved road to Mirror Lake. Also the Wawona Meadow Loop. Dogs can\'t go: Other trails (even if carried), wilderness, meadows, beaches, waterways, buildings, shuttles and lodging, including Housekeeping Camp. 6-foot leash. Never leave a pet alone.',
    'Where can dogs go in Acadia National Park?' => 'Dogs can go: About 100 miles of hiking trails and 45 miles of carriage roads. Dogs can\'t go: Public buildings, ranger programs, the beaches at Echo Lake and Sand Beach (May 15 to October 15), the Wild Gardens of Acadia, and Duck Harbor Campground. The cliff and ladder trails are closed to pets: Beehive, Beech Cliffs, Ladder, Perpendicular, Precipice and Jordan Cliffs. 6-foot leash. Never leave a pet alone, at your campsite or in a vehicle.',
    'Where can dogs go in Grand Teton National Park?' => 'Dogs can go: Anywhere a car can go: roads and within 30 feet of a road, plus developed campgrounds, turnouts and picnic areas. Boats only on Jackson Lake. From November 1 to April 30 there’s a winter pet lane on Teton Park Road. Dogs can\'t go: Trails, pathways (including the multi-use pathway), beaches, buildings and the backcountry. No swimming in park waters. 6-foot leash. Never alone or tied up.',
    'Where can dogs go in Olympic National Park?' => 'Dogs can go: Peabody Creek Trail, Rialto Beach (parking lot to Ellen Creek), Madison Falls Trail, Spruce Railroad Trail and July Creek Loop. The Kalaloch-area beaches between the Hoh and Quinault reservations. Drive-in campgrounds, picnic areas and roads. Dogs can\'t go: Everywhere else, including the tidal rocks. 6-foot leash. Never leave a pet alone.',
    'Where can dogs go in Glacier National Park?' => 'Dogs can go: Developed areas: in your vehicle on roads, frontcountry campgrounds, picnic areas, roadside stops, parking lots, and boats on lakes where motors are allowed. Also the bike path between Apgar and West Glacier when it’s free of snow. Dogs can\'t go: Trails, lakeshores outside developed spots, the backcountry and buildings. Roads closed to cars count as trails. 6-foot leash. Never tie a pet up and leave it, and don’t leave it in a closed vehicle.',
    'Where can dogs go in Joshua Tree National Park?' => 'Dogs can go: Within 100 feet of roads, picnic areas and campgrounds, any road you can drive, and the paved Oasis of Mara and Keys View trails. Dogs can\'t go: Hiking trails, the backcountry and buildings, even if you carry your pet. 6-foot leash. Never alone or tied up.',
    'Where can dogs go in Bryce Canyon National Park?' => 'Dogs can go: Paved places only: campgrounds, parking lots, paved roads, paved viewpoints (not Piracy Point), the Shared Use Path from the park entrance to Bryce Point, and the Rim Trail between Sunset and Sunrise Points. Dogs can\'t go: Other trails, unpaved viewpoints, buildings and shuttles. 6-foot leash. The park lets pets wait in your vehicle while you hike, but not with the engine idling or a generator running.',
    'Where can dogs go in Arches National Park?' => 'Dogs can go: Along roads, in parking areas, established campgrounds and picnic areas. Dogs can\'t go: Every trail and off-trail, even in a carrier. Overlooks and buildings. 6-foot leash. The park warns that above 65°F a pet left in a vehicle may die.',
    'Where can dogs go in Shenandoah National Park?' => 'Dogs can go: Most of the park’s more than 500 miles of trails, the campgrounds, and pet-friendly lodging. Dogs can\'t go: Ranger programs and 11 trails (less than 20 miles in all): Fox Hollow, Stony Man (the Appalachian Trail part is fine), Limberlost, Old Rag Ridge, Old Rag Saddle, Ridge Access, Post Office Junction to Old Rag Shelter, Dark Hollow Falls, Story of the Forest, Bearfence Mountain and Frazier Discovery. A real leash no longer than 6 feet.',
    'Where can dogs go in Mount Rainier National Park?' => 'Dogs can go: Parking lots, campgrounds, and paved roads open to cars (within 6 feet of the road). The Pacific Crest Trail is the only trail open to pets. Dogs can\'t go: Other trails (including the non-PCT parts of the Naches Peak Loop), wilderness, off-trail, buildings, amphitheaters, roads closed for winter, and snow. Carbon River Road and Westside Road are closed to pets too. 6-foot leash, or in a crate. There’s no kennel in the park.'));
  $LD2[] = array('@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => 'National parks with your dog', 'url' => $SITE . '/national-parks-with-dogs', 'numberOfItems' => 15, 'itemListElement' => array(
    array('@type' => 'ListItem', 'position' => 1, 'name' => 'Great Smoky Mountains National Park', 'url' => 'https://biscuitthecampingbulldog.com/national-parks-with-dogs#park-grsm'),
    array('@type' => 'ListItem', 'position' => 2, 'name' => 'Grand Canyon National Park', 'url' => 'https://biscuitthecampingbulldog.com/national-parks-with-dogs#park-grca'),
    array('@type' => 'ListItem', 'position' => 3, 'name' => 'Zion National Park', 'url' => 'https://biscuitthecampingbulldog.com/national-parks-with-dogs#park-zion'),
    array('@type' => 'ListItem', 'position' => 4, 'name' => 'Yellowstone National Park', 'url' => 'https://biscuitthecampingbulldog.com/national-parks-with-dogs#park-yell'),
    array('@type' => 'ListItem', 'position' => 5, 'name' => 'Rocky Mountain National Park', 'url' => 'https://biscuitthecampingbulldog.com/national-parks-with-dogs#park-romo'),
    array('@type' => 'ListItem', 'position' => 6, 'name' => 'Yosemite National Park', 'url' => 'https://biscuitthecampingbulldog.com/national-parks-with-dogs#park-yose'),
    array('@type' => 'ListItem', 'position' => 7, 'name' => 'Acadia National Park', 'url' => 'https://biscuitthecampingbulldog.com/national-parks-with-dogs#park-acad'),
    array('@type' => 'ListItem', 'position' => 8, 'name' => 'Grand Teton National Park', 'url' => 'https://biscuitthecampingbulldog.com/national-parks-with-dogs#park-grte'),
    array('@type' => 'ListItem', 'position' => 9, 'name' => 'Olympic National Park', 'url' => 'https://biscuitthecampingbulldog.com/national-parks-with-dogs#park-olym'),
    array('@type' => 'ListItem', 'position' => 10, 'name' => 'Glacier National Park', 'url' => 'https://biscuitthecampingbulldog.com/national-parks-with-dogs#park-glac'),
    array('@type' => 'ListItem', 'position' => 11, 'name' => 'Joshua Tree National Park', 'url' => 'https://biscuitthecampingbulldog.com/national-parks-with-dogs#park-jotr'),
    array('@type' => 'ListItem', 'position' => 12, 'name' => 'Bryce Canyon National Park', 'url' => 'https://biscuitthecampingbulldog.com/national-parks-with-dogs#park-brca'),
    array('@type' => 'ListItem', 'position' => 13, 'name' => 'Arches National Park', 'url' => 'https://biscuitthecampingbulldog.com/national-parks-with-dogs#park-arch'),
    array('@type' => 'ListItem', 'position' => 14, 'name' => 'Shenandoah National Park', 'url' => 'https://biscuitthecampingbulldog.com/national-parks-with-dogs#park-shen'),
    array('@type' => 'ListItem', 'position' => 15, 'name' => 'Mount Rainier National Park', 'url' => 'https://biscuitthecampingbulldog.com/national-parks-with-dogs#park-mora')));
}
/* schema:/vet-ready-rv-towns */
if ($path === '/vet-ready-rv-towns') {
  $LD2[] = $faq(array(
    'Which RV towns are closest to a 24-hour emergency vet?' => 'From our vet finder, counted December 15, 2026, the towns closest to an emergency vet open 24/7 are Grand Junction, CO; Lancaster, PA; Destin, FL; Fort Myers, FL; Missoula, MT.',
    'Which RV towns are farthest from a 24-hour emergency vet?' => 'The towns on our list farthest from an emergency vet open 24/7 are Lake Havasu, AZ; Yuma, AZ; Durango, CO; Zion / Springdale, UT; Kanab, UT. Save the emergency vet\'s number before you get there, and call ahead.',
    'How did you rank the towns?' => 'By straight-line distance from the middle of town to the closest emergency vet our vet finder lists as open 24/7. Part-time emergency clinics don\'t count as 24/7, and big cities often have more emergency vets than we list.'));
  $LD2[] = array('@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => 'Vet-ready RV towns, ranked by distance to a 24-hour vet', 'url' => $SITE . '/vet-ready-rv-towns', 'numberOfItems' => 77, 'itemListElement' => array(
    array('@type' => 'ListItem', 'position' => 1, 'name' => 'Grand Junction, CO', 'url' => 'https://biscuitthecampingbulldog.com/vets/colorado/grand-junction'),
    array('@type' => 'ListItem', 'position' => 2, 'name' => 'Lancaster, PA', 'url' => 'https://biscuitthecampingbulldog.com/vets/pennsylvania/lancaster'),
    array('@type' => 'ListItem', 'position' => 3, 'name' => 'Destin, FL', 'url' => 'https://biscuitthecampingbulldog.com/vets/florida/destin'),
    array('@type' => 'ListItem', 'position' => 4, 'name' => 'Fort Myers, FL', 'url' => 'https://biscuitthecampingbulldog.com/vets/florida/fort-myers'),
    array('@type' => 'ListItem', 'position' => 5, 'name' => 'Missoula, MT', 'url' => 'https://biscuitthecampingbulldog.com/vets/montana/missoula'),
    array('@type' => 'ListItem', 'position' => 6, 'name' => 'Asheville, NC', 'url' => 'https://biscuitthecampingbulldog.com/vets/north-carolina/asheville'),
    array('@type' => 'ListItem', 'position' => 7, 'name' => 'Traverse City, MI', 'url' => 'https://biscuitthecampingbulldog.com/vets/michigan/traverse-city'),
    array('@type' => 'ListItem', 'position' => 8, 'name' => 'Sarasota / Venice, FL', 'url' => 'https://biscuitthecampingbulldog.com/vets/florida/sarasota-venice'),
    array('@type' => 'ListItem', 'position' => 9, 'name' => 'Naples / Marco Island, FL', 'url' => 'https://biscuitthecampingbulldog.com/vets/florida/naples-marco-island'),
    array('@type' => 'ListItem', 'position' => 10, 'name' => 'San Antonio, TX', 'url' => 'https://biscuitthecampingbulldog.com/vets/texas/san-antonio'),
    array('@type' => 'ListItem', 'position' => 11, 'name' => 'Monterey / Carmel, CA', 'url' => 'https://biscuitthecampingbulldog.com/vets/california/monterey-carmel'),
    array('@type' => 'ListItem', 'position' => 12, 'name' => 'Virginia Beach, VA', 'url' => 'https://biscuitthecampingbulldog.com/vets/virginia/virginia-beach'),
    array('@type' => 'ListItem', 'position' => 13, 'name' => 'Savannah, GA', 'url' => 'https://biscuitthecampingbulldog.com/vets/georgia/savannah'),
    array('@type' => 'ListItem', 'position' => 14, 'name' => 'Coeur d\'Alene, ID', 'url' => 'https://biscuitthecampingbulldog.com/vets/idaho/coeur-d-alene'),
    array('@type' => 'ListItem', 'position' => 15, 'name' => 'Tampa, FL', 'url' => 'https://biscuitthecampingbulldog.com/vets/florida/tampa'),
    array('@type' => 'ListItem', 'position' => 16, 'name' => 'Bozeman, MT', 'url' => 'https://biscuitthecampingbulldog.com/vets/montana/bozeman'),
    array('@type' => 'ListItem', 'position' => 17, 'name' => 'Albuquerque, NM', 'url' => 'https://biscuitthecampingbulldog.com/vets/new-mexico/albuquerque'),
    array('@type' => 'ListItem', 'position' => 18, 'name' => 'San Diego, CA', 'url' => 'https://biscuitthecampingbulldog.com/vets/california/san-diego'),
    array('@type' => 'ListItem', 'position' => 19, 'name' => 'Santa Fe, NM', 'url' => 'https://biscuitthecampingbulldog.com/vets/new-mexico/santa-fe'),
    array('@type' => 'ListItem', 'position' => 20, 'name' => 'Tucson, AZ', 'url' => 'https://biscuitthecampingbulldog.com/vets/arizona/tucson'),
    array('@type' => 'ListItem', 'position' => 21, 'name' => 'Boise, ID', 'url' => 'https://biscuitthecampingbulldog.com/vets/idaho/boise'),
    array('@type' => 'ListItem', 'position' => 22, 'name' => 'Chattanooga, TN', 'url' => 'https://biscuitthecampingbulldog.com/vets/tennessee/chattanooga'),
    array('@type' => 'ListItem', 'position' => 23, 'name' => 'Bend, OR', 'url' => 'https://biscuitthecampingbulldog.com/vets/oregon/bend'),
    array('@type' => 'ListItem', 'position' => 24, 'name' => 'Rapid City, SD', 'url' => 'https://biscuitthecampingbulldog.com/vets/south-dakota/rapid-city'),
    array('@type' => 'ListItem', 'position' => 25, 'name' => 'Daytona Beach, FL', 'url' => 'https://biscuitthecampingbulldog.com/vets/florida/daytona-beach'),
    array('@type' => 'ListItem', 'position' => 26, 'name' => 'Pismo Beach, CA', 'url' => 'https://biscuitthecampingbulldog.com/vets/california/pismo-beach'),
    array('@type' => 'ListItem', 'position' => 27, 'name' => 'Niagara Falls, NY', 'url' => 'https://biscuitthecampingbulldog.com/vets/new-york/niagara-falls'),
    array('@type' => 'ListItem', 'position' => 28, 'name' => 'Apache Junction, AZ', 'url' => 'https://biscuitthecampingbulldog.com/vets/arizona/apache-junction'),
    array('@type' => 'ListItem', 'position' => 29, 'name' => 'Palm Springs, CA', 'url' => 'https://biscuitthecampingbulldog.com/vets/california/palm-springs'),
    array('@type' => 'ListItem', 'position' => 30, 'name' => 'Las Vegas, NV', 'url' => 'https://biscuitthecampingbulldog.com/vets/nevada/las-vegas'),
    array('@type' => 'ListItem', 'position' => 31, 'name' => 'Eureka Springs, AR', 'url' => 'https://biscuitthecampingbulldog.com/vets/arkansas/eureka-springs'),
    array('@type' => 'ListItem', 'position' => 32, 'name' => 'Cape Cod, MA', 'url' => 'https://biscuitthecampingbulldog.com/vets/massachusetts/cape-cod'),
    array('@type' => 'ListItem', 'position' => 33, 'name' => 'Florida Keys / Key West, FL', 'url' => 'https://biscuitthecampingbulldog.com/vets/florida/florida-keys-key-west'),
    array('@type' => 'ListItem', 'position' => 34, 'name' => 'Port Aransas / Rockport, TX', 'url' => 'https://biscuitthecampingbulldog.com/vets/texas/port-aransas-rockport'),
    array('@type' => 'ListItem', 'position' => 35, 'name' => 'Orlando / Kissimmee, FL', 'url' => 'https://biscuitthecampingbulldog.com/vets/florida/orlando-kissimmee'),
    array('@type' => 'ListItem', 'position' => 36, 'name' => 'St. Augustine, FL', 'url' => 'https://biscuitthecampingbulldog.com/vets/florida/st-augustine'),
    array('@type' => 'ListItem', 'position' => 37, 'name' => 'Estes Park / Rocky Mountain NP, CO', 'url' => 'https://biscuitthecampingbulldog.com/vets/colorado/estes-park-rocky-mountain-np'),
    array('@type' => 'ListItem', 'position' => 38, 'name' => 'Pigeon Forge, TN', 'url' => 'https://biscuitthecampingbulldog.com/vets/tennessee/pigeon-forge'),
    array('@type' => 'ListItem', 'position' => 39, 'name' => 'Galveston, TX', 'url' => 'https://biscuitthecampingbulldog.com/vets/texas/galveston'),
    array('@type' => 'ListItem', 'position' => 40, 'name' => 'Joshua Tree, CA', 'url' => 'https://biscuitthecampingbulldog.com/vets/california/joshua-tree'),
    array('@type' => 'ListItem', 'position' => 41, 'name' => 'Hilton Head, SC', 'url' => 'https://biscuitthecampingbulldog.com/vets/south-carolina/hilton-head'),
    array('@type' => 'ListItem', 'position' => 42, 'name' => 'Custer / Southern Black Hills, SD', 'url' => 'https://biscuitthecampingbulldog.com/vets/south-dakota/custer-southern-black-hills'),
    array('@type' => 'ListItem', 'position' => 43, 'name' => 'Gatlinburg, TN', 'url' => 'https://biscuitthecampingbulldog.com/vets/tennessee/gatlinburg'),
    array('@type' => 'ListItem', 'position' => 44, 'name' => 'Sedona, AZ', 'url' => 'https://biscuitthecampingbulldog.com/vets/arizona/sedona'),
    array('@type' => 'ListItem', 'position' => 45, 'name' => 'Gettysburg, PA', 'url' => 'https://biscuitthecampingbulldog.com/vets/pennsylvania/gettysburg'),
    array('@type' => 'ListItem', 'position' => 46, 'name' => 'South Lake Tahoe, CA', 'url' => 'https://biscuitthecampingbulldog.com/vets/california/south-lake-tahoe'),
    array('@type' => 'ListItem', 'position' => 47, 'name' => 'Panama City Beach, FL', 'url' => 'https://biscuitthecampingbulldog.com/vets/florida/panama-city-beach'),
    array('@type' => 'ListItem', 'position' => 48, 'name' => 'Hot Springs, AR', 'url' => 'https://biscuitthecampingbulldog.com/vets/arkansas/hot-springs'),
    array('@type' => 'ListItem', 'position' => 49, 'name' => 'Lincoln City / Newport, OR', 'url' => 'https://biscuitthecampingbulldog.com/vets/oregon/lincoln-city-newport'),
    array('@type' => 'ListItem', 'position' => 50, 'name' => 'Williamsburg, VA', 'url' => 'https://biscuitthecampingbulldog.com/vets/virginia/williamsburg'),
    array('@type' => 'ListItem', 'position' => 51, 'name' => 'Wisconsin Dells, WI', 'url' => 'https://biscuitthecampingbulldog.com/vets/wisconsin/wisconsin-dells'),
    array('@type' => 'ListItem', 'position' => 52, 'name' => 'Lake George, NY', 'url' => 'https://biscuitthecampingbulldog.com/vets/new-york/lake-george'),
    array('@type' => 'ListItem', 'position' => 53, 'name' => 'Branson, MO', 'url' => 'https://biscuitthecampingbulldog.com/vets/missouri/branson'),
    array('@type' => 'ListItem', 'position' => 54, 'name' => 'Spearfish / Deadwood, SD', 'url' => 'https://biscuitthecampingbulldog.com/vets/south-dakota/spearfish-deadwood'),
    array('@type' => 'ListItem', 'position' => 55, 'name' => 'Helen, GA', 'url' => 'https://biscuitthecampingbulldog.com/vets/georgia/helen'),
    array('@type' => 'ListItem', 'position' => 56, 'name' => 'Flagstaff, AZ', 'url' => 'https://biscuitthecampingbulldog.com/vets/arizona/flagstaff'),
    array('@type' => 'ListItem', 'position' => 57, 'name' => 'Jackson, WY', 'url' => 'https://biscuitthecampingbulldog.com/vets/wyoming/jackson'),
    array('@type' => 'ListItem', 'position' => 58, 'name' => 'Fredericksburg (Texas Hill Country), TX', 'url' => 'https://biscuitthecampingbulldog.com/vets/texas/fredericksburg-texas-hill-country'),
    array('@type' => 'ListItem', 'position' => 59, 'name' => 'Door County, WI', 'url' => 'https://biscuitthecampingbulldog.com/vets/wisconsin/door-county'),
    array('@type' => 'ListItem', 'position' => 60, 'name' => 'Moab, UT', 'url' => 'https://biscuitthecampingbulldog.com/vets/utah/moab'),
    array('@type' => 'ListItem', 'position' => 61, 'name' => 'Outer Banks, NC', 'url' => 'https://biscuitthecampingbulldog.com/vets/north-carolina/outer-banks'),
    array('@type' => 'ListItem', 'position' => 62, 'name' => 'Williams (Route 66), AZ', 'url' => 'https://biscuitthecampingbulldog.com/vets/arizona/williams-route-66'),
    array('@type' => 'ListItem', 'position' => 63, 'name' => 'Astoria / Seaside, OR', 'url' => 'https://biscuitthecampingbulldog.com/vets/oregon/astoria-seaside'),
    array('@type' => 'ListItem', 'position' => 64, 'name' => 'Myrtle Beach, SC', 'url' => 'https://biscuitthecampingbulldog.com/vets/south-carolina/myrtle-beach'),
    array('@type' => 'ListItem', 'position' => 65, 'name' => 'Gulf Shores / Orange Beach, AL', 'url' => 'https://biscuitthecampingbulldog.com/vets/alabama/gulf-shores-orange-beach'),
    array('@type' => 'ListItem', 'position' => 66, 'name' => 'Leavenworth, WA', 'url' => 'https://biscuitthecampingbulldog.com/vets/washington/leavenworth'),
    array('@type' => 'ListItem', 'position' => 67, 'name' => 'Cody, WY', 'url' => 'https://biscuitthecampingbulldog.com/vets/wyoming/cody'),
    array('@type' => 'ListItem', 'position' => 68, 'name' => 'Kalispell / Glacier National Park / Whitefish, MT', 'url' => 'https://biscuitthecampingbulldog.com/vets/montana/kalispell-glacier-national-park-whitefish'),
    array('@type' => 'ListItem', 'position' => 69, 'name' => 'South Padre Island, TX', 'url' => 'https://biscuitthecampingbulldog.com/vets/texas/south-padre-island'),
    array('@type' => 'ListItem', 'position' => 70, 'name' => 'Quartzsite, AZ', 'url' => 'https://biscuitthecampingbulldog.com/vets/arizona/quartzsite'),
    array('@type' => 'ListItem', 'position' => 71, 'name' => 'St. George, UT', 'url' => 'https://biscuitthecampingbulldog.com/vets/utah/st-george'),
    array('@type' => 'ListItem', 'position' => 72, 'name' => 'Bar Harbor / Acadia, ME', 'url' => 'https://biscuitthecampingbulldog.com/vets/maine/bar-harbor-acadia'),
    array('@type' => 'ListItem', 'position' => 73, 'name' => 'Lake Havasu, AZ', 'url' => 'https://biscuitthecampingbulldog.com/vets/arizona/lake-havasu'),
    array('@type' => 'ListItem', 'position' => 74, 'name' => 'Yuma, AZ', 'url' => 'https://biscuitthecampingbulldog.com/vets/arizona/yuma'),
    array('@type' => 'ListItem', 'position' => 75, 'name' => 'Durango, CO', 'url' => 'https://biscuitthecampingbulldog.com/vets/colorado/durango'),
    array('@type' => 'ListItem', 'position' => 76, 'name' => 'Zion / Springdale, UT', 'url' => 'https://biscuitthecampingbulldog.com/vets/utah/zion-springdale'),
    array('@type' => 'ListItem', 'position' => 77, 'name' => 'Kanab, UT', 'url' => 'https://biscuitthecampingbulldog.com/vets/utah/kanab')));
}
if ($path === '/pet-papers') $LD2[] = $faq(array(
  'What does my dog need to go into Canada from the U.S.?' => 'Dogs over 3 months old need a rabies certificate signed by a licensed vet that describes the dog and shows a rabies shot that is still current, in English or French. Puppies under 3 months need proof of age. No health certificate is needed for a pet dog traveling with you. Rules change, so check the official USDA and Canadian pages before each trip.',
  'Can I bring dog food into Canada?' => 'Yes, up to 20 kg (about 44 lb) per pet, if it is made in the USA, in the original store packaging, and only for the pet traveling with you. Raw pet food is not allowed; kibble and canned food are fine.',
  'What does my dog need to come back into the U.S. from Canada?' => 'The dog must be at least 6 months old, have a microchip a universal scanner can read, look healthy, and you need a receipt for the free CDC Dog Import Form, filled in online before you reach the border (one per dog, good for 6 months).',
  'Where is the pet papers card saved?' => 'Only in the browser on your own device. Nothing is uploaded or sent to the website, and it opens with no signal.'));
if ($path === '/gear') {
  $GEAR = array(array('The Farmer\'s Dog fresh dog food', 'https://try.thefarmersdog.com/biscuitcamping'), array('Victron BMV-712 Smart Battery Monitor', 'https://invertersrus.com/?ref=biscuit'), array('Victron SmartShunt', 'https://invertersrus.com/?ref=biscuit'), array('Victron MultiPlus-II Inverter/Charger', 'https://invertersrus.com/?ref=biscuit'), array('Victron SmartSolar MPPT Charge Controller', 'https://invertersrus.com/?ref=biscuit'), array('Victron Cerbo GX', 'https://invertersrus.com/?ref=biscuit'), array('Victron Orion DC-DC Charger', 'https://invertersrus.com/?ref=biscuit'), array('Victron Lynx Distributor', 'https://invertersrus.com/?ref=biscuit'), array('Micro-Air EasyStart Soft Starter', 'https://invertersrus.com/?ref=biscuit'), array('Ruuvi Temperature Sensors', 'https://invertersrus.com/?ref=biscuit'), array('REDARC Battery Chargers', 'https://invertersrus.com/?ref=biscuit'), array('Spartan Power Inverters', 'https://invertersrus.com/?ref=biscuit'), array('BLUETTI Power Stations', 'https://www.bluettipower.com/'), array('Power Queen LiFePO4 Batteries', 'https://ipowerqueen.com/'), array('Xtreme Heaters', 'https://xtremeheaters.com/?ref=Biscuit'), array('Veritas Vans Starlink Mini Mount', 'https://veritasvans.com/product/starlink-mini-mount/'), array('Veritas Vans Starlink Mini Dish', 'https://veritasvans.com/product/starlink-mini-dish/'), array('Chewy', 'https://chewy.sjv.io/c/7017016/2846786/32975'), array('Tibetan Dog Chew Yak Cheese Chews', 'https://chewy.sjv.io/c/7017016/2846786/32975'), array('Kathmandu\'s Blueberry Yak Chews', 'https://chewy.sjv.io/c/7017016/2846786/32975'), array('Pet Honesty Multivitamin 10-in-1', 'https://chewy.sjv.io/c/7017016/2846786/32975'), array('Pup-Peroni Triple Steak Dog Treats', 'https://chewy.sjv.io/c/7017016/2846786/32975'), array('Happy Travel Bike Storage Shed Tent', 'https://www.amazon.com/dp/B0CGNCT27D?tag=biscuit-website-20'), array('Necto temperature monitor', 'https://getnecto.com/?ref=biscuit'), array('FXW Dog Playpen', 'https://www.amazon.com/dp/B08MF1XBZW?tag=biscuit-website-20'), array('U-NICE HOME Reversible Dog Sofa Cover', 'https://www.amazon.com/dp/B08BL4QM8F?tag=biscuit-website-20'), array('Starlink', 'https://starlink.com/'), array('Blu Tech Water Filter', 'https://goblutech.com/Biscuit'), array('Prime RV tank treatment', 'https://primerv.com/BISCUIT'), array('Prime RV Gravity 20 ft Premium Sewer Hose Kit', 'https://primerv.com/BISCUIT'), array('Glooglitter Heated Faucet Cover', 'https://www.amazon.com/dp/B0FY2HYJQW?tag=biscuit-website-20'), array('Camco Rhino 25 ft Clean-Out Hose', 'https://www.amazon.com/dp/B06XGW1NGD?tag=biscuit-website-20'), array('CRAVOT CyberRack S2', 'https://cravot.com/discount/biscuit10'), array('Lippert Thin Shade EcoCell Door Window Shade', 'https://www.amazon.com/dp/B0FKJ54NJM?tag=biscuit-website-20'), array('Harvest Hosts', 'https://www.harvesthosts.com/'), array('RVLock keyless door lock', 'https://club.co/s/UW-J-NcpZXQtQ'));
  $gi = array(); foreach ($GEAR as $n => $g) $gi[] = array('@type' => 'ListItem', 'position' => $n + 1, 'name' => $g[0], 'url' => $g[1]);
  $LD2[] = array('@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => "Biscuit's Road-Tested Gear", 'url' => $SITE . '/gear', 'numberOfItems' => count($gi), 'itemListElement' => $gi);
}
foreach ($LD2 as $ld) {
  $pos = stripos($html, '</head>');
  if ($pos !== false) $html = substr_replace($html, '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "</script>\n", $pos, 0);
}
if (isset($LD[$path])) {
  $pos = stripos($html, '</head>');
  if ($pos !== false) $html = substr_replace($html, '<script type="application/ld+json" id="biscuit-review-ld">' . $LD[$path] . "</script>\n", $pos, 0);
}
/* Plain-HTML version of each page for search engines and AI tools that don't run JavaScript (added 2026-10-26).
   Visitors never see it (it sits inside <noscript>); it gives crawlers the real page title, summary,
   links to every page and, on state pages, every vet and campground. */
$e2 = function ($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); };
$NAV = array('/' => 'Home', '/start-here' => 'Start here: your first RV trip with a pet, five steps in order', '/vets' => 'Find a vet near you (all 50 states and Canada)', '/rv-route-planner' => "Biscuit's Paw Trails: RV-safe route planner (low bridges avoided, vets and stops along the way)", '/rv-tech-finder' => "Biscuit's Pit Crew: find a mobile RV tech or RV repair shop near you", '/heat' => 'Pet heat safety guide', '/cold' => 'Pet cold weather guide', '/spring' => 'Spring pet safety guide', '/fall' => 'Fall pet safety guide', '/pet-weather-safety' => 'Pet weather safety in an RV, season by season', '/leaving-pet-in-rv' => 'Leaving your pet in the RV safely', '/pet-papers' => 'Pet travel papers checklist', '/checklist' => 'Pet camping and RV packing checklist', '/pet-first-aid-kit' => 'RV pet first-aid kit checklist', '/crossing-the-border-with-pets' => 'Crossing the border with your pet (Canada, Mexico, back home)', '/campground-pet-rules' => 'Campground pet rules: will they take my dog? Questions to ask before you book', '/vet-ready-rv-towns' => 'Vet-ready RV towns: 77 popular RV towns ranked by distance to the nearest 24-hour emergency vet', '/national-parks-with-dogs' => 'National parks with your dog: where dogs can go in 15 parks, and the closest emergency vet', '/rving-with-a-cat' => 'RVing with a cat: litter box, stopping escapes at the door, travel days, harness training, and what to do if your cat gets out', '/gear' => "Biscuit's road-tested gear", '/shop' => 'Shop what we use', '/gift-guide' => "Biscuit's Christmas gift guide", '/reviews' => 'Gear reviews', '/winter-rv-gear-for-dogs' => 'Winter RV gear for dogs', '/winter-kit' => "Biscuit's Winter Kit", '/stories' => "Biscuit's stories", '/about' => 'About Biscuit', '/pack-photo-wall' => 'The Pack photo wall: pets on the road from Biscuit\'s Pack (email a photo to be on it)', '/install' => "Get Biscuit's app", '/terms' => 'Terms of use', '/privacy-policy' => 'Privacy policy');
if (time() >= strtotime('2027-01-05T00:00:00-05:00') && time() < strtotime('2027-03-15T00:00:00-04:00')) $NAV['/giveaway'] = 'Giveaway: win a Veritas Starlink Mini Mount (entries Jan 12 to Mar 13, 2027)'; /* Veritas giveaway, added 2026-12-18 */
if (isset($PAGES[$path])) {
  $np = $PAGES[$path];
  $ns = '<noscript><div style="max-width:760px;margin:0 auto;padding:16px;font-family:sans-serif">';
  $ns .= '<h1>' . $e2(preg_replace('/ \| Biscuit the Camping Bulldog$/', '', $np[0])) . '</h1><p>' . $e2($np[1]) . '</p>';
  if ($STATE_KEY !== '') {
    $where = $AREA !== '' ? 'near ' . $AREA : 'in ' . $STATES[$STATE_KEY];
    $nt = function ($v) use ($AREA, $e2) { return ($AREA !== '' && !empty($v['note'])) ? '<br>' . $e2($v['note']) : ''; };
    if (in_array($STATE_KEY, array('BC','YT','AB','SK','MB','ON','QC','NB','NS','PE','NL'))) $ns .= '<h2>Crossing into Canada with your dog?</h2><p>Canada asks for a rabies certificate signed by your vet for dogs over 3 months old, and border agents may ask to see it and your pet food. Coming back to the U.S. has its own rules too. <a href="/crossing-the-border-with-pets">Read Biscuit&rsquo;s border papers guide</a>.</p>'; /* added 2026-12-05 */
    if ($STATE_KEY === 'QC') $ns .= '<h2>Calling a vet in Quebec?</h2><p>Many vets here speak English, but the first person who answers may speak French. Emergency signs say Urgence. Bonjour, parlez-vous anglais? (Hello, do you speak English?) C&rsquo;est une urgence pour mon chien. (This is an emergency for my dog.) Mon chien est malade. (My dog is sick.) Mon chien est bless&eacute;. (My dog is hurt.) Mon chien a mang&eacute; quelque chose. (My dog ate something.)</p>'; /* added 2026-12-05 */
    $ns .= '<h2>Vets ' . $e2($where) . '</h2><ul>';
    foreach ($SV as $v) $ns .= '<li><strong>' . $e2($v['name']) . '</strong>' . (!empty($v['tag']) ? ' (' . $e2($v['tag']) . ')' : '') . (!empty($v['where']) ? ' &mdash; ' . $e2($v['where']) : '') . (!empty($v['phone']) ? ' &mdash; <a href="tel:' . (function ($p) { $d = preg_replace('/[^0-9]/', '', $p); if (strlen($d) == 11 && $d[0] == '1') $d = substr($d, 1); return strlen($d) == 10 ? '+1' . $d : $d; })($v['phone']) . '">' . $e2($v['phone']) . '</a>' : '') . $nt($v) . '</li>';
    if (count($SC) === 0 && $STATE_KEY === 'HI' && stripos($AREA, 'Kauai') !== false) $ns .= '</ul><h2>No pet-friendly campgrounds on Kauai</h2><p>Kauai&rsquo;s public campgrounds don&rsquo;t allow pets or RVs. The county&rsquo;s camping rules ban animals in the camping areas and don&rsquo;t allow camping in vehicles, and Hawaii&rsquo;s state park campgrounds don&rsquo;t allow pets and aren&rsquo;t set up for campers, vans or trailers. We couldn&rsquo;t find a private RV park on the island either, so plan a pet-friendly rental.</p><ul>'; /* Kauai, 2026-12-30 */
    else $ns .= '</ul><h2>Pet-friendly campgrounds and state parks ' . $e2($where) . '</h2><ul>';
    foreach ($SC as $v) $ns .= '<li><strong>' . $e2($v['name']) . '</strong>' . (!empty($v['pets']) ? ($v['pets'] === 'some' ? ' (pets allowed with limits)' : ' (pet friendly)') : '') . (!empty($v['where']) ? ' &mdash; ' . $e2($v['where']) : '') . (!empty($v['phone']) ? ' &mdash; ' . $e2($v['phone']) : '') . $nt($v) . '</li>';
    $ns .= '</ul><p>Hours and services change. Call ahead when you can. In an emergency, go to the nearest open clinic.' . ($VET_UPDATED !== '' ? ' Directory last updated ' . $e2($VET_UPDATED) . '.' : '') . ' Spot a wrong number or a closed clinic? <a href="mailto:biscuit@biscuitthecampingbulldog.com">Tell us</a>.</p>';
    /* Nearby RV areas, including ones across the state line (added 2026-12-04). */
    if ($AREA !== '') {
      $near = biscuit_nearby_areas($AREA);
      if ($near) {
        $nl = array();
        foreach ($near as $n) $nl[] = '<a href="' . $n['url'] . '">' . $e2($n['label']) . '</a> (' . $n['miles'] . ' miles)';
        $ns .= '<h2>Nearby RV areas</h2><p>' . implode(' &middot; ', $nl) . '</p>';
      }
    }
    /* Links to every RV area page in this state, so search engines can find them all. */
    if ($STATE_AREAS) {
      $ns .= '<h2>RV areas in ' . $e2($STATES[$STATE_KEY]) . '</h2><p>';
      $al = array();
      foreach ($STATE_AREAS as $as => $al_label) if ($as !== $AREA_SLUG) $al[] = '<a href="' . $stPath . '/' . $as . '">' . $e2($al_label) . '</a>';
      $ns .= implode(' &middot; ', $al) . '</p>';
      if ($AREA !== '') $ns .= '<p><a href="' . $stPath . '">All vets and campgrounds in ' . $e2($STATES[$STATE_KEY]) . '</a></p>';
    }
  }
  if ($path === '/vets' || $STATE_KEY !== '') {
    /* "Right now" emergency box (added 2026-11-24), same words as the box visitors see. */
    $ns .= '<h2>Pet emergency right now?</h2><ol><li>Call the vet or ER on the way so they are ready when you arrive. Struggling to breathe, bleeding badly or having a seizure? Go now and call from the road.</li><li>Keep your pet calm and still. Don&rsquo;t give any medicine or home remedy, and don&rsquo;t make them throw up unless a vet or poison hotline tells you to.</li><li>Swallowed something? Bring the package, label or leftover pills with you.</li></ol><p>Pet poison hotlines, open 24/7 (both may charge a fee): ASPCA Animal Poison Control <a href="tel:+18884264435">(888) 426-4435</a> &middot; Pet Poison Helpline <a href="tel:+18557647661">(855) 764-7661</a></p>';
    $ns .= '<h2>Pet lost at the campground?</h2><ol><li>Search close by first. Scared pets often hide nearby: under your rig, in the truck and around the next few sites.</li><li>Tell the campground office and camp hosts, ask neighbors to watch, and leave your door open with their bed or one of your shirts outside.</li><li>Call local animal control and the nearest shelters. Give them a photo and your cell number.</li><li>Call your pet&rsquo;s microchip company to report them lost and check your phone number on file.</li><li>Post a photo in the local lost-pet and community Facebook groups.</li></ol>';
    $ns .= '<h2>Vets and pet-friendly campgrounds by state and Canadian province</h2><p>';
    $links = array();
    foreach ($STATES as $k => $nm) $links[] = '<a href="/vets/' . trim(preg_replace('/[^a-z]+/', '-', strtolower($nm)), '-') . '">' . $e2($nm) . '</a>';
    $ns .= implode(' &middot; ', $links) . '</p>';
  }
  /* Gear page: link the partner shops (added 2026-11-07, Denise approved) so search engines and AI tools can find them. */
  if ($path === '/gear') {
    $ns .= '<h2>Our partners&rsquo; shops</h2><p><a href="https://partners.biscuitthecampingbulldog.com/">All of Biscuit&rsquo;s partner shops in one place</a></p><ul>';
    foreach (array('starlink' => 'Starlink Mini gear (Veritas Vans)', 'blutech' => 'Blu Tech RV water filtration', 'primerv' => 'Prime RV tank care', 'cravot' => 'Cravot hitch bike racks', 'bluetti' => 'BLUETTI portable power', 'xtremeheaters' => 'Xtreme Heaters RV freeze protection', 'rvlock' => 'RVLock keyless locks') as $sub => $lbl) $ns .= '<li><a href="' . ($sub === 'xtremeheaters' ? 'https://biscuitthecampingbulldog.com/xtremeheaters/' : 'https://' . $sub . '.biscuitthecampingbulldog.com/') . '">' . $lbl . '</a></li>';
    $ns .= '</ul>';
    $ns .= '<p><a href="https://www.amazon.com/shop/biscuit0b5">Shop Biscuit&rsquo;s Amazon Storefront</a></p><p>As an Amazon Associate I earn from qualifying purchases.</p>';
  }
  /* Guides, reviews, shop and gift guide: put the page's own words in the crawler version (added 2026-11-09),
     so AI tools that don't run JavaScript read the whole page, not just the summary. Built fresh from index.html
     each time, so it always matches what visitors see. Parts that change by date or by visitor are left out. */
  $FULL = array('/privacy-policy' => 'isPrivacy', '/heat' => 'isHeat', '/cold' => 'isCold', '/spring' => 'isSpring', '/fall' => 'isFall', '/pet-weather-safety' => 'isWeather', '/leaving-pet-in-rv' => 'isPetAlone', '/pet-papers' => 'isPapers', '/checklist' => 'isChecklist', '/pet-first-aid-kit' => 'isFirstAid', '/crossing-the-border-with-pets' => 'isBorder', '/campground-pet-rules' => 'isPetRules', '/vet-ready-rv-towns' => 'isTowns', '/national-parks-with-dogs' => 'isParks', '/rving-with-a-cat' => 'isCats', '/qr' => 'isQr',
    '/gift-guide' => 'isGiftGuide', '/shop' => 'isShop', '/about' => 'isAbout', '/reviews' => 'isReviews',
    '/fxw-dog-fence-review' => 'isFxwReview', '/blu-tech-review' => 'isBluReview', '/necto-temperature-monitor-review' => 'isNectoReview',
    '/rvlock-keyless-entry-review' => 'isRvlockReview', '/victron-battery-monitor-review' => 'isVictronReview', '/blu-waterstop-review' => 'isWaterstopReview', '/govee-vs-blu-waterstop' => 'isGoveeSwap', '/prime-rv-tank-treatment-review' => 'isPrimervReview', '/prime-rv-gravity-sewer-hose-review' => 'isGravityReview', '/winter-rv-gear-for-dogs' => 'isWinterGear', '/winter-kit' => 'isWinterKit', '/gatlinburg-christmas-parade' => 'isParadeStory', '/first-major-camping-trip' => 'isFirstTripStory', '/why-i-switched-to-the-farmers-dog' => 'isFdStory');
  /* New home page front and Start here page (2026-12-11): their words live in home-front.js as NF_HOME and NF_SH
     (placed on the page by that script), so read them from there for the crawler version too. */
  $nfsrc = ($path === '/' || $path === '/start-here') ? (string) @file_get_contents(__DIR__ . '/home-front.js') : '';
  if ($nfsrc !== '' && preg_match('#var ' . ($path === '/' ? 'NF_HOME' : 'NF_SH') . '=("(?:\\\\.|[^"\\\\])*");#s', $nfsrc, $nfm)) {
    $nfh = json_decode($nfm[1]);
    if (is_string($nfh)) {
      $nfh = preg_replace('#<(form|script|style|button)\b.*?</\1>#is', ' ', $nfh);
      $nfh = preg_replace('#<h1\b[^>]*>(.*?)</h1>#is', '<h2>$1</h2>', $nfh);
      $nfh = preg_replace('#<a\b[^>]*\shref="([^"]*)"[^>]*>#i', '<a href="$1">', $nfh);
      $nfh = preg_replace('#<(h2|h3|p|ul|ol|li|strong)\b[^>]*>#i', '<$1>', $nfh);
      $nfh = strip_tags($nfh, '<h2><h3><p><ul><ol><li><strong><a>');
      $nfh = trim(preg_replace('#\s*\n\s*#', "\n", $nfh));
      if ($nfh !== '') $ns .= '<div>' . $nfh . '</div>';
    }
  }
  if (isset($FULL[$path])) {
    $ft = biscuit_page_text($html, $FULL[$path]);
    if ($ft !== '') $ns .= '<div>' . $ft . '</div>';
  }
  $ns .= '<h2>More from Biscuit the Camping Bulldog</h2><ul>';
  foreach ($NAV as $u => $label) if ($u !== $path) $ns .= '<li><a href="' . $u . '">' . $e2($label) . '</a></li>';
  $ns .= '</ul><p>Contact: <a href="mailto:biscuit@biscuitthecampingbulldog.com">biscuit@biscuitthecampingbulldog.com</a></p></div></noscript>';
  $html = preg_replace_callback('#<body>#i', function ($m) use ($ns) { return '<body>' . $ns; }, $html, 1);
}
/* Speed (2026-12-04): on vet pages, start downloading the vet list right away, alongside the page's
   own scripts, instead of waiting for them to finish first. Same address as index.html uses, so it is only fetched once. */
if (($path === '/vets' || $STATE_KEY !== '') && $VET_SRC !== '') {
  $hp = stripos($html, '</head>');
  if ($hp !== false) $html = substr_replace($html, '<link rel="preload" href="/' . $VET_SRC . '" as="script">' . "\n", $hp, 0);
}
$html = preg_replace('#<html>#i', '<html lang="en">', $html, 1);
/* Lighter pages (2026-12-11): leave the site-wide layouts and app code out of each page and load them
   once from site-app.php, which phones keep and reuse for every page. ?full=1 shows the old full page.
   The offline helper's own background saves (not a page being opened) get the full page, so the copy kept
   for no-signal use never depends on a second file. */
require_once __DIR__ . '/site-app.php';
header('Vary: Sec-Fetch-Dest');
$fetch_dest = isset($_SERVER['HTTP_SEC_FETCH_DEST']) ? $_SERVER['HTTP_SEC_FETCH_DEST'] : '';
$use_lite = !isset($_GET['full']) && ($fetch_dest === '' || $fetch_dest === 'document' || isset($_GET['lite']));
if ($use_lite && strpos($html, '<script defer src="./support.js"></script>') !== false) {
  $parts = biscuit_app_parts($html);
  $ver = biscuit_app_version();
  if ($parts && $ver !== '' && biscuit_app_js($parts[1], $parts[2]) !== null) {
    $html = str_replace('<script defer src="./support.js"></script>', '<script defer src="/site-app.php?v=' . $ver . '"></script>' . "\n" . '<script defer src="./support.js"></script>', $parts[0]);
  }
}
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');
/* Speed (2026-12-01): give each page a fingerprint. A phone that already has this exact page
   gets a tiny "nothing changed" answer instead of the whole page again. */
$etag = md5($html);
header('ETag: "' . $etag . '"');
$inm = isset($_SERVER['HTTP_IF_NONE_MATCH']) ? $_SERVER['HTTP_IF_NONE_MATCH'] : '';
if ($inm !== '' && strpos($inm, $etag) !== false) { http_response_code(304); exit; }
echo $html;
