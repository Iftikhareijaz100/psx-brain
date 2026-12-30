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
function f_run($dir, $now, $get = 'f_get', $acct = 'f_acct', $bulk = 'f_bulk') {
  $F = g_load("$dir/feed.json"); if (empty($F['key'])) return ''; $key = $F['key']; $q = gmdate('Y-m-d', $now);
  if (($F['q'] ?? '') !== $q) { $F['q'] = $q; $F['n'] = 0; unset($F['plan']); } if (($F['pause'] ?? 0) > $now) return '';
  $save = function () use (&$F, $dir, $key) { g_change("$dir/feed.json", function (&$x) use (&$F, $key) { if (($x['key'] ?? '') !== $key) return false; $x = $F; }); };
  foreach (OWN as $s) if (isset($F['ok'][$s]) && !$F['ok'][$s] && ($F['cmp'][$s][0] ?? 0) >= 12 && ($F['cmp'][$s][1] ?? 99) <= .4 && ($o = g_load("$dir/sh/$s.json"))) {     // refused earlier by a check that was too strict
    $e = end($o); $F['ok'][$s] = true; g_change("$dir/prices.json", function (&$x) use ($s,$e) { $a = $e[0].'T15:30:00+05:00'; if (isset($x[$s]) && strtotime($x[$s]['at']) >= strtotime($a)) return false; $x[$s] = ['p'=>$e[1],'at'=>$a,'by'=>'feed']; }); $save(); }
  if (!isset($F['plan'])) { [$r, $j] = $acct($key); if ($r === 401 || $r === 403) { $F['state'] = 'The key was not accepted. Check it and enter it again.'; $F['pause'] = $now+6*3600; $save(); return ''; }
    $F['plan'] = is_array($j) && isset($j['dailyRateLimit']) ? ['day'=>(int)$j['dailyRateLimit'],'extra'=>(int)($j['extraLimit'] ?? 0)] : ['day'=>20,'extra'=>$F['extra'] ?? 0]; if (is_array($j) && ($j['apiRequestsDate'] ?? '') === $q) $F['n'] = max($F['n'], (int)($j['apiRequests'] ?? 0)); $F['extra'] = $F['plan']['extra']; $save(); }
  $paid = $F['plan']['day'] >= 1000; $pk = $now+18000; $h = (int)gmdate('G',$pk); $wd = (int)gmdate('N',$pk); $today = gmdate('Y-m-d',$pk);
  $off = fn($d)=>gmdate('N', strtotime("$d UTC")) > 5 || (function_exists('c_hol') && c_hol($dir, 'PSX', $d) !== ''); $want = !$off($today) && $h >= 17 ? $today : null; if (!$want) for ($d = $pk-86400;; $d -= 86400) if (!$off(gmdate('Y-m-d',$d))) { $want = gmdate('Y-m-d',$d); break; }   // last finished trading day, holidays left out
  $ALL = array_values(array_unique(array_merge(OWN, array_column(LOOK, 0), f_all($dir)))); $none = array_values(array_filter($ALL, fn($s)=>!isset($F['last'][$s]) && ($F['miss'][$s] ?? 0) < 3)); $first = count($none) > 0;
  $left = $paid ? 5000 : max(0, 19-$F['n'])+($first ? max(0, ($F['extra'] ?? 0)-25) : 0); if ($left < 1) { $k = count($F['last'] ?? []); if ($first && ($F['said'] ?? '') !== $q) { $F['said'] = $q; $F['state'] = "$k of ".count($ALL).' halal shares are loaded. It continues tomorrow with the free daily requests.'; $save(); } return ''; }
  $list = [];                                                    // what to ask for now
  if ($want === $today && ($F['probe'] ?? '') !== $today && !$first) { if ($now-($F['probed'] ?? 0) > 5400) { $F['probed'] = $now; $list = [OWN[0]]; } }      // is today's file out yet? ask with one share, at most every 90 minutes
  elseif ($paid && !$first && ($F['bulk'] ?? '') < $want && $now-($F['bulked'] ?? 0) > 5400) { $F['bulked'] = $now; [$r, $j] = $bulk($key); $k = 0;
    if ($r === 200 && is_array($j)) { $U = array_flip($ALL); $P = []; $C = []; foreach ($j as $z) { $s = (string)($z['code'] ?? ''); $c = $z['close'] ?? 0; $d = g_day($z['date'] ?? ''); if (!isset($U[$s]) || !$d || !is_numeric($c) || $c <= 0) continue; if ($d >= $want) $F['bulk'] = $d; $o = g_load("$dir/sh/$s.json"); if (!$o || end($o)[0] >= $d) continue; if (function_exists('p_keep')) p_keep($dir, $s, [array_diff_key($z, ['adjusted_close'=>1])]); $o[] = [$d,(float)$c,(float)($z['volume'] ?? 0)]; g_save("$dir/sh/$s.json", array_slice($o, -300)); $F['last'][$s] = $d; $k++; if (in_array($s, OWN, true) && !empty($F['ok'][$s])) { $P[$s] = ['p'=>(float)$c,'at'=>$d.'T15:30:00+05:00','by'=>'feed']; $C[$d][$s] = (float)$c; } }
      if ($P) { g_change("$dir/prices.json", function (&$x) use ($P) { foreach ($P as $s=>$v) if (!isset($x[$s]) || strtotime($x[$s]['at']) < strtotime($v['at'])) $x[$s] = $v; }); g_change("$dir/closes.json", function (&$x) use ($C) { foreach ($C as $d=>$v) $x[$d] = array_merge($x[$d] ?? [], $v); ksort($x); $x = array_slice($x,-500,null,true); }); }
      foreach ($ALL as $s) { $o = g_load("$dir/sh/$s.json"); if (count($o) > 120) { $b = []; foreach ($o as $z) $b[$z[0]] = [$z[1],$z[2]]; f_scan($dir, $s, $b); } } if ($k) $F['got'] = $now; }
    $F['state'] = count($F['last'] ?? []).' halal shares update by themselves every evening.'; $F['ran'] = $now; $save(); return "whole exchange read: $k"; }
  else { $mine = array_filter(g_load("$dir/mine.json"), fn($m)=>empty($m['sold'])); $rd = g_load("$dir/brain.json")['data']['read'] ?? []; $lp = g_load("$dir/prices.json"); $V = g_load("$dir/view.json"); $W = function_exists('ps_want') ? ps_want($dir) : []; for ($d = strtotime("$want UTC")-86400; $off(gmdate('Y-m-d',$d)); $d -= 86400); $prev = gmdate('Y-m-d',$d);
    $far = fn($s)=>empty($rd[$s]['fair']) ? 0 : ($lp[$s]['p'] ?? 0)/$rd[$s]['fair']; $rest = fn($s)=>!$paid && $wd < 6 && !isset($mine[$s]) && ($W[$s] ?? 9) > 1 && (($F['last'][$s] ?? '') === $prev && $far($s) > 1.08 || $far($s) > 1.25 && ($F['last'][$s] ?? '') !== '' && g_wd($F['last'][$s], $want) < 4);      // far above its buy price: every second trading day is enough, very far every fourth, so other shares get a turn
    foreach ($W as $s=>$g) if ($g === 1 && !in_array($s, OWN, true) && in_array($s, $ALL, true) && ($F['last'][$s] ?? '') < $want && ($F['miss'][$s] ?? 0) < 6 && $now-($F['ask'][$s] ?? 0) > 68400) $list[] = (string)$s;      // the owner's own list comes first
    foreach (OWN as $s) { $t = $F['try'][$s] ?? ['', 0]; if (!$rest($s) && ($F['last'][$s] ?? '') < $want && ($t[0] !== $want || ($t[1] < 2 && $now-($F['ask'][$s] ?? 0) > 21600))) $list[] = $s; }
    foreach ($none as $s) if (!in_array($s, $list, true) && $now-($F['ask'][$s] ?? 0) > 3600) $list[] = $s;                                                   // first look at every share once
    if (!$list && !$paid && !($wd < 6 && $h >= 5 && $h < 17)) { $R = g_load("$dir/rank.json")['s'] ?? []; $I = g_load("$dir/ideas.json"); $z = array_values(array_filter($ALL, fn($s)=>($F['last'][$s] ?? '') < $want && ($F['miss'][$s] ?? 0) < 6 && $now-($F['ask'][$s] ?? 0) > 72000));
      $gap = []; $X = []; $pm = function_exists('r_week') && (r_week($dir)['w'] ?? 0) <= -.04; foreach (g_load("$dir/xtrades.json")['open'] ?? [] as $t) $X[$t['s']] = min($X[$t['s']] ?? 9, $t['set'] === 'panic' ? 1 : ($t['set'] === 'year' ? 5 : 2)); foreach (g_load("$dir/board.json")['open'] ?? [] as $t) if ($t['m'] === 'share') $X[$t['s']] = min($X[$t['s']] ?? 9, 2); foreach ($z as $s) $gap[$s] = isset($mine[$s]) || ($pm && ($R[$s]['cr'] ?? 0) >= 1) ? 1 : (isset($X[$s]) ? $X[$s] : (isset($V['picks'][$s]) || ($W[$s] ?? 9) < 3 ? 2 : (isset($I[$s]) && !isset($I[$s]['skip']) || isset($W[$s]) ? 3 : (($R[$s]['rank'] ?? 99) <= 5 ? 4 : (isset($V['t'][$s]) || ($R[$s]['cr'] ?? 0) >= 1 ? 7 : 40))))); usort($z, fn($a,$b)=>($now-($F['ask'][$b] ?? 0))/$gap[$b] <=> ($now-($F['ask'][$a] ?? 0))/$gap[$a]); $list = $z; } }      // then by how overdue it is: owned shares, trend picks, ideas, busy shares, and the quiet ones last
  $did = 0; $old = null; $got = false;
  foreach (array_slice($list, 0, min($left, $paid ? 25 : 8)) as $s) {
    $own = in_array($s, OWN, true); $firstS = !isset($F['ok'][$s]); $long = !$own || $firstS || !is_file("$dir/sh/$s.json") || function_exists('w_has') && !w_has($dir, $s);      // the candles need a whole year with opening prices, once
    [$r, $j] = $get($s, $key, gmdate('Y-m-d', $now-86400*($long ? 364 : 20))); if ($F['n'] >= $F['plan']['day']-1) $F['extra'] = max(0, ($F['extra'] ?? 0)-1); $F['n']++; $F['ask'][$s] = $now; $did++;
    if ($own && !($want === $today && ($F['probe'] ?? '') !== $today)) { $t = $F['try'][$s] ?? ['', 0]; $F['try'][$s] = [$want, $t[0] === $want ? $t[1]+1 : 1]; }
    if ($r === 401 || $r === 403) { $F['state'] = 'The key was not accepted. Check it and enter it again.'; $F['pause'] = $now+6*3600; break; }
    if ($r === 402 || $r === 429) { $F['state'] = 'Today\'s free requests are used up. It continues tomorrow.'; $F['pause'] = strtotime($q.' UTC')+86400+300; break; }
    if ($r !== 200 || !is_array($j)) { $F['miss'][$s] = ($F['miss'][$s] ?? 0)+1; continue; }
    $b = f_bars($j); if (!$b) { $F['miss'][$s] = ($F['miss'][$s] ?? 0)+1; continue; } $F['miss'][$s] = 0; $day = array_key_last($b); $got = true; if (function_exists('p_keep')) p_keep($dir, $s, $j);
    if ($long) f_keep($dir, $s, $b); else { $o = []; foreach (g_load("$dir/sh/$s.json") as $z) $o[$z[0]] = [$z[1],$z[2] ?? 0,$z[1]]; foreach ($b as $d=>$v) $o[$d] = $v; ksort($o); f_keep($dir, $s, $o); }
    if ($own) {
      if ($firstS) {                                             // compare with prices we already know to be right
        $old = $old ?? g_load("$dir/history.json"); $df = [];
        foreach (($old['s'][$s] ?? []) as $i=>$p) { $d = $old['d'][$i] ?? ''; if ($p && isset($b[$d])) $df[] = abs($b[$d][0]/$p-1); } sort($df);
        $good = count($df) >= 12 && $df[intdiv(count($df),2)] <= .004 && $df[(int)(count($df)*.9)] <= .015;   // the last trade and the official close differ a little
        $F['ok'][$s] = $good; $F['cmp'][$s] = [count($df), $df ? round(100*$df[intdiv(count($df),2)],2) : null];
      }
      if ($day === $today) $F['probe'] = $today;
      if (!empty($F['ok'][$s])) {
        $p = $b[$day][0]; g_change("$dir/prices.json", function (&$x) use ($s,$p,$day) { $a = $day.'T15:30:00+05:00'; if (isset($x[$s]) && strtotime($x[$s]['at']) >= strtotime($a)) return false; $x[$s] = ['p'=>$p,'at'=>$a,'by'=>'feed']; });
        g_change("$dir/closes.json", function (&$x) use ($s,$b) { foreach (array_slice($b,-15,null,true) as $d=>$v) $x[$d][$s] = $v[0]; ksort($x); $x = array_slice($x,-500,null,true); });
      }
    } else f_scan($dir, $s, $b);
    $F['last'][$s] = $day; if ($want === $today && $day < $today && $own && !$first) break;          // today's file is not out: stop and try later
  }
  if ($did) { $k = array_filter($F['ok'] ?? []); $n = count($F['last'] ?? []); $bad = count($F['ok'] ?? []) >= 5 && !$k; if ($bad) { $F['state'] = 'Its prices do not match the real closing prices, so they are not used.'; $F['pause'] = $now+86400; array_map('unlink', glob("$dir/sh/*.json") ?: []); }
    elseif (($F['pause'] ?? 0) <= $now) { $none = count(array_filter($ALL, fn($s)=>!isset($F['last'][$s]) && ($F['miss'][$s] ?? 0) < 3)); $F['state'] = $none ? "Loading: $n of ".count($ALL).' halal shares.' : "$n halal shares are watched".($paid ? ' every evening.' : ', the most promising ones first.'); }
    if ($got && !$bad) $F['got'] = $now; $F['ran'] = $now; $save(); }
  return $did ? "prices asked: $did" : '';
}
function f_scan($dir, $s, $b) { $m = f_measure($b); if (!$m) return; $nm = g_load("$dir/names.json")[$s][0] ?? $s; foreach (LOOK as $x) if ($x[0] === $s) $nm = $x[1]; $m['n'] = $nm; g_change("$dir/scan.json", function (&$x) use ($s,$m) { if ($m['jump']) unset($x[$s]); else $x[$s] = $m; }); }
