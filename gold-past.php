<?php
/* The history brain: gold by month since August 1971, when its price became free. It reads one public table once in five days (github.com/datasets, World Bank prices) and keeps it only on this server.
   It knows how deep gold fell and how long it took to come back, how today compares with the last ten months, and what happened after such times.
   Tested on 28 Dec 2026 (research/past.py), in dollars, every buy one month later, "won" means more than the 3% the dealer takes:
   kept a year it did better after a month over its 10-month average than under it, in all three times. Kept four years, the way of buying made hardly a difference.
   So this is a picture of the odds, never a signal, and the gold plan does not change. */
if (!defined('GOLD')) { http_response_code(404); exit; }
const H_URL = 'https://raw.githubusercontent.com/datasets/gold-prices/main/data/monthly.csv';
/* kept 12 months: [buys, won of 100, average percent, worst percent] over and under the 10-month average, and on any month: 1971-87, 1988-2004, 2005-26, all */
const H_T = ['over'=>[[132,68,30,-36],[89,52,5,-14],[171,67,16,-27],[392,64,18,-36]], 'under'=>[[65,43,0,-34],[115,30,-2,-22],[79,54,6,-23],[259,41,1,-34]], 'any'=>[[197,60,20,-36],[204,40,1,-22],[250,63,13,-27],[651,55,11,-36]]];
const H_T3 = ['over'=>[368,67,47], 'under'=>[259,58,19], 'any'=>[627,63,35]];                          // kept 3 years, all times
/* five ways to buy, started in a month under the average, four years later: [usual result until 2004, usual result since 2005, average of the deepest point on the way, both times] */
const H_W = [['All at once',5,33,-18,-12],['One twelfth each month',6,23,-14,-11],['Three parts, each 6% lower',4,26,-15,-11],['Wait until it rises again',5,22,-14,-13],['One third now, the rest when it rises',4,26,-14,-11]];
/* big falls of the other markets for the crash test: [from, to the lowest month, fall in percent, months down, months until it was back or 0]. Bitcoin by day in dollars; halal shares picked by strength and gold in rupees by month since 2005 */
const H_F = ['BTC'=>[['2017-12','2018-12',-83,12,35],['2021-04','2021-07',-53,3,6],['2021-11','2022-11',-77,12,28],['2025-10','2026-06',-53,8,0]], 'SHARES'=>[['2006-02','2007-03',-28,13,20],['2007-10','2009-10',-26,24,60],['2017-05','2020-03',-45,34,43],['2021-02','2023-06',-21,28,32],['2026-01','2026-03',-28,2,0]]];

function h_read($t) {                                            // the table as [month => dollars], or nothing if it does not look right
  $o = []; foreach (explode("\n", (string)$t) as $l) { $c = explode(',', trim($l)); if (preg_match('/^(\d{4})-(\d\d)/', $c[0], $m) && is_numeric($c[1] ?? null) && "$m[1]-$m[2]" >= '1970-11') $o["$m[1]-$m[2]"] = round((float)$c[1], 1); }
  ksort($o); $k = array_keys($o); if (count($o) < 660 || $k[0] !== '1970-11' || abs($o['1980-01']-675) > 20 || min($o) < 30 || max($o) > 50000) return []; $w = null; foreach ($o as $v) { if ($w && ($v/$w > 1.6 || $v/$w < .6)) return []; $w = $v; } return $o;
}
function h_run($dir, $now, $get = 'b_get') {
  $P = g_load("$dir/past.json"); if (($P['try'] ?? 0) > $now-6*3600 || ($P['got'] ?? 0) > $now-5*86400) return ''; $P['try'] = $now; $m = h_read($get(H_URL)); if ($m && count($m) >= count($P['m'] ?? [])) { $P['m'] = $m; $P['got'] = $now; if (function_exists('b_say')) b_say('past', 'Read the gold price of every month since 1971'); } g_save("$dir/past.json", $P); return '';
}
function h_months($dir) {                                        // the table, and after it the average of each newer month from our own prices
  $m = g_load("$dir/past.json")['m'] ?? []; if (!$m) return []; $B = g_load("$dir/bars.json"); $last = array_key_last($m); $a = []; foreach (array_merge($B['GOLD'] ?? [], isset($B['cur']['GOLD']) ? [$B['cur']['GOLD']] : []) as $x) if (substr($x[0], 0, 7) > $last) $a[substr($x[0], 0, 7)][] = $x[1];
  ksort($a); foreach ($a as $k=>$v) { if (abs(array_sum($v)/count($v)/end($m)-1) > .4) break; $m[$k] = round(array_sum($v)/count($v), 1); } return $m;
}
function h_falls($m, $min = .15) {                               // [high month, low month, fall, months down, month it was back or null, months in all]
  $k = array_keys($m); $p = array_values($m); $o = []; $n = count($p); $h = $l = 0; $add = function ($b, $i) use (&$o, &$h, &$l, $k, $p, $min) { $f = $p[$l]/$p[$h]-1; if ($f <= -$min) $o[] = [$k[$h], $k[$l], round($f, 3), $l-$h, $b, $i-$h]; };
  for ($i = 0; $i < $n; $i++) { if ($p[$i] >= $p[$h]) { $add($k[$i], $i); $h = $l = $i; } elseif ($p[$i] < $p[$l]) $l = $i; } $add(null, $n-1); return $o;
}
function h_now($m) {                                             // where gold stands: against its last ten months, its high of a year, its highest month ever
  $p = array_values($m); $n = count($p); if ($n < 400) return null; $a = array_sum(array_slice($p, -10))/10; $s = 0; for ($i = $n-1; $i > 9; $i--) { $x = $p[$i] > array_sum(array_slice($p, $i-9, 10))/10; if ($i === $n-1) $w = $x; elseif ($x !== $w) break; $s++; }
  return ['p'=>$p[$n-1], 'avg'=>round($a, 1), 'vs'=>round($p[$n-1]/$a-1, 4), 'side'=>$w ? 'over' : 'under', 'months'=>$s, 'year'=>round($p[$n-1]/max(array_slice($p, -13))-1, 4), 'top'=>round($p[$n-1]/max($p)-1, 4), 'at'=>array_key_last($m)];
}
function h_page($dir) {
  $m = h_months($dir); $N = $m ? h_now($m) : null; if (!$N) return null; $k = array_keys($m); $i = array_search('1971-08', $k, true); $m = array_slice($m, (int)$i, null, true);
  return ['from'=>'1971-08', 'p'=>array_map(fn($x)=>$x >= 1000 ? round($x) : $x, array_values($m)), 'falls'=>h_falls($m), 'now'=>$N, 't'=>H_T, 't3'=>H_T3, 'ways'=>H_W, 'others'=>H_F, 'got'=>g_load("$dir/past.json")['got'] ?? null];
}
function h_facts($dir) {                                         // what the language model may know about it
  $m = h_months($dir); $N = $m ? h_now($m) : null; if (!$N) return []; $s = $N['side']; $r = fn($x)=>round(100*$x, 1); $f = h_falls(array_slice($m, (int)array_search('1971-08', array_keys($m), true), null, true)); $big = array_filter($f, fn($x)=>$x[2] <= -.3);
  return ['gold_history_since_1971'=>['prices'=>'monthly averages in US dollars', 'now_against_the_average_of_10_months_percent'=>$r($N['vs']), 'months_on_this_side'=>$N['months'], 'now_under_the_highest_month_of_a_year_percent'=>$r(-$N['year']), 'now_under_the_highest_month_ever_percent'=>$r(-$N['top']),
    "when_gold_was_{$s}_its_10_month_average_a_buy_kept_one_year_won_times_in_100"=>['since_1971'=>H_T[$s][3][1], 'only_since_2005'=>H_T[$s][2][1]], 'on_any_month_it_won_times_in_100'=>['since_1971'=>H_T['any'][3][1], 'only_since_2005'=>H_T['any'][2][1]], 'kept_three_years_it_won_times_in_100'=>['in_times_like_now'=>H_T3[$s][1], 'on_any_month'=>H_T3['any'][1]],
    'ways_to_buy'=>'started under the average, all at once, monthly parts, three parts and waiting for a rise ended close together after four years', 'biggest_falls'=>array_values(array_map(fn($x)=>['from'=>$x[0], 'lowest'=>$x[1], 'fall_percent'=>$r(-$x[2]), 'years_until_it_was_back'=>$x[4] ? round($x[5]/12, 1) : 'not yet'], $big))]];
}
