<?php
/* The chart reader: finds the classic chart patterns in daily closing prices, and tests every one of them on all the old prices it has.
   A pattern may only speak as a signal when it passed that test. All others are shown as what they are: a shape without a proven edge.
   Everything here looks only backwards: on any day it knows nothing of the days after it. The same code runs in the test (research/patterns.php) and on the server. */
if (!defined('GOLD')) { http_response_code(404); exit; }
/* name, which way it is said to point (1 up, -1 down), and one plain sentence */
const P_K = [
  'dblb'=>['Double bottom', 1, 'It fell to the same low twice and then rose above the high between them.'],
  'dblt'=>['Double top', -1, 'It reached the same high twice and then fell below the low between them.'],
  'ihs'=>['Upside-down head and shoulders', 1, 'Three lows with the middle one deepest, then a rise above the line that joins the highs.'],
  'hs'=>['Head and shoulders', -1, 'Three highs with the middle one highest, then a fall below the line that joins the lows.'],
  'brk'=>['Breakout', 1, 'It closed above a price that had stopped it at least twice.'],
  'brd'=>['Breakdown', -1, 'It closed below a price that had held it at least twice.'],
  'bnc'=>['Bounce from support', 1, 'It came down to a price that had held it before, and turned up again.'],
  'rej'=>['Turned back at resistance', -1, 'It came up to a price that had stopped it before, and turned down again.'],
  'triu'=>['Triangle, broken upward', 1, 'The swings became smaller and smaller, then it broke out at the top.'],
  'trid'=>['Triangle, broken downward', -1, 'The swings became smaller and smaller, then it broke out at the bottom.'],
  'flag'=>['Flag', 1, 'A strong rise, a short rest, and then a new high.'],
  'squ'=>['Calm, then a jump up', 1, 'The quietest weeks in months, and then a close above its usual band.'],
  'sqd'=>['Calm, then a drop', -1, 'The quietest weeks in months, and then a close below its usual band.'],
  'hi'=>['New one-year high', 1, 'It closed higher than on any day of the past year.'],
  'lo'=>['New one-year low', -1, 'It closed lower than on any day of the past year.'],
  'gx'=>['Golden cross', 1, 'Its 50-day average rose above its 200-day average.'],
  'dx'=>['Death cross', -1, 'Its 50-day average fell below its 200-day average.'],
  'up1'=>['Back above its long average', 1, 'It closed above its 100-day average after at least 20 days below it.'],
  'dn1'=>['Below its long average', -1, 'It closed below its 100-day average after at least 20 days above it.'],
  'rlo'=>['Recovering from oversold', 1, 'It was sold very hard (RSI below 30) and has now turned up.'],
  'rhi'=>['Cooling from overbought', -1, 'It was bought very hard (RSI above 70) and has now turned down.'],
  'mup'=>['MACD turned up', 1, 'Its short-term speed turned from slowing to rising while it was low.'],
  'mdn'=>['MACD turned down', -1, 'Its short-term speed turned from rising to slowing while it was high.'],
  'pull'=>['Dip in a rising trend', 1, 'It is in a long rise and fell for a few days.'],
  'vup'=>['Heavy buying day', 1, 'It rose sharply with at least three times its usual trading.'],
  'vdn'=>['Heavy selling day', -1, 'It fell sharply with at least three times its usual trading.']];
const P_H = [5, 20, 60];                                          // looked at after a week, a month and three months of trading days

/* ---------- the building blocks ---------- */
function p_ema($c, $n) { $o = []; $e = $c[0]; $a = 2/($n+1); foreach ($c as $x) $o[] = $e += ($x-$e)*$a; return $o; }
function p_sma($c, $n) { $o = []; $s = 0; foreach ($c as $i=>$x) { $s += $x; if ($i >= $n) $s -= $c[$i-$n]; $o[] = $i >= $n-1 ? $s/$n : null; } return $o; }
function p_sig($c) {                                              // the usual size of one day's move, from the days before
  $o = [.01]; $v = null; $a = 1-exp(log(.5)/20); for ($i = 1, $n = count($c); $i < $n; $i++) { $r = log($c[$i]/$c[$i-1]); $v = $v === null ? $r*$r : $v*(1-$a)+$r*$r*$a; $o[] = max(.002, sqrt($v)); } return $o;
}
function p_rsi($c, $k = 14) { $o = [50.0]; $u = $d = 0.0; for ($i = 1, $n = count($c); $i < $n; $i++) { $g = $c[$i]-$c[$i-1]; if ($i <= $k) { $u += max($g, 0)/$k; $d += max(-$g, 0)/$k; $o[] = $i < $k ? 50.0 : ($u+$d > 0 ? 100*$u/($u+$d) : 50.0); } else { $u = ($u*($k-1)+max($g, 0))/$k; $d = ($d*($k-1)+max(-$g, 0))/$k; $o[] = $u+$d > 0 ? 100*$u/($u+$d) : 50.0; } } return $o; }
function p_swings($c, $sg, $k = 4) {                              // turning points [day number, price, 1 high or -1 low, the day it was sure]
  $o = []; $dir = 0; $hi = $lo = 0; for ($i = 1, $n = count($c); $i < $n; $i++) { if ($c[$i] > $c[$hi]) $hi = $i; if ($c[$i] < $c[$lo]) $lo = $i; $t = $k*$sg[$i];
    if ($dir >= 0 && $hi < $i && log($c[$hi]/$c[$i]) > $t) { $o[] = [$hi, $c[$hi], 1, $i]; $dir = -1; $lo = $hi = $i; }
    elseif ($dir <= 0 && $lo < $i && log($c[$i]/$c[$lo]) > $t) { $o[] = [$lo, $c[$lo], -1, $i]; $dir = 1; $hi = $lo = $i; } }
  return $o;
}
/* ---------- every pattern in a line of prices ---------- 
   gives [day number, pattern, lines to draw, the price that would prove it wrong, the price it points to] */
function p_scan($c, $v = []) {
  $n = count($c); if ($n < 60) return []; $E = []; $sg = p_sig($c); $W = p_swings($c, $sg); $e50 = p_sma($c, 50); $e200 = p_sma($c, 200); $m100 = p_sma($c, 100); $m20 = p_sma($c, 20); $rsi = p_rsi($c); $r3 = p_rsi($c, 3); $a = p_ema($c, 12); $b = p_ema($c, 26); $md = array_map(fn($x,$y)=>$x-$y, $a, $b); $ms = p_ema($md, 9);
  $bw = []; for ($i = 0; $i < $n; $i++) { if ($i < 19) { $bw[] = null; continue; } $s = 0; for ($j = $i-19; $j <= $i; $j++) $s += ($c[$j]-$m20[$i])**2; $bw[] = sqrt($s/20)/$m20[$i]; }
  $add = function ($i, $k, $L = [], $bad = null, $goal = null) use (&$E) { $E[] = [$i, $k, $L, $bad, $goal]; }; $w = 0; $S = []; $done = []; $below = $above = 0;
  for ($i = 1; $i < $n; $i++) { while ($w < count($W) && $W[$w][3] < $i) $S[] = $W[$w++]; $x = $c[$i]; $y = $c[$i-1]; $t = $sg[$i-1]; $q = count($S); $z = $q ? $S[$q-1] : null;      // only turning points that were already sure yesterday
    $once = function ($k, $id) use (&$done) { if (isset($done["$k-$id"])) return false; return $done["$k-$id"] = true; }; $near = fn($p, $r, $m)=>abs(log($p/$r)) < $m*$t;
    /* two lows and the high between them; three lows with the middle one deepest; and both upside down */
    foreach ([1, -1] as $d) { if ($q < 3) break; $u = array_slice($S, -5); $N = count($u); $over = fn($p)=>$d*log($x/$p) > .25*$t && $d*log($y/$p) <= .25*$t;
      if ($z[2] === -$d) { [$A, $B, $C] = [$u[$N-3], $u[$N-2], $u[$N-1]]; $h = abs(log($B[1]/(($A[1]+$C[1])/2)));
        if ($over($B[1]) && abs(log($A[1]/$C[1])) < .3*$h && $C[0]-$A[0] >= 8 && $C[0]-$A[0] <= 130 && $i-$C[0] <= 60 && $once($d > 0 ? 'dblb' : 'dblt', $C[0])) $add($i, $d > 0 ? 'dblb' : 'dblt', [[[$A[0], $A[1]], [$B[0], $B[1]], [$C[0], $C[1]], [$i, $x]], [[$B[0], $B[1]], [$i, $B[1]]]], $C[1], $B[1]*exp($d*$h));
        if ($N === 5) { [$P, $Q, $H, $R, $T] = $u; $nk = $Q[1]+($R[1]-$Q[1])*($i-$Q[0])/max(1, $R[0]-$Q[0]); $h = $nk > 0 ? abs(log($nk/$H[1])) : 0; if ($nk > 0 && $d*log($P[1]/$H[1]) > 1.5*$t && $d*log($T[1]/$H[1]) > 1.5*$t && abs(log($P[1]/$T[1])) < .4*$h && abs(log($Q[1]/$R[1])) < .4*$h && $T[0]-$P[0] <= 200 && $i-$T[0] <= 60 && $d*log($x/$nk) > .25*$t && $d*log($y/$nk) <= .25*$t && $once($d > 0 ? 'ihs' : 'hs', $T[0])) $add($i, $d > 0 ? 'ihs' : 'hs', [[[$P[0], $P[1]], [$Q[0], $Q[1]], [$H[0], $H[1]], [$R[0], $R[1]], [$T[0], $T[1]], [$i, $x]], [[$Q[0], $Q[1]], [$i, $nk]]], $T[1], $nk*exp($d*$h)); } }
      /* a price that stopped it at least twice */
      $g = array_values(array_filter($S, fn($s)=>$s[2] === $d && $i-$s[0] <= 180)); $G = count($g);
      if ($G >= 2) { $last = $g[$G-1]; $m = array_values(array_filter($g, fn($s)=>abs(log($s[1]/$last[1])) < 1.5*$t)); if (count($m) >= 2) { $lv = array_sum(array_column($m, 1))/count($m); $line = [[[$m[0][0], $lv], [$i, $lv]]]; $clear = true; for ($j = $m[0][0]; $j < $i; $j++) if ($d*log($c[$j]/$lv) > 1.6*$t) { $clear = false; break; }
        if ($clear && $d*log($x/$lv) > .5*$t && $d*log($y/$lv) <= .5*$t && $once($d > 0 ? 'brk' : 'brd', $last[0])) $add($i, $d > 0 ? 'brk' : 'brd', $line, $lv*exp(-$d*2*$t), null);
        $j = $i-1; $far = 0; for ($k = max(0, $i-15); $k < $i; $k++) $far = max($far, $d*log($lv/$c[$k])); if ($clear && $i-$last[0] >= 8 && $near($y, $lv, 1) && $d*log($x/$y) < -$t && $far > 3*$t && $once($d > 0 ? 'rej' : 'bnc', $last[0].'-'.intdiv($i, 10))) $add($i, $d > 0 ? 'rej' : 'bnc', $line, $lv*exp($d*2*$t), null); } }
      /* swings that become smaller */
      if ($q >= 4) { $f = array_slice($S, -4); $hs = array_values(array_filter($f, fn($s)=>$s[2] === 1)); $ls = array_values(array_filter($f, fn($s)=>$s[2] === -1)); if (count($hs) === 2 && count($ls) === 2 && $hs[1][1] < $hs[0][1]*exp(-.5*$t) && $ls[1][1] > $ls[0][1]*exp(.5*$t) && log($hs[1][1]/$ls[1][1]) < .75*log($hs[0][1]/$ls[0][1]) && $i-$f[0][0] <= 130) { [$e0, $e1] = $d > 0 ? $hs : $ls; $lv = $e0[1]+($e1[1]-$e0[1])*($i-$e0[0])/max(1, $e1[0]-$e0[0]); $o = $d > 0 ? $ls : $hs; if ($lv > 0 && $d*log($x/$lv) > .5*$t && $d*log($y/$lv) <= .5*$t && $once('tri', $f[3][0])) $add($i, $d > 0 ? 'triu' : 'trid', [[[$hs[0][0], $hs[0][1]], [$hs[1][0], $hs[1][1]]], [[$ls[0][0], $ls[0][1]], [$ls[1][0], $ls[1][1]]], [[$e1[0], $e1[1]], [$i, $x]]], $o[1][1], $lv*exp($d*abs(log($hs[0][1]/$ls[0][1])))); } } }
    /* a strong rise, a rest of 5 to 15 days, a new high */
    if ($i > 40) for ($k = 5; $k <= 15; $k++) { $p = $i-$k; $top = $c[$p]; if ($x <= $top*exp(.25*$t)) break; $rest = array_slice($c, $p+1, $k-1); if (max($rest) > $top*exp(.25*$t)) continue; $lo = min(array_slice($c, $p-20, 20)); $rise = log($top/$lo); $dip = log($top/min($rest)); if ($rise > 7*$t && $dip < .5*$rise && $dip > .5*$t) { if ($i-($done['fl'] ?? -99) > 15) $add($i, 'flag', [[[$p-20+array_search($lo, array_slice($c, $p-20, 20)), $lo], [$p, $top]], [[$p, $top], [$i, $top]]], min($rest), $x*exp($rise/2)); $done['fl'] = $i; break; } }
    /* calm weeks and then a move */
    if ($i > 140 && $bw[$i-1] !== null) { $r = array_slice($bw, $i-121, 120); sort($r); if (min($bw[$i-1], $bw[$i-3]) <= $r[12]) { $k = $x > $m20[$i-1]*(1+2*$bw[$i-1]) ? 'squ' : ($x < $m20[$i-1]*(1-2*$bw[$i-1]) ? 'sqd' : ''); if ($k && !isset($done['sq']) || $k && $i-$done['sq'] > 15) { $done['sq'] = $i; $add($i, $k, [[[$i-20, $m20[$i-1]], [$i-1, $m20[$i-1]]]], $m20[$i-1], null); } } }
    if ($i >= 200) { $r = array_slice($c, max(0, $i-250), min(250, $i)); foreach (['hi'=>[$x > max($r)], 'lo'=>[$x < min($r)]] as $k=>[$y1]) if ($y1) { if ($i-($done[$k] ?? -99) > 20) $add($i, $k); $done[$k] = $i; } 
      if ($i > 200 && $e200[$i-1]) { if ($e50[$i] > $e200[$i] && $e50[$i-1] <= $e200[$i-1]) $add($i, 'gx'); if ($e50[$i] < $e200[$i] && $e50[$i-1] >= $e200[$i-1]) $add($i, 'dx'); } }
    if ($m100[$i] !== null) { if ($x > $m100[$i]) { if ($below >= 20) $add($i, 'up1', [], $m100[$i]); $below = 0; $above++; } else { if ($above >= 20) $add($i, 'dn1', [], $m100[$i]); $above = 0; $below++; } }
    if ($i > 30) { if ($rsi[$i] >= 30 && $rsi[$i-1] < 30) $add($i, 'rlo', [], min(array_slice($c, $i-10, 10))); if ($rsi[$i] <= 70 && $rsi[$i-1] > 70) $add($i, 'rhi', [], max(array_slice($c, $i-10, 10)));
      if ($md[$i] > $ms[$i] && $md[$i-1] <= $ms[$i-1] && $md[$i] < 0) $add($i, 'mup'); if ($md[$i] < $ms[$i] && $md[$i-1] >= $ms[$i-1] && $md[$i] > 0) $add($i, 'mdn');
      if ($m100[$i-1] && $i > 125 && $x > $m100[$i] && $m100[$i] > $m100[$i-20] && $r3[$i] < 15 && $r3[$i-1] >= 15) $add($i, 'pull', [], $m100[$i]); }
    if ($v && $i > 60) { $k = array_slice($v, $i-60, 60); sort($k); $mv = $k[30]; $r = log($x/$y); if ($mv > 0 && ($v[$i] ?? 0) >= 3*$mv && abs($r) > 2*$t) $add($i, $r > 0 ? 'vup' : 'vdn'); } }
  return $E;
}

/* ---------- the test on old prices ----------
   $all: name => [days, prices, trading]. You buy at the close of the day after the pattern, never on the day itself.
   Shares are compared with the average halal share over the same days, gold and coins with all their other days.
   Many patterns appear on the same days, so days close together count as one witness, not as many. */
function p_test($all, $cost, $only = null) {
  $peer = count($all) > 5; $F = $M = []; $o = [];
  foreach ($all as $s=>[$d, $c, $v]) foreach (P_H as $h) { $n = count($c); $z = []; for ($i = 1; $i+$h < $n; $i++) { $r = $c[$i+$h]/$c[$i]-1; if ($peer && abs($r) > 3) continue; $z[$i] = $r; if ($peer) { $q = &$M[$h][$d[$i]]; $q = [($q[0] ?? 0)+$r, ($q[1] ?? 0)+1, ($q[2] ?? 0)+(int)($r > 0)]; unset($q); } } $F[$s][$h] = $z; if (!$peer && $z) $M[$h][$s] = [array_sum($z), count($z), count(array_filter($z, fn($r)=>$r > 0))]; }
  $E = []; foreach ($all as $s=>[$d, $c, $v]) foreach (p_scan($c, $v) as $e) if (!$only || $e[1] === $only) $E[$e[1]][] = [$s, $e[0]+1, $d[$e[0]+1] ?? ''];
  $T = []; foreach ($all as $s=>[$d]) $T = array_merge($T, [$d[0], $d[count($d)-1]]); sort($T); $a = strtotime($T[0]); $mid = $a+(strtotime(end($T))-$a)/2;
  foreach ($E as $k=>$L) { $sgn = P_K[$k][1]; foreach (P_H as $h) { $B = []; $n = $w = $bw = 0; $sum = $edge = 0; $half = [[0, 0], [0, 0]]; $last = [];
      foreach ($L as [$s, $i, $day]) { if (!isset($F[$s][$h][$i])) continue; if (isset($last[$s]) && $i-$last[$s] < $h) continue; $last[$s] = $i; $r = $F[$s][$h][$i]; $m = $M[$h][$peer ? $day : $s]; if ($peer && $m[1] < 10) continue; $x = $r-$m[0]/$m[1]; $n++; $w += (int)($r > 0); $bw += $m[2]/$m[1]; $sum += $r; $edge += $x; $t = strtotime($day); $b = intdiv((int)(($t-$a)/86400), (int)ceil($h*1.45)); $B[$b] = [($B[$b][0] ?? 0)+$x, ($B[$b][1] ?? 0)+1]; $g = (int)($t > $mid); $half[$g][0] += $x; $half[$g][1]++; }
      if (!$n) continue; $e = $edge/$n; $q = 0; foreach ($B as [$x, $m]) $q += ($x-$e*$m)**2; $N = count($B); $se = $N > 2 ? sqrt($q*$N/($N-1))/$n : 0; $t = $se > 0 ? $sgn*$e/$se : 0; $hf = array_map(fn($z)=>$z[1] ? round($sgn*$z[0]/$z[1], 4) : null, $half);
      $o[$k][$h] = ['n'=>$n, 'N'=>$N, 'win'=>round($w/$n, 3), 'any'=>round($bw/$n, 3), 'avg'=>round($sum/$n, 4), 'edge'=>round($sgn*$e, 4), 't'=>round($t, 2), 'half'=>$hf, 'ok'=>p_pass($sgn, $n, $N, $sum/$n, $sgn*$e, $t, $hf, $cost)]; } }
  return $o;
}
/* passed: seen often enough, on enough different dates, so clear that it is not luck (78 things are tried, so a few look good by luck alone; 3.5 takes care of that), right in both halves of the history, and more than the costs */
function p_pass($sgn, $n, $N, $avg, $e, $t, $hf, $cost) { return $n >= 30 && $N >= 10 && $t >= 3.5 && $hf[0] > 0 && $hf[1] > 0 && ($sgn > 0 ? $avg > $cost && $e > $cost/2 : $e > $cost/2); }

/* ---------- a longer memory: the free price plan only gives one year, so what was read once is kept for up to ten years ----------
   one file for each share: day, price, pieces, highest, lowest and opening price of the day (all corrected for dividends and splits) */
function p_keep($dir, $s, $j) {
  if (!preg_match('/^[A-Z0-9]{2,10}$/', $s)) return 0; if (!is_dir("$dir/shl")) @mkdir("$dir/shl", 0700); $f = "$dir/shl/$s.json"; $new = [];
  foreach ((array)$j as $b) { $d = is_array($b) ? g_day($b['date'] ?? '') : ''; $c = $b['close'] ?? 0; if (!$d || !is_numeric($c) || $c <= 0) continue; $a = $b['adjusted_close'] ?? $c; $k = is_numeric($a) && $a > 0 ? $a/$c : 1; $h = is_numeric($b['high'] ?? null) && $b['high'] >= $c ? $b['high'] : $c; $l = is_numeric($b['low'] ?? null) && $b['low'] > 0 && $b['low'] <= $c ? $b['low'] : $c; $new[$d] = [$d, round($c*$k, 4), (float)($b['volume'] ?? 0), round($h*$k, 4), round($l*$k, 4)]; $o = $b['open'] ?? 0; if (is_numeric($o) && $o >= $l && $o <= $h && $h > $l && is_numeric($b['high'] ?? null)) $new[$d][5] = round($o*$k, 4); }
  if (!$new) return 0; ksort($new); $old = array_column(g_load($f) ?: g_load("$dir/sh/$s.json"), null, 0); $q = [];
  foreach ($new as $d=>$x) if (isset($old[$d]) && $old[$d][1] > 0) $q[] = $x[1]/$old[$d][1]; $first = array_key_first($new);
  if ($q) { sort($q); $k = $q[intdiv(count($q), 2)]; if ($k > 0 && abs($k-1) > 1e-5) foreach ($old as $d=>$x) if ($d < $first) foreach ([1, 3, 4, 5] as $i) if (isset($x[$i])) $old[$d][$i] = round($x[$i]*$k, 4); }      // a new dividend or split changes the older prices too
  elseif ($old && max(array_keys($old)) < $first) { $l = $old[max(array_keys($old))][1]; if (abs(log($new[$first][1]/$l)) > .4) $old = []; }      // no common day and a big step: better a short memory than a wrong one
  foreach ($new as $d=>$x) $old[$d] = $x; ksort($old); g_save($f, array_slice(array_values($old), -2600)); return count($old);
}
function p_line($dir, $s) {                                       // [days, prices, trading] of gold, a coin or a share
  static $B = []; if (in_array($s, ['GOLD','SILVER','BTC','ETH'], true)) { $B[$dir] ??= g_load("$dir/bars.json"); $b = $B[$dir][$s] ?? []; } else { if (!preg_match('/^[A-Z0-9]{2,10}$/', $s)) return [[], [], []]; $b = g_load("$dir/sh/$s.json"); $l = g_load("$dir/shl/$s.json"); if ($l && (!$b || (count($l) >= count($b) && end($l)[0] >= end($b)[0]))) $b = $l; }
  return [array_column($b, 0), array_map('floatval', array_column($b, 1)), in_array($s, ['GOLD','SILVER','BTC','ETH'], true) ? [] : array_map('floatval', array_column($b, 2))];
}
/* ---------- what the chart says today ---------- */
function p_state($c) {
  $n = count($c); if ($n < 60) return null; $x = $c[$n-1]; $sg = p_sig($c); $t = $sg[$n-1]; $f = p_sma($c, 50); $l = p_sma($c, min(200, $n-21)); $a = $f[$n-1]; $b = $l[$n-1]; $up = $a > $f[$n-11]; $tr = $x > $b && $a > $b && $up ? 'up' : ($x < $b && $a < $b && !$up ? 'down' : 'side');
  $W = array_values(array_filter(p_swings($c, $sg, 3), fn($s)=>$n-$s[0] <= 250)); usort($W, fn($p,$q)=>$p[1] <=> $q[1]); $G = []; foreach ($W as $s) { $k = count($G)-1; if ($k >= 0 && log($s[1]/$G[$k][0]) < 1.5*$t) $G[$k] = [($G[$k][0]*$G[$k][1]+$s[1])/($G[$k][1]+1), $G[$k][1]+1]; else $G[] = [$s[1], 1]; }
  $sup = $res = null; foreach ($G as [$p, $m]) { if ($p < $x*exp(-.5*$t)) $sup = [k_r($p), $m]; elseif ($p > $x*exp(.5*$t) && !$res) $res = [k_r($p), $m]; } $y = array_slice($c, -250); $r = p_rsi($c)[$n-1];
  return ['tr'=>$tr, 'sup'=>$sup, 'res'=>$res, 'rsi'=>(int)round($r), 'm'=>round($x/$c[$n-22]-1, 4), 'hi'=>k_r(max($y)), 'lo'=>k_r(min($y)), 'a'=>k_r($b)];
}
function p_now($d, $c, $v, $back = 10) {                          // the newest patterns, with their lines as [day, price]
  $n = count($c); $o = []; foreach (array_reverse(p_scan($c, $v)) as [$i, $k, $L, $bad, $goal]) { if ($n-1-$i > (in_array($k, P_BIG, true) ? 2*$back : $back)) break; if (isset($o[$k]) || count($o) >= 4) continue; $s = P_K[$k][1]; $x = $c[$n-1]; $off = $bad && $s*log($x/$bad) < 0;      // it already went the wrong way
    $o[$k] = ['k'=>$k, 'd'=>$d[$i], 'p'=>k_r($c[$i]), 'l'=>array_map(fn($q)=>array_map(fn($z)=>[$d[max(0, min($n-1, $z[0]))], k_r($z[1])], $q), $L), 'bad'=>$bad ? k_r($bad) : null, 'goal'=>$goal ? k_r($goal) : null, 'off'=>$off]; }
  return array_values($o);
}
const P_BIG = ['dblb','dblt','ihs','hs','triu','trid','brk','brd','flag'];      // the big shapes stay interesting for a month, the small signs for two weeks
function p_mod($s) { return ['GOLD'=>'gold','SILVER'=>'gold','BTC'=>'coin','ETH'=>'coin'][$s] ?? 'share'; }
function p_long($dir) { static $L = []; if (isset($L[$dir])) return $L[$dir]; $o = g_load("$dir/chart-long.json");
  foreach (['gold','coin'] as $m) foreach ($o[$m] ?? [] as $k=>$R) { $o[$m][$k] = []; foreach (P_H as $i=>$h) if (is_array($R[$i] ?? null) && count($R[$i]) === 7) $o[$m][$k][$h] = array_combine(['n','win','any','avg','edge','t','ok'], $R[$i]); } return $L[$dir] = $o; }      // the results of the long tests: only counts and averages, no prices
function p_tests($dir) { $w = g_load("$dir/chart-test.json"); return ['gold'=>p_long($dir)['gold'] ?? [], 'coin'=>p_long($dir)['coin'] ?? [], 'share'=>$w['share'] ?? []]; }
/* reads the charts again when there are new daily prices */
function p_read($dir, $now) {
  $R = g_load("$dir/rank.json"); $O = g_load("$dir/chart.json"); $B = g_load("$dir/bars.json"); $of = ($R['at'] ?? 0).implode('', array_map(fn($s)=>($b = $B[$s] ?? []) ? end($b)[0] : '', ['GOLD','SILVER','BTC','ETH'])); if (!$B || ($O['of'] ?? '') === $of) return '';
  $S = $E = []; foreach (['GOLD','SILVER','BTC','ETH'] as $s) $L[] = [$s, 1]; foreach ($R['s'] ?? [] as $s=>$x) if (empty($x['jump'])) $L[] = [(string)$s, $x['cr'] ?? 0];
  foreach ($L as [$s, $cr]) { [$d, $c, $v] = p_line($dir, $s); if (count($c) < 100 || min($c) <= 0) continue; $z = p_state($c); $e = p_now($d, $c, $v); $S[$s] = $z+['d'=>end($d), 'e'=>$e]; if ($cr >= .5) foreach ($e as $q) $E["$s-{$q['k']}-{$q['d']}"] = ['s'=>$s, 'k'=>$q['k'], 'd'=>$q['d'], 'p'=>$q['p']]; }
  $first = !$O; g_save("$dir/chart.json", ['of'=>$of, 'at'=>$now, 's'=>$S]); $k = p_log($dir, $now, $E, $first); if ($k) b_say('chart', "Read ".count($S)." charts: $k new ".($k === 1 ? 'pattern' : 'patterns')); return '';
}
/* its own record: every new pattern is written down on the day it is seen, and looked at again 20 trading days later */
function p_log($dir, $now, $E, $first = false) {
  $G = g_load("$dir/chart-log.json"); $G['from'] ??= g_pk($now); $G['open'] ??= []; $G['done'] ??= []; $new = 0; $have = array_flip(array_map(fn($x)=>"{$x['s']}-{$x['k']}", $G['open']));
  foreach ($E as $x) { if (g_wd($x['d'], g_pk($now)) > 4 || $x['d'] < $G['from'] && !$first || isset($have["{$x['s']}-{$x['k']}"])) continue; if ($first && g_wd($x['d'], $G['from']) > 1) continue; $have["{$x['s']}-{$x['k']}"] = 1; $G['open'][] = $x; $new++; }
  $I = array_column(g_load("$dir/scout.json")['i'] ?? [], 1, 0); $at = function ($d) use ($I) { $o = null; foreach ($I as $k=>$v) { if ($k > $d) break; $o = $v; } return $o; }; $keep = [];
  foreach ($G['open'] as $x) { [$d, $c] = p_line($dir, $x['s']); $i = array_search($x['d'], $d, true); if ($i === false) { if (strtotime($x['d']) > $now-90*86400) $keep[] = $x; continue; } if (!isset($c[$i+21])) { $keep[] = $x; continue; }
    $x['r'] = round($c[$i+21]/$c[$i+1]-1, 4); if (abs($x['r']) > 1) continue; $a = p_mod($x['s']) === 'share' ? $at($d[$i+1]) : null; $b = $a ? $at($d[$i+21]) : null; $x['m'] = $a && $b ? round($b/$a-1, 4) : null; $x['to'] = $d[$i+21]; $x['ok'] = P_K[$x['k']][1]*$x['r'] > 0; $G['done'][] = $x; }
  $G['open'] = array_slice($keep, -900); $G['done'] = array_slice($G['done'], -1500); g_save("$dir/chart-log.json", $G); return $new;
}
/* once a week the test runs again on every halal share price kept here, which becomes more every day */
function p_week($dir, $now) {
  $W = g_load("$dir/chart-test.json"); if (($W['at'] ?? 0) > $now-6.5*86400 || (int)gmdate('i', $now)%10 !== 7) return ''; $R = g_load("$dir/rank.json")['s'] ?? []; $all = []; $days = 0;
  foreach ($R as $s=>$x) { if (!empty($x['jump']) || ($x['cr'] ?? 0) < .5) continue; $z = p_line($dir, (string)$s); if (count($z[1]) < 200) continue; $bad = false; for ($i = 1, $n = count($z[1]); $i < $n; $i++) if ($z[1][$i] <= 0 || abs(log($z[1][$i]/$z[1][$i-1])) > .16) { $bad = true; break; } if (!$bad) { $all[(string)$s] = $z; $days = max($days, count($z[1])); } }
  if (count($all) < 20) return ''; $t = p_test($all, .01); g_save("$dir/chart-test.json", ['at'=>$now, 'n'=>count($all), 'days'=>$days, 'share'=>$t]); $k = count(array_filter($t, fn($h)=>array_filter($h, fn($z)=>$z['ok']))); b_say('chart', 'Tested '.count(P_K).' chart patterns on '.count($all)." shares: $k passed"); return "patterns tested: $k passed";
}
function p_run($dir, $now) { $T = function ($f) { try { return $f(); } catch (Throwable $e) { b_say('fault', 'The chart reader stopped: '.substr($e->getMessage(), 0, 80)); return ''; } }; $T(fn()=>p_read($dir, $now)); return $T(fn()=>p_week($dir, $now)); }

/* ---------- for the page and for the AI ---------- */
function p_best($H) { $o = null; foreach ($H as $h=>$z) if (!empty($z['ok']) && (!$o || $z['t'] > $o[1]['t'])) $o = [$h, $z]; return $o; }
function p_page($dir) {
  $C = g_load("$dir/chart.json"); if (!$C) return null; $G = g_load("$dir/chart-log.json"); $W = g_load("$dir/chart-test.json"); $T = []; foreach (p_tests($dir) as $m=>$t) foreach ($t as $k=>$H) foreach ($H as $h=>$z) $T[$m][$k][$h] = [$z['n'], $z['win'], $z['any'], $z['avg'], $z['edge'], $z['ok'] ? 1 : 0];
  $D = $G['done'] ?? []; $L = []; foreach ($C['s'] as $s=>$x) { if (p_mod($s) !== 'share') continue; foreach ($x['e'] as $e) if (in_array($e['k'], P_BIG, true) && !$e['off']) $L[] = [$s, $e['k'], $e['d']]; } usort($L, fn($a,$b)=>$b[2] <=> $a[2]); $R = g_load("$dir/rank.json")['s'] ?? []; $L = array_values(array_filter($L, fn($x)=>($R[$x[0]]['cr'] ?? 0) >= .5));
  return ['at'=>$C['at'], 'k'=>P_K, 't'=>$T, 's'=>array_intersect_key($C['s'], ['GOLD'=>1,'SILVER'=>1,'BTC'=>1,'ETH'=>1]), 'new'=>array_slice($L, 0, 12), 'long'=>p_long($dir)['about'] ?? null, 'web'=>$W ? ['at'=>$W['at'], 'n'=>$W['n'], 'days'=>$W['days']] : null,
    'log'=>['from'=>$G['from'] ?? null, 'open'=>count($G['open'] ?? []), 'n'=>count($D), 'ok'=>count(array_filter($D, fn($x)=>$x['ok']))]];
}
function p_share($dir, $s) { return g_load("$dir/chart.json")['s'][$s] ?? null; }
function p_facts($dir) {
  $C = g_load("$dir/chart.json")['s'] ?? []; $T = p_tests($dir); $o = []; foreach (['GOLD','SILVER','BTC','ETH'] as $s) if (isset($C[$s])) { $x = $C[$s]; $o[$s] = ['trend'=>$x['tr'], 'support_usd'=>$x['sup'][0] ?? null, 'resistance_usd'=>$x['res'][0] ?? null, 'rsi'=>$x['rsi'], 'patterns'=>array_map(fn($e)=>['name'=>P_K[$e['k']][0], 'day'=>$e['d'], 'passed_the_test'=>(bool)p_best($T[p_mod($s)][$e['k']] ?? [])], $x['e'])]; } return $o;
}
