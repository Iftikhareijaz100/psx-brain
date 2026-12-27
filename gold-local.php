<?php
/* Pakistan's own numbers, taken out of the newspaper feeds that are read anyway: the jewellers' association's gold and silver rate, the KSE-100 close and the interbank dollar.
   Also: news about every halal company, world news that can move gold, and a guard for every share you own. No extra request, no key. */
if (!defined('GOLD')) { http_response_code(404); exit; }
const R_SEED = [                                                 // from Business Recorder, so that a week can be compared from the first day
  'g'=>['2026-12-10'=>[400636,null,3781],'2026-12-11'=>[389136,null,3666],'2026-12-23'=>[382736,null,3602],'2026-12-24'=>[387136,null,3646]],
  's'=>['2026-12-10'=>[5016],'2026-12-11'=>[4769],'2026-12-23'=>[4605],'2026-12-24'=>[4725]],
  'k'=>['2026-12-16'=>[169811.19],'2026-12-17'=>[168899.44],'2026-12-18'=>[169085.76],'2026-12-21'=>[167273.37],'2026-12-22'=>[167507.73],'2026-12-23'=>[167471.18],'2026-12-24'=>[167226.65]],
  'r'=>['2026-12-10'=>[276.27],'2026-12-11'=>[276.26],'2026-12-15'=>[276.22],'2026-12-16'=>[276.21],'2026-12-21'=>[276.16],'2026-12-22'=>[276.15],'2026-12-23'=>[276.12]]];
const R_G = ['short'=>[.15,.15,21,'Short'],'medium'=>[.20,null,91,'Medium'],'long'=>[.30,null,365,'Long']];     // sell if it falls this far, sell at this profit, days to keep it
const R_PAST = '/^(On (Mon|Tues|Wednes|Thurs|Fri|Satur|Sun)day|Earlier|A day earlier|During the previous|Last week|In the previous|Back in)\b/';

function r_num($s) { return (float)str_replace(',', '', $s); }
function r_cut($x) { return preg_split('/(?<=[.!?])\s+(?=[A-Z“"\'])/u', $x) ?: []; }
function r_med($a) { sort($a); $n = count($a); return $n ? ($n%2 ? $a[intdiv($n, 2)] : ($a[$n/2-1]+$a[$n/2])/2) : null; }

/* ---------- reading one story ---------- */
function r_gold($t, $x) {                                        // [a tola, 10 grams, the dollar price they quote, silver a tola]
  if (!preg_match('/\bgold\b/i', $t) || !preg_match('/\btola\b/i', "$t $x") || !preg_match('/\bPakistan\b/i', "$t $x")) return null; $g = $n = $u = $s = null;
  foreach (r_cut($x) as $z) { if (preg_match(R_PAST, $z)) continue; preg_match_all('/Rs\.? ?(\d[\d,]*)/i', $z, $m); $v = array_values(array_filter(array_map('r_num', $m[1]), fn($q)=>$q > 0)); $ag = preg_match('/\bsilver\b/i', $z);
    if (!$ag && $g === null && preg_match('/\btola\b/i', $z) && ($q = array_values(array_filter($v, fn($q)=>$q >= 1e5)))) $g = $q[0];
    if (!$ag && $n === null && preg_match('/\b10[- ]?grams?\b(.*)/i', $z, $k) && ($q = array_values(array_filter($v, fn($q)=>$q >= 8e4)) ?: array_values(array_filter(array_map('r_num', preg_match_all('/\b\d{1,3}(?:,\d{3})+\b/', $k[1], $m) ? $m[0] : []), fn($q)=>$q >= 8e4)))) $n = $g !== null && count($q) > 1 && $q[0] == $g ? $q[1] : $q[0];
    if ($u === null && !$ag && preg_match('/\bounce\b/i', $z) && preg_match_all('/\$ ?(\d[\d,]*(?:\.\d+)?)/', $z, $m)) { $q = array_filter(array_map('r_num', $m[1]), fn($q)=>$q >= 1000); if ($q) $u = reset($q); }
    if ($ag && $s === null && preg_match('/\btola\b/i', $z) && $v) $s = max($v); }
  return $g ? [$g, $n, $u, $s] : null;
}
function r_psx($t, $x) {                                         // [the close of the KSE-100, is it surely today's close]
  if (!preg_match('/\b(KSE-?100|PSX|stocks?|bourse|share market)\b/i', $t)) return null; $weak = null;
  foreach (r_cut($x) as $z) { if (preg_match(R_PAST, $z) || !preg_match('/\b(KSE-?100|index)\b/i', $z)) continue; if (!preg_match('/\b(?:settl\w+|clos\w+|finish\w+|ended|end|conclud\w+)\b(?:\s+(?:the|day|session|lower|higher|nearly|marginally|down|up))*\s+at\s+(?:an?\s+(?:new|fresh|record)[^\d]{0,30})?(\d{2,3},\d{3}(?:\.\d+)?)/i', $z, $m)) continue;
    $v = r_num($m[1]); if (preg_match('/^["“]?At (the )?close\b/i', $z)) return [$v, true]; $weak ??= $v; }
  return $weak ? [$weak, false] : null;
}
function r_usd($t, $x) {
  if (!preg_match('/\brupee\b/i', $t)) return null;
  foreach (r_cut($x) as $z) if (!preg_match(R_PAST, $z) && !preg_match('/open[- ]market/i', $z) && preg_match('/\b(?:settled|closed(?: the day)?|clocked in)\b[^\d]{0,40}?\bat\s+(?:Rs\.? ?)?(\d{3}\.\d{1,2})(?!\d)/i', $z, $m)) return (float)$m[1];
  return null;
}
function r_near($L, $d, $back = 14) { $o = null; foreach ($L ?? [] as $k=>$v) if ($k <= $d && strtotime($d) - strtotime($k) <= $back*86400) $o = $v[0]; return $o; }

/* ---------- all stories of one reading ---------- */
function r_take($dir, $now, $items, $src = '') {                 // items: [title, link, time, opening words, long text]
  $S = g_load("$dir/state.json"); $fx = (float)($S['fx'] ?? 0); $w = (float)($S['last']['p'] ?? 0); $L = r_load($dir); $was = json_encode($L); $ag = g_load("$dir/quotes.json")['SILVER']['p'] ?? null;
  foreach ($items as $i) { [$t, $u, $at] = $i; $x = $i[4] ?? $i[3] ?? ''; if ($at < $now-4*86400 || $x === '') continue; $d = g_pk($at);
    if ($fx && $w && ($g = r_gold($t, $x))) { [$p, $ten, $q, $si] = $g; $c = ($q ?: $w)*.375*$fx; $k = $p/$c; $same = $ten ? abs($p/$ten/1.16638-1) < .003 : null;                    // a tola is 1.166 times 10 grams: a wrong number cannot pass this
      if ($k > .97 && $k < 1.10 && $same !== false && abs($p/($w*.375*$fx)-1) < .09 && ($L['g'][$d][3] ?? 0) <= $at) { $L['g'][$d] = [$p, $ten, $q, $at, $u]; if ($si && $ag && abs($si/($ag*.375*$fx)-1.04) < .2) $L['s'][$d] = [$si, $at]; } }
    if ($k = r_psx($t, $x)) { [$v, $sure] = $k; $e = strtotime(gmdate('Y-m-d', $at+18000-6*3600).' UTC'); $hol = fn($e)=>gmdate('N', $e) > 5 || (function_exists('c_hol') && c_hol($dir, 'PSX', gmdate('Y-m-d', $e)) !== ''); $h = (int)gmdate('Gi', $at+18000); if (!$sure && $h >= 600 && $h < 1530 && !$hol($e)) continue; while ($hol($e)) $e -= 86400; $d2 = gmdate('Y-m-d', $e);
      $o = r_near($L['k'] ?? [], $d2); if ($v > 2e4 && $v < 2e6 && (!$o || abs($v/$o-1) < .12) && (!isset($L['k'][$d2]) || $sure)) $L['k'][$d2] = [$v, $at, $u]; }
    if ($fx && ($r = r_usd($t, $x)) && abs($r/$fx-1) < .03) { $e = strtotime(gmdate('Y-m-d', $at+18000-6*3600).' UTC'); while (gmdate('N', $e) > 5) $e -= 86400; $L['r'][gmdate('Y-m-d', $e)] = [$r, $at]; } }
  foreach (['g','s','k','r'] as $k) { ksort($L[$k]); $L[$k] = array_slice($L[$k], -260, null, true); }
  if ($fx && $ag && ($s = array_key_last($L['s'])) && $s >= g_pk($now-86400) && $L['s'][$s][0] && !isset($L['s'][$s][2])) $L['s'][$s][2] = round($L['s'][$s][0]/($ag*.375*$fx), 4);      // how much more than the world price Pakistan pays for silver
  if (json_encode($L) === $was) return ''; $new = array_key_last($L['g']); $first = $new && !isset(json_decode($was, true)['g'][$new]); g_save("$dir/local.json", $L);
  if ($first && function_exists('b_say')) b_say('rate', 'Read the official gold rate: Rs '.g_n($L['g'][$new][0]).' a tola'); return 'official rates read';
}
function r_load($dir) { $L = g_load("$dir/local.json"); foreach (R_SEED as $k=>$v) $L[$k] = ($L[$k] ?? [])+$v; foreach (['g','s','k','r'] as $k) ksort($L[$k]); return $L; }
function r_prem($L, $n = 7) { $a = []; foreach (array_slice($L['g'], -$n, null, true) as $d=>$g) { $f = r_near($L['r'], $d); if ($g[2] && $f) $a[] = $g[0]/($g[2]*.375*$f); } return $a ? round(r_med($a), 4) : null; }
function r_ag($dir) { static $m = []; if (isset($m[$dir])) return $m[$dir]; $a = []; foreach (array_slice(r_load($dir)['s'], -9) as $s) if (isset($s[2]) && $s[2] > .9 && $s[2] < 1.25) $a[] = $s[2]; return $m[$dir] = $a ? r_med($a) : 1.077; }   // silver in Pakistan costs about 8% more than the world price
function r_week($dir) { $K = r_load($dir)['k']; $d = array_keys($K); $n = count($d); if ($n < 6) return null; $a = $d[$n-1]; $b = $d[$n-6]; if (strtotime($a)-strtotime($b) > 13*86400) return null; return ['day'=>$a,'v'=>$K[$a][0],'d'=>round($K[$a][0]/$K[$d[$n-2]][0]-1, 4),'w'=>round($K[$a][0]/$K[$b][0]-1, 4)]; }

/* ---------- which halal companies a headline is about ---------- */
function r_cos($dir, $t, $d) {
  static $m = []; if (!isset($m[$dir])) { $m[$dir] = []; $one = ['Archroma','Avanceon','BankIslami','Colgate-Palmolive','Ecopack','GlaxoSmithKline','Interloop','At-Tahur','Shakarganj','Telecard','Towellers'];
    foreach (g_load("$dir/names.json") as $s=>$x) { $n = trim(preg_replace('/^The |\s*\(.*$|\s+(Corporation|Corporatio|Limted|Limited)$/', '', $x[0] ?? '')); if (mb_strlen($x[0] ?? '') >= 29) $n = implode(' ', array_slice(explode(' ', $n), 0, 3)); if (in_array($n, ['Nestle','Haleon','Otsuka'], true)) $n .= ' Pakistan'; elseif ($n === 'Siemens Engineering') $n = 'Siemens Pakistan'; elseif (!str_contains($n, ' ') && !in_array($n, $one, true)) continue; elseif (in_array($n, ['Image REIT','United Brands','Tariq'], true)) continue;
      $m[$dir][$s] = '/(?<![\w-])'.str_replace(['\ ','\-',' '], ['[ -]','[- ]?','[ -]'], preg_quote($n, '/')).'(?![\w-])'.($n === 'Pakistan Engineering' ? '(?! (Council|Congress|Univ))' : '').'/u'; } }
  $o = []; foreach ($m[$dir] as $s=>$r) if (preg_match($r, $t) || preg_match($r, $d)) $o[] = $s; return count($o) > 3 ? [] : $o;
}
function r_kind($t) {                                            // what kind of company news it is
  if (preg_match('/\b(fire|explosion|shut\w*|halt\w*|suspen\w+|penalt\w+|fine[ds]?|default\w*|probe|fraud|strike|petition|court|delist\w*|recall\w*)\b/i', $t)) return 'Trouble';
  if (preg_match('/\b(dividends?|bonus shares?|pay-?outs?|right shares?|rights issue|buy-?back)\b/i', $t)) return 'Dividend'; if (preg_match('/\b(profits?|earnings?|EPS|net income|loss(es)?|sales|revenues?)\b/i', $t)) return 'Results';
  if (preg_match('/\b(signs?|contracts?|agreements?|acqui\w+|stakes?|merge\w*|expan\w+|plants?|joint venture|MoU|deal|invest\w*|launch\w*|commission\w*)\b/i', $t)) return 'Deal'; return '';
}
/* ---------- wars, sanctions and tariffs: they can move gold in minutes ---------- */
function r_world($t) {
  return preg_match('/\b(US|U\.S\.|USA|America\w*|Iran\w*|Israel\w*|Russia\w*|Ukrain\w*|China|Chinese|Taiwan\w*|India\w*|NATO|Saudi|Yemen\w*|Houthis?|Hormuz|Gaza|Lebanon|Hezbollah|North Korea\w*|Trump|Cuba\w*|Venezuela\w*|Gulf|Kremlin|Tehran|Moscow|Beijing)\b/', $t) === 1
    && preg_match('/\b(war|missiles?|air ?strikes?|military (strikes?|action)|strikes? (on|in|against|near)|invasion|invades?|ceasefire|truce|sanctions?|tariffs?|nuclear (deal|talks|sites?|weapons?|programme?|test)|blockade|warships?|retaliat\w*|shoots? down|downed|shutdown)\b/i', $t) === 1
    && !preg_match('/\b(films?|match|cricket|football|world cup|drama|actors?|anniversary|veterans?|book|museum|festival|star wars)\b/i', $t);
}

/* ---------- a guard for every share you own ---------- */
function r_set($k, $x, $g, $d) { if (!isset(R_G[$k])) return []; $L = R_G[$k]; $ok = fn($v, $a, $b)=>is_numeric($v) && $v >= $a && $v <= $b; return ['k'=>$k,'x'=>$ok($x, 3, 60) ? round($x/100, 4) : $L[0]]+($ok($g, 3, 400) ? ['g'=>round($g/100, 4)] : ($L[1] ? ['g'=>$L[1]] : []))+['end'=>gmdate('Y-m-d', strtotime($d.' UTC')+$L[2]*86400)]; }
function r_guard($dir, $now) {                                   // rings once at the safety limit, at the target and when the time is over
  $M = array_filter(g_load("$dir/mine.json"), fn($m)=>empty($m['sold']) && isset(R_G[$m['k'] ?? ''])); if (!$M) return 0; $R = g_load("$dir/rank.json")['s'] ?? []; $P = g_load("$dir/prices.json"); $N = g_load("$dir/names.json"); $plan = g_load("$dir/brain.json")['data']['read'] ?? []; $n = 0;
  foreach ($M as $s=>$m) { if (in_array($s, ['GOLD','SILVER'], true)) continue; $p = $R[$s]['p'] ?? null; $d = $R[$s]['day'] ?? ''; if (isset($P[$s]) && g_day($P[$s]['at']) >= $d) { $p = $P[$s]['p']; $d = g_day($P[$s]['at']); }
    $L = R_G[$m['k']]; $nm = $N[$s][0] ?? $s; $e = null; if (!$p) continue; $c = $p/$m['p']-1; $z = ($c >= 0 ? '+' : '−').number_format(abs(100*$c), 1).'%'; $fresh = $d > $m['d'] && strtotime($d) > $now-8*86400 && empty($R[$s]['jump']);
    if ($fresh && $c <= -$m['x'] && !($m['k'] === 'long' && isset($plan[$s]))) $e = ['stop', "$nm reached your safety limit: sell", "It closed at Rs ".g_n($p)." on ".gmdate('j M', strtotime($d)).", $z on what you paid. Your limit was Rs ".g_n(round($m['p']*(1-$m['x']), 2)).". The plan is to sell all of it, so a small loss stays small."];
    elseif ($fresh && isset($m['g']) && $c >= $m['g']) $e = ['goal', "$nm reached your target: sell", "It closed at Rs ".g_n($p)." on ".gmdate('j M', strtotime($d)).", $z on what you paid. This was the goal of your ".strtolower($L[3])." trade."];
    elseif (isset($m['end']) && g_pk($now) >= $m['end']) $e = ['time', "Your time for $nm is over", "You planned to keep it until ".gmdate('j M', strtotime($m['end'])).". It is $z on what you paid. The plan ends here: sell it, or choose a longer time on your page if you still want it."];
    if (!$e) continue; $k = "guard-$s-{$m['d']}-{$m['k']}-{$e[0]}"; $go = false; g_change("$dir/told.json", function (&$x) use ($k,$now,&$go) { if (!empty($x[$k])) return false; $x[$k] = $now; $go = true; }); if ($go && g_alert($dir, gmdate('Ymd-Hi', $now+18000)."-guard-$s-{$e[0]}", 'action', $e[1], $e[2], g_iso($now))) $n++; }
  return $n;
}
function r_run($dir, $now) {
  $L = g_load("$dir/local.json"); if (($L['ran'] ?? 0) > $now-600) return ''; $L['ran'] = $now; g_change("$dir/local.json", function (&$x) use ($now) { $x['ran'] = $now; }); $n = r_guard($dir, $now); $w = r_week($dir);
  if ($w && $w['w'] <= -.04 && $w['day'] >= g_pk($now-3*86400)) { $go = false; g_change("$dir/told.json", function (&$x) use ($now,&$go) { if (($x['kse-fall'] ?? 0) > $now-14*86400) return false; $x['kse-fall'] = $now; $go = true; });
    if ($go) g_alert($dir, gmdate('Ymd', $now+18000).'-kse', 'big', 'PSX is falling fast', 'The KSE-100 lost '.number_format(-100*$w['w'], 1).'% in a week and closed at '.number_format($w['v']).'. The plan for a panic buy starts at 5%, and I now read the busiest halal shares first. Do nothing yet: I ring you when a share fits.', g_iso($now)); }
  return $n ? "guard: $n" : '';
}
function r_page($dir, $now) {
  $L = r_load($dir); $o = ['g'=>[],'s'=>[],'k'=>[],'r'=>[]]; foreach ($o as $k=>$_) foreach (array_slice($L[$k], -30, null, true) as $d=>$v) $o[$k][] = $k === 'g' ? [$d, $v[0], $v[1], $v[2]] : [$d, $v[0]]; $e = end($L['g']); $o['at'] = isset($e[3]) ? g_iso($e[3]) : null; $o['u'] = $e[4] ?? null; $o['gp'] = r_prem($L); $o['sp'] = r_ag($dir); $o['week'] = r_week($dir); return $o;
}
function r_facts($dir) { $L = r_load($dir); $o = []; if ($d = array_key_last($L['g'])) $o['official_rate_of_the_jewellers_association'] = ['date'=>$d,'gold_rs_per_tola'=>$L['g'][$d][0],'gold_rs_per_10_grams'=>$L['g'][$d][1]]+(($s = array_key_last($L['s'])) ? ['silver_rs_per_tola'=>$L['s'][$s][0]] : []); if ($w = r_week($dir)) $o['kse100_official'] = ['date'=>$w['day'],'close'=>round($w['v']),'change_day_percent'=>round(100*$w['d'], 1),'change_week_percent'=>round(100*$w['w'], 1)]; return $o; }
