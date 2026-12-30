<?php
/* The watching part of the brain. Runs every minute, right after the gold price was read: big moves, the rupee, what drives gold, official rate decisions,
   your own price alerts, activity log, backup and self-check. It informs. It never creates a buy or sell signal of its own. */
if (!defined('GOLD')) { http_response_code(404); exit; }
$GLOBALS['B_EV'] = []; $GLOBALS['B_N'] = [];

function b_get($url) {
  $c = curl_init($url); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER=>1, CURLOPT_TIMEOUT=>15, CURLOPT_CONNECTTIMEOUT=>6, CURLOPT_FOLLOWLOCATION=>1, CURLOPT_MAXREDIRS=>2, CURLOPT_ENCODING=>'', CURLOPT_USERAGENT=>'gold-watch/1 (personal)']);
  $b = (string)curl_exec($c); $r = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c); return $r === 200 ? $b : '';
}
function b_json($get, $url) { $j = json_decode($get($url), true); return is_array($j) ? $j : []; }
function b_say($k, $t) { $GLOBALS['B_EV'][] = [$k, $t]; }         // one line in the activity list
function b_add($k, $n = 1) { $GLOBALS['B_N'][$k] = ($GLOBALS['B_N'][$k] ?? 0) + $n; }
function b_flush($dir, $now) {
  $L = g_load("$dir/log.json"); $d = g_pk($now); if (($L['day'] ?? '') !== $d) { $L['day'] = $d; $L['n'] = []; }
  foreach ($GLOBALS['B_N'] as $k=>$n) $L['n'][$k] = ($L['n'][$k] ?? 0) + $n;
  foreach ($GLOBALS['B_EV'] as [$k,$t]) $L['ev'][] = [$now, $k, $t]; $L['ev'] = array_slice($L['ev'] ?? [], -140);
  $GLOBALS['B_EV'] = []; $GLOBALS['B_N'] = []; g_save("$dir/log.json", $L);
}
function b_rs($usd, $S, $P, $k = 'prem') { return round($usd*.375*$S['fx']*$P[$k], -2); }
function b_open($t) { $d = (int)gmdate('N',$t); $h = (int)gmdate('G',$t); return !($d === 6 || ($d === 7 && $h < 23) || ($d === 5 && $h >= 22) || $h === 22); }

/* ---------- prices of the last days, for the day chart and for spotting big moves ---------- */
function b_ticks($dir, $S, $now) {
  $T = g_load("$dir/ticks.json") + ['m'=>[],'h'=>[]]; $L = $S['last'] ?? null; if (!$L || $now-$L['t'] > 600) return $T; $x = [$L['t'], round($L['p'],2)]; $ch = false;
  if (!$T['m'] || $L['t']-end($T['m'])[0] >= 285) { $T['m'][] = $x; $T['m'] = array_slice($T['m'], -600); $ch = true; }
  if (!$T['h'] || $L['t']-end($T['h'])[0] >= 1785) { $T['h'][] = $x; $T['h'] = array_slice($T['h'], -700); $ch = true; }
  if ($ch) g_save("$dir/ticks.json", $T); return $T;
}
function b_closes($dir, $S) {                                    // every daily close we know, oldest first
  $h = g_load("$dir/history.json"); $o = []; foreach ($h['s']['GOLD'] ?? [] as $i=>$p) if ($p) $o[$h['d'][$i]] = $p;
  foreach (g_load("$dir/closes.json") as $d=>$c) if (!empty($c['GOLD'])) $o[$d] = $c['GOLD']; foreach ($S['days'] ?? [] as $x) $o[$x[0]] = $x[3]; ksort($o); return $o;
}
function b_vol($C) { $v = array_slice(array_values($C), -61); $r = []; for ($i = 1; $i < count($v); $i++) $r[] = $v[$i]/$v[$i-1]-1; $n = count($r); if ($n < 20) return .012; $m = array_sum($r)/$n; return sqrt(array_sum(array_map(fn($x)=>($x-$m)**2, $r))/($n-1)); }
function b_at($T, $C, $t) {                                      // the last price at or before a moment
  $b = null; foreach (['h','m'] as $k) foreach ($T[$k] as $x) if ($x[0] <= $t && (!$b || $x[0] > $b[0])) $b = $x;
  if ($b && $t-$b[0] < 4*86400) return $b[1]; $d = gmdate('Y-m-d', $t); $p = null; foreach ($C as $k=>$v) if ($k <= $d) $p = $v; return $p;
}
function b_second($dir, $now, $get, $age = 900) {                 // a gold-backed token, traded day and night: only used to check the first source
  $s = g_load("$dir/second.json"); if (($s['at'] ?? 0) > $now-$age) return $s; $j = b_json($get, 'https://api.kraken.com/0/public/Ticker?pair=PAXGUSD'); $p = $j['result']['PAXGUSD']['c'][0] ?? null;
  if (!is_numeric($p) || $p < 500 || $p > 50000) return $now-($s['at'] ?? 0) < 1800 ? $s : []; $s = ['p'=>round((float)$p,2),'at'=>$now]; g_save("$dir/second.json", $s); b_add('second'); return $s;
}
function b_agree($dir, $now, $get, $p) { $s = b_second($dir, $now, $get, 150); return !$s || abs($s['p']/$p-1) <= .025; }

function b_moves($dir, $S, $P, $T, $now, $get) {
  $L = $S['last'] ?? null; if (!$L || $now-$L['t'] > 600 || !b_open($now)) return ''; $p = $L['p']; $C = b_closes($dir, $S); $vol = b_vol($C); $M = g_load("$dir/moves.json"); $said = '';
  $lim = ['d'=>max(.02, min(.03, 2.5*$vol)), 'w'=>max(.05, min(.07, 2.5*$vol*sqrt(5)))]; $out = ['vol'=>round($vol,5),'lim'=>$lim];
  foreach (['w'=>[7*86400,'a week'],'d'=>[86400,'a day']] as $k=>[$back,$word]) {
    $q = b_at($T, $C, $now-$back); if (!$q) continue; $c = $p/$q-1; $out[$k] = round($c,5); $out[$k.'0'] = $q; $dirn = $c < 0 ? -1 : 1; $z = $M['told'][$k] ?? null;
    if (abs($c) < $lim[$k]) { $M['hit'][$k] = 0; continue; }
    if ($z && $z['dir'] === $dirn && $now-$z['t'] < ($k === 'd' ? 3 : 7)*86400 && $dirn*($p/$z['p']-1) < $lim[$k]) continue;      // already told, and it has not gone another step
    $M['hit'][$k] = ($M['hit'][$k] ?? 0)+1; if ($M['hit'][$k] < 3) continue;                                             // three readings in a row
    if (!b_agree($dir, $now, $get, $p)) { b_say('check', 'A big gold move did not match the second source, so no alert was sent'); $M['hit'][$k] = 0; continue; }
    $M['hit'][$k] = 0; foreach (['d','w'] as $j) $M['told'][$j] = ['dir'=>$dirn,'t'=>$now,'p'=>$p];                            // one alert, not two, for the same move
    $lv = array_values(array_filter(levels($P), fn($x)=>$x < $p)); $n = $lv ? 'Your next buy price is Rs '.number_format(b_rs($lv[0],$S,$P)).', '.number_format(100*(1-$lv[0]/$p),1).'% lower.' : 'It is below all three of your buy prices.';
    $nw = ''; foreach (g_load("$dir/news.json")['items'] ?? [] as $i) if (in_array('GOLD', $i['s'], true) && $i['at'] > $now-86400) { $nw = " In the news: {$i['t']} ({$i['src']})."; break; }
    $odd = abs($c) > .08 ? ' A move this large can also be a wrong price, so check a dealer first.' : '';
    if (g_alert($dir, gmdate('Ymd-Hi', $now+18000)."-move-$k", 'big', 'Gold '.($dirn < 0 ? 'fell' : 'rose').' '.number_format(100*abs($c),1)."% in $word", 'It is now Rs '.number_format(b_rs($p,$S,$P))." a tola, from Rs ".number_format(b_rs($q,$S,$P)).". $n$nw$odd This is news, not a signal: in 50 years, gold was higher a month after such a move only about half the time.", g_iso($now))) $said = 'big move';
    break;
  }
  $M = $out + ['told'=>$M['told'] ?? [],'hit'=>$M['hit'] ?? [],'at'=>$now]; if (($old = g_load("$dir/moves.json")) != $M) g_save("$dir/moves.json", $M); return $said;
}

/* ---------- the rupee: a sudden fall lifts gold prices here even when the world price is still ---------- */
function b_rupee($dir, $S, $P, $now, $get) {
  $F = g_load("$dir/rupee.json") + ['log'=>[],'try'=>0]; if ($F['try'] > $now-3*3600) return ''; $F['try'] = $now; $a = b_json($get, 'https://open.er-api.com/v6/latest/USD')['rates']['PKR'] ?? null; $b = b_json($get, 'https://api.frankfurter.dev/v2/rates?base=USD&quotes=PKR')[0]['rate'] ?? null;
  $ok = fn($v)=>is_numeric($v) && $v > 200 && $v < 900; $d = g_pk($now); $said = ''; if ($ok($a) && $ok($b)) { $F['log'][$d] = [round($a,2), round($b,2)]; ksort($F['log']); $F['log'] = array_slice($F['log'], -200, null, true); b_add('rupee');
    $w = null; foreach ($F['log'] as $k=>$v) if ($k <= gmdate('Y-m-d', $now+18000-6*86400)) $w = $v; $w = $w ?? reset($F['log']); $ca = $a/$w[0]-1; $cb = $b/$w[1]-1; $F['week'] = round(($ca+$cb)/2,5);
    if (min(abs($ca),abs($cb)) >= .02 && $ca*$cb > 0 && $now-($F['told'] ?? 0) > 5*86400) { $F['told'] = $now; $F['fx'] = round($a,2); $F['fxat'] = $now; $dn = $ca > 0;
      g_alert($dir, gmdate('Ymd-Hi', $now+18000).'-rupee', 'big', 'The rupee '.($dn ? 'lost' : 'gained').' '.number_format(100*abs($F['week']),1).'% in a week', 'One dollar is now about Rs '.number_format($a,1).'. That alone '.($dn ? 'raises' : 'lowers')." gold prices in Pakistan by about the same amount, even if the world price does not move. Your buy prices are recalculated with the new rate.", g_iso($now)); $said = 'rupee moved'; }
  } g_save("$dir/rupee.json", $F); return $said;
}

/* ---------- what pushes gold up or down: US real interest rate and the dollar (official daily figures) ---------- */
function b_drivers($dir, $now, $get) {
  $D = g_load("$dir/drivers.json"); if (($D['try'] ?? 0) > $now-6*3600) return ''; $D['try'] = $now; $R = $D['real'] ?? []; $U = $D['usd'] ?? [];
  $ms = [gmdate('Ym', $now)]; if (count($R) < 15 || (int)gmdate('j', $now) < 4) array_unshift($ms, gmdate('Ym', $now-28*86400)); if (count($R) < 15) array_unshift($ms, gmdate('Ym', $now-56*86400));
  foreach (array_unique($ms) as $m) if (preg_match_all('~<d:NEW_DATE[^>]*>(\d{4}-\d\d-\d\d)T.*?<d:TC_10YEAR[^>]*>(-?[\d.]+)<~s', $get("https://home.treasury.gov/resource-center/data-chart-center/interest-rates/pages/xml?data=daily_treasury_real_yield_curve&field_tdr_date_value_month=$m"), $x, PREG_SET_ORDER)) foreach ($x as $y) if (abs($y[2]) < 12) $R[$y[1]] = (float)$y[2];
  $j = b_json($get, 'https://api.frankfurter.dev/v1/'.gmdate('Y-m-d', $now-65*86400).'..?base=USD&symbols=EUR,JPY,GBP,CAD,SEK,CHF');
  foreach ($j['rates'] ?? [] as $d=>$r) if (count($r) === 6 && min($r) > 0) $U[$d] = round(50.14348112*pow(1/$r['EUR'],-.576)*pow($r['JPY'],.136)*pow(1/$r['GBP'],-.119)*pow($r['CAD'],.091)*pow($r['SEK'],.042)*pow($r['CHF'],.036), 2);
  $s = b_json($get, 'https://api.gold-api.com/price/XAG')['price'] ?? null; if (is_numeric($s) && $s > 5 && $s < 1000) $D['silver'] = round((float)$s,2);
  if (($D['fd'] ?? '') !== g_pk($now)) { $D['fd'] = g_pk($now); foreach (['fear'=>['finance-vix/main/data/vix-daily.csv',4,5,150],'oil'=>['oil-prices/main/data/brent-daily.csv',1,10,400]] as $k=>[$u,$i,$lo,$hi]) {   // open daily data: the fear index and Brent oil
      $L = explode("\n", trim($get("https://raw.githubusercontent.com/datasets/$u"))); $o = []; foreach (array_slice($L, -90) as $l) { $c = explode(',', trim($l)); if (g_day($c[0]) && is_numeric($c[$i] ?? null) && $c[$i] > $lo && $c[$i] < $hi) $o[$c[0]] = round((float)$c[$i], 2); } if (count($o) > 15) $D[$k] = $o; } }
  ksort($R); ksort($U); $D['real'] = array_slice($R, -90, null, true); $D['usd'] = array_slice($U, -90, null, true); g_save("$dir/drivers.json", $D); b_add('drivers'); b_say('drivers', 'Read the US real interest rate and the strength of the dollar'); return '';
}

/* ---------- official decisions ---------- */
function b_num($s) { $v = 0; foreach (explode('-', $s) as $x) $v += str_contains($x, '/') ? (int)explode('/', $x)[0]/max(1,(int)explode('/', $x)[1]) : (float)$x; return $v; }
function b_fed($dir, $now, $get) {
  $E = g_load("$dir/fed.json"); if (($E['try'] ?? 0) > $now-1800) return ''; $E['try'] = $now; $said = ''; libxml_use_internal_errors(true);
  $x = simplexml_load_string(preg_replace('/^\xEF\xBB\xBF/', '', $get('https://www.federalreserve.gov/feeds/press_monetary.xml')), 'SimpleXMLElement', LIBXML_NONET|LIBXML_NOCDATA); libxml_clear_errors();
  foreach ($x->channel->item ?? [] as $i) { $u = trim((string)$i->link); $at = strtotime((string)$i->pubDate); if (!preg_match('/issues FOMC statement/i', (string)$i->title) || $at < $now-2*86400 || ($E['done'] ?? '') === $u || !str_starts_with($u, 'https://www.federalreserve.gov/')) continue;
    $t = preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($get($u)))); $t = str_replace(["\u{2011}","\u{2010}","\u{2013}"], '-', $t);
    if (!preg_match('~decided to (maintain|keep|raise|increase|lower|reduce) the target range for the federal funds rate[^.]{0,60}?(\d[\d/\-]*) to (\d[\d/\-]*) percent~i', $t, $m)) continue;
    $w = ['maintain'=>0,'keep'=>0,'raise'=>1,'increase'=>1,'lower'=>-1,'reduce'=>-1][strtolower($m[1])]; $E['done'] = $u; $E['last'] = ['way'=>$w,'to'=>round(b_num($m[3]),2),'at'=>$at];
    if (g_alert($dir, gmdate('Ymd', $at).'-fed', 'big', 'The US central bank '.['lowered','kept','raised'][$w+1].' its interest rate', 'The rate is now up to '.number_format(b_num($m[3]),2).'%. '.['Lower US rates usually help gold.','No change, so watch what it says about the next meeting.','Higher US rates usually weigh on gold, and a dip can bring your buy price closer.'][$w+1].' The next study works through it.', g_iso($now))) $said = 'US rate decision'; }
  g_save("$dir/fed.json", $E); return $said;
}
function b_top($dir, $now) {                                     // very big headlines, each kind at most once in three days
  $said = ''; $M = g_load("$dir/told.json"); $ch = false;
  foreach (g_load("$dir/news.json")['items'] ?? [] as $id=>$i) { $k = $i['top'] ?? ''; if (!$k || $i['at'] < $now-43200 || $now-($M["top-$k"] ?? 0) < 3*86400) continue; $M["top-$k"] = $now; $ch = true;
    $w = ['rate'=>'Pakistan\'s central bank has decided on interest rates','gold'=>'New rule or tax on gold in Pakistan','market'=>'Big trouble at the stock exchange','imf'=>'Big IMF news for Pakistan'][$k] ?? 'Big market news';
    if (g_alert($dir, "top-$id", 'big', $w, "{$i['t']} ({$i['src']}). This is news, not a signal. The next study works through it.", g_iso($now))) $said = 'big headline'; }
  if ($ch) g_save("$dir/told.json", $M); return $said;
}

/* ---------- prices you asked to be told about ---------- */
function b_targets($dir, $S, $P, $now) {
  $G = g_load("$dir/targets.json"); if (!$G) return ''; $px = g_load("$dir/prices.json"); $B = g_load("$dir/brain.json")['brain']['companies'] ?? []; $Q = g_load("$dir/quotes.json"); $R = g_load("$dir/rank.json")['s'] ?? []; $hit = [];
  foreach ($G as $id=>$g) { $gold = $g['s'] === 'GOLD'; $oth = ['SILVER'=>.375*($S['fx'] ?? 0)*(function_exists('r_ag') ? r_ag($dir) : 1),'BTC'=>1,'ETH'=>1][$g['s']] ?? 0; $z = $oth ? ($Q[$g['s']] ?? null) : null;
    $p = $gold ? (isset($S['last']) && $now-$S['last']['t'] < 600 ? $S['last']['p']*.375*$S['fx']*$P['prem'] : null) : ($oth ? ($z && $now-$z['t'] < 900 ? $z['p']*$oth : null) : (isset($px[$g['s']]) && strtotime($px[$g['s']]['at']) > strtotime($g['at']) ? $px[$g['s']]['p'] : (isset($R[$g['s']]) && $R[$g['s']]['day'] >= g_day($g['at']) ? $R[$g['s']]['p'] : null)));
    if ($p === null || !($g['dir'] === 'below' ? $p <= $g['p'] : $p >= $g['p'])) continue; $n = ['GOLD'=>'Gold','SILVER'=>'Silver','BTC'=>'Bitcoin','ETH'=>'Ethereum'][$g['s']] ?? ($R[$g['s']]['n'] ?? $g['s']); $us = in_array($g['s'], ['BTC','ETH'], true); foreach ($B as $c) if ($c['s'] === $g['s']) $n = explode(',', $c['n'])[0];
    g_alert($dir, gmdate('Ymd-Hi', $now+18000)."-target-$id", 'action', "$n reached the price you set", "It is ".($us ? '$' : 'Rs ').g_n($gold ? round($p,-2) : ($oth && !$us ? round($p) : $p)).($gold || $g['s'] === 'SILVER' ? ' a tola' : '').". You asked to be told at ".($us ? '$' : 'Rs ').g_n($g['p']).' or '.($g['dir'] === 'below' ? 'less' : 'more').'.', g_iso($now)); $hit[] = $id; }
  if ($hit) g_change("$dir/targets.json", function (&$x) use ($hit) { foreach ($hit as $h) unset($x[$h]); }); return $hit ? 'your price alert' : '';
}

/* ---------- safety ---------- */
const B_NOT = ['rank','scan','hr','cot','names','history','reach','model','boot','chart-long','candle-long','swing-news','swing-mark','flow','scores','team-ask','past','links','psx','psx-news'];      // read again from outside or part of the program, so not copied
const B_REC = ['calls','record','score','xcalls','xrecord','xt','xtrades','autopsy','practice','learn','lessons','fund','views','judged','week','scout','local','chart-log','candle-log','swing','swing-set','team','scorelog','crowd','co','wild','newslog','risklog','keep','board','big','psx-my','psx-log','psx-team','mine','targets','alerts','closes'];      // what can never be read again from outside
function b_ok($f) { return is_file($f) && filesize($f) > 1 && is_array(json_decode((string)file_get_contents($f), true)); }
function b_backup($dir, $now) {                                  // once a day a copy of everything; kept for 7 days, and the first of each month for a year
  $d = g_pk($now); $to = "$dir/backup/$d"; @mkdir("$dir/backup", 0700); $n = $bad = 0;
  if (is_dir($to)) { if ($now-filemtime($to) < 3600 || !array_filter(B_REC, fn($k)=>b_ok("$dir/$k.json") && !is_file("$to/$k.json"))) return ''; } elseif (!@mkdir($to, 0700)) return '';      // a copy with a record missing is made again after an hour
  foreach (glob("$dir/*.json") ?: [] as $f) { $k = basename($f, '.json'); if (in_array($k, B_NOT, true) || str_contains($k, '.') || !b_ok($f)) continue; if (copy($f, "$dir/backup/$d/$k.json") && filesize("$dir/backup/$d/$k.json") === filesize($f)) { @chmod("$dir/backup/$d/$k.json", 0600); $n++; } else $bad++; }
  if (is_file("$dir/chain.txt")) copy("$dir/chain.txt", "$dir/backup/$d/chain.txt.json");
  touch($to, $now); $old = array_values(array_filter(scandir("$dir/backup"), fn($x)=>preg_match('/^\d{4}-\d\d-\d\d$/', $x))); $first = []; foreach ($old as $o) $first[substr($o, 0, 7)] ??= $o; $keep = array_flip(array_merge(array_slice($old, -7), array_slice(array_values($first), -12)));
  foreach ($old as $o) if (!isset($keep[$o])) { array_map('unlink', glob("$dir/backup/$o/*.json")); @rmdir("$dir/backup/$o"); }
  $z = "$dir/backup/long.json.gz"; if (is_dir("$dir/shl") && $now-(int)@filemtime($z) > 6.5*86400) { $A = []; foreach (glob("$dir/shl/*.json") ?: [] as $f) $A[basename($f, '.json')] = g_load($f); if ($A && file_put_contents("$z.new", gzencode(json_encode($A), 6)) > 20) { if (is_file($z)) rename($z, "$dir/backup/long.old.json.gz"); rename("$z.new", $z); @chmod($z, 0600); touch($z, $now); } }      // the long price memory, once a week
  if ($bad) b_say('fault', "The safety copy missed $bad files. The disk may be full"); b_say('safe', "Saved a safety copy of everything ($n files)"); return '';
}
function b_mend($dir, $now) {                                    // a record that was lost or cannot be read comes back from the newest good copy
  $L = null; $m = []; foreach (B_REC as $k) { $f = "$dir/$k.json"; if (b_ok($f)) continue; $L ??= array_reverse(array_values(array_filter(is_dir("$dir/backup") ? scandir("$dir/backup") : [], fn($x)=>preg_match('/^\d{4}-\d\d-\d\d$/', $x)))); foreach ($L as $d) if (b_ok("$dir/backup/$d/$k.json")) { if (is_file($f)) @rename($f, "$f.broken"); if (copy("$dir/backup/$d/$k.json", "$f.tmp") && rename("$f.tmp", $f)) { @chmod($f, 0600); $m[] = $k; } break; } }
  if ($m) b_say('safe', 'Put back from the safety copy: '.implode(', ', $m)); return '';
}
function b_self($dir, $now, $get) {                              // is your page still opening for you
  $X = g_load("$dir/self.json"); if ($now-($X['at'] ?? 0) < (($X['bad'] ?? 0) ? 1200 : 6*3600)) return ''; $ok = str_contains($get('https://'.HOST.'/'), 'PSX Brain'); $X = ['at'=>$now,'bad'=>$ok ? 0 : ($X['bad'] ?? 0)+1]; g_save("$dir/self.json", $X);
  if ($X['bad'] === 4) { g_alert($dir, gmdate('Ymd-Hi', $now+18000).'-page', 'big', 'Your private page is not opening', 'The gold watch still runs and still sends alerts. Ask Claude to check the page.', g_iso($now)); return 'page is down'; } if ($ok) b_say('safe', 'Checked that this page opens and is locked'); return '';
}
function b_mail($dir, $P, $now, $mail) {                          // important alerts also by email, each once
  $N = g_load("$dir/mailed.json"); $new = []; foreach (g_load("$dir/alerts.json") as $a) if (in_array($a['kind'], ['action','big'], true) && strtotime($a['at']) > $now-6*3600 && !in_array($a['id'], $N, true)) $new[] = $a; if (!$new || empty($P['email'])) return;
  g_save("$dir/mailed.json", array_slice(array_merge($N, array_column($new, 'id')), -200)); foreach (array_slice($new, -3) as $a) $mail($P['email'], $P['from'], $a['title'], $a['body']."\n\nhttps://".HOST."\n\nResearch, not personal advice.");
}

function b_run($dir, $now, $S, $P, $get = 'b_get', $mail = null) {
  $say = []; $try = function ($f) use (&$say) { try { $r = $f(); if ($r) $say[] = $r; } catch (Throwable $e) { $say[] = 'error: '.substr($e->getMessage(), 0, 90).' line '.$e->getLine(); } };
  if (!$S || !$P) return ''; b_add('checks'); $T = b_ticks($dir, $S, $now);
  $try(fn()=>b_rupee($dir, $S, $P, $now, $get)); $try(fn()=>b_drivers($dir, $now, $get)); $try(function () use ($dir,$now,$get) { b_second($dir, $now, $get); });
  $try(fn()=>b_moves($dir, $S, $P, $T, $now, $get)); $try(fn()=>b_fed($dir, $now, $get)); $try(fn()=>b_top($dir, $now)); $try(fn()=>b_targets($dir, $S, $P, $now));
  $try(fn()=>b_backup($dir, $now)); $try(fn()=>b_self($dir, $now, $get)); if ($mail) $try(function () use ($dir,$P,$now,$mail) { b_mail($dir, $P, $now, $mail); });
  $try(function () use ($dir,$S,$P,$now) { $L = $S['last'] ?? null; $q = g_load("$dir/log.json")['gold'] ?? 0; if ($L && $now-$L['t'] < 600 && $now-$q >= 1740) { b_say('gold', 'Gold is Rs '.number_format(b_rs($L['p'],$S,$P)).' a tola. Compared it with your 3 buy prices'); g_change("$dir/log.json", function (&$x) use ($now) { $x['gold'] = $now; }); } });
  $try(function () use ($dir,$now) { $I = g_load("$dir/inputs.json"); if (!$I) return; $D = g_load("$dir/drivers.json"); $m = g_load("$dir/moves.json"); $r = array_values($D['real'] ?? []); $u = array_values($D['usd'] ?? []); $c = fn($a,$n)=>count($a) > $n ? round(end($a)-$a[count($a)-1-$n],3) : null;   // the study sees these too
    $I['drivers'] = ['us_real_10y'=>$r ? end($r) : null,'us_real_10y_month_change'=>$c($r,21),'dollar_index'=>$u ? end($u) : null,'dollar_index_month_change'=>$c($u,21),'gold_day'=>$m['d'] ?? null,'gold_week'=>$m['w'] ?? null,'rupee_week'=>g_load("$dir/rupee.json")['week'] ?? null]; $I['second'] = g_load("$dir/second.json") ?: null; g_save("$dir/inputs.json", $I); });
  if ($say) foreach ($say as $x) if (!str_starts_with($x, 'error')) b_say('alert', "Sent an alert: $x"); b_flush($dir, $now); return implode('; ', $say);
}
