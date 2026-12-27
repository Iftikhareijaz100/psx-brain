<?php
/* The candle reader: 34 candle patterns and the 26 chart shapes of gold-chart.php, on four time lengths: 1 hour, 4 hours, 1 day, 1 week.
   Everything looks only backwards. The same code runs in the test on old prices (research/candles.php) and on the server. */
if (!defined('GOLD')) { http_response_code(404); exit; }
/* name, which way it is said to point (1 up, -1 down, 0 undecided), group, how many candles, one plain sentence */
const W_K = [
  'ham'=>['Hammer', 1, 'up', 1, 'After a fall it dropped far, but came almost all the way back.'],
  'iham'=>['Upside-down hammer', 1, 'up', 1, 'After a fall buyers pushed it up for the first time, but could not hold it yet.'],
  'drag'=>['Dragonfly', 1, 'up', 1, 'After a fall it dropped far and closed where it opened.'],
  'eng'=>['Green swallows red', 1, 'up', 2, 'After a fall one green candle took back more than the whole red one before it.'],
  'pier'=>['Piercing line', 1, 'up', 2, 'After a fall a green candle took back more than half of a big red one.'],
  'har'=>['Small green inside big red', 1, 'up', 2, 'After a fall a big red candle was followed by a small green one inside it.'],
  'twb'=>['Same low twice', 1, 'up', 2, 'Two candles in a row stopped at the same low.'],
  'mor'=>['Morning star', 1, 'up', 3, 'A big red candle, a small pause, then a strong green one.'],
  'tiu'=>['Turn up, confirmed', 1, 'up', 3, 'A small green candle inside a big red one, and then a close above both.'],
  'tou'=>['Swallowed and higher', 1, 'up', 3, 'A green candle swallowed a red one, and the next one closed higher still.'],
  'hang'=>['Hanging man', -1, 'down', 1, 'After a rise it suddenly dropped far, and came back only by the close.'],
  'star'=>['Shooting star', -1, 'down', 1, 'After a rise it shot up, but closed near its low.'],
  'grav'=>['Gravestone', -1, 'down', 1, 'After a rise it shot up and closed where it opened.'],
  'engd'=>['Red swallows green', -1, 'down', 2, 'After a rise one red candle took back more than the whole green one before it.'],
  'dark'=>['Dark cloud', -1, 'down', 2, 'After a rise a red candle took back more than half of a big green one.'],
  'hard'=>['Small red inside big green', -1, 'down', 2, 'After a rise a big green candle was followed by a small red one inside it.'],
  'twt'=>['Same high twice', -1, 'down', 2, 'Two candles in a row stopped at the same high.'],
  'eve'=>['Evening star', -1, 'down', 3, 'A big green candle, a small pause, then a strong red one.'],
  'tid'=>['Turn down, confirmed', -1, 'down', 3, 'A small red candle inside a big green one, and then a close below both.'],
  'tod'=>['Swallowed and lower', -1, 'down', 3, 'A red candle swallowed a green one, and the next one closed lower still.'],
  'mar'=>['Full green candle', 1, 'on', 1, 'Buyers ruled from start to end: a very big candle almost without wicks.'],
  'sol'=>['Three strong green candles', 1, 'on', 3, 'Three good green candles in a row, each closing higher.'],
  'r3'=>['Rest in a rise', 1, 'on', 5, 'A big green candle, a few small ones inside it, then a new high.'],
  'ibu'=>['Quiet, then up', 1, 'on', 3, 'One candle stayed inside the one before it, then the price broke out at the top.'],
  'g5'=>['Five green in a row', 1, 'on', 5, 'Five green candles one after the other.'],
  'mard'=>['Full red candle', -1, 'on', 1, 'Sellers ruled from start to end: a very big candle almost without wicks.'],
  'crow'=>['Three strong red candles', -1, 'on', 3, 'Three big red candles in a row, each closing lower.'],
  'f3'=>['Rest in a fall', -1, 'on', 5, 'A big red candle, a few small ones inside it, then a new low.'],
  'ibd'=>['Quiet, then down', -1, 'on', 3, 'One candle stayed inside the one before it, then the price broke out at the bottom.'],
  'r5'=>['Five red in a row', -1, 'on', 5, 'Five red candles one after the other.'],
  'doji'=>['Doji', 0, 'wait', 1, 'It moved both ways and closed where it opened: nobody won.'],
  'spin'=>['Spinning top', 0, 'wait', 1, 'A small body between two long wicks: buyers and sellers are equal.'],
  'ins'=>['Inside candle', 0, 'wait', 2, 'The whole candle stayed inside the one before it: the market holds its breath.'],
  'out'=>['Outside candle', 0, 'wait', 2, 'It went higher and lower than the one before it: a fight.']];
/* a drawing of each one: what comes before it (f a fall, r a rise, n nothing) and its candles [open, high, low, close]; 1 is a usual body. A name instead of a drawing: the same one upside down. The tests read these drawings, so what you see is what it looks for */
const W_D = ['ham'=>['f', [[0,.6,-2,.5]]], 'iham'=>['f', [[0,2.5,-.1,.5]]], 'drag'=>['f', [[0,.2,-2.2,.1]]], 'eng'=>['f', [[0,.1,-1,-.9],[-.9,.6,-1.1,.5]]], 'pier'=>['f', [[0,.1,-1.9,-1.8],[-1.8,-.4,-1.9,-.5]]], 'har'=>['f', [[0,.1,-2,-1.9],[-1.9,-1.1,-2,-1.2]]], 'twb'=>['f', [[0,.1,-1.5,-.9],[-.9,0,-1.5,-.3]]],
  'mor'=>['f', [[0,.1,-1.9,-1.8],[-1.8,-1.6,-2.2,-1.9],[-1.9,-.3,-2,-.4]]], 'tiu'=>['f', [[0,.1,-2,-1.9],[-1.9,-1.1,-2,-1.2],[-1.2,.6,-1.3,.4]]], 'tou'=>['f', [[0,.1,-.9,-.8],[-.8,.6,-.9,.5],[.5,1.4,.4,1.3]]], 'hang'=>['r', [[0,.1,-2.5,-.5]]], 'star'=>['r', [[0,2,-.6,-.5]]], 'grav'=>['r', [[0,2.2,-.2,-.1]]],
  'engd'=>'eng', 'dark'=>'pier', 'hard'=>'har', 'twt'=>'twb', 'eve'=>'mor', 'tid'=>'tiu', 'tod'=>'tou', 'mar'=>['n', [[0,2.6,-.05,2.5]]], 'sol'=>['n', [[0,1.1,-.1,1],[1,2.1,.9,2],[2,3.1,1.9,3]]], 'r3'=>['n', [[0,2,-.1,1.9],[1.9,1.95,1.2,1.4],[1.4,1.7,1,1.1],[1.1,1.6,1,1.5],[1.5,2.7,1.4,2.6]]], 'ibu'=>['n', [[0,1.2,-1.2,-.3],[-.3,.6,-.8,.2],[.2,1.9,.1,1.7]]],
  'g5'=>['n', [[0,.7,-.1,.6],[.6,1.3,.5,1.2],[1.2,1.9,1.1,1.8],[1.8,2.5,1.7,2.4],[2.4,3.1,2.3,3]]], 'mard'=>'mar', 'crow'=>'sol', 'f3'=>'r3', 'ibd'=>'ibu', 'r5'=>'g5', 'doji'=>['n', [[0,1.2,-1.2,.05]]], 'spin'=>['n', [[0,1.2,-1,.5]]], 'ins'=>['n', [[0,1.3,-1.3,.4],[.4,.9,-.6,0]]], 'out'=>['n', [[0,.5,-.3,.3],[.3,1.6,-1.2,-.6]]]];
const W_G = ['up'=>'Says it turns up', 'down'=>'Says it turns down', 'on'=>'Says it goes on', 'wait'=>'Undecided'];

/* finds them. $B: [time, open, high, low, close], oldest first. Gives [number of the candle that completes it, pattern] */
function w_scan($B, $from = 0) {
  $n = count($B); $E = []; if ($n < 30) return $E; $O = array_column($B, 1); $H = array_column($B, 2); $L = array_column($B, 3); $C = array_column($B, 4); $bo = $tr = []; $gr = $rd = 0;
  for ($i = 0; $i < $n; $i++) { $bo[] = abs($C[$i]-$O[$i]); $tr[] = $i ? max($H[$i], $C[$i-1])-min($L[$i], $C[$i-1]) : $H[$i]-$L[$i]; }
  $ab = array_sum(array_slice($bo, 0, 14)); $at = array_sum(array_slice($tr, 0, 14));
  for ($i = 14; $i < $n; $i++) { $AB = $ab/14; $AT = $at/14; $ab += $bo[$i]-$bo[$i-14]; $at += $tr[$i]-$tr[$i-14]; $grn = $C[$i] > $O[$i]; $gr = $grn ? $gr+1 : 0; $rd = $C[$i] < $O[$i] ? $rd+1 : 0; if ($i < 20 || $i < $from || $AT <= 0 || $AB <= 0) continue;      // the usual body and size come from the 14 candles before
    $o = $O[$i]; $h = $H[$i]; $l = $L[$i]; $c = $C[$i]; $b = $bo[$i]; $R = $h-$l; if ($R <= 0) continue; $u = $h-max($o, $c); $d = min($o, $c)-$l; $o1 = $O[$i-1]; $c1 = $C[$i-1]; $h1 = $H[$i-1]; $l1 = $L[$i-1]; $b1 = $bo[$i-1]; $o2 = $O[$i-2]; $c2 = $C[$i-2]; $b2 = $bo[$i-2]; $e = .06*$AT;
    $T = fn($k)=>($C[$i-$k]-$C[$i-$k-8])/$AT; $t1 = $T(1); $dn1 = $t1 < -1.5; $up1 = $t1 > 1.5; $t2 = $T(2); $dn2 = $t2 < -1.5; $up2 = $t2 > 1.5; $t3 = $i > 11 ? $T(3) : 0; $dn3 = $t3 < -1.2; $up3 = $t3 > 1.2; $add = function ($k) use (&$E, $i) { $E[] = [$i, $k]; };      // was it falling or rising before the first candle of the pattern
    /* one candle */
    if ($R >= .8*$AT) { if ($b > .1*$R && $d >= 2*$b && $u <= .15*$R) { if ($dn1) $add('ham'); elseif ($up1) $add('hang'); } if ($b > .1*$R && $u >= 2*$b && $d <= .15*$R) { if ($dn1) $add('iham'); elseif ($up1) $add('star'); }
      if ($b <= .1*$R) { if ($d >= .6*$R && $u <= .15*$R && $dn1) $add('drag'); elseif ($u >= .6*$R && $d <= .15*$R && $up1) $add('grav'); elseif ($u >= .25*$R && $d >= .25*$R) $add('doji'); } elseif ($b <= .35*$R && $u >= .25*$R && $d >= .25*$R) $add('spin'); }
    if ($b >= 2*$AB && $b >= .85*$R) $add($grn ? 'mar' : 'mard');
    /* two candles */
    $r1 = $c1 < $o1; $g1 = $c1 > $o1;
    if ($r1 && $grn && $dn2) { if ($o <= $c1+$e && $c > $o1 && $b >= $AB) $add('eng'); elseif ($b1 >= 1.2*$AB && $o <= $c1+$e && $c > ($o1+$c1)/2) $add('pier'); if ($b1 >= 1.3*$AB && $b < .5*$b1 && $c < $o1 && $o >= $c1-$e) $add('har'); if (abs($l-$l1) <= $e && min($l, $l1) <= min(array_slice($L, $i-8, 7))) $add('twb'); }
    if ($g1 && !$grn && $c < $o && $up2) { if ($o >= $c1-$e && $c < $o1 && $b >= $AB) $add('engd'); elseif ($b1 >= 1.2*$AB && $o >= $c1-$e && $c < ($o1+$c1)/2) $add('dark'); if ($b1 >= 1.3*$AB && $b < .5*$b1 && $c > $o1 && $o <= $c1+$e) $add('hard'); if (abs($h-$h1) <= $e && max($h, $h1) >= max(array_slice($H, $i-8, 7))) $add('twt'); }
    if ($h < $h1 && $l > $l1) $add('ins'); elseif ($h > $h1 && $l < $l1 && $R >= 1.2*$AT) $add('out');
    /* three candles and more */
    if ($c2 < $o2 && $b2 >= 1.2*$AB && $b1 <= .5*$b2 && $grn && $b >= .5*$b2 && $c > ($o2+$c2)/2 && max($o1, $c1) < ($o2+$c2)/2 && $dn3) $add('mor'); if ($c2 > $o2 && $b2 >= 1.2*$AB && $b1 <= .5*$b2 && $c < $o && $b >= .5*$b2 && $c < ($o2+$c2)/2 && min($o1, $c1) > ($o2+$c2)/2 && $up3) $add('eve');
    if ($gr === 3 || $gr > 3 && $gr%3 === 0) { if ($c > $c1 && $c1 > $c2 && min($b, $b1, $b2) >= .8*$AB && $u <= .3*$R) $add('sol'); } if ($rd === 3 || $rd > 3 && $rd%3 === 0) { if ($c < $c1 && $c1 < $c2 && min($b, $b1, $b2) >= .8*$AB && $d <= .3*$R) $add('crow'); }
    if ($c2 < $o2 && $b2 >= 1.3*$AB && $g1 && $b1 < .5*$b2 && $c1 < $o2 && $grn && $c > $o2 && $dn3) $add('tiu'); if ($c2 > $o2 && $b2 >= 1.3*$AB && $r1 && $b1 < .5*$b2 && $c1 > $o2 && $c < $o && $c < $o2 && $up3) $add('tid');
    if ($c2 < $o2 && $g1 && $c1 > $o2 && $b1 >= $AB && $grn && $c > $c1 && $dn3) $add('tou'); if ($c2 > $o2 && $r1 && $c1 < $o2 && $b1 >= $AB && $c < $o && $c < $c1 && $up3) $add('tod');
    if ($H[$i-1] < $H[$i-2] && $L[$i-1] > $L[$i-2]) { if ($c > $H[$i-2]) $add('ibu'); elseif ($c < $L[$i-2]) $add('ibd'); }
    for ($k = 3; $k <= 5; $k++) { $p = $i-$k; if ($bo[$p] < 1.5*$AB) continue; $in = true; for ($j = $p+1; $j < $i; $j++) if ($H[$j] > $H[$p]+$e || $L[$j] < $L[$p]-$e || $bo[$j] > .6*$bo[$p]) { $in = false; break; } if (!$in) continue; if ($C[$p] > $O[$p] && $grn && $c > $H[$p]) { $add('r3'); break; } if ($C[$p] < $O[$p] && $c < $o && $c < $L[$p]) { $add('f3'); break; } }
    if ($gr === 5) $add('g5'); if ($rd === 5) $add('r5'); }
  return $E;
}
const W_H = ['1h'=>[1, 4, 24], '4h'=>[1, 6, 30], '1d'=>[1, 5, 20], '1w'=>[1, 4, 13]];      // how many candles later we look
/* candle patterns and chart shapes of one line. The shapes are read in pieces, so a line of many years stays quick */
function w_all($B) { $E = w_scan($B); $C = array_column($B, 4); $n = count($C); for ($a = 0; $a < $n; $a += 2000) { $s = max(0, $a-500); foreach (p_scan(array_slice($C, $s, $a-$s+2000)) as $e) if ($s+$e[0] >= $a) $E[] = [$s+$e[0], $e[1]]; if ($a+2000 >= $n) break; } usort($E, fn($a, $b)=>$a[0] <=> $b[0]); return $E; }
/* candles of 4 hours, days and weeks out of shorter ones. Days end at 0:00 UTC, weeks on Sunday night */
function w_join($B, $sec, $shift = 0) { $o = []; $k = null; foreach ($B as $x) { $g = intdiv($x[0]-$shift, $sec)*$sec+$shift; if ($g !== $k) { $o[] = [$g, $x[1], $x[2], $x[3], $x[4]]; $k = $g; } else { $n = count($o)-1; $o[$n][2] = max($o[$n][2], $x[2]); $o[$n][3] = min($o[$n][3], $x[3]); $o[$n][4] = $x[4]; } } return $o; }

/* ---------- the test on old prices ----------
   $all: name => [candles, events [number, pattern]]. The next candle's opening price is the start. $H: how many candles later we look. $kind: pattern => said direction.
   Two questions. Was the direction right more often than on any other candle? And would it have paid, after the costs?
   The older 60% of the time chooses, the newest 40% must agree. Candles close together, also in other markets, count as one witness.
   ok 2: right more often, and it paid. ok 1: right more often, but it earned less than the costs. ok -1: the other way round than the books say. ok 0: nothing proven. */
function w_test($all, $H, $kind, $cost, $peer = false) {
  $T0 = INF; $T1 = 0; $o = []; foreach ($all as $s=>[$B]) { $T0 = min($T0, $B[0][0]); $T1 = max($T1, $B[count($B)-1][0]); } $cut = $T0+.6*($T1-$T0); $new = max($cut, $T1-1.5*31557600);
  foreach ($H as $h) { $M = $R = $D = []; foreach ($all as $s=>[$B]) { $n = count($B); $q = []; $u = $c = $a = 0; for ($i = 20; $i+$h < $n; $i++) { $r = $B[$i+$h][4]/$B[$i+1][1]-1; if (abs($r) > 3 || $r == 0) continue; $q[$i] = [$r, $B[$i][0]]; $c++; $u += (int)($r > 0); $a += $r; if ($peer) { $d = $B[$i][0]; $D[$d] = [($D[$d][0] ?? 0)+1, ($D[$d][1] ?? 0)+(int)($r > 0), ($D[$d][2] ?? 0)+$r]; } } $R[$s] = $q; $M[$s] = [max(1, $c), $u, $a]; }      // a price that did not move at all is no witness
    $sec = max(1, array_sum(array_map(fn($a)=>$a[0][1][0]-$a[0][0][0], $all))/count($all)); $E = []; foreach ($all as $s=>[$B, $ev]) foreach ($ev as [$i, $k]) $E[$k][] = [$s, $i];
    foreach ($E as $k=>$L) { $sg = $kind[$k] ?? 0; $K = [[], []]; $n = $w = $rn = $rw = 0; $any = $avg = $ed = 0; $last = []; $N = $Z = [0, 0];
      foreach ($L as [$s, $i]) { if (!isset($R[$s][$i]) || isset($last[$s]) && $i-$last[$s] < $h) continue; $last[$s] = $i; [$r, $t] = $R[$s][$i]; $m = $peer ? $D[$t] : $M[$s]; if ($peer && $m[0] < 10) continue; $p = $m[1]/$m[0]; $n++; $up = (int)($r > 0); $w += $up; $any += $p; $avg += $r; $ed += $r-$m[2]/$m[0]; if ($t > $new) { $rn++; $rw += $up; } $g = (int)($t > $cut); $b = intdiv($t, (int)($sec*$h)); $K[$g][$b] = [($K[$g][$b][0] ?? 0)+$up-$p, ($K[$g][$b][1] ?? 0)+1]; $N[$g]++; $Z[$g] += $up-$p; }
      if (!$n) continue; $t = []; foreach ([0, 1] as $g) { $c = count($K[$g]); if ($c < 8) { $t[$g] = 0.0; continue; } $e = $Z[$g]/$N[$g]; $v = 0; foreach ($K[$g] as [$x, $m]) $v += ($x-$e*$m)**2; $t[$g] = $v > 0 ? $e*$N[$g]/sqrt($v*$c/($c-1)) : 0.0; }
      $dir = $t[0] <=> 0; $sure = abs($t[0]) >= 3.5 && $dir*$t[1] >= 2 && $n >= 60; $e = $ed/$n; $ok = !$sure ? 0 : ($sg && $dir !== $sg ? -1 : ($dir*$e > $cost && $dir*$avg/$n > $cost ? 2 : 1));
      $o[$k][$h] = ['n'=>$n, 'win'=>round($w/$n, 3), 'any'=>round($any/$n, 3), 'avg'=>round($avg/$n, 5), 't0'=>round($t[0], 1), 't1'=>round($t[1], 1), 'rn'=>$rn, 'rw'=>$rn ? round($rw/$rn, 3) : null, 'ok'=>$ok, 'dir'=>$dir]; } }
  return $o;
}

/* ---------- live candles ----------
   Gold is read as the gold token PAXG (it follows the world price, hours while the gold market is closed are left out), coins from Kraken. Silver has no free candle source, so its hours are built here from the minute prices. */
const W_S = ['GOLD'=>['PAXGUSD', 'gold'], 'SILVER'=>['', 'silver'], 'BTC'=>['XBTUSD', 'coin'], 'ETH'=>['ETHUSD', 'coin'], 'SOL'=>['SOLUSD', 'coin'], 'XRP'=>['XRPUSD', 'coin'], 'BNB'=>['BNBUSD', 'coin']];
const W_T = ['1h'=>3600, '4h'=>14400, '1d'=>86400, '1w'=>604800]; const W_MON = 345600;      // weeks begin on Monday
const W_LEAN = .02;                                               // smaller leans are not shown: 51 of 100 is no view
function w_shut($s, $t, $tf) { if ($s !== 'GOLD' && $s !== 'SILVER') return false; $d = (int)gmdate('N', $t); $h = (int)gmdate('G', $t); return $tf === '1d' ? $d > 5 : ($d === 6 || $d === 7 && $h < 22 || $d === 5 && $h >= 22); }
function w_next($s, $t, $tf) { $n = $t+W_T[$tf]; for ($i = 0; $i < 80 && w_shut($s, $n, $tf); $i++) $n += W_T[$tf]; return $n; }      // the start of the candle after this one
function w_file($dir, $s, $tf) { return "$dir/cd/{$s}_$tf.json"; }
function w_ok($x) { foreach ([1, 2, 3, 4] as $i) if (!is_numeric($x[$i] ?? null) || $x[$i] <= 0) return false; return $x[2] >= max($x[1], $x[4])*(1-1e-9) && $x[3] <= min($x[1], $x[4])*(1+1e-9) && $x[2]/$x[3] < 2.5; }
function w_get($dir, $now, $get) {                                // asks for finished candles, at most three questions a minute
  if (!is_dir("$dir/cd")) @mkdir("$dir/cd", 0700); $A = g_load("$dir/cd/ask.json"); $was = $A; $new = []; $q = 0;
  foreach (['1h'=>60, '4h'=>240, '1d'=>1440] as $tf=>$min) foreach (W_S as $s=>[$pair]) { if (!$pair || $q >= 3) continue; $sec = W_T[$tf]; $l = $A["last-$s-$tf"] ?? 0; if ($l && $now < w_next($s, $l, $tf)+$sec+12 || ($A["$s-$tf"] ?? 0) > $now-($tf === '1h' ? 170 : 600)) continue; $A["$s-$tf"] = $now; $q++;
    $j = b_json($get, "https://api.kraken.com/0/public/OHLC?pair=$pair&interval=$min")['result'] ?? []; unset($j['last']); $j = is_array($j) ? reset($j) : []; $f = w_file($dir, $s, $tf); $B = g_load($f); $o = array_column($B, null, 0); $n = 0;
    foreach (is_array($j) ? $j : [] as $x) { if (!is_array($x) || count($x) < 5) continue; $t = (int)$x[0]; $x = [$t, (float)$x[1], (float)$x[2], (float)$x[3], (float)$x[4]]; if ($t%$sec || $t+$sec > $now || w_shut($s, $t, $tf) || !w_ok($x)) continue; $o[$t] = $x; $n++; } if (!$n) continue;
    ksort($o); $o = array_slice(array_values($o), -720); if ($o !== $B) g_save($f, $o); $A["last-$s-$tf"] = end($o)[0]; if (!$l || end($o)[0] > $l) $new[] = [$s, $tf]; }
  if ($A !== $was) g_save("$dir/cd/ask.json", $A); return $new;
}
function w_silver($dir, $now) {                                   // one hour out of its minute prices; an hour with few prices does not count
  $q = g_load("$dir/quotes.json")['SILVER'] ?? null; if (!$q || $now-$q['t'] > 150 || w_shut('SILVER', $now, '1h')) return []; if (!is_dir("$dir/cd")) @mkdir("$dir/cd", 0700); $R = g_load("$dir/cd/silver-now.json"); $t = intdiv($now, 3600)*3600; $p = (float)$q['p']; $new = [];
  if (($R[0] ?? 0) !== $t) { if ($R && ($R[5] ?? 0) >= 30) { $B = g_load(w_file($dir, 'SILVER', '1h')); if (!$B || end($B)[0] < $R[0]) { $B[] = array_slice($R, 0, 5); g_save(w_file($dir, 'SILVER', '1h'), array_slice($B, -2900)); $new[] = ['SILVER', '1h']; } } $R = [$t, $p, $p, $p, $p, 0]; }
  $R[2] = max($R[2], $p); $R[3] = min($R[3], $p); $R[4] = $p; $R[5]++; g_save("$dir/cd/silver-now.json", $R); return $new;
}
function w_has($dir, $s) { static $c = []; return $c["$dir$s"] ??= count(array_filter(g_load("$dir/shl/$s.json"), fn($x)=>isset($x[5]))) >= 100; }      // are the opening prices of this share here, or must a whole year be read once more
function w_bars($dir, $s, $tf, $now) {                            // finished candles of any length, oldest first
  if (!isset(W_S[$s])) { $b = g_load("$dir/shl/$s.json"); $o = []; foreach ($b as $x) if (isset($x[5]) && w_ok($z = [strtotime("$x[0] UTC"), (float)$x[5], (float)$x[3], (float)$x[4], (float)$x[1]])) $o[] = $z; if ($tf === '1d') return $o; if ($tf !== '1w') return []; $o = w_join($o, 604800, W_MON); }
  elseif ($tf === '1w') $o = w_join(w_bars($dir, $s, '1d', $now), 604800, W_MON); elseif ($s === 'SILVER' && $tf !== '1h') $o = w_join(g_load(w_file($dir, $s, '1h')), W_T[$tf]); else return g_load(w_file($dir, $s, $tf));
  while ($o && end($o)[0]+W_T[$tf]-($tf === '1w' && ($s === 'GOLD' || !isset(W_S[$s])) ? 2*86400 : 0) > $now) array_pop($o); return $o;      // the running candle is left out; the week of gold and shares ends on Friday night
}

/* ---------- what the candles say about the next one ---------- */
function w_long($dir) { static $L = []; return $L[$dir] ??= g_load("$dir/candle-long.json"); }
function w_raw($M, $B, $ev) {                                     // the same sums as in the test (research/candles.py), for the last candle
  $n = count($B); if ($n < 130) return null; $C = array_map(fn($x)=>log($x[4]), $B); $a = 1-.5**(1/20); $b = 1-.5**(1/120); $u = $v = 0.0; for ($i = 1; $i < $n; $i++) { $r = ($C[$i]-$C[$i-1])**2; $u += $a*($r-$u); $v += $b*($r-$v); } $sg = max(1e-5, sqrt(.7*$u+.3*$v)); $F = [];
  foreach ([1, 2, 3, 6, 12, 24, 48, 120] as $k) $F["m$k"] = max(-4, min(4, ($C[$n-1]-$C[$n-1-$k])/($sg*sqrt($k)))); $F['m1a'] = abs($F['m1'])*$F['m1']/2; [, $o, $h, $l, $c] = $B[$n-1]; $R = max($h-$l, 1e-12); $F['pos'] = (2*$c-$h-$l)/$R; $F['up'] = ($h-max($o, $c))/$R; $F['dn'] = (min($o, $c)-$l)/$R; $F['cu'] = $F['cd'] = $F['ou'] = $F['od'] = 0;
  foreach ($ev as [$i, $k]) if ($i === $n-1 && isset(W_K[$k])) { $g = W_K[$k][2]; if ($g === 'up') $F['cu'] = 1; elseif ($g === 'down') $F['cd'] = 1; elseif ($g === 'on') $F[W_K[$k][1] > 0 ? 'ou' : 'od'] = 1; }
  $z = $M['b'][0]; foreach ($M['f'] as $i=>$k) $z += $M['b'][$i+1]*($F[$k]-$M['mu'][$i])/$M['sd'][$i]; return 1/(1+exp(-$z));
}
function w_part($M, $L) { $z = 4000*$M['v']; return max(0, min(1, ($M['a']*$z+($L['xy'] ?? 0))/($z+($L['xx'] ?? 0)))); }      // how much of the lean may be believed: the last test years, and more and more its own live results
function w_state($B, $tf) {
  $C = array_column($B, 4); $x = p_state($C); if (!$x) return null; $k = ['1h'=>24, '4h'=>42, '1d'=>21, '1w'=>13][$tf]; $n = count($C); $x['m'] = $n > $k ? round($C[$n-1]/$C[$n-1-$k]-1, 4) : null; return array_intersect_key($x, ['tr'=>1, 'sup'=>1, 'res'=>1, 'rsi'=>1, 'm'=>1, 'hi'=>1, 'lo'=>1]);
}
function w_see($B, $ev) { $n = count($B); $o = []; foreach (array_reverse($ev) as [$i, $k]) { $g = $n-1-$i; if ($g > 10) break; if ($g > (isset(W_K[$k]) ? 3 : 10) || isset($o[$k]) || count($o) >= 8) continue; $o[$k] = [$k, $B[$i][0], $g]; } return array_values($o); }      // a candle is news for three candles, a shape for ten
function w_look($dir, $s, $tf, $now, $M, $L) {
  $B = w_bars($dir, $s, $tf, $now); if (count($B) < 30) return null; $ev = w_all(array_slice($B, -720)); $B = array_slice($B, -720); $o = ['t'=>end($B)[0], 'c'=>end($B)[4], 'n'=>count($B), 'e'=>w_see($B, $ev)]+(w_state($B, $tf) ?? []); if ($M) { $r = w_raw($M, $B, $ev); if ($r !== null) { $o['raw'] = round($r, 4); $o['p'] = round(.5+($r-.5)*w_part($M, $L), 4); } } return $o;
}
function w_read($dir, $now, $new) {
  $X = g_load("$dir/candle.json"); $X['s'] ??= []; $G = g_load("$dir/candle-log.json"); $G += ['from'=>g_pk($now), 'L'=>[], 'R'=>[], 'last'=>[]]; $T = w_long($dir)['mod'] ?? []; $todo = []; foreach ($new as [$s, $tf]) { $todo["$s-$tf"] = [$s, $tf]; if ($tf === '1d') $todo["$s-1w"] = [$s, '1w']; if ($s === 'SILVER') foreach (['4h', '1d', '1w'] as $z) $todo["$s-$z"] = [$s, $z]; }
  foreach ($todo as [$s, $tf]) { $m = W_S[$s][1]; $key = "$m-$tf"; $M = $T[$m][$tf] ?? null; $was = $X['s'][$s][$tf] ?? null; $x = w_look($dir, $s, $tf, $now, $M, $G['L'][$key] ?? []); if (!$x || $was && $x['t'] <= $was['t']) continue;
    if ($was) { $c = null; foreach (array_reverse(w_bars($dir, $s, $tf, $now)) as $z) { if ($z[0] <= $was['t']) break; $c = $z; } if ($c && $c[0] === ($tf === '1w' ? $was['t']+604800 : w_next($s, $was['t'], $tf)) && $c[4] != $c[1]) { $up = (int)($c[4] > $c[1]);      // the candle it spoke about is finished
      foreach ($was['e'] as [$k, , $g]) if ($g === 0) { $G['R']["$key-$k"][0] = ($G['R']["$key-$k"][0] ?? 0)+1; $G['R']["$key-$k"][1] = ($G['R']["$key-$k"][1] ?? 0)+$up; }
      if (isset($was['raw'])) { $l = ($G['L'][$key] ?? [])+['n'=>0, 'ok'=>0, 'xy'=>0, 'xx'=>0, 'g'=>0]; $d = $was['raw']-.5; $l['xy'] = round($l['xy']+$d*($up-.5), 6); $l['xx'] = round($l['xx']+$d*$d, 6); if (abs($was['p']-.5) >= W_LEAN) { $ok = ($was['p'] > .5) === (bool)$up; $l['n']++; $l['ok'] += (int)$ok; $l['g'] = round($l['g']+($was['p'] > .5 ? 1 : -1)*($c[4]/$c[1]-1), 6); $G['last'][] = [$s, $tf, $c[0], $was['p'], (int)$ok]; } $G['L'][$key] = $l; } } }
    $X['s'][$s][$tf] = $x; }
  if ($todo) { $G['last'] = array_slice($G['last'], -300); $X['at'] = $now; $q = g_load("$dir/quotes.json")['GOLD'] ?? null; $g = $X['s']['GOLD']['1h'] ?? null; if ($q && $g && $now-$q['t'] < 900 && $now-$g['t'] < 7600 && abs($q['p']/$g['c']-1) < .03) $X['k'] = round($q['p']/$g['c'], 5); g_save("$dir/candle.json", $X); g_save("$dir/candle-log.json", $G); }      // k: the world gold price compared with the token
  return count($todo);
}
/* halal shares: once a week all their daily and weekly candles are tested again. The memory grows every day */
function w_week($dir, $now) {
  $W = g_load("$dir/candle-test.json"); if (($W['at'] ?? 0) > $now-6.5*86400 || (int)gmdate('i', $now)%10 !== 3) return ''; $R = g_load("$dir/rank.json")['s'] ?? []; $o = []; foreach (['1d'=>120, '1w'=>45] as $tf=>$min) { $all = []; $c = 0; foreach ($R as $s=>$x) { if (!empty($x['jump']) || ($x['cr'] ?? 0) < .5) continue; $B = w_bars($dir, (string)$s, $tf, $now); if (count($B) < $min) continue; $all[(string)$s] = [$B, w_all($B)]; $c += count($B); } if (count($all) >= 20) $o[$tf] = ['a'=>count($all), 'c'=>$c, 't'=>w_short(w_test($all, W_H[$tf], array_map(fn($x)=>$x[1], W_K+P_K), .01, true))]; }
  if (!$o) { $W['at'] = $now-5.5*86400; g_save("$dir/candle-test.json", $W); return ''; } g_save("$dir/candle-test.json", ['at'=>$now, 'share'=>$o]); if (isset($o['1d'])) b_say('chart', "Tested the daily candles of {$o['1d']['a']} halal shares"); return '';
}
function w_short($T) {                                            // one line for each pattern: the clearest proven result, or else the next candle. [how many candles later, seen, up, up after any, lately up, lately seen, verdict, direction]
  $o = []; foreach ($T as $k=>$H) { $b = null; foreach ($H as $h=>$z) if ($b === null || $z['ok'] && (!$b[1]['ok'] || abs($z['t0']+$z['t1']) > abs($b[1]['t0']+$b[1]['t1']))) $b = [$h, $z]; [$h, $z] = $b; $o[$k] = [$h, $z['n'], round($z['win'], 3), round($z['any'], 3), $z['rw'], $z['rn'], $z['ok'], $z['dir']]; } return $o;
}
function w_run($dir, $now, $get = 'b_get') { $T = function ($f) { try { return $f(); } catch (Throwable $e) { b_say('fault', 'The candle reader stopped: '.substr($e->getMessage(), 0, 80)); return []; } }; $new = array_merge($T(fn()=>w_get($dir, $now, $get)), $T(fn()=>w_silver($dir, $now))); if ($new) $T(fn()=>w_read($dir, $now, $new)); $T(fn()=>w_week($dir, $now)); return ''; }

/* ---------- for the page and for the AI ---------- */
function w_page($dir) {
  $X = g_load("$dir/candle.json"); $G = g_load("$dir/candle-log.json"); $T = w_long($dir); if (empty($X['s'])) return null; $s = []; foreach ($X['s'] as $k=>$H) foreach ($H as $tf=>$x) $s[$k][$tf] = array_intersect_key($x, ['t'=>1, 'p'=>1, 'tr'=>1, 'm'=>1, 'rsi'=>1])+['e'=>array_slice(array_map(fn($e)=>[$e[0], $e[2]], $x['e']), 0, 3)];
  return ['at'=>$X['at'], 's'=>$s, 'k'=>W_K, 'g'=>W_G, 'd'=>W_D, 'mod'=>array_map(fn($H)=>array_map(fn($m)=>['hit'=>$m['hit'], 'hit2'=>$m['hit2'], 'n'=>$m['n'], 'T'=>$m['T'], 'yr'=>$m['yr']], $H), $T['mod'] ?? []), 'log'=>['from'=>$G['from'] ?? null, 'L'=>array_map(fn($l)=>[$l['n'], $l['ok'], $l['g'] ?? 0], $G['L'] ?? []), 'last'=>array_slice(array_reverse($G['last'] ?? []), 0, 30)], 'web'=>array_map(fn($x)=>[$x['a'], $x['c']], g_load("$dir/candle-test.json")['share'] ?? [])];
}
function w_one($dir, $s, $now) {                                  // everything about one market: the last candles, what is in them, and the test results that belong to it
  $X = g_load("$dir/candle.json"); $T = w_long($dir); $o = ['s'=>$s, 'k'=>$s === 'GOLD' ? ($X['k'] ?? 1) : 1, 'f'=>[]]; $m = W_S[$s][1] ?? 'share'; $R = g_load("$dir/candle-log.json")['R'] ?? [];
  foreach (isset(W_S[$s]) ? array_keys(W_T) : ['1d', '1w'] as $tf) { $x = isset(W_S[$s]) ? $X['s'][$s][$tf] ?? null : w_look($dir, $s, $tf, $now, null, []); if (!$x) continue; $B = w_bars($dir, $s, $tf, $now); $t = $m === 'share' ? g_load("$dir/candle-test.json")['share'][$tf]['t'] ?? [] : $T['t'][$m][$tf] ?? []; $L = []; foreach ($R as $k=>$z) if (str_starts_with($k, "$m-$tf-")) $L[substr($k, strlen("$m-$tf-"))] = $z;
    $o['f'][$tf] = ['x'=>array_diff_key($x, ['raw'=>1]), 'b'=>array_map(fn($z)=>[$z[0], k_r($z[1]), k_r($z[2]), k_r($z[3]), k_r($z[4])], array_slice($B, -64)), 't'=>$t ?: null, 'live'=>$L ?: null, 'about'=>$m === 'share' ? null : $T['about'][$m][$tf] ?? null]; }
  return $o['f'] ? $o : null;
}
function w_facts($dir) {
  $X = g_load("$dir/candle.json")['s'] ?? []; $o = []; foreach (['GOLD', 'BTC', 'ETH'] as $s) foreach ($X[$s] ?? [] as $tf=>$x) { $p = $x['p'] ?? null; $o[$s][['1h'=>'one_hour_candles', '4h'=>'four_hour_candles', '1d'=>'daily_candles', '1w'=>'weekly_candles'][$tf]] = ['trend'=>$x['tr'] ?? null, 'newest_patterns'=>array_map(fn($e)=>(W_K+P_K)[$e[0]][0], array_slice($x['e'], 0, 2)), 'next_candle'=>$p === null || abs($p-.5) < W_LEAN ? 'no view' : ($p > .5 ? 'leans up, ' : 'leans down, ').round(100*max($p, 1-$p)).' in 100']; } return $o ? ['candles_small_leans_that_never_pay_after_costs'=>$o] : [];
}
