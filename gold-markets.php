<?php
/* Markets and predictions. Follows gold, silver, crypto, other metals and currencies; makes predictions with a model tested on old prices;
   locks each one before the result is known, marks it afterwards, and corrects the width of its own ranges from its mistakes.
   A prediction never creates a buy or sell signal and never rings the phone. */
if (!defined('GOLD')) { http_response_code(404); exit; }
const SHUT = ['2026-12-25','2027-01-01','2027-03-26','2027-12-24','2027-12-31','2028-04-14'];      // days the world gold market is closed
const COINS = ['BTC'=>'XXBTZUSD','ETH'=>'XETHZUSD','SOL'=>'SOLUSD','XRP'=>'XXRPZUSD','BNB'=>'BNBUSD'];
const PRED = ['GOLD'=>['gold',252],'SILVER'=>['silver',252],'BTC'=>['btc',365],'ETH'=>['eth',365]];

function k_day($t) { return gmdate('Y-m-d', $t+7200); }           // a metal's trading day ends at 22:00 UTC, 3 at night in Pakistan
function k_trades($d) { return gmdate('N', strtotime($d.' UTC')) < 6 && !in_array($d, SHUT, true); }
function k_due($d, $n, $all) { $t = strtotime($d.' UTC'); while ($n > 0) { $t += 86400; if ($all || k_trades(gmdate('Y-m-d',$t))) $n--; } return gmdate('Y-m-d', $t); }

/* ---------- the numbers the model looks at ---------- */
function k_ewm($x, $a) { $n = 0; $d = 0; foreach ($x as $v) { $n = $n*(1-$a)+$v; $d = $d*(1-$a)+1; } return $d ? $n/$d : 0; }
function k_feats($c, $ann = 252) {                               // closes, oldest first; same formulas as in the test on old prices
  $c = array_values($c); $n = count($c); if ($n < 205) return null; $l = array_map('log', $c); $r = $up = $dn = []; for ($i = 1; $i < $n; $i++) { $r[] = $l[$i]-$l[$i-1]; $x = $c[$i]-$c[$i-1]; $up[] = max($x,0); $dn[] = max(-$x,0); }
  $sq = array_map(fn($x)=>$x*$x, $r); $h = fn($k)=>1-exp(log(.5)/$k); $v = sqrt(k_ewm($sq, $h(20))); $vl = sqrt(k_ewm($sq, $h(120))); $V = sqrt(.7*$v*$v+.3*$vl*$vl); if ($V < 1e-6) return null;
  $L = $l[$n-1]; $P = $c[$n-1]; $m = function ($k) use ($l,$n,$L,$V) { $k = min($k, $n-1); return ($L-$l[$n-1-$k])/($V*sqrt($k)); }; $avg = fn($k)=>array_sum(array_slice($c,-$k))/min($k,$n);
  $a20 = $avg(20); $s = 0; foreach (array_slice($c,-20) as $x) $s += ($x-$a20)**2; $sd = sqrt($s/19); $du = k_ewm($up, 1/14); $dd = k_ewm($dn, 1/14); $rsi = $dd > 0 ? 100-100/(1+$du/$dd) : 100; $y = $ann === 365 ? 365 : 252; $hi = max(array_slice($c,-$y));
  $k = $ann === 365 ? [7,30,90,180,365] : [5,21,63,126,252];
  $f = ['m1'=>$r[$n-2]/$V,'m5'=>$m($k[0]),'m21'=>$m($k[1]),'m63'=>$m($k[2]),'m126'=>$m($k[3]),'m252'=>$m($k[4]),'z20'=>$sd > 0 ? ($P-$a20)/$sd : 0,'d200'=>($L-log($avg(200)))/($V*10),'rsi'=>($rsi-50)/15,'dd'=>($P/$hi-1)/($V*sqrt($y)),'vr'=>log($v/$vl)];
  return ['f'=>array_map(fn($x)=>max(-4,min(4,$x)), $f),'V'=>$V,'rsi'=>$rsi,'a200'=>$avg(200),'hi'=>$hi,'lo'=>min(array_slice($c,-$y))];
}
function k_fc($M, $F, $p, $w = 1.0, $V = null) {                            // one prediction: middle, likely low and high, chance of a rise
  $s = $M['c']; foreach ($M['f'] as $i=>$k) $s += $M['b'][$i]*($F['f'][$k]-$M['mu'][$i])/$M['sd'][$i];
  $m = $M['c']+$M['mix']*($s-$M['c']); $g = ($V ?? $F['V'])*sqrt($M['h']); $n = 0; foreach ($M['res'] as $x) if ($x > -$s) $n++;
  $up = $M['mix']*$n/count($M['res'])+(1-$M['mix'])*$M['base']; $lo = $p*exp(($m+$M['q'][0]*$w)*$g); $hi = $p*exp(($m+$M['q'][1]*$w)*$g);
  return ['mid'=>$p*exp($m*$g),'lo'=>$lo,'hi'=>$hi,'up'=>round($up,3),'dir'=>!$M['dir'] || abs($up-.5) < .03 ? 0 : ($up > .5 ? 1 : -1),'s'=>$s];
}
/* ---------- how low and how high it will go: the likely best price to buy and to sell ---------- */
function k_reach($dir) { static $R = []; return $R[$dir] ??= g_load("$dir/reach.json"); }
function k_ext($R, $mod, $k, $side, $V, $p, $w = 1.0) {          // side b: the lowest close until then, side s: the highest close
  $z = $R['m'][$mod][$k] ?? null; if (!$z) return null; $q = array_combine(array_map('strval', $R['p']), $z[$side]); $g = $V*sqrt($z['h']); $m = $q['0.5'];
  $at = fn($x)=>$p*exp(($m+($q[$x]-$m)*$w)*$g); return ['mid'=>$at('0.5'),'lo'=>$at('0.1'),'hi'=>$at('0.9')];
}
function k_chance($R, $mod, $k, $V, $p, $level) {                // chance that the price touches this level in time, from 0 to 1
  $z = $R['m'][$mod][$k] ?? null; if (!$z || $p <= 0 || $level <= 0 || $V <= 0) return null; $side = $level <= $p ? 'b' : 's'; $x = log($level/$p)/($V*sqrt($z['h'])); $Q = $z[$side]; $P = $R['p']; $n = count($Q);
  if ($x <= $Q[0]) $c = $P[0]; elseif ($x >= $Q[$n-1]) $c = $P[$n-1]; else for ($i = 1; $i < $n; $i++) if ($x <= $Q[$i]) { $c = $P[$i-1]+($P[$i]-$P[$i-1])*($x-$Q[$i-1])/max(1e-9, $Q[$i]-$Q[$i-1]); break; }
  return round($side === 'b' ? $c : 1-$c, 3);
}
function k_end($a) { return $a ? $a[count($a)-1] : null; }
function k_r($x) { return $x >= 1000 ? round($x,2) : ($x >= 1 ? round($x,3) : round($x,5)); }

/* ---------- live prices of the other markets ---------- */
function k_ok(&$Q, $s, $p, $now, $jump) {                         // a sudden jump must be seen three times before it counts
  if (!is_numeric($p) || $p <= 0) return false; $p = (float)$p; $o = $Q[$s] ?? null;
  if ($o && $now-$o['t'] < 7200 && abs($p/$o['p']-1) > $jump) { $z = $o['odd'] ?? [0,0]; $z = $z[0] && abs($p/$z[0]-1) < $jump/2 ? [$p,$z[1]+1] : [$p,1]; if ($z[1] < 3) { $Q[$s]['odd'] = $z; return false; } }
  $Q[$s] = ['p'=>k_r($p),'t'=>$now]; return true;
}
function k_quotes($dir, $now, $get, $S) {
  $Q = g_load("$dir/quotes.json"); $old = $Q; $open = b_open($now); $L = $S['last'] ?? null; if ($L && $now-$L['t'] < 600) $Q['GOLD'] = ['p'=>$L['p'],'t'=>$L['t']]; $n = 0;
  $T = $Q['_try'] ?? []; $due = function ($k, $s) use (&$T, $now) { if (($T[$k] ?? 0) > $now-$s) return false; $T[$k] = $now; return true; };
  if ($due('ag', $open ? 55 : 1800)) { $p = b_json($get, 'https://api.gold-api.com/price/XAG')['price'] ?? null; if ($p > 3 && $p < 2000 && k_ok($Q, 'SILVER', $p, $now, .04)) $n++; }
  if ($due('mx', $open ? 900 : 7200)) foreach (['PLAT'=>['XPT',100,20000],'COPPER'=>['HG',.5,100]] as $s=>[$c,$a,$b]) { $p = b_json($get, "https://api.gold-api.com/price/$c")['price'] ?? null; if ($p > $a && $p < $b && k_ok($Q, $s, $p, $now, .06)) $n++; }
  if ($due('co', 55)) { $j = b_json($get, 'https://api.kraken.com/0/public/Ticker?pair=XBTUSD,ETHUSD,SOLUSD,XRPUSD,BNBUSD')['result'] ?? []; foreach (COINS as $s=>$k) if (isset($j[$k]['c'][0]) && k_ok($Q, $s, $j[$k]['c'][0], $now, .08)) $n++; }
  if ($due('fx', 6*3600)) { $r = b_json($get, 'https://open.er-api.com/v6/latest/USD')['rates'] ?? []; if (($r['PKR'] ?? 0) > 200 && $r['PKR'] < 900) { $X = g_load("$dir/fx.json"); $o = ['USD'=>round($r['PKR'],2)]; foreach (['SAR','AED','GBP','EUR'] as $c) if (($r[$c] ?? 0) > 0) $o[$c] = round($r['PKR']/$r[$c],2); $X[g_pk($now)] = $o; ksort($X); g_save("$dir/fx.json", array_slice($X, -400, null, true)); $n++; } }
  $Q['_try'] = $T; g_save("$dir/quotes.json", $Q); if ($n) b_add('prices', $n); return $Q;
}

/* ---------- daily closes ---------- */
function k_bars($dir, $now, $Q, $get) {                          // returns the bars and the markets that have a new finished day
  $B = g_load("$dir/bars.json"); $new = []; $fix = false; $was = $B;
  if (!$B) foreach (g_load("$dir/boot.json") as $s=>$z) { $t = strtotime($z['from'].' UTC'); foreach ($z['c'] as $p) { if ($p) $B[$s][] = [gmdate('Y-m-d', $t), $p]; do $t += 86400; while (gmdate('N', $t) > 5); } } $d = k_day($now);
  foreach (['GOLD','SILVER'] as $s) { $q = $Q[$s] ?? null; if (!$q || $now-$q['t'] > 900 || !b_open($now) || !k_trades($d)) continue; $c = $B['cur'][$s] ?? null;
    if ($c && $c[0] < $d) { k_put($B, $s, $c[0], $c[1]); $new[$s] = 1; } $B['cur'][$s] = [$d, $q['p']]; }
  if (($B['fill'] ?? '') !== g_pk($now) && (int)gmdate('G',$now) >= 1) { $B['fill'] = g_pk($now);   // a missed day is filled from an open daily archive
    foreach (['GOLD'=>'xau','SILVER'=>'xag'] as $s=>$k) { $have = array_column($B[$s] ?? [], 0); $n = 0; for ($i = 8; $i >= 1; $i--) { $x = gmdate('Y-m-d', $now-$i*86400); if (!k_trades($x) || $x >= $d || in_array($x, $have, true) || ($B['cur'][$s][0] ?? '') === $x || $n++ > 4) continue;
      $z = gmdate('Y-m-d', strtotime("$x UTC")+86400); $p = b_json($get, "https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@$z/v1/currencies/$k.json")[$k]['usd'] ?? null; $e = k_end($B[$s] ?? [])[1] ?? 0; if (is_numeric($p) && $e && abs($p/$e-1) < .2) { k_put($B, $s, $x, (float)$p); $fix = true; } } } }
  $y = gmdate('Y-m-d', $now-86400); if ((int)gmdate('Gi', $now) >= 4) foreach (['BTC'=>'XBTUSD','ETH'=>'ETHUSD'] as $s=>$k) { if ((k_end($B[$s] ?? [])[0] ?? '') >= $y || ($B['ask'][$s] ?? 0) > $now-600) continue; $B['ask'][$s] = $now;
    $j = b_json($get, "https://api.kraken.com/0/public/OHLC?pair=$k&interval=1440")['result'] ?? []; $o = $hl = []; foreach ($j[COINS[$s]] ?? [] as $x) { $z = gmdate('Y-m-d', $x[0]); if ($z <= $y && $x[4] > 0) { $o[] = [$z, k_r((float)$x[4])]; $hl[] = [$z, k_r((float)$x[2]), k_r((float)$x[3])]; } } if (count($o) > 300) { $B[$s] = array_slice($o, -560); $B['hl'][$s] = array_slice($hl, -400); $new[$s] = 1; } }
  if ($B !== $was) g_save("$dir/bars.json", $B); return [$B, array_keys($new), $fix];
}
function k_put(&$B, $s, $d, $p) { $L = array_column($B[$s] ?? [], 1, 0); $L[$d] = k_r((float)$p); ksort($L); $o = []; foreach (array_slice($L, -560, null, true) as $k=>$v) $o[] = [$k,$v]; $B[$s] = $o; }

/* ---------- predictions: locked before, marked after ---------- */
function k_lock($dir, $now, $s, $mod, $M, $bars, $p0, $d0, $all, $keys = ['d','w','m','b','s']) {
  $F = k_feats(array_column($bars, 1), $all ? 365 : 252); if (!$F) return 0; $n = 0;
  g_change("$dir/calls.json", function (&$C) use ($dir,$now,$s,$mod,$M,$F,$bars,$p0,$d0,$all,$keys,&$n) {
    $W = g_load("$dir/score.json"); $HL = isset(PRED[$s]) ? g_load("$dir/bars.json")['hl'][$s] ?? [] : []; $have = []; foreach ($C as $c) if ($c['s'] === $s) $have[$c['k']] = 1;
    foreach ($keys as $k) { if (isset($have[$k])) continue; $w = $W['w']["$mod-$k"] ?? 1.0; $ev = ''; if ($k === 'd' && function_exists('x_wide')) { [$ev, $f] = x_wide($dir, $mod, $k, $d0, k_due($d0, $M[$k]['h'], $all)); $w *= $f; }
      if ($k === 'b' || $k === 's') { $f = k_ext(k_reach($dir), $mod, 'm', $k, $F['V'], $p0, $w); if (!$f) continue; $f += ['up'=>null,'dir'=>0]; $h = k_reach($dir)['m'][$mod]['m']['h']; }   // the best price to buy and to sell in the coming month
      else { $h = $M[$k]['h']; $z = function_exists('v_fit') ? v_fit($mod, $k, $bars, $HL, k_due($d0, $h, $all)) : null; $f = k_fc($M[$k], $F, $p0, $w*($z[1] ?? 1), $z[0] ?? null); }      // the better size of the move, where one was found
      $c = ['id'=>"$s-$k-$d0",'s'=>$s,'k'=>$k,'mod'=>$mod,'at'=>g_iso($now),'d0'=>$d0,'h'=>$h,'due'=>k_due($d0, $h, $all),'p0'=>k_r($p0),'mid'=>k_r($f['mid']),'lo'=>k_r($f['lo']),'hi'=>k_r($f['hi']),'up'=>$f['up'],'dir'=>$f['dir'],'w'=>round($w,3)]+($ev ? ['ev'=>$ev] : []); if ($k !== 'b' && $k !== 's' && function_exists('v_simple')) { $c['v'] = empty($z) ? 1 : 2; $c['sg'] = v_simple(array_column($bars, 1), $p0, $h, $all ? 365 : 252); }
      $prev = trim((string)@file_get_contents("$dir/chain.head")) ?: '0'; $j = json_encode($c); $c['sum'] = substr(hash('sha256', $prev.$j), 0, 16);   // each seal includes the one before, so an old prediction cannot be changed unnoticed
      file_put_contents("$dir/chain.txt", "$prev|{$c['sum']}|$j\n", FILE_APPEND|LOCK_EX); file_put_contents("$dir/chain.head", $c['sum'], LOCK_EX); $C[] = $c; $n++; }
    return $n > 0; });
  if ($n) b_add('calls', $n); return $n;
}
function k_mark($dir, $now, $barsOf) {                           // compares finished predictions with the real price
  $C = g_load("$dir/calls.json"); $done = []; $keep = []; $cache = [];
  foreach ($C as $c) { $b = $cache[$c['s']] ??= $barsOf($c['s']); $x = null; $i = 0; $E = []; foreach ($b as $z) if ($z[0] > $c['d0']) { $E[] = $z[1]; if (++$i === $c['h']) { $x = $z; break; } } if (!$x) { $keep[] = $c; continue; }
    $a = $c['k'] === 'b' ? min($E) : ($c['k'] === 's' ? max($E) : $x[1]); $c['end'] = $x[0]; $c['real'] = $a; $c['in'] = $a >= $c['lo'] && $a <= $c['hi']; $c['ok'] = $c['dir'] ? ($a <=> $c['p0']) === $c['dir'] : null; $c['miss'] = round(abs($a/$c['mid']-1),5); $c['none'] = round(abs($a/$c['p0']-1),5); $c['done'] = g_iso($now); $done[] = $c; }
  if (!$done) return 0; $ids = array_column($done, 'id');
  g_change("$dir/score.json", function (&$W) use ($done) { $G = []; foreach ($done as $c) { foreach (['all',$c['mod']] as $m) { $z = $W['t'][$m][$c['k']] ?? ['n'=>0,'in'=>0,'dn'=>0,'dok'=>0,'miss'=>0,'none'=>0]; $z['n']++; $z['in'] += (int)$c['in']; if ($c['ok'] !== null) { $z['dn']++; $z['dok'] += (int)$c['ok']; } $z['miss'] = round($z['miss']+$c['miss'],5); $z['none'] = round($z['none']+$c['none'],5); $W['t'][$m][$c['k']] = $z; }
      if (!empty($c['ev'])) continue; $k = "{$c['mod']}-{$c['k']}"; if ($c['mod'] === 'share') { $G[$k][] = $c['in'] ? 0 : 1; continue; } $g = in_array($c['k'], ['m','b','s'], true) ? .02 : .03; $W['w'][$k] = round(min(2, max(.6, ($W['w'][$k] ?? 1)*exp($g*(($c['in'] ? 0 : 1)-.2)))),4); }
    foreach ($G as $k=>$z) $W['w'][$k] = round(min(2, max(.6, ($W['w'][$k] ?? 1)*exp(.05*min(1, count($z)/5)*(array_sum($z)/count($z)-.2)))),4); });   // learns: wider after a miss, a little tighter after a hit. Small steps were better on old prices (research/ranges_check.php). Shares marked together moved together, so they count as one lesson
  if (function_exists('x_elearn')) foreach ($done as $c) if (!empty($c['ev'])) x_elearn($dir, $c['mod'], $c['k'], $c['ev'], $c['in']);   // a miss on a day with planned news corrects the width for such days only
  g_change("$dir/record.json", function (&$R) use ($done) { $have = array_column(array_slice($R, -400), 'id'); foreach ($done as $c) if (!in_array($c['id'], $have, true)) $R[] = $c; $R = array_slice($R, -6000); });
  g_change("$dir/calls.json", function (&$C) use ($ids) { $C = array_values(array_filter($C, fn($c)=>!in_array($c['id'], $ids, true))); });
  $hit = count(array_filter($done, fn($c)=>$c['in'])); b_say('mark', 'Marked '.count($done).' finished '.(count($done) === 1 ? 'prediction' : 'predictions').": $hit inside the range, ".(count($done)-$hit).' outside'); return count($done);
}
function k_verify($dir) {                                        // reads every sealed prediction again and checks that nothing was changed
  $f = "$dir/chain.txt"; if (!is_file($f)) return [0,true]; $p = '0'; $n = 0; $S = []; foreach (file($f, FILE_IGNORE_NEW_LINES) as $l) { $x = explode('|', $l, 3); if (count($x) !== 3 || $x[0] !== $p || substr(hash('sha256', $p.$x[2]), 0, 16) !== $x[1]) return [$n,false]; $p = $x[1]; $n++; $S[$x[1]] = json_decode($x[2], true); }
  foreach (array_merge(g_load("$dir/calls.json"), g_load("$dir/record.json"), g_load("$dir/xcalls.json"), g_load("$dir/xrecord.json")) as $c) { $o = $S[$c['sum']] ?? null; if (!$o) return [$n,false]; foreach (['id','p0','mid','lo','hi','up','dir','due'] as $k) if (json_encode($o[$k]) !== json_encode($c[$k])) return [$n,false]; } return [$n,true];
}

/* ---------- all halal shares: trend, strength, likely range and rank ---------- */
function k_share_bars($dir, $s) { return preg_match('/^[A-Z0-9]{2,10}$/', $s) ? g_load("$dir/sh/$s.json") : []; }
/* the shares on the current halal list, and the ones the owner has. A share that left the list is not measured, ranked or shown any more, even if its old prices are still here */
function k_halal($dir) { $h = g_load("$dir/halal.json")['ok'] ?? []; if (count($h) < 100) return []; return array_fill_keys(array_merge($h, array_map('strval', array_keys(array_filter(g_load("$dir/mine.json"), fn($m)=>empty($m['sold']))))), 1); }
function k_scan($dir, $now, $M) {                                // after new share prices: measure and rank everything again
  $F = g_load("$dir/feed.json"); $R = g_load("$dir/rank.json"); if (($F['got'] ?? 0) <= ($R['at'] ?? 0) || !is_dir("$dir/sh") || (str_starts_with($F['state'] ?? '', 'Loading') && $now-($R['at'] ?? 0) < 300)) return ''; $N = g_load("$dir/names.json"); $o = []; $W = g_load("$dir/score.json")['w'] ?? []; $H = k_halal($dir);
  foreach (scandir("$dir/sh") as $f) { if (!str_ends_with($f, '.json')) continue; $s = substr($f, 0, -5); if ($H && !isset($H[$s])) continue; $b = g_load("$dir/sh/$f"); $n = count($b); if ($n < 205) continue; $c = array_column($b, 1); $X = k_feats($c); if (!$X) continue; $p = end($c); $jump = false; for ($i = max(1,$n-250); $i < $n; $i++) if (abs(log($c[$i]/$c[$i-1])) > .16) $jump = true;
    $t = []; foreach (array_slice($b, -60) as $z) $t[] = $z[1]*($z[2] ?? 0); sort($t); $m = k_fc($M['m'], $X, $p, $W['share-m'] ?? 1.0); $q = k_fc($M['q'], $X, $p, 1.0);
    $o[$s] = ['n'=>$N[$s][0] ?? $s,'sec'=>$N[$s][1] ?? '','p'=>k_r($p),'day'=>end($b)[0],'d'=>round($p/$c[$n-2]-1,4),'m'=>round($p/$c[max(0,$n-22)]-1,4),'y'=>round($p/$c[0]-1,4),'a200'=>round($p/$X['a200']-1,3),'rsi'=>round($X['rsi']),'lo'=>k_r($m['lo']),'hi'=>k_r($m['hi']),'mid'=>k_r($m['mid']),'up'=>$m['up'],'cr'=>round($t[intdiv(count($t),2)]/1e7,2),'hi52'=>k_r($X['hi']),'lo52'=>k_r($X['lo']),'z'=>$m['s']+$q['s'],'jump'=>$jump,'v'=>round($X['V'],5)]; }
  $L = array_filter($o, fn($x)=>!$x['jump'] && $x['cr'] >= .5); uasort($L, fn($a,$b)=>$b['z'] <=> $a['z']); $i = 0; $k = count($L); foreach ($L as $s=>$x) $o[$s]['rank'] = ++$i; foreach ($o as &$x) unset($x['z']); unset($x);
  g_save("$dir/rank.json", ['at'=>$now,'n'=>$k,'s'=>$o]); if (function_exists('j_run')) j_run($dir, $now); b_add('shares', count($o)); if (count($o) >= 30) b_say('shares', 'Measured '.count($o).' halal shares and ranked them by strength'); return '';
}
function k_share_calls($dir, $now, $M) {                          // predictions for the shares that matter: yours, the studied ones and the five strongest
  $R = g_load("$dir/rank.json")['s'] ?? []; if (!$R) return; $L = array_merge(array_keys(array_filter(g_load("$dir/mine.json"), fn($m)=>empty($m['sold']))), defined('OWN') ? OWN : []); $t = array_filter($R, fn($x)=>($x['rank'] ?? 99) <= 5); $L = array_unique(array_merge($L, array_keys($t))); $open = g_load("$dir/calls.json"); $have = []; foreach ($open as $c) $have[$c['s']][$c['k']] = 1;
  foreach ($L as $s) { $x = $R[$s] ?? null; if (!$x || $x['jump'] || g_wd($x['day'], g_pk($now)) > 2 || count($have[$s] ?? []) >= 4) continue; k_lock($dir, $now, $s, 'share', $M, k_share_bars($dir, $s), $x['p'], $x['day'], false, ['w','m','b','s']); }
}

function k_run($dir, $now, $S, $get = 'b_get') {
  if (!is_file("$dir/model.json")) return ''; $M = g_load("$dir/model.json")['m'] ?? []; if (!$M) return '';
  $Q = k_quotes($dir, $now, $get, $S); [$B, $new, $fix] = k_bars($dir, $now, $Q, $get);
  $T = g_load("$dir/mark.json"); $share = (g_load("$dir/rank.json")['at'] ?? 0) > ($T['share'] ?? 0); $n = 0;
  if ($new || $fix || $share) { $n = k_mark($dir, $now, fn($s)=>isset(PRED[$s]) ? ($B[$s] ?? []) : k_share_bars($dir, $s)); }
  k_scan($dir, $now, $M['share']);
  $open = []; foreach (g_load("$dir/calls.json") as $c) $open[$c['s']][$c['k']] = 1;
  foreach (PRED as $s=>[$mod,$ann]) { if (count($open[$s] ?? []) >= (k_reach($dir) ? 5 : 3)) continue; $b = $B[$s] ?? []; $q = $Q[$s] ?? null; $all = $ann === 365; if (count($b) < 260) continue; [$d0,$p0] = k_end($b); $d = $all ? gmdate('Y-m-d',$now) : k_day($now);
    $late = ($all ? $now%86400 : ($now+7200)%86400) > 14400;          // the new trading day is already hours old
    if ($late || !in_array($s, $new, true)) { if (!$q || $now-$q['t'] > 900 || $d <= $d0) continue; $b[] = [$d,$q['p']]; $d0 = $d; $p0 = $q['p']; }   // normally right after a finished day; the very first ones start from the price of this minute
    k_lock($dir, $now, $s, $mod, $M[$mod], $b, $p0, $d0, $all); }
  if ($share || ($T['sc'] ?? 0) < $now-3600) { k_share_calls($dir, $now, $M['share']); $T['sc'] = $now; $T['share'] = $now; g_save("$dir/mark.json", $T); }
  if (($T['v'] ?? 0) < $now-86400) { [$c,$ok] = k_verify($dir); $T = g_load("$dir/mark.json"); $T['v'] = $now; $T['vn'] = $c; $T['vok'] = $ok; g_save("$dir/mark.json", $T); if ($c) b_say('safe', $ok ? "Checked the seals of all $c predictions: none was changed" : 'A sealed prediction does not match its seal'); }
  return $n ? '' : '';
}

/* ---------- what the page needs ---------- */
function k_page($dir, $now) {
  $B = g_load("$dir/bars.json"); $M = g_load("$dir/model.json")['m'] ?? []; $o = ['q'=>array_diff_key(g_load("$dir/quotes.json"), ['_try'=>1]),'bars'=>(object)[],'calls'=>g_load("$dir/calls.json"),'score'=>g_load("$dir/score.json") ?: null,'fx'=>array_slice(g_load("$dir/fx.json"), -40, null, true)];
  $o['bars'] = []; foreach (PRED as $s=>$x) if (isset($B[$s])) $o['bars'][$s] = array_slice($B[$s], -400); $o['record'] = array_slice(array_reverse(g_load("$dir/record.json")), 0, 150);
  foreach ($M as $k=>$m) foreach ($m as $h=>$z) $o['test'][$k][$h] = $z['t'] + ['dir'=>$z['dir']]; $r = g_load("$dir/rank.json"); $o['rank'] = $r ? ['at'=>gmdate('c',$r['at']),'n'=>$r['n'],'s'=>$r['s']] : null; $t = g_load("$dir/mark.json"); $o['seal'] = ['n'=>$t['vn'] ?? 0,'ok'=>$t['vok'] ?? true];
  foreach (['GOLD','SILVER'] as $s) if (count($B[$s] ?? []) > 200) $o['a200'][$s] = round(array_sum(array_column(array_slice($B[$s], -200), 1))/200, 3); $H = k_halal($dir); $o['names'] = ($H ? array_intersect_key(g_load("$dir/names.json"), $H) : g_load("$dir/names.json")) ?: null; $o['world'] = g_load("$dir/world.json") ?: null;
  $o['reach'] = k_reach($dir) ?: null; $o['v'] = []; foreach (PRED as $s=>[$mod,$ann]) { $F = k_feats(array_column($B[$s] ?? [], 1), $ann); if ($F) $o['v'][$s] = round($F['V'], 5); }
  if (!function_exists('l_page') && is_file(__DIR__.'/gold-learn.php')) require __DIR__.'/gold-learn.php'; if (function_exists('l_page')) $o['learn'] = l_page($dir);
  if (!function_exists('e_page') && is_file(__DIR__.'/gold-desk.php')) require __DIR__.'/gold-desk.php'; if (function_exists('e_page')) $o['desk'] = e_page($dir, $now);
  if (!function_exists('c_page') && is_file(__DIR__.'/gold-scout.php')) require __DIR__.'/gold-scout.php'; if (function_exists('c_page')) $o['scout'] = c_page($dir, $now);
  if (!function_exists('x_page') && is_file(__DIR__.'/gold-trade.php')) require __DIR__.'/gold-trade.php'; if (function_exists('x_page')) $o['tr'] = x_page($dir, $now);
  if (!function_exists('r_page') && is_file(__DIR__.'/gold-local.php')) require __DIR__.'/gold-local.php'; if (function_exists('r_page')) $o['loc'] = r_page($dir, $now);
  if (!function_exists('d_page') && is_file(__DIR__.'/gold-mind.php')) require __DIR__.'/gold-mind.php'; if (function_exists('d_page')) $o['mind'] = d_page($dir, $now); return $o;
}
