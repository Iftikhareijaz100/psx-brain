<?php
/* Shared parts of PSX Brain: storage, study intake, phone notifications, share checks. Used by the timer and by the private page. */
if (!defined('GOLD')) { http_response_code(404); exit; }
const HOST = 'gold.solarrequests.com';

function g_load($f) { $j = is_file($f) ? json_decode((string)file_get_contents($f), true) : null; return is_array($j) ? $j : []; }
function g_save($f, $x) {
  $t = $f.'.'.bin2hex(random_bytes(4)).'.tmp'; $s = json_encode($x, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION);
  if ($s === false || file_put_contents($t, $s) !== strlen($s)) { @unlink($t); return false; }
  @chmod($t, 0600); return rename($t, $f);
}
function g_change($f, $fn) {                                     // read, change, write, one at a time
  $l = fopen("$f.lock", 'c'); if (!$l || !flock($l, LOCK_EX)) return false;
  $x = g_load($f); $r = $fn($x); $ok = $r === false ? false : g_save($f, $x); flock($l, LOCK_UN); fclose($l); return $ok;
}
function g_day($s) { return preg_match('/^\d{4}-\d\d-\d\d/', (string)$s) ? substr($s, 0, 10) : ''; }
function g_pk($t) { return gmdate('Y-m-d', $t + 18000); }         // the date in Pakistan
function g_iso($t) { return gmdate('Y-m-d\TH:i:s', $t + 18000).'+05:00'; }
function g_n($x) { return number_format($x, $x < 100 ? 2 : ($x < 1000 ? 1 : 0)); }
function g_wd($a, $b) { $n = 0; for ($d = strtotime($a.' UTC')+86400; $d <= strtotime($b.' UTC'); $d += 86400) if (gmdate('N',$d) < 6) $n++; return $n; }

/* ---------- alerts ---------- */
function g_alert($dir, $id, $kind, $title, $body, $at) {          // newest 80 kept; the same id is stored once
  $new = false;
  g_change("$dir/alerts.json", function (&$x) use ($id,$kind,$title,$body,$at,&$new) {
    foreach ($x as $a) if ($a['id'] === $id) return false;
    $new = true; $x[] = ['id'=>$id,'kind'=>$kind,'title'=>$title,'body'=>$body,'at'=>$at];
    usort($x, fn($a,$b)=>strtotime($a['at']) <=> strtotime($b['at'])); $x = array_slice($x, -80);
  });
  return $new;
}

/* ---------- phone notifications (Web Push, no outside service or app) ---------- */
function b64u($s) { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function g_vapid($dir) {
  $f = "$dir/vapid.json"; $v = g_load($f); if (isset($v['pem'],$v['pub'])) return $v;
  $k = openssl_pkey_new(['curve_name'=>'prime256v1','private_key_type'=>OPENSSL_KEYTYPE_EC]); if (!$k || !openssl_pkey_export($k, $pem)) return [];
  $d = openssl_pkey_get_details($k)['ec'];
  g_change($f, function (&$x) use ($pem,$d) { if (isset($x['pem'])) return false; $x = ['pem'=>$pem,'pub'=>b64u("\x04".str_pad($d['x'],32,"\0",STR_PAD_LEFT).str_pad($d['y'],32,"\0",STR_PAD_LEFT))]; });
  return g_load($f);
}
function g_jwt($v, $aud, $now) {
  $d = b64u('{"typ":"JWT","alg":"ES256"}').'.'.b64u(json_encode(['aud'=>$aud,'exp'=>$now+43200,'sub'=>'https://'.HOST], JSON_UNESCAPED_SLASHES));
  if (!openssl_sign($d, $s, $v['pem'], OPENSSL_ALGO_SHA256)) return '';
  $p = 2; if (ord($s[1]) & 0x80) $p += ord($s[1]) & 0x7f; $o = '';   // from the DER form to two 32-byte numbers
  for ($i = 0; $i < 2; $i++) { $n = ord($s[$p+1]); $o .= str_pad(ltrim(substr($s, $p+2, $n), "\0"), 32, "\0", STR_PAD_LEFT); $p += 2+$n; }
  return $d.'.'.b64u($o);
}
function g_push_ok($u) {                                         // only the real push services of the browsers
  $p = parse_url((string)$u); if (!$p || ($p['scheme'] ?? '') !== 'https' || isset($p['port']) || isset($p['user']) || strlen($u) > 1000) return false;
  $h = strtolower($p['host'] ?? '');
  return $h === 'fcm.googleapis.com' || (bool)preg_match('/(^|\.)(push\.services\.mozilla\.com|notify\.windows\.com|push\.apple\.com)$/', $h);
}
function g_post($url, $head) {
  $c = curl_init($url); curl_setopt_array($c, [CURLOPT_POST=>1, CURLOPT_POSTFIELDS=>'', CURLOPT_HTTPHEADER=>$head, CURLOPT_RETURNTRANSFER=>1, CURLOPT_TIMEOUT=>10, CURLOPT_CONNECTTIMEOUT=>5, CURLOPT_FOLLOWLOCATION=>0]);
  curl_exec($c); $r = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c); return $r;
}
function g_due($dir, $now) {                                    // what the phone has not been told yet: opportunities, big moves, big news. Routine notes never ring
  $N = g_load("$dir/notify.json"); $told = $N['told'] ?? []; $o = []; $d = g_pk($now); $news = ($N['nd'] ?? '') === $d ? $N['nn'] : 0;
  foreach (g_load("$dir/alerts.json") as $a) { if (!in_array($a['kind'], ['action','big','news','report'], true) || strtotime($a['at']) < $now-($a['kind'] === 'report' ? 14400 : 129600) || in_array($a['id'], $told, true)) continue;
    if ($a['kind'] === 'news' && ++$news > 2) continue; $o[] = $a['id']; }
  return $o;
}
function g_night($now) { $h = (int)gmdate('Gi', $now+18000); return $h >= 2300 || $h < 730; }
function g_told($dir, $now, $ids) {
  $k = array_column(g_load("$dir/alerts.json"), 'kind', 'id'); $n = count(array_filter($ids, fn($i)=>($k[$i] ?? '') === 'news'));
  g_change("$dir/notify.json", function (&$x) use ($ids,$now,$n) { $d = g_pk($now); $x['told'] = array_slice(array_merge($x['told'] ?? [], $ids), -200); $x['nn'] = (($x['nd'] ?? '') === $d ? $x['nn'] : 0)+$n; $x['nd'] = $d; $x['tries'] = 0; });
}
function g_push($dir, $now, $post = 'g_post', $only = null) {     // an empty signal; the phone then fetches the alert itself
  $due = []; if (!$only) { $due = g_due($dir, $now); if (!$due) return ['sent'=>0,'failed'=>0]; if (g_night($now)) return ['sent'=>0,'failed'=>0,'held'=>count($due)];   // shops and the exchange are shut: ring at 7:30
    g_change("$dir/notify.json", function (&$x) use ($due,$now) { $x['last'] = $due; $x['at'] = $now; }); }
  $subs = g_load("$dir/subs.json"); if (!$subs) { if ($due) g_told($dir, $now, $due); return ['sent'=>0,'failed'=>0]; } $v = g_vapid($dir); if (!$v) return ['sent'=>0,'failed'=>count($subs)];
  $ok = 0; $bad = 0; $gone = [];
  foreach ($subs as $id=>$s) {
    if ($only && $id !== $only) continue;
    if (!g_push_ok($s['u'])) { $gone[] = $id; continue; } $p = parse_url($s['u']);
    $r = $post($s['u'], ['Authorization: vapid t='.g_jwt($v, 'https://'.$p['host'], $now).', k='.$v['pub'], 'TTL: 86400', 'Urgency: high', 'Content-Length: 0']);
    if ($r >= 200 && $r < 300) $ok++; else { $bad++; if ($r === 404 || $r === 410) $gone[] = $id; }
  }
  if ($gone) g_change("$dir/subs.json", function (&$x) use ($gone) { foreach ($gone as $g) unset($x[$g]); });
  if ($due) { $t = $ok ? 5 : (g_load("$dir/notify.json")['tries'] ?? 0)+1; if ($t >= 5) g_told($dir, $now, $due); else g_change("$dir/notify.json", function (&$x) use ($t) { $x['tries'] = $t; }); }
  return ['sent'=>$ok,'failed'=>$bad];
}

/* ---------- the studies hand over their results here ---------- */
function g_good_brain($B, $D) {
  if (!isset($B['title'],$B['date'],$B['goldtext']['v'],$B['companies'],$D['read']['GOLD']['parts_usd'],$D['val']['GOLD']['t'],$D['plan'])) return 'parts are missing';
  $p = $D['read']['GOLD']['parts_usd']; $t = $D['val']['GOLD']['t'];
  if (count($p) !== 3 || !($p[0] > $p[1] && $p[1] > $p[2] && $p[2] > 300)) return 'the gold levels are out of order';
  if (count($t) !== 3 || $t[0] > $t[1] || $t[1] > $t[2]) return 'the gold forecasts are out of order';
  if (count($B['companies']) < 5) return 'companies are missing';
  foreach ($B['companies'] as $c) if (!isset($c['s'],$c['n'],$c['v'],$D['read'][$c['s']]['fair'],$D['val'][$c['s']])) return 'a company is incomplete';
  return '';
}
function g_ingest($dir, $now) {
  $f = "$dir/inbox.txt"; if (!is_file($f)) return '';             // first line: PSXBRAIN and a checksum; then the study as plain JSON
  $raw = str_replace("\r\n", "\n", (string)file_get_contents($f, false, null, 0, 600000)); $why = ''; $x = null; $took = $drop = []; $p = strpos($raw, "\n"); $j = $p ? trim(substr($raw, $p)) : '';
  if (!preg_match('/^PSXBRAIN ([0-9a-f]{12})$/', trim(substr($raw, 0, (int)$p)), $m) || substr(hash('sha256', $j), 0, 12) !== $m[1]) $why = 'the package was damaged on the way';
  else { $x = json_decode($j, true); if (!is_array($x)) $why = 'the package could not be read'; }
  if (!$why && isset($x['brain'])) {
    $B = $x['brain']; $D = $x['data'] ?? []; $why = g_good_brain($B, $D); $old = g_load("$dir/brain.json");
    if (!$why && ($old['brain']['date'] ?? '') > $B['date']) $why = 'it is older than the one already here';
    if (!$why && $B['date'] > g_pk($now)) $why = 'its date is in the future';
    if (!$why) { if ($old) g_save("$dir/brain.prev.json", $old); g_save("$dir/brain.json", ['at'=>g_iso($now),'brain'=>$B,'data'=>$D]); g_plan($dir, $D); }
  }
  if (!$why) {
    $a = $x['alert'] ?? null;
    if (is_array($a) && isset($a['id'],$a['title'],$a['body'],$a['at'])) g_alert($dir, (string)$a['id'], (string)($a['kind'] ?? 'note'), (string)$a['title'], (string)$a['body'], (string)$a['at']);
    if (is_array($x['journal'] ?? null)) g_save("$dir/journal.json", $x['journal']);
    if (is_array($x['closes'] ?? null)) g_change("$dir/closes.json", function (&$c) use ($x) { foreach ($x['closes'] as $d=>$v) if (g_day($d) && is_array($v)) $c[$d] = array_merge($c[$d] ?? [], $v); ksort($c); $c = array_slice($c, -500, null, true); });
    if (is_array($x['halal'] ?? null) && count($x['halal']) > 100) g_save("$dir/halal.json", ['at'=>g_iso($now),'ok'=>array_values($x['halal'])]);
    if (is_array($w = $x['world']['kse100'] ?? null) && is_numeric($w['v'] ?? null) && $w['v'] > 20000 && $w['v'] < 2000000 && g_day($w['at'] ?? '') && g_day($w['at']) <= g_pk($now)) g_change("$dir/world.json", function (&$c) use ($w) { $c['kse100'][g_day($w['at'])] = round((float)$w['v'],2); ksort($c['kse100']); $c['kse100'] = array_slice($c['kse100'], -400, null, true); $c['src'] = substr((string)($w['src'] ?? ''), 0, 300); });   // the exchange's main index, as printed in the papers
    if (is_array($x['events'] ?? null)) g_save("$dir/events.json", array_slice(array_values(array_filter($x['events'], fn($e)=>is_array($e) && g_day($e['d'] ?? '') && is_string($e['t'] ?? null))), 0, 40));
    if (is_array($x['lessons'] ?? null) && function_exists('l_take')) l_take($dir, $now, $x['lessons']);   // why some predictions missed
    if (is_array($x['facts'] ?? null) && function_exists('y_take')) $co = y_take($dir, $now, $x['facts'], ($x['kind'] ?? '') === 'evening' ? g_load("$dir/inputs.json")['facts'] ?? [] : null);      // profit, debt and dividends of companies
    foreach (array_slice(array_merge([$x['idea'] ?? null], array_values((array)($x['ideas'] ?? []))), 0, 8) as $i) {
      if (!is_array($i)) continue; $good = g_good_idea($i); $skip = g_good_skip($i); if (!$good && !$skip) { $drop[] = (string)($i['s'] ?? '?'); continue; } $took[] = $i['s'];
      g_change("$dir/ideas.json", function (&$c) use ($i,$now) { $i['at'] = g_iso($now); $c[$i['s']] = $i; });
    }
  }
  rename($f, "$dir/inbox.done.txt"); g_save("$dir/intake.json", ['at'=>g_iso($now),'ok'=>!$why,'why'=>$why,'kind'=>$x['kind'] ?? '','ideas'=>$took,'refused'=>$drop]+(isset($co) ? ['facts'=>$co] : []));
  return $why ? "study refused: $why" : 'study taken in';
}
function g_plan($dir, $D) {                                      // the watcher follows the newest approved plan by itself
  $P = g_load("$dir/plan.json"); if (!$P) return; $v = $D['val']['GOLD']; $N = $P;
  foreach (['t','spread','prem','street'] as $k) if (isset($v[$k])) $N[$k] = $v[$k];
  $N['done'] = array_values($D['plan']['done'] ?? []);
  if (isset($v['fx'])) { $N['fx'] = $v['fx']; $N['fxat'] = time(); }
  if ($N != $P && (!function_exists('good_plan') || good_plan($N))) g_save("$dir/plan.json", $N);
}
function g_good_idea($i) {
  if (!preg_match('/^[A-Z0-9]{2,10}$/', (string)($i['s'] ?? '')) || !is_string($i['n'] ?? null) || !is_string($i['for'] ?? null) || !is_string($i['against'] ?? null)) return false;
  foreach (['g','pe'] as $k) if (!is_array($i[$k] ?? null) || count($i[$k]) !== 3 || $i[$k][0] > $i[$k][1] || $i[$k][1] > $i[$k][2]) return false;
  return is_numeric($i['eps'] ?? null) && $i['eps'] > 0 && is_numeric($i['dps'] ?? null) && $i['dps'] >= 0 && $i['pe'][0] > 0 && $i['pe'][2] <= 25 && $i['g'][1] <= .3 && count((array)($i['src'] ?? [])) >= 2;
}
function g_good_skip($i) {                                       // looked at and turned down, with the reason
  return preg_match('/^[A-Z0-9]{2,10}$/', (string)($i['s'] ?? '')) && is_string($i['n'] ?? null) && is_string($i['skip'] ?? null) && strlen($i['skip']) > 9 && strlen($i['skip']) < 400;
}
function g_fair($v) { return ($v['eps']*(1+$v['g'][1])*$v['pe'][1] + $v['dps']*.85)/1.16; }   // same formula as the main engine

/* ---------- shares ---------- */
function g_ideas($dir, $now) {                                   // new shares: value from company results, checks from prices
  $out = []; $scan = g_load("$dir/scan.json"); $h = g_load("$dir/halal.json"); $fresh = $h && $now - strtotime($h['at']) < 21*86400;
  foreach (g_load("$dir/ideas.json") as $s=>$i) {
    if (isset($i['skip'])) continue; $q = $scan[$s] ?? null; $f = g_fair($i); $base = ['s'=>$s,'n'=>$i['n'],'fair'=>round($f,2),'for'=>$i['for'],'against'=>$i['against'],'src'=>$i['src'],'at'=>$i['at']]; $lh = $fresh && in_array($s, $h['ok'], true);
    if (!$q) { $out[] = $base + ['p'=>null,'day'=>null,'gap'=>null,'ck'=>['halal'=>$lh],'go'=>false]; continue; } $age = g_wd($q['day'], g_pk($now));   // valued, but its daily price is not here yet
    $ck = ['halal'=>$fresh && in_array($s, $h['ok'], true), 'fresh'=>$age <= 6 && $now - strtotime($i['at']) < 100*86400, 'trend'=>!$q['falling'], 'liquid'=>$q['cr'] >= 1, 'steady'=>!function_exists('j_ok') || j_ok($dir, $s)];
    $out[] = $base + ['p'=>$q['c'],'day'=>$q['day'],'gap'=>round(100*($q['c']/$f-1),1),'ck'=>$ck,'go'=>$q['c'] <= $f && !in_array(false, $ck, true)];
  }
  usort($out, fn($a,$b)=>[$b['go'],$a['gap'] ?? 999] <=> [$a['go'],$b['gap'] ?? 999]); return $out;
}
function g_shares($dir, $now) {                                  // tells once when a share you own, or wait for, reaches a price
  $br = g_load("$dir/brain.json"); if (!$br) return 0; $B = $br['brain']; $D = $br['data']; $px = g_load("$dir/prices.json"); $mine = g_load("$dir/mine.json"); $L = [];
  foreach ($B['companies'] as $c) {
    $s = $c['s']; $r = $D['read'][$s]; $q = $px[$s] ?? null; if (!$q || g_day($q['at']) <= $r['day'] || $now - strtotime($q['at']) > 5*86400) continue;
    $p = $q['p']; $nm = explode(',', $c['n'])[0]; $m = $mine[$s] ?? null; $bad = array_filter(array_diff_key($r['pass'], ['value'=>1,'fresh'=>1]), fn($z)=>!$z);
    if ($p <= $r['fair'] && !$bad && !preg_match('/open question|bad news/i', $c['v']) && !$m && (!function_exists('j_ok') || j_ok($dir, $s))) $L["$s-buy-".round($r['fair'])] = ["$nm reached its buy price: Rs ".g_n($p), "Its buy price is Rs ".g_n($r['fair'])." or less and its other checks passed at the last study. Tonight's study confirms it."];
    if ($m && empty($m['sold']) && $D['val'][$s]['kind'] !== 'fund') {
      if ($p >= 1.5*$m['p']) $L["$s-half-".$m['p']] = ["$nm is 50% above what you paid: sell half", "It is Rs ".g_n($p).". You paid Rs ".g_n($m['p'])."."];
      if ($p <= .7*$m['p']) $L["$s-exit-".$m['p']] = ["$nm is 30% below what you paid: sell", "It is Rs ".g_n($p).". You paid Rs ".g_n($m['p']).". The plan is to sell all of it."];
    }
  }
  foreach (g_ideas($dir, $now) as $i) if ($i['go'] && empty($mine[$i['s']])) $L['idea-'.$i['s'].'-'.round($i['fair'])] = ["New idea: {$i['n']} is below its fair price", "Rs ".g_n($i['p'])." now, fair price Rs ".g_n($i['fair']).". High risk: new ideas have no track record here yet. Open Shares to read why."];
  $new = []; if ($L) g_change("$dir/told.json", function (&$x) use ($L,$now,&$new) { foreach ($L as $k=>$v) if (empty($x[$k]) || $now-$x[$k] > 45*86400) { $x[$k] = $now; $new[$k] = $v; } if (!$new) return false; });
  foreach ($new as $k=>$v) g_alert($dir, gmdate('Ymd-Hi', $now+18000)."-$k", 'action', $v[0], $v[1], g_iso($now));
  return $new;
}

/* ---------- one small file with everything the evening study needs from here ---------- */
function g_inputs($dir, $now, $S) {
  $mine = g_load("$dir/mine.json"); $x = ['at'=>g_iso($now),'gold'=>['usd'=>$S['last']['p'] ?? null,'at'=>isset($S['last']['t']) ? g_iso($S['last']['t']) : null],'fx'=>$S['fx'] ?? null,'sick'=>!empty($S['sick']),
    'mine'=>(object)array_map(fn($m)=>['p'=>$m['p'],'d'=>$m['d']], array_filter($mine, fn($m)=>empty($m['sold']))),'sold'=>array_keys(array_filter($mine, fn($m)=>!empty($m['sold']))),'typed'=>(object)g_load("$dir/prices.json"),'next'=>[],'intake'=>g_load("$dir/intake.json")];
  $scan = g_load("$dir/scan.json"); $done = g_load("$dir/ideas.json"); $h = g_load("$dir/halal.json"); $K = g_load("$dir/rank.json")['s'] ?? []; $wn = function_exists('ps_want') ? ps_want($dir) : []; uksort($scan, fn($a,$b)=>[$wn[$a] ?? 9, $K[$a]['rank'] ?? 9999, -$scan[$a]['cr']] <=> [$wn[$b] ?? 9, $K[$b]['rank'] ?? 9999, -$scan[$b]['cr']]); $L = [];   // the owner's list, then the first in line, then the strongest
  $open = fn($s)=>(!$h || in_array($s, $h['ok'], true)) && (!isset($done[$s]) || $now - strtotime($done[$s]['at']) > 75*86400);
  foreach ($scan as $s=>$q) if (!$q['falling'] && $q['cr'] >= 1 && $open($s) && (!function_exists('j_ok') || j_ok($dir, $s))) $L[] = ['s'=>$s] + $q;
  if (defined('LOOK')) foreach (LOOK as [$s,$n]) if (!isset($scan[$s]) && $open($s)) $L[] = ['s'=>$s,'n'=>$n];   // without prices: value it first, compare later
  $x['next'] = array_slice($L, 0, 3); $x['news'] = [];           // up to three shares to value, and what the papers wrote in the last day
  foreach (g_load("$dir/news.json")['items'] ?? [] as $i) if ($i['at'] > $now-93600 && count($x['news']) < 30) $x['news'][] = ['s'=>implode(' ', $i['s']),'t'=>$i['t'],'u'=>$i['u'],'at'=>g_iso($i['at'])];
  if (function_exists('l_missed')) { $x['missed'] = l_missed($dir, $now); $x['lessons'] = array_slice(array_map(fn($z)=>[$z['s'],$z['c'],$z['t']], g_load("$dir/lessons.json")), -15); }
  if (function_exists('c_look')) { $f = array_merge(array_column(g_load("$dir/brain.json")['brain']['companies'] ?? [], 's'), array_keys(g_load("$dir/ideas.json")), array_keys((array)$x['mine'])); $x['unusual'] = array_values(array_filter(g_load("$dir/scout.json")['e'] ?? [], fn($e)=>in_array($e['s'], $f, true) && $e['k'] !== 'quiet')); }
  if (function_exists('y_next')) $x['facts'] = y_next($dir, $now);
  g_save("$dir/inputs.json", $x);
}

/* ---------- puts the page's own files back if an update of the website removed or changed them ---------- */
function g_heal($home, $dir) {
  $src = "$dir/site"; $web = "$home/domains/".substr(HOST, 5).'/public_html'; $dst = "$web/gold"; if (!is_dir($web)) return '';
  if (!is_dir($src)) { if (!is_file("$dst/index.php") || !is_file("$dst/font.woff2")) return ''; mkdir($src, 0700); foreach (scandir($dst) as $f) if (is_file("$dst/$f") && $f !== 'default.php') copy("$dst/$f", "$src/$f"); return 'page files kept safe'; }
  if (!is_file("$src/index.php") || (!is_dir($dst) && !@mkdir($dst, 0755))) return ''; $n = 0;
  foreach (scandir($src) as $f) if (is_file("$src/$f") && filesize("$src/$f") > 0 && (!is_file("$dst/$f") || md5_file("$src/$f") !== md5_file("$dst/$f"))) { $t = "$dst/.new-".bin2hex(random_bytes(3)); if (copy("$src/$f", $t) && chmod($t, 0644) && rename($t, "$dst/$f")) $n++; else @unlink($t); }
  return $n ? "page files put back: $n" : '';
}
