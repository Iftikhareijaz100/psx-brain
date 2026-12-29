<?php
/* The link brain: which markets move together, and how many different bets a list of buys really is. Once a day, only from prices that are already here.
   Tested on 28 Dec 2026 on coins 2017-26: links between coins last (the next 60 days differ by 0.08 to 0.2), the one between gold and Bitcoin is weak and changes.
   On the 105 days on which Bitcoin fell more than 5%, 96 of 100 other big coins fell too, 8.9% on average, and gold rose on only 34 of 100 of them.
   It warns, it never makes a signal. */
if (!defined('GOLD')) { http_response_code(404); exit; }
const Q_N = ['GOLD'=>'Gold', 'SILVER'=>'Silver', 'PSX'=>'Halal shares', 'BTC'=>'Bitcoin', 'ETH'=>'Ethereum', 'USD'=>'US dollar', 'OIL'=>'Oil', 'FEAR'=>'US stock fear'];
const Q_CRASH = [105, 96, -.089, 34];                             // days Bitcoin fell over 5%, other coins that fell too of 100, their average, gold rose of 100
const Q_DAYS = 60; const Q_MIN = 25;

function q_cor($a, $b, $days = Q_DAYS) {                         // two lists [day => price]: how alike their changes are, from -1 to 1, on the days both have
  $k = array_values(array_intersect(array_keys($a), array_keys($b))); sort($k); $k = array_slice($k, -$days-1); $x = $y = []; for ($i = 1; $i < count($k); $i++) { if ($a[$k[$i-1]] <= 0 || $b[$k[$i-1]] <= 0 || $a[$k[$i]] <= 0 || $b[$k[$i]] <= 0) continue; $x[] = log($a[$k[$i]]/$a[$k[$i-1]]); $y[] = log($b[$k[$i]]/$b[$k[$i-1]]); }
  $n = count($x); if ($n < Q_MIN) return null; $p = array_sum($x)/$n; $q = array_sum($y)/$n; $u = $v = $w = 0; for ($i = 0; $i < $n; $i++) { $u += ($x[$i]-$p)*($y[$i]-$q); $v += ($x[$i]-$p)**2; $w += ($y[$i]-$q)**2; } return $v > 1e-12 && $w > 1e-12 ? [round($u/sqrt($v*$w), 2), $n] : null;
}
function q_bets($n, $c) { return $n < 1 ? 0 : round($n/(1+($n-1)*max(0, min(1, $c))), 1); }      // so many different bets are n buys that move together this much
function q_series($dir) {
  $B = g_load("$dir/bars.json"); $D = g_load("$dir/drivers.json"); $o = []; foreach (['GOLD','SILVER','BTC','ETH'] as $s) if (!empty($B[$s])) $o[$s] = array_column($B[$s], 1, 0);
  $i = g_load("$dir/scout.json")['i'] ?? []; if ($i) $o['PSX'] = array_column($i, 1, 0); foreach (['USD'=>'usd', 'OIL'=>'oil', 'FEAR'=>'fear'] as $k=>$d) if (!empty($D[$d])) $o[$k] = $D[$d]; return $o;
}
function q_mean($L) {                                            // the usual link between the members of a group
  $v = []; $L = array_values($L); for ($i = 0; $i < count($L); $i++) for ($j = $i+1; $j < count($L); $j++) if ($c = q_cor($L[$i], $L[$j])) $v[] = $c[0]; sort($v); return count($v) >= 3 ? round($v[intdiv(count($v), 2)], 2) : null;
}
function q_coin($dir, $s) { $o = []; foreach (array_slice(g_load("$dir/sw/$s.json"), -75) as $x) if (isset($x[4])) $o[gmdate('Y-m-d', (int)$x[0])] = (float)$x[4]; return $o; }
function q_calc($dir, $now) {
  $S = q_series($dir); if (count($S) < 3) return null; $k = array_keys(array_intersect_key(Q_N, $S)); $m = []; foreach ($k as $i=>$a) for ($j = $i+1; $j < count($k); $j++) if ($c = q_cor($S[$a], $S[$k[$j]])) $m["$a-{$k[$j]}"] = $c;
  $C = []; if (defined('S_C')) foreach (array_keys(S_C) as $s) { $x = q_coin($dir, (string)$s); if (count($x) > 40) $C[$s] = $x; } $R = array_filter(g_load("$dir/rank.json")['s'] ?? [], fn($x)=>empty($x['jump'])); uasort($R, fn($a, $b)=>($b['cr'] ?? 0) <=> ($a['cr'] ?? 0)); $H = []; foreach (array_slice(array_keys($R), 0, 20) as $s) { $x = array_column(array_slice(g_load("$dir/sh/$s.json"), -75), 1, 0); if (count($x) > 40) $H[$s] = $x; }
  $b = []; foreach (array_keys($C) as $s) if ($s !== 'BTC' && isset($C['BTC']) && ($c = q_cor($C['BTC'], $C[$s]))) $b[$s] = $c[0]; arsort($b);
  return ['at'=>$now, 'k'=>$k, 'm'=>$m, 'coins'=>[count($C), q_mean($C)], 'shares'=>[count($H), q_mean($H)], 'btc'=>$b];
}
function q_run($dir, $now) { $L = g_load("$dir/links.json"); $d = gmdate('Y-m-d', $now-3*3600); if (($L['d'] ?? '') === $d || ($L['try'] ?? 0) > $now-3600) return ''; $n = q_calc($dir, $now); g_save("$dir/links.json", $n ? ['d'=>$d]+$n : ['try'=>$now]+$L); if ($n && function_exists('b_say')) b_say('link', 'Checked which markets move together now'); return ''; }
function q_page($dir) {
  $L = g_load("$dir/links.json"); if (empty($L['m'])) return null; $o = array_intersect_key($L, ['at'=>1, 'k'=>1, 'm'=>1, 'btc'=>1])+['n'=>Q_N, 'crash'=>Q_CRASH]; foreach (['coins', 'shares'] as $g) if (isset($L[$g][1])) $o[$g] = ['n'=>$L[$g][0], 'c'=>$L[$g][1], 'five'=>q_bets(5, $L[$g][1])]; return $o;
}
function q_word($c) { return $c >= .6 ? 'move together' : ($c >= .3 ? 'often move the same way' : ($c <= -.6 ? 'move against each other' : ($c <= -.3 ? 'often move against each other' : 'have little to do with each other'))); }
function q_facts($dir) {
  $L = q_page($dir); if (!$L) return []; $o = []; foreach ($L['m'] as $k=>[$c]) { [$a, $b] = explode('-', $k); if ($a === 'GOLD' || abs($c) >= .3) $o[] = Q_N[$a].' and '.Q_N[$b].' '.q_word($c); }
  return ['links_between_markets_last_60_days'=>array_filter(['pairs'=>$o, 'five_coins_are_like_so_many_different_bets'=>$L['coins']['five'] ?? null, 'five_halal_shares_are_like_so_many_different_bets'=>$L['shares']['five'] ?? null, 'on_days_bitcoin_fell_over_5_percent_other_big_coins_fell_too_times_in_100'=>Q_CRASH[1]], fn($x)=>$x !== null)];
}
