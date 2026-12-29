<?php
/* How big will the move be? This is the part of the future that can be predicted: calm and wild days come in groups, and weekends are calm for coins.
   1. Better sizes for the price ranges. Chosen on older years, checked on newer years it had never seen (research/ranges.py): next day of Bitcoin and Ethereum, next day of gold, and a week and a month of all three.
   2. It says the day before if a day will be calm, normal or wild, writes that down and marks itself.
   3. It compares every finished prediction with a simple guess: the price stays the same, give or take the usual move of the last year.
   Nothing here says up or down, makes a signal or rings the phone. */
if (!defined('GOLD')) { http_response_code(404); exit; }
/* a: how much each average of the last days counts (key: after so many days a day counts half), r: weight of the day's highest and lowest price, wd: size of each weekday from Sunday on, x: keeps the range right 8 times in 10 with the new size */
const V_WD = [.83,1.2,1.03,1.18,1.06,1.1,.59]; const V_H4 = [.96,1.2,1.01,1.08,1.01,1.03,.69];      // next day and next 4 hours, coins only, from 2020 to 2026
const V_M = ['gold'=>['d'=>['a'=>[5=>.4,20=>.2,120=>.4],'x'=>1.0],'w'=>['a'=>[20=>.2,250=>.8],'x'=>1.02],'m'=>['a'=>[20=>.2,250=>.8],'x'=>.98]],
  'btc'=>['d'=>['a'=>[20=>.49,120=>.21],'r'=>.3,'wd'=>V_WD,'x'=>.99],'w'=>['a'=>[20=>.2,250=>.8],'x'=>.94],'m'=>['a'=>[20=>.2,250=>.8],'x'=>.87]],
  'eth'=>['d'=>['a'=>[20=>.49,120=>.21],'r'=>.3,'wd'=>V_WD,'x'=>.99],'w'=>['a'=>[20=>.2,250=>.8],'x'=>.92],'m'=>['a'=>[20=>.2,250=>.8],'x'=>.93]]];
/* on the unseen years: how many of 100 calm, normal and wild days brought a big move (bigger than 8 of 10 days of the last year), and how many days were tested */
const V_ODD = ['GOLD'=>['calm'=>15,'normal'=>19,'wild'=>37,'n'=>1020],'BTC'=>['calm'=>8,'normal'=>19,'wild'=>37,'n'=>1613],'ETH'=>['calm'=>10,'normal'=>21,'wild'=>29,'n'=>1613]];
const V_MED = ['gold'=>.6,'btc'=>.47,'eth'=>.49];                  // the usual move, compared with the size
const V_TEST = ['quick'=>['GOLD'=>.036,'BTC'=>.079,'ETH'=>.06],'short'=>['GOLD'=>.015,'BTC'=>.002,'ETH'=>.016],'medium'=>['GOLD'=>.049,'BTC'=>-.008,'ETH'=>.014]];      // how much better than the simple guess on the unseen years: next day, a week, a month (research/ranges_check.php)
const V_NEED = 30;                                               // results before the score gives a verdict

function v_run_ewm($x, $hl) { $a = 1-exp(log(.5)/$hl); $n = $d = 0; $o = []; foreach ($x as $v) { $n = $n*(1-$a)+$v; $d = $d*(1-$a)+1; $o[] = $n/$d; } return $o; }
/* the size of a day (squared), after each day of the list. $hl: [day, highest, lowest] with the same days as $bars: [day, close] */
function v_size2($m, $bars, $hl = []) {
  $n = count($bars); $sq = []; $pk = []; $H = $hl ? array_column($hl, null, 0) : []; $have = 0;
  for ($i = 1; $i < $n; $i++) { $r = log($bars[$i][1]/$bars[$i-1][1]); $sq[] = $r*$r; $z = $H[$bars[$i][0]] ?? null; $p = $bars[$i][1]; $ok = $z && $z[2] > 0 && $z[1] >= $p*.999 && $z[2] <= $p*1.001 && $z[1] > $z[2] && $z[1]/$z[2] < 3; $pk[] = $ok ? log($z[1]/$z[2])**2/(4*log(2)) : $r*$r; if ($ok && $i >= $n-12) $have++; }      // a day without a sensible high and low: its close counts
  $o = array_fill(0, count($sq), 0.0); foreach ($m['a'] as $k=>$w) foreach (v_run_ewm($sq, $k) as $i=>$v) $o[$i] += $w*$v; if (!empty($m['r'])) foreach (v_run_ewm($have >= 8 ? $pk : $sq, 3) as $i=>$v) $o[$i] += $m['r']*$v; return $o;
}
function v_wd($m, $day) { return isset($m['wd']) ? $m['wd'][(int)gmdate('w', strtotime("$day UTC"))] : 1.0; }
function v_fit($mod, $k, $bars, $hl, $due) {                      // [size of a day for this prediction, what to multiply the width with], or null: then the old size stays
  $m = V_M[$mod][$k] ?? null; if (!$m || count($bars) < 205) return null; $v = v_size2($m, array_values($bars), $hl); $v = sqrt(end($v)); return $v > 1e-6 && is_finite($v) ? [$v*v_wd($m, $due), $m['x']] : null;
}
/* the quick ranges by weekday and hour (28 Dec, research/quick_week.php, Bitcoin and Ethereum by the hour 2020-26): in some hours they were right only 56 to 68 of 100 times instead of 80, in both halves and for both coins:
   late Sunday and early Monday (world time), when the week starts, and every working day when the US market opens. They get so much more width there. Tested with half of the years: the other half went from 77 to 80 of 100. */
const V_HR = ['0-5'=>1.5,'1-0'=>1.45,'1-3'=>1.2,'2-3'=>1.4,'3-3'=>1.4,'4-3'=>1.45,'5-3'=>1.45,'2-4'=>1.25,'3-4'=>1.25,'4-4'=>1.2];
function v_h4($s, $t, $ev = '') { return $s === 'GOLD' ? 1.0 : V_H4[(int)gmdate('w', $t+60)]*($ev ? 1.0 : (V_HR[gmdate('w', $t+60).'-'.intdiv((int)gmdate('G', $t+60), 4)] ?? 1.0)); }      // a planned US report has its own width

/* ---------- the simple guess every prediction must beat ---------- */
function v_simple($closes, $p0, $days, $ann) {
  $c = array_slice(array_values($closes), -$ann-1); $n = count($c); if ($n < 60 || $p0 <= 0) return null; $r = []; for ($i = 1; $i < $n; $i++) $r[] = log($c[$i]/$c[$i-1]); $a = array_sum($r)/count($r); $s = 0; foreach ($r as $x) $s += ($x-$a)**2; $g = 1.2816*sqrt($s/(count($r)-1)*$days);
  return $g > 0 ? [k_r($p0*exp(-$g)), k_r($p0*exp($g))] : null;
}
function v_cost($lo, $hi, $x, $p) { return (($hi-$lo)+10*max(0, $lo-$x)+10*max(0, $x-$hi))/$p; }      // a wide range costs, and a miss costs more: the usual way to judge a range that should be right 8 times in 10
function v_old($dir, $c) {                                       // the simple guess of an older prediction, only from prices before it was made
  $B = g_load("$dir/bars.json")[$c['s']] ?? []; $d = $c['k'] === 'h4' ? gmdate('Y-m-d', ($c['t0'] ?? 0)-86400) : $c['d0']; $x = array_column(array_filter($B, fn($z)=>$z[0] <= $d), 1); return v_simple($x, $c['p0'], $c['k'] === 'h4' ? 1/6 : $c['h'], in_array($c['s'], ['BTC','ETH'], true) ? 365 : 252);
}
function v_type($k) { return ['h4'=>'quick','d'=>'quick','w'=>'short','m'=>'medium','q'=>'medium','y'=>'long'][$k] ?? null; }
function v_score($dir, $now) {
  $f = "$dir/skill.json"; $of = max((int)@filemtime("$dir/record.json"), (int)@filemtime("$dir/xrecord.json")); $K = g_load($f); if (($K['of'] ?? -1) === $of && ($K['v'] ?? 0) === 1) return ''; $T = []; $W = []; $D = [];
  foreach (array_merge(g_load("$dir/record.json"), g_load("$dir/xrecord.json")) as $c) { $y = v_type($c['k']); if (!$y || !isset($c['real'], $c['p0'])) continue; $g = $c['sg'] ?? v_old($dir, $c); if (!$g) continue;
    $u = max(1e-9, ($g[1]-$g[0])/$c['p0']); $a = v_cost($c['lo'], $c['hi'], $c['real'], $c['p0'])/$u; $b = v_cost($g[0], $g[1], $c['real'], $c['p0'])/$u; $si = $c['real'] >= $g[0] && $c['real'] <= $g[1]; $day = substr($c['end'], 0, 10); $wk = gmdate('o-W', strtotime("$day UTC"));
    foreach ([$y, 'all'] as $k) { $z = $T[$k] ?? ['n'=>0,'in'=>0,'sin'=>0,'a'=>0.0,'b'=>0.0,'dn'=>0,'dok'=>0]; $z['n']++; $z['in'] += (int)$c['in']; $z['sin'] += (int)$si; $z['a'] += $a; $z['b'] += $b; if (($c['ok'] ?? null) !== null) { $z['dn']++; $z['dok'] += (int)$c['ok']; } $T[$k] = $z; $D[$k][$day][0] = ($D[$k][$day][0] ?? 0)+$b-$a; $D[$k][$day][1] = ($D[$k][$day][1] ?? 0)+1; }
    $w = $W[$wk] ?? ['n'=>0,'in'=>0,'a'=>0.0,'b'=>0.0]; $w['n']++; $w['in'] += (int)$c['in']; $w['a'] += $a; $w['b'] += $b; $W[$wk] = $w; }
  foreach ($T as $k=>&$z) { $x = array_values($D[$k]); $n = count($x); $m = array_sum(array_column($x, 0))/max(1, $z['n']); $q = 0; foreach ($x as $d) $q += ($d[0]-$m*$d[1])**2; $z['t'] = $n > 4 && $q > 0 ? round($m*$z['n']/sqrt($q*$n/($n-1)), 2) : 0.0; $z['g'] = $z['b'] > 0 ? round(1-$z['a']/$z['b'], 4) : null; $z['days'] = $n; $z['s'] = $z['n'] < V_NEED || $n < 10 ? 'early' : ($z['t'] > 1.64 ? 'better' : ($z['t'] < -1.64 ? 'worse' : 'same')); $z['a'] = round($z['a'], 3); $z['b'] = round($z['b'], 3); } unset($z);      // results of one day count together, because they are not independent
  ksort($W); $H = []; foreach (array_slice($W, -12, null, true) as $k=>$w) $H[$k] = [$w['n'], $w['in'], $w['b'] > 0 ? round(1-$w['a']/$w['b'], 3) : 0]; g_save($f, ['v'=>1,'of'=>$of,'at'=>$now,'t'=>$T,'w'=>$H,'need'=>V_NEED]); return '';
}

/* ---------- calm, normal or wild: said before the day, marked after it ---------- */
function v_q($a, $p) { sort($a); $n = count($a); if (!$n) return 0.0; $i = $p*($n-1); $l = (int)floor($i); return $a[$l]+($i-$l)*($a[min($n-1, $l+1)]-$a[$l]); }
function v_day($s, $bars, $hl) {                                 // what the next trading day will be like
  [$mod, $ann] = PRED[$s]; $m = V_M[$mod]['d'] ?? null; $bars = array_values($bars); $n = count($bars); if (!$m || $n < $ann+30) return null; $all = $ann === 365; $V = v_size2($m, $bars, $hl); $S = []; for ($i = max(0, count($V)-$ann-1); $i < count($V); $i++) { $nx = $bars[$i+2][0] ?? k_due($bars[$n-1][0], 1, $all); $S[] = sqrt($V[$i])*v_wd($m, $nx); }
  $due = k_due($bars[$n-1][0], 1, $all); $ev = function_exists('x_evd') ? x_evd($bars[$n-1][0], $due) : ''; $x = array_pop($S); if ($ev && $s === 'GOLD') $x *= X_E0['d'][$ev] ?? 1.0; $p = count(array_filter($S, fn($z)=>$z < $x))/count($S); $r = []; for ($i = $n-$ann; $i < $n; $i++) $r[] = abs(log($bars[$i][1]/$bars[$i-1][1]));
  return ['s'=>$s,'d0'=>$bars[$n-1][0],'d'=>$due,'l'=>$p < .25 ? 'calm' : ($p > .8 ? 'wild' : 'normal'),'p'=>round($p, 3),'u'=>round($x*V_MED[$mod], 5),'big'=>round(v_q($r, .8), 5)]+($ev ? ['ev'=>$ev] : []);
}
function v_bars($B, $s, $now) { $b = $B[$s] ?? []; $c = $B['cur'][$s] ?? null; if ($b && $c && $c[0] > end($b)[0] && $c[0] < k_day($now)) $b[] = $c; return $b; }      // a metal's day that is over counts at once, also before the next one opens
function v_days($dir, $now) {
  $B = g_load("$dir/bars.json"); $W = g_load("$dir/wild.json"); $was = $W;
  foreach (['GOLD','BTC','ETH'] as $s) { $b = v_bars($B, $s, $now); if (count($b) < 300) continue; $c = $W['now'][$s] ?? null; $e = end($b); if ($c && $e[0] <= $c['d0']) continue;
    if ($c) { $prev = null; foreach ($b as $z) { if ($z[0] >= $c['d']) { if ($prev !== null && $z[0] === $c['d']) { $mv = abs(log($z[1]/$prev)); $W['log'][] = ['s'=>$s,'d'=>$c['d'],'l'=>$c['l'],'mv'=>round($mv, 5),'hit'=>$mv > $c['big']]; } break; } $prev = $z[1]; } $W['log'] = array_slice($W['log'] ?? [], -2000); }
    if ($z = v_day($s, $b, $B['hl'][$s] ?? [])) $W['now'][$s] = $z+['at'=>$now]; }
  if ($W !== $was) g_save("$dir/wild.json", $W); return '';
}
/* ---------- did it read the news right? Every headline judged good or bad is checked after 5 trading days ---------- */
function v_news($dir, $now) {
  $L = g_load("$dir/newslog.json"); $h = intdiv($now, 3600); if (($L['h'] ?? 0) === $h) return ''; $L['h'] = $h; $N = g_load("$dir/news.json")['items'] ?? []; $have = array_flip(array_merge(array_column($L['o'] ?? [], 'id'), array_column($L['r'] ?? [], 'id'))); $B = g_load("$dir/bars.json");
  foreach (g_load("$dir/judged.json") as $id=>$j) { if (!is_array($j) || empty($j['e']) || isset($have[$id]) || !isset($N[$id]) || $N[$id]['at'] < $now-6*86400) continue; $s = array_values(array_unique(array_map(fn($x)=>$x === 'WORLD' ? 'GOLD' : $x, array_diff($N[$id]['s'], ['MARKET'])))); if (count($s) !== 1) continue; $L['o'][] = ['id'=>(string)$id,'s'=>$s[0],'e'=>(int)$j['e'],'d'=>gmdate('Y-m-d', $N[$id]['at'])]; }      // one headline, one market
  $keep = []; foreach ($L['o'] ?? [] as $o) { $b = $o['s'] === 'GOLD' ? v_bars($B, 'GOLD', $now) : k_share_bars($dir, $o['s']); $z = array_values(array_filter($b, fn($x)=>$x[0] >= $o['d'])); if (count($z) < 6) { if (strtotime($o['d'].' UTC') > $now-30*86400) $keep[] = $o; continue; } $m = $z[5][1]/$z[0][1]-1; $L['r'][] = $o+['m'=>round($m, 4),'ok'=>($m <=> 0) === ($o['e'] <=> 0),'on'=>$z[5][0]]; }
  $L['o'] = $keep; $L['r'] = array_slice($L['r'] ?? [], -1000); g_save("$dir/newslog.json", $L); return '';
}
function v_run($dir, $now) { try { v_days($dir, $now); v_news($dir, $now); return v_score($dir, $now); } catch (Throwable $e) { if (function_exists('b_say')) b_say('fault', 'The part that measures the moves stopped: '.substr($e->getMessage(), 0, 80)); return ''; } }

/* ---------- for the page and for the AI ---------- */
function v_page($dir) {
  $W = g_load("$dir/wild.json"); $K = g_load("$dir/skill.json"); $L = g_load("$dir/newslog.json"); $R = []; foreach ($W['log'] ?? [] as $x) { $R[$x['l']][0] = ($R[$x['l']][0] ?? 0)+1; $R[$x['l']][1] = ($R[$x['l']][1] ?? 0)+(int)$x['hit']; }
  return ['now'=>($W['now'] ?? []) ?: null,'odd'=>V_ODD,'old'=>V_TEST,'log'=>$R ?: null,'news'=>['n'=>count($L['r'] ?? []),'ok'=>count(array_filter($L['r'] ?? [], fn($x)=>$x['ok'])),'o'=>count($L['o'] ?? [])],'skill'=>$K ? ['t'=>$K['t'],'w'=>$K['w'],'need'=>$K['need']] : null];
}
function v_facts($dir) { $o = []; foreach (g_load("$dir/wild.json")['now'] ?? [] as $s=>$x) $o[$s] = ['day'=>$x['d'],'the_day_will_probably_be'=>$x['l'],'usual_move_on_such_a_day_percent'=>round(100*$x['u'], 1),'a_big_move_came_on_such_days_times_in_100'=>V_ODD[$s][$x['l']]]; return $o ? ['how_big_the_next_move_will_be_not_up_or_down'=>$o] : []; }
