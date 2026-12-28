<?php
/* "Test my idea": the owner says when to buy and how long to keep it, and gets what really happened on old prices.
   Bought at the closing price of the day after the sign, so nothing looks into the future. One trade at a time. The costs are taken off: gold 3%, shares 1%, coins 0.4%.
   The same time kept from any day stands beside it: an idea that is not better than any day is no idea. */
if (!defined('GOLD')) { http_response_code(404); exit; }
const I_COST = ['gold'=>.03, 'share'=>.01, 'coin'=>.004];
const I_W = ['fall'=>[1, 60], 'rise'=>[1, 60], 'high'=>[5, 250], 'low'=>[5, 250], 'above'=>[10, 200], 'below'=>[10, 200]];
function i_get($u) { $c = curl_init($u); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER=>1, CURLOPT_TIMEOUT=>12, CURLOPT_CONNECTTIMEOUT=>6, CURLOPT_ENCODING=>'']); $b = (string)curl_exec($c); $r = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c); return $r === 200 ? $b : ''; }
function i_json($get, $u) { $j = json_decode($get($u), true); return is_array($j) ? $j : []; }
function i_gold($dir, $now, $get = 'i_get') {                      // the gold token follows the ounce and has daily prices since 2020. Loaded when it is first needed, then once a day
  $f = "$dir/sw/PAXG.json"; $G = g_load($f); if ($G && filemtime($f) > $now-86400) return $G; if (!is_dir("$dir/sw")) @mkdir("$dir/sw", 0700); $o = array_column($G, null, 0); $t = $G ? end($G)[0]*1000 : 1598572800000; for ($i = 0; $i < 4; $i++) { $R = i_json($get, "https://data-api.binance.vision/api/v3/klines?symbol=PAXGUSDT&interval=1d&limit=1000&startTime=$t"); foreach ($R as $x) if (is_array($x) && count($x) > 6 && $x[0]/1000+86400 <= $now && $x[4] > 0) $o[intdiv($x[0], 1000)] = [intdiv($x[0], 1000), (float)$x[1], (float)$x[2], (float)$x[3], (float)$x[4]]; if (count($R) < 1000) break; $t = end($R)[0]+1; }
  ksort($o); $o = array_values($o); if (count($o) > count($G)) g_save($f, $o); return $o;
}
function i_line($dir, $now, $s, $get = 'i_get') {                  // [kind, days, closing prices]
  if ($s === 'GOLD') { $G = i_gold($dir, $now, $get); if (count($G) > 200) return ['gold', array_map(fn($x)=>gmdate('Y-m-d', $x[0]), $G), array_column($G, 4)]; $G = g_load("$dir/bars.json")['GOLD'] ?? []; return ['gold', array_column($G, 0), array_map('floatval', array_column($G, 1))]; }
  if (preg_match('/^[A-Z0-9]{2,10}$/', $s) && is_file("$dir/sw/$s.json")) { $G = g_load("$dir/sw/$s.json"); return ['coin', array_map(fn($x)=>gmdate('Y-m-d', $x[0]), $G), array_column($G, 4)]; }
  if ($s === 'BTC' || $s === 'ETH') { $G = g_load("$dir/bars.json")[$s] ?? []; return ['coin', array_column($G, 0), array_map('floatval', array_column($G, 1))]; }
  $b = g_load("$dir/shl/$s.json") ?: k_share_bars($dir, $s); return ['share', array_column($b, 0), array_map('floatval', array_column($b, 1))];
}
function i_hit($c, $i, $w, $n, $p) {                               // does the sign appear on this day? It must be new: yesterday it was not there
  $on = function ($i) use ($c, $w, $n, $p) { if ($i < $n) return false; if ($w === 'fall') return $c[$i]/$c[$i-$n]-1 <= -$p; if ($w === 'rise') return $c[$i]/$c[$i-$n]-1 >= $p; if ($w === 'high') return $c[$i] > max(array_slice($c, $i-$n, $n)); if ($w === 'low') return $c[$i] < min(array_slice($c, $i-$n, $n)); $a = array_sum(array_slice($c, $i-$n+1, $n))/$n; return $w === 'above' ? $c[$i] > $a : $c[$i] < $a; }; return $on($i) && !$on($i-1);
}
function i_test($dir, $now, $j, $get = 'i_get') {
  $s = (string)($j['s'] ?? ''); $w = (string)($j['w'] ?? ''); if (!isset(I_W[$w])) return ['error'=>'Choose when to buy.']; $n = max(I_W[$w][0], min(I_W[$w][1], (int)($j['n'] ?? 20))); $p = max(.005, min(.8, (float)($j['p'] ?? 5)/100)); $H = max(1, min(400, (int)($j['h'] ?? 30))); $g = (float)($j['g'] ?? 0)/100; $x = (float)($j['x'] ?? 0)/100; $g = $g > 0 ? min(3, $g) : 0; $x = $x > 0 ? min(.9, $x) : 0; [$k, $d, $c] = i_line($dir, $now, $s, $get); $m = count($c); if ($m < 120) return ['error'=>'I have too few old prices of this one to test an idea.']; $H = $k === 'share' ? max(1, (int)round($H*5/7)) : $H;
  $cost = I_COST[$k]; $one = function ($i) use ($c, $m, $H, $g, $x, $cost) { $e = $c[$i+1]; for ($q = $i+2; $q <= $i+1+$H; $q++) { if ($q >= $m) return null; $r = $c[$q]/$e-1; if ($x && $r <= -$x || $g && $r >= $g) return [$q, $r-$cost]; } return [$i+1+$H, $c[$i+1+$H]/$e-1-$cost]; };
  $T = []; $last = -1; $a = []; for ($i = $n+1; $i < $m-2; $i++) { $z = null; if ($i%3 === 0 && ($z = $one($i))) $a[] = $z[1]; if ($i <= $last || !i_hit($c, $i, $w, $n, $p)) continue; $z ??= $one($i); if (!$z) continue; $T[] = [$d[$i+1], $d[$z[0]], round($z[1], 4)]; $last = $z[0]; }
  $r = array_column($T, 2); $q = count($r); $win = fn($r)=>$r ? round(count(array_filter($r, fn($v)=>$v > 0))/count($r), 3) : null; $avg = fn($r)=>$r ? round(array_sum($r)/count($r), 4) : null; $mid = $d[intdiv($m, 2)]; $h1 = array_column(array_filter($T, fn($t)=>$t[0] < $mid), 2); $h2 = array_column(array_filter($T, fn($t)=>$t[0] >= $mid), 2); $any = [$win($a), $avg($a)];
  $v = $q < 10 ? 'few' : ($avg($r) <= 0 ? 'no' : ($avg($r) <= $any[1] ? 'any' : ($avg($r) >= .01 && $win($r) >= .55 && count($h1) > 3 && count($h2) > 3 && $avg($h1) > 0 && $avg($h2) > 0 ? 'good' : 'weak'))); $mo = 1.0; $lo = 0; $pk = 1.0; foreach ($r as $y) { $mo *= 1+$y; $pk = max($pk, $mo); $lo = min($lo, $mo/$pk-1); }
  return ['ok'=>true, 's'=>$s, 'k'=>$k, 'from'=>$d[0], 'to'=>end($d), 'n'=>$q, 'win'=>$win($r), 'avg'=>$avg($r), 'best'=>$r ? max($r) : null, 'worst'=>$r ? min($r) : null, 'half'=>[[count($h1), $win($h1), $avg($h1)], [count($h2), $win($h2), $avg($h2)]], 'any'=>$any, 'cost'=>$cost, 'v'=>$v, 't'=>array_slice($T, -40), 'end'=>round($mo, 3), 'fall'=>round($lo, 3), 'now'=>i_hit($c, $m-1, $w, $n, $p)];
}
