<?php
/* Loads the daily prices of every halal share, in the right order and within the limits of the plan. The requests themselves are in gold-feed.php. */
if (!defined('GOLD')) { http_response_code(404); exit; }
function f_bars($j) {                                            // keep only complete, sensible days
  $o = []; foreach ((array)$j as $b) { if (!is_array($b) || !g_day($b['date'] ?? '')) continue; $c = $b['close'] ?? 0; if (!is_numeric($c) || $c <= 0) continue;
    $a = $b['adjusted_close'] ?? $c; $o[g_day($b['date'])] = [(float)$c, (float)($b['volume'] ?? 0), is_numeric($a) && $a > 0 ? (float)$a : (float)$c]; } ksort($o); return $o;
}
function f_keep($dir, $s, $b) {                                  // one small file for each share: day, adjusted close, volume
  if (!preg_match('/^[A-Z0-9]{2,10}$/', $s)) return; if (!is_dir("$dir/sh")) @mkdir("$dir/sh", 0700); $o = []; foreach (array_slice($b, -300, null, true) as $d=>$v) $o[] = [$d, round($v[2] ?? $v[0], 4), $v[1]]; g_save("$dir/sh/$s.json", $o);
}
function f_all($dir) { $n = array_keys(g_load("$dir/names.json")); $h = g_load("$dir/halal.json")['ok'] ?? []; return $h && $n ? array_values(array_unique(array_merge(array_intersect($n, $h), $h))) : ($n ?: $h); }
/* asked on every trading day: what the owner has, then the list of 15 */
function f_fix($dir) { $m = array_keys(array_filter(g_load("$dir/mine.json"), fn($m)=>empty($m['sold']))); $m = array_values(array_filter(array_map('strval', $m), fn($s)=>!in_array($s, ['GOLD','SILVER'], true) && preg_match('/^[A-Z0-9]{2,10}$/', $s) && !(defined('S_C') && isset(S_C[$s]) && !isset(g_load("$dir/names.json")[$s])))); return array_values(array_unique(array_merge($m, DAILY))); }
/* all others, the longest wait first. The wait of a hardly traded share counts slower, the wait of a share that is close to its buy price, on the owner's own list or in a running practice trade counts faster. In a panic week busy shares go first, because the panic plan needs them */
function f_turn($dir, $now, $F, $ALL, $fix, $want) {
  $R = g_load("$dir/rank.json")['s'] ?? []; $D = g_load("$dir/brain.json")['data']['read'] ?? []; $I = g_load("$dir/ideas.json"); $P = g_load("$dir/prices.json"); $W = function_exists('ps_want') ? ps_want($dir) : []; $V = g_load("$dir/view.json"); $go = []; foreach (g_load("$dir/xtrades.json")['open'] ?? [] as $t) $go[$t['s']] = 1; foreach (g_load("$dir/board.json")['open'] ?? [] as $t) if (($t['m'] ?? '') === 'share') $go[$t['s']] = 1; $pm = function_exists('r_week') && (r_week($dir)['w'] ?? 0) <= -.04; $z = [];
  foreach (array_diff($ALL, $fix) as $s) { $a = $now-($F['ask'][$s] ?? 0); if (($F['last'][$s] ?? '') >= $want || ($F['miss'][$s] ?? 0) >= 6 || $a < 72000) continue; $busy = ($R[$s]['cr'] ?? 0) >= 1; $f = $D[$s]['fair'] ?? (isset($I[$s]['eps']) ? g_fair($I[$s]) : 0); $p = $R[$s]['p'] ?? $P[$s]['p'] ?? 0;
    $k = ($f > 0 && $p > 0 && $p <= 1.1*$f) || ($W[$s] ?? 9) === 1 || isset($go[$s]) || ($busy && ($pm || (isset($V['picks'][$s]) && ($V['br'] ?? 0) >= .4))) ? 'fast' : ($busy ? 'busy' : 'quiet'); $z[$s] = $a*F_WAIT[$k]; }
  arsort($z); return array_map('strval', array_keys($z));
}
/* may this price be used? [yes or no, how it was checked, days compared, middle difference in percent]. Real closing prices we know come first. A share without them needs three things: the source was right for at least five shares we do know,
   the new year of prices has the same shape as the one stored earlier (a dividend or bonus moves all old days by the same part), and no day jumps more than the exchange allows */
function f_trust($dir, $s, $b, $F) {
  static $old = []; $old[$dir] ??= g_load("$dir/history.json"); $H = $old[$dir]; $df = []; foreach (($H['s'][$s] ?? []) as $i=>$p) { $d = $H['d'][$i] ?? ''; if ($p && isset($b[$d])) $df[] = abs($b[$d][0]/$p-1); } sort($df); $n = count($df); $md = $n ? $df[intdiv($n, 2)] : null;
  if ($n >= 12) return [$md <= .004 && $df[(int)($n*.9)] <= .015, $md <= .004 && $df[(int)($n*.9)] <= .015 ? 'known' : 'differs', $n, round(100*$md, 2)];                                  // the last trade and the official close differ a little
  if ($n && $md > .015) return [false, 'differs', $n, round(100*$md, 2)]; $k = count(array_filter(OWN, fn($x)=>!empty($F['ok'][$x]) && ($F['cmp'][$x][0] ?? 0) >= 12)); if ($k < 5) return [false, 'source', $n, null];
  $r = []; foreach (g_load("$dir/sh/$s.json") as $z) if (isset($b[$z[0]]) && $z[1] > 0) $r[] = $b[$z[0]][2]/$z[1]; if (count($r) < 12) return [false, 'new', count($r), null];
  sort($r); $m = $r[intdiv(count($r), 2)]; $e = array_map(fn($x)=>abs($x/$m-1), $r); sort($e); $q = $e[(int)(count($e)*.8)]; if ($m < .3 || $m > 1.1 || $q > .01) return [false, 'shape', count($r), round(100*$q, 2)];
  $c = array_column(array_slice($b, -60), 2); for ($i = 1; $i < count($c); $i++) if (abs(log($c[$i]/$c[$i-1])) > .16) return [false, 'jump', count($r), null]; return [true, 'feed', count($r), round(100*$q, 2)];
}
function f_run($dir, $now, $get = 'f_get', $acct = 'f_acct', $bulk = 'f_bulk') {
  $F = g_load("$dir/feed.json"); if (empty($F['key'])) return ''; $key = $F['key']; $q = gmdate('Y-m-d', $now);
  if (($F['q'] ?? '') !== $q) { $F['q'] = $q; $F['n'] = 0; unset($F['plan']); } if (($F['pause'] ?? 0) > $now) return '';
  $save = function () use (&$F, $dir, $key) { g_change("$dir/feed.json", function (&$x) use (&$F, $key) { if (($x['key'] ?? '') !== $key) return false; $x = $F; }); };
  if (!isset($F['plan'])) { [$r, $j] = $acct($key); if ($r === 401 || $r === 403) { $F['state'] = 'The key was not accepted. Check it and enter it again.'; $F['pause'] = $now+6*3600; $save(); return ''; }
    $F['plan'] = is_array($j) && isset($j['dailyRateLimit']) ? ['day'=>(int)$j['dailyRateLimit'],'extra'=>(int)($j['extraLimit'] ?? 0)] : ['day'=>20,'extra'=>$F['extra'] ?? 0]; if (is_array($j) && ($j['apiRequestsDate'] ?? '') === $q) $F['n'] = max($F['n'], (int)($j['apiRequests'] ?? 0)); $F['extra'] = $F['plan']['extra']; $save(); }
  $paid = $F['plan']['day'] >= 1000; $pk = $now+18000; $h = (int)gmdate('G',$pk); $today = gmdate('Y-m-d',$pk);
  $off = fn($d)=>gmdate('N', strtotime("$d UTC")) > 5 || (function_exists('c_hol') && c_hol($dir, 'PSX', $d) !== ''); $want = !$off($today) && $h >= 17 ? $today : null; if (!$want) for ($d = $pk-86400;; $d -= 86400) if (!$off(gmdate('Y-m-d',$d))) { $want = gmdate('Y-m-d',$d); break; }   // last finished trading day, holidays left out
  $fix = f_fix($dir); $ALL = array_values(array_unique(array_merge($fix, OWN, array_column(LOOK, 0), f_all($dir)))); $F['fix'] = $fix; $none = array_values(array_filter($ALL, fn($s)=>!isset($F['last'][$s]) && ($F['miss'][$s] ?? 0) < 3)); $first = count($none) > 0;
  $left = $paid ? 5000 : max(0, 19-$F['n'])+($first ? max(0, ($F['extra'] ?? 0)-25) : 0); if ($left < 1) { $k = count($F['last'] ?? []); if ($first && ($F['said'] ?? '') !== $q) { $F['said'] = $q; $F['state'] = "$k of ".count($ALL).' halal shares are loaded. It continues tomorrow with the free daily requests.'; $save(); } return ''; }
  $wait = ($F['probe'] ?? '') < $want; if (($F['pw'][0] ?? '') !== $want) $F['pw'] = [$want, 0]; $dead = $wait && $F['pw'][1] >= 7;       // is the file of that day out? After seven looks it never came: a closed day nobody announced
  $due = []; if (!$dead) foreach ($fix as $s) { $t = $F['try'][$s] ?? ['', 0]; if (($F['last'][$s] ?? '') < $want && ($t[0] !== $want || ($t[1] < 2 && $now-($F['ask'][$s] ?? 0) > 21600))) $due[] = $s; }
  $mn = array_flip(array_diff($fix, DAILY)); usort($due, fn($a, $b)=>[!isset($mn[$a]), $F['ask'][$a] ?? 0] <=> [!isset($mn[$b]), $F['ask'][$b] ?? 0]);                    // yours first, then the one asked longest ago, so with more than 19 nobody is left out twice
  $eve = !$off($today) && $h >= 5 && ($want !== $today || ($wait && !$dead)); $room = $left-($eve ? count($fix) : count($due)); $list = [];       // the requests of a day start at 5:00. Until the new prices are out, what the fixed shares need tonight is kept back
  if (!$first && $wait && !$dead) { if (($room > 0 || (int)gmdate('Gi', $pk) >= 1830 || $h < 5 || $off($today)) && $now-($F['probed'] ?? 0) > ($room > 0 ? 5400 : 10800)) { $F['probed'] = $now; $F['pw'][1]++; $R = g_load("$dir/rank.json")['s'] ?? []; $x = array_values(array_filter(f_turn($dir, $now, $F, $ALL, $fix, $want), fn($s)=>($R[$s]['cr'] ?? 0) >= 1)); $list = [$room > 0 && $x ? $x[0] : $fix[0]]; } }      // look with a busy share whose turn it is: even when the file is not out, that share is up to date again
  elseif ($paid && !$first && ($F['bulk'] ?? '') < $want && $now-($F['bulked'] ?? 0) > 5400) { $F['bulked'] = $now; [$r, $j] = $bulk($key); $k = 0;
    if ($r === 200 && is_array($j)) { $U = array_flip($ALL); $P = []; $C = []; foreach ($j as $z) { $s = (string)($z['code'] ?? ''); $c = $z['close'] ?? 0; $d = g_day($z['date'] ?? ''); if (!isset($U[$s]) || !$d || !is_numeric($c) || $c <= 0) continue; if ($d >= $want) $F['bulk'] = $d; $o = g_load("$dir/sh/$s.json"); if (!$o || end($o)[0] >= $d) continue; if (function_exists('p_keep')) p_keep($dir, $s, [array_diff_key($z, ['adjusted_close'=>1])]); $o[] = [$d,(float)$c,(float)($z['volume'] ?? 0)]; g_save("$dir/sh/$s.json", array_slice($o, -300)); $F['last'][$s] = $d; $k++; if (in_array($s, OWN, true) && !empty($F['ok'][$s])) { $P[$s] = ['p'=>(float)$c,'at'=>$d.'T15:30:00+05:00','by'=>'feed']; $C[$d][$s] = (float)$c; } }
      if ($P) { g_change("$dir/prices.json", function (&$x) use ($P) { foreach ($P as $s=>$v) if (!isset($x[$s]) || strtotime($x[$s]['at']) < strtotime($v['at'])) $x[$s] = $v; }); g_change("$dir/closes.json", function (&$x) use ($C) { foreach ($C as $d=>$v) $x[$d] = array_merge($x[$d] ?? [], $v); ksort($x); $x = array_slice($x,-500,null,true); }); }
      foreach ($ALL as $s) { $o = g_load("$dir/sh/$s.json"); if (count($o) > 120) { $b = []; foreach ($o as $z) $b[$z[0]] = [$z[1],$z[2]]; f_scan($dir, $s, $b); } } if ($k) $F['got'] = $now; }
    $F['state'] = count($F['last'] ?? []).' halal shares update by themselves every evening.'; $F['ran'] = $now; $save(); return "whole exchange read: $k"; }
  elseif (!$first && $eve && $h < 17) $list = array_slice($due, 0, max(0, $room));                          // by day: only what was missed last evening
  else { $list = $due; foreach ($none as $s) if (!in_array($s, $list, true) && $now-($F['ask'][$s] ?? 0) > 3600) $list[] = $s; if ($first) $list = array_values(array_unique(array_merge(array_intersect(OWN, $list), $list)));                          // first look at every share once, beginning with the 13 that prove the source
    if (!$paid && !$first && $room > 0) $list = array_merge($list, array_slice(array_values(array_diff(f_turn($dir, $now, $F, $ALL, $fix, $want), $list)), 0, $room)); }
  $did = 0; $got = false;
  foreach (array_slice($list, 0, min($left, $paid ? 25 : 8)) as $s) {
    $own = in_array($s, OWN, true); $must = $own || in_array($s, $fix, true);
    [$r, $j] = $get($s, $key, gmdate('Y-m-d', $now-86400*364));       // always the whole year: it costs one request like a single day, and no missed day is lost
    if ($F['n'] >= $F['plan']['day']-1) $F['extra'] = max(0, ($F['extra'] ?? 0)-1); $F['n']++; $F['ask'][$s] = $now; $did++;
    if (in_array($s, $fix, true) && (!$wait || $first)) { $t = $F['try'][$s] ?? ['', 0]; $F['try'][$s] = [$want, $t[0] === $want ? $t[1]+1 : 1]; }
    if ($r === 401 || $r === 403) { $F['state'] = 'The key was not accepted. Check it and enter it again.'; $F['pause'] = $now+6*3600; break; }
    if ($r === 402 || $r === 429) { $F['state'] = 'Today\'s free requests are used up. It continues tomorrow.'; $F['pause'] = strtotime($q.' UTC')+86400+300; break; }
    if ($r !== 200 || !is_array($j)) { $F['miss'][$s] = ($F['miss'][$s] ?? 0)+1; continue; }
    $b = f_bars($j); if (!$b) { $F['miss'][$s] = ($F['miss'][$s] ?? 0)+1; continue; } $F['miss'][$s] = 0; $day = array_key_last($b); $got = true; 
    if ($day >= $want && ($F['probe'] ?? '') < $day) $F['probe'] = $day;
    if ($must) { $c = f_trust($dir, $s, $b, $F); $F['ok'][$s] = $c[0]; $F['cmp'][$s] = [$c[2], $c[3], $c[1]]; if ($c[0]) unset($F['no'][$s]); else { $F['no'][$s] = [$c[1], $now]; $F['try'][$s] = [$want, 2]; if ($c[1] !== 'new' && !($own && $c[1] === 'source')) { g_change("$dir/scan.json", function (&$x) use ($s) { if (!isset($x[$s])) return false; unset($x[$s]); }); $F['last'][$s] ??= ''; continue; } } }       // a price that fails is not stored, gives no signal, and the page says so
    f_keep($dir, $s, $b); if (function_exists('p_keep')) p_keep($dir, $s, $j);
    if ($own) {
      if (!empty($F['ok'][$s])) {
        $p = $b[$day][0]; g_change("$dir/prices.json", function (&$x) use ($s,$p,$day) { $a = $day.'T15:30:00+05:00'; if (isset($x[$s]) && strtotime($x[$s]['at']) >= strtotime($a)) return false; $x[$s] = ['p'=>$p,'at'=>$a,'by'=>'feed']; });
        g_change("$dir/closes.json", function (&$x) use ($s,$b) { foreach (array_slice($b,-15,null,true) as $d=>$v) $x[$d][$s] = $v[0]; ksort($x); $x = array_slice($x,-500,null,true); });
      }
    } elseif (!$must || $F['ok'][$s]) f_scan($dir, $s, $b);
    $F['last'][$s] = $day;
  }
  if ($did) { $k = array_filter($F['ok'] ?? []); $n = count($F['last'] ?? []); $bad = count(array_intersect_key($F['ok'] ?? [], array_flip(OWN))) >= 5 && !$k; if ($bad) { $F['state'] = 'Its prices do not match the real closing prices, so they are not used.'; $F['pause'] = $now+86400; array_map('unlink', glob("$dir/sh/*.json") ?: []); }
    elseif (($F['pause'] ?? 0) <= $now) { $none = count(array_filter($ALL, fn($s)=>!isset($F['last'][$s]) && ($F['miss'][$s] ?? 0) < 3)); $F['state'] = $none ? "Loading: $n of ".count($ALL).' halal shares.' : "$n halal shares are watched".($paid ? ' every evening.' : ': '.count($fix).' on every trading day, the others in turn.'); }
    if ($got && !$bad) $F['got'] = $now; $F['ran'] = $now; $save(); }
  return $did ? "prices asked: $did" : '';
}
function f_scan($dir, $s, $b) { $m = f_measure($b); if (!$m) return; $nm = g_load("$dir/names.json")[$s][0] ?? $s; foreach (LOOK as $x) if ($x[0] === $s) $nm = $x[1]; $m['n'] = $nm; g_change("$dir/scan.json", function (&$x) use ($s,$m) { if ($m['jump']) unset($x[$s]); else $x[$s] = $m; }); }
