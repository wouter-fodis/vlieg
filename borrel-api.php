<?php
// Opslag voor de borrel-app (borrel/index.html op GitHub Pages).
// Elke borrel is een JSON-bestand buiten public_html (domains/fodis.nl/fly-borrel/),
// met als reserve fly/borrel-data/ met een .htaccess die alles weigert.
// Geen accounts: wie de link heeft, kan zich aanmelden. De organisator krijgt een
// geheime sleutel, elke gast een eigen sleutel voor zijn aanmelding. We bewaren
// alleen de hash van die sleutels.

$ALLOWED_ORIGINS = ['https://wouter-fodis.github.io', 'https://fodis.nl', 'https://www.fodis.nl'];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $ALLOWED_ORIGINS, true)) {
    header("Access-Control-Allow-Origin: $origin");
    header('Vary: Origin');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const MAX_GUESTS = 150;

function out($data, $code = 200) { http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }
function fail($msg, $code = 400) { out(['error' => $msg], $code); }

function data_dir() {
    foreach ([dirname(__DIR__, 2) . '/fly-borrel', __DIR__ . '/borrel-data'] as $d) {
        if (is_dir($d) || @mkdir($d, 0750, true)) {
            if (strpos($d, '/borrel-data') !== false && !is_file("$d/.htaccess")) {
                @file_put_contents("$d/.htaccess", "Require all denied\nDeny from all\n");
            }
            if (is_writable($d)) return $d;
        }
    }
    return null;
}
function clean($s, $max) {
    $s = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', (string)$s));
    return mb_substr($s, 0, $max);
}
function valid_id($id) { return is_string($id) && preg_match('/^b-[a-z0-9]{10}$/', $id); }
function valid_st($st) { return is_string($st) && preg_match('/^[a-z_]{1,8}$/', $st); }
function new_key($len = 16) { return bin2hex(random_bytes($len)); }
function cats($c) {
    $ok = array_values(array_intersect(['eten', 'drinken', 'dansen', 'activiteit'], is_array($c) ? $c : []));
    return $ok ?: ['drinken'];
}
function h($key) { return hash('sha256', (string)$key); }

// Openbare weergave: zonder sleutelhashes
function public_view($ev) {
    return [
        'id' => $ev['id'], 'title' => $ev['title'], 'date' => $ev['date'], 'time' => $ev['time'],
        'chosen' => $ev['chosen'] ?? '', 'cats' => $ev['cats'] ?? ['drinken'],
        'guests' => array_map(function ($g) {
            $o = ['gid' => $g['gid'], 'name' => $g['name'], 'mode' => $g['mode'] ?? 'ov', 'st' => $g['st'], 'n' => $g['n'], 'at' => $g['at']];
            if (($g['mode'] ?? 'ov') !== 'ov') { $o['lat'] = $g['lat']; $o['lon'] = $g['lon']; $o['place'] = $g['place']; }
            return $o;
        }, array_values($ev['guests'])),
    ];
}

$dir = data_dir();
if (!$dir) fail('Opslag niet beschikbaar', 500);

// Adres of plaats zoeken (Nominatim, alleen Nederland), 1 dag gecachet
function nominatim($path, $cacheKey, $dir) {
    $cdir = "$dir/geo"; if (!is_dir($cdir)) @mkdir($cdir, 0750, true);
    $cfile = "$cdir/" . hash('sha256', $cacheKey) . '.json';
    if (is_file($cfile) && filemtime($cfile) > time() - 86400) return json_decode(file_get_contents($cfile), true);
    $ch = curl_init("https://nominatim.openstreetmap.org/$path");
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
        CURLOPT_USERAGENT => 'fodis-borrel (https://fodis.nl/fly/)', CURLOPT_HTTPHEADER => ['Accept-Language: nl']]);
    $body = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    $j = $code === 200 ? json_decode($body, true) : null;
    if ($j !== null) file_put_contents($cfile, json_encode($j), LOCK_EX);
    return $j;
}
function place_name($a) {
    return $a['city'] ?? $a['town'] ?? $a['village'] ?? $a['municipality'] ?? $a['suburb'] ?? '';
}
if (isset($_GET['geo'])) {
    $q = clean($_GET['geo'], 100);
    if (mb_strlen($q) < 2) fail('Te kort');
    $j = nominatim('search?format=jsonv2&addressdetails=1&limit=5&countrycodes=nl&q=' . urlencode($q), "s|$q", $dir);
    if (!is_array($j)) fail('Zoeken lukte niet', 502);
    $res = [];
    foreach ($j as $r) {
        $a = $r['address'] ?? []; $place = place_name($a) ?: clean($r['name'] ?? '', 60);
        $res[] = ['lat' => round((float)$r['lat'], 4), 'lon' => round((float)$r['lon'], 4), 'place' => clean($place, 60),
                  'label' => clean($r['display_name'] ?? $place, 140)];
    }
    out(['results' => $res]);
}
if (isset($_GET['rev'])) {
    [$lat, $lon] = array_map('floatval', explode(',', $_GET['rev'] . ','));
    if ($lat < 50.6 || $lat > 53.7 || $lon < 3.2 || $lon > 7.3) out(['place' => '']);
    $lat = round($lat, 3); $lon = round($lon, 3);
    $j = nominatim("reverse?format=jsonv2&zoom=14&lat=$lat&lon=$lon", "r|$lat,$lon", $dir);
    out(['place' => clean(is_array($j) ? place_name($j['address'] ?? []) : '', 60)]);
}

// Uitgaansgelegenheden rond een station, uit OpenStreetMap (Overpass), 1 dag gecachet
if (isset($_GET['venues'])) {
    $st = $_GET['venues'];
    $lat = (float)($_GET['lat'] ?? 0); $lon = (float)($_GET['lon'] ?? 0);
    if (!valid_st($st) || $lat < 50.6 || $lat > 53.7 || $lon < 3.2 || $lon > 7.3) fail('Ongeldige plek');
    $cdir = "$dir/venues"; if (!is_dir($cdir)) @mkdir($cdir, 0750, true);
    $cfile = "$cdir/$st.json";
    if (is_file($cfile) && filemtime($cfile) > time() - 86400) { echo file_get_contents($cfile); exit; }
    $q = sprintf('[out:json][timeout:25];(' .
        'nwr["amenity"~"^(restaurant|cafe|bar|pub|biergarten)$"]["name"](around:900,%1$F,%2$F);' .
        'nwr["amenity"~"^(nightclub|karaoke_box)$"]["name"](around:2500,%1$F,%2$F);' .
        'nwr["leisure"~"^(bowling_alley|escape_game|amusement_arcade|miniature_golf|trampoline_park)$"]["name"](around:2500,%1$F,%2$F);' .
        'nwr["sport"~"^(laser_tag|10pin|9pin|bowling|billiards|karting|darts)$"]["name"](around:2500,%1$F,%2$F);' .
        ');out center tags;', $lat, $lon);
    $json = null; $tried = [];
    // De hoofdserver zit soms vol (502, meteen); dan door naar de volgende.
    @set_time_limit(120);
    foreach (['https://overpass-api.de/api/interpreter', 'https://maps.mail.ru/osm/tools/overpass/api/interpreter',
              'https://overpass.private.coffee/api/interpreter', 'https://overpass.kumi.systems/api/interpreter'] as $ep) {
        $ch = curl_init($ep);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 35, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => 'data=' . urlencode($q), CURLOPT_USERAGENT => 'fodis-borrel (fodis.nl)']);
        $body = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); $cerr = curl_error($ch); curl_close($ch);
        if ($code === 200 && ($j = json_decode($body, true)) && isset($j['elements'])) { $json = $j; break; }
        $tried[] = parse_url($ep, PHP_URL_HOST) . ' ' . ($code ?: $cerr);
    }
    if (!$json) {
        if (is_file($cfile)) { echo file_get_contents($cfile); exit; }   // oude cache is beter dan niets
        out(['error' => 'Uitgaansgelegenheden konden niet opgehaald worden', 'tried' => $tried], 502);
    }
    $KIND = ['restaurant' => 'restaurant', 'cafe' => "caf\u{e9}", 'bar' => 'bar', 'pub' => 'kroeg', 'biergarten' => 'biergarten',
        'nightclub' => 'club', 'karaoke_box' => 'karaoke', 'bowling_alley' => 'bowling', 'escape_game' => 'escaperoom',
        'amusement_arcade' => 'speelhal', 'miniature_golf' => 'midgetgolf', 'trampoline_park' => 'trampolinepark',
        'laser_tag' => 'lasergamen', '10pin' => 'bowling', '9pin' => 'kegelen', 'bowling' => 'bowling',
        'billiards' => 'biljart', 'karting' => 'karten', 'darts' => 'darts'];
    $res = ['eten' => [], 'drinken' => [], 'dansen' => [], 'activiteit' => []];
    $seen = [];
    foreach ($json['elements'] as $e) {
        $t = $e['tags'] ?? []; $name = clean($t['name'] ?? '', 80);
        $la = $e['lat'] ?? ($e['center']['lat'] ?? null); $lo = $e['lon'] ?? ($e['center']['lon'] ?? null);
        if ($name === '' || $la === null) continue;
        $a = $t['amenity'] ?? ''; $l = $t['leisure'] ?? ''; $s = explode(';', $t['sport'] ?? '')[0];
        if ($a === 'restaurant') { $cat = 'eten'; $k = $a; }
        elseif (in_array($a, ['cafe', 'bar', 'pub', 'biergarten'], true)) { $cat = 'drinken'; $k = $a; }
        elseif ($a === 'nightclub') { $cat = 'dansen'; $k = $a; }
        elseif ($a === 'karaoke_box') { $cat = 'activiteit'; $k = $a; }
        elseif (isset($KIND[$l])) { $cat = 'activiteit'; $k = $l; }
        elseif (isset($KIND[$s])) { $cat = 'activiteit'; $k = $s; }
        else continue;
        $key = $cat . '|' . mb_strtolower($name);
        if (isset($seen[$key])) continue; $seen[$key] = 1;
        $dy = ($la - $lat) * 111320; $dx = ($lo - $lon) * 111320 * cos(deg2rad($lat));
        $web = $t['website'] ?? ($t['contact:website'] ?? '');
        $res[$cat][] = ['name' => $name, 'kind' => $KIND[$k], 'd' => (int)round(sqrt($dx * $dx + $dy * $dy)),
            'lat' => round($la, 5), 'lon' => round($lo, 5),
            'cuisine' => clean(str_replace(['_', ';'], [' ', ', '], $t['cuisine'] ?? ''), 40),
            'web' => preg_match('~^https://~', $web) ? mb_substr($web, 0, 200) : ''];
    }
    foreach ($res as &$list) { usort($list, function ($x, $y) { return $x['d'] - $y['d']; }); $list = array_slice($list, 0, 25); }
    unset($list);
    $out = json_encode(['st' => $st, 'at' => time()] + $res, JSON_UNESCAPED_UNICODE);
    file_put_contents($cfile, $out, LOCK_EX);
    echo $out; exit;
}

// Lezen
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    $id = $_GET['id'] ?? '';
    if (!valid_id($id)) fail('Ongeldige borrel');
    $file = "$dir/$id.json";
    if (!is_file($file)) fail('Borrel niet gevonden', 404);
    $ev = json_decode(file_get_contents($file), true);
    if (!$ev) fail('Borrel beschadigd', 500);
    out(public_view($ev));
}

// Schrijven
$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) fail('Geen geldige invoer');
$action = $in['action'] ?? '';

if ($action === 'create') {
    $title = clean($in['title'] ?? '', 80);
    $date  = preg_match('/^\d{4}-\d{2}-\d{2}$/', $in['date'] ?? '') ? $in['date'] : '';
    $time  = preg_match('/^\d{2}:\d{2}$/', $in['time'] ?? '') ? $in['time'] : '';
    if ($title === '' || $date === '') fail('Naam en datum zijn verplicht');
    $alpha = 'abcdefghijklmnopqrstuvwxyz0123456789';
    do {
        $id = 'b-'; for ($i = 0; $i < 10; $i++) $id .= $alpha[random_int(0, 35)];
    } while (is_file("$dir/$id.json"));
    $admin = new_key();
    $ev = ['id' => $id, 'title' => $title, 'date' => $date, 'time' => $time, 'chosen' => '', 'cats' => cats($in['cats'] ?? []),
           'admin' => h($admin), 'created' => time(), 'guests' => []];
    file_put_contents("$dir/$id.json", json_encode($ev, JSON_UNESCAPED_UNICODE), LOCK_EX);
    out(['id' => $id, 'admin' => $admin] + public_view($ev));
}

// Alle andere acties werken op een bestaande borrel, met een slot op het bestand
$id = $in['id'] ?? '';
if (!valid_id($id)) fail('Ongeldige borrel');
$file = "$dir/$id.json";
if (!is_file($file)) fail('Borrel niet gevonden', 404);
$fp = fopen($file, 'c+');
if (!$fp || !flock($fp, LOCK_EX)) fail('Even bezig, probeer opnieuw', 503);
$ev = json_decode(stream_get_contents($fp), true);
if (!$ev) { flock($fp, LOCK_UN); fail('Borrel beschadigd', 500); }

$isAdmin = isset($in['admin']) && hash_equals($ev['admin'], h($in['admin']));
function save($fp, $ev) {
    ftruncate($fp, 0); rewind($fp);
    fwrite($fp, json_encode($ev, JSON_UNESCAPED_UNICODE)); fflush($fp);
}
function done($fp, $data) { flock($fp, LOCK_UN); fclose($fp); out($data); }
function stop($fp, $msg, $code = 400) { flock($fp, LOCK_UN); fclose($fp); fail($msg, $code); }
// Naam, vervoer en vertrekpunt. Bij fiets/auto: locatie afgerond op ~1 km (privacy).
function guest_fields($in) {
    $name = clean($in['name'] ?? '', 40);
    // 'plaats' = alleen waar je vandaan komt (huidige app); ov/fiets/auto voor oudere aanmeldingen
    $mode = in_array($in['mode'] ?? 'ov', ['plaats', 'ov', 'fiets', 'auto'], true) ? ($in['mode'] ?? 'ov') : 'ov';
    $n = max(1, min(20, (int)($in['n'] ?? 1)));
    $f = ['name' => $name, 'mode' => $mode, 'n' => $n, 'st' => '', 'lat' => null, 'lon' => null, 'place' => ''];
    if ($mode === 'ov') {
        $f['st'] = valid_st($in['st'] ?? '') ? $in['st'] : '';
        $f['ok'] = $name !== '' && $f['st'] !== '';
    } else {
        $lat = (float)($in['lat'] ?? 0); $lon = (float)($in['lon'] ?? 0);
        $f['lat'] = round($lat, 2); $f['lon'] = round($lon, 2);
        $f['place'] = clean($in['place'] ?? '', 60);
        $f['ok'] = $name !== '' && $lat > 50.6 && $lat < 53.7 && $lon > 3.2 && $lon < 7.3;
    }
    return $f;
}

switch ($action) {
    case 'join':
        $f = guest_fields($in);
        if (!$f['ok']) stop($fp, 'Vul je naam en een geldig vertrekpunt in Nederland in');
        if (count($ev['guests']) >= MAX_GUESTS) stop($fp, 'Deze borrel is vol');
        $gid = 'g' . bin2hex(random_bytes(5));
        $key = new_key();
        unset($f['ok']);
        $ev['guests'][$gid] = ['gid' => $gid] + $f + ['at' => time(), 'key' => h($key)];
        save($fp, $ev);
        done($fp, ['gid' => $gid, 'key' => $key] + public_view($ev));

    case 'edit':
    case 'leave':
        $gid = $in['gid'] ?? '';
        if (!isset($ev['guests'][$gid])) stop($fp, 'Aanmelding niet gevonden', 404);
        $own = isset($in['key']) && hash_equals($ev['guests'][$gid]['key'], h($in['key']));
        if (!$own && !$isAdmin) stop($fp, 'Dit is niet jouw aanmelding', 403);
        if ($action === 'leave') {
            unset($ev['guests'][$gid]);
        } else {
            $f = guest_fields($in);
            if (!$f['ok']) stop($fp, 'Vul je naam en een geldig vertrekpunt in Nederland in');
            unset($f['ok']);
            $ev['guests'][$gid] = array_merge($ev['guests'][$gid], $f);
        }
        save($fp, $ev);
        done($fp, public_view($ev));

    case 'choose':
        if (!$isAdmin) stop($fp, 'Alleen de organisator kan dit', 403);
        $c = $in['chosen'] ?? '';
        if ($c !== '' && !valid_st($c)) stop($fp, 'Ongeldig station');
        $ev['chosen'] = $c;
        save($fp, $ev);
        done($fp, public_view($ev));

    case 'cats':
        if (!$isAdmin) stop($fp, 'Alleen de organisator kan dit', 403);
        $ev['cats'] = cats($in['cats'] ?? []);
        save($fp, $ev);
        done($fp, public_view($ev));

    case 'delete':
        if (!$isAdmin) stop($fp, 'Alleen de organisator kan dit', 403);
        flock($fp, LOCK_UN); fclose($fp);
        @unlink($file);
        out(['deleted' => true]);

    default:
        stop($fp, 'Onbekende actie');
}
