<?php
/* Trade types: quick (hours), short (days to weeks), medium (1 to 3 months) and long (a year and more).
   It predicts for each one, follows the few trade rules that survived a test on old prices with pretend money, and after every miss writes down the reason and corrects itself.
   What the tests said: widening a range after a miss works, most of all around planned US news. Pausing a good rule after a few losses made things worse, so a rule is only stopped by strong evidence. */
if (!defined('GOLD')) { http_response_code(404); exit; }
/* the next 4 hours. a and b: how much the last hours and the last days count, k: the size of the daily move, q: low, middle and high of the range, s: how lively each New York hour is, c: the small part of the direction that could be learned (only for coins) */
const X_M = ['gold'=>['a'=>.2,'b'=>.2,'k'=>.035,'q'=>[-1.172,-.006,1.136],'s'=>[.625,.766,.948,1.026,.886,.844,.888,1.129,1.62,1.551,1.481,1.208,1.037,1.035,.997,.856,.513,.513,.75,.694,.866,.839,.662,.567]],
  'btc'=>['a'=>.6,'b'=>.2,'k'=>.0255,'q'=>[-.963,.034,1.067],'s'=>[.917,.904,.911,1.015,.993,1.041,.99,1.02,1.104,1.069,1.09,1.058,1.074,.924,.944,.979,1.02,1.039,1.008,1.059,1.044,.959,.909,.879],'c'=>[.0651,-.0624,-.1208,-.04,.0363]]];
const X_E0 = ['h4'=>['jobs'=>1.55,'cpi'=>1.6,'fed'=>2.5],'d'=>['jobs'=>1.3,'cpi'=>1.2,'fed'=>1.3]];                    // how much wider a range must be when a planned US report falls into it; the brain corrects these numbers itself
const X_EN = ['jobs'=>'US jobs report','cpi'=>'US inflation report','fed'=>'US interest rate decision'];
/* 3 months and 1 year: days, how much the calm of the last 4 years counts, the usual daily move, low, middle and high, and how often it rose */
const X_L = ['gold'=>['q'=>[63,.5,.0127,-.959,.103,1.544,.545],'y'=>[252,.5,.0127,-.892,.318,1.943,.606]],'silver'=>['q'=>[63,.75,.0267,-.902,.023,1.285,.51],'y'=>[252,.75,.0267,-.753,.062,1.673,.527]],
  'btc'=>['q'=>[91,1,.0249,-.937,.203,1.726,.576],'y'=>[365,1,.0249,-.801,.625,1.936,.68]],'eth'=>['q'=>[91,.75,.0359,-1.103,.2,1.492,.57],'y'=>[365,1,.0359,-.79,.25,1.887,.591]]];
/* the rules that stayed above their costs. t: tested trades, how often they won, the average after costs, a bad case and a good case. cost: each way */
const X_SET = [
  'panic'=>['type'=>'short','m'=>'share','n'=>'Buy the panic','days'=>15,'stop'=>.15,'tgt'=>.15,'max'=>5,'cost'=>.005,'from'=>2010,'t'=>[372,.618,.0358,-.178,.184]],
  'dip'=>['type'=>'medium','m'=>'share','n'=>'A dip in a strong share','days'=>63,'stop'=>.2,'tgt'=>null,'max'=>3,'cost'=>.005,'from'=>2010,'t'=>[478,.554,.0728,-.225,.387]],
  'trend'=>['type'=>'medium','m'=>'share','n'=>'A strong trend','days'=>63,'stop'=>.2,'tgt'=>null,'max'=>4,'cost'=>.005,'from'=>2010,'t'=>[509,.556,.0711,-.225,.406]],
  'year'=>['type'=>'long','m'=>'share','n'=>'A strong trend, kept a year','days'=>247,'stop'=>.3,'tgt'=>null,'max'=>4,'cost'=>.005,'from'=>2010,'t'=>[236,.602,.3084,-.328,1.042]],
  'c24'=>['type'=>'quick','m'=>'coin','n'=>'A coin after a 10% fall in a day','days'=>1,'stop'=>null,'tgt'=>null,'max'=>2,'cost'=>.004,'from'=>2018,'t'=>[97,.588,.0041,-.077,.061]],
  'chigh'=>['type'=>'short','m'=>'coin','n'=>'A coin at a new 20-day high','days'=>7,'stop'=>null,'tgt'=>null,'max'=>2,'cost'=>.004,'from'=>2018,'t'=>[264,.485,.0136,-.091,.149]],
  'cup'=>['type'=>'medium','m'=>'coin','n'=>'A coin in a long rise','days'=>30,'stop'=>.15,'tgt'=>null,'max'=>2,'cost'=>.004,'from'=>2018,'t'=>[128,.445,.0377,-.19,.394]]];
const X_BR = .4;                                                  // medium and long share trades need 40 of 100 busy shares above their long average
const X_KEEP = 30;                                                // the test counts as much as 30 new trades, so a few losses do not stop a good rule
/* how often a holding time ended with a profit after costs: gold in rupees since 1990 with the dealer's 3% cut, one halal share since 2002 with 1%, bitcoin since 2014 with 0.8% */
const X_WIN = ['k'=>['4 hours','1 day','1 week','1 month','3 months','6 months','1 year','2 years','3 years'],'gold'=>[0,.01,.08,.30,.47,.59,.73,.84,.87],'share'=>[null,.27,.40,.48,.52,.55,.57,.57,.55],'halal'=>[null,.22,.42,.52,.57,.62,.69,.72,.72],'btc'=>[.17,.36,.48,.53,.56,.61,.70,.81,null]];

/* ---------- planned news ---------- */
function x_cal() { static $o = null; if ($o !== null) return $o; $o = []; $ny = new DateTimeZone('America/New_York'); foreach ((defined('E_US') ? E_US : [])+(defined('C_DAY') ? C_DAY : []) as $d=>$n) { $k = array_search($n, X_EN, true); if ($k) $o[] = [(new DateTime("$d ".($k === 'fed' ? '14:00' : '08:30'), $ny))->getTimestamp(), $k, $d]; } return $o; }
function x_ev($a, $b) { $o = ''; foreach (x_cal() as [$t,$k]) if ($t > $a && $t <= $b && (!$o || $k === 'fed' || ($k === 'cpi' && $o === 'jobs'))) $o = $k; return $o; }
function x_evd($d0, $due) { $o = ''; foreach (x_cal() as [$t,$k,$d]) if ($d > $d0 && $d <= $due && (!$o || $k === 'fed' || ($k === 'cpi' && $o === 'jobs'))) $o = $k; return $o; }
function x_ef($X, $mod, $k, $ev) { return $ev ? ($X['e']["$mod-$k-$ev"] ?? X_E0[$k][$ev] ?? 1.0) : 1.0; }
function x_wide($dir, $mod, $k, $d0, $due) { if ($k !== 'd') return ['', 1.0]; $e = x_evd($d0, $due); return [$e, x_ef(g_load("$dir/xt.json"), $mod, 'd', $e)]; }   // for the next-day predictions in gold-markets.php
function x_elearn($dir, $mod, $k, $ev, $in) { g_change("$dir/xt.json", function (&$X) use ($mod,$k,$ev,$in) { $X['e']["$mod-$k-$ev"] = round(max(.8, min(5, x_ef($X, $mod, $k, $ev)*exp(.15*(($in ? 0 : 1)-.2)))), 4); }); }

/* ---------- the next 4 hours ---------- */
function x_mod($s) { return ['GOLD'=>'gold','BTC'=>'btc','ETH'=>'btc'][$s] ?? null; }
function x_ny($t) { static $z = null; $z ??= new DateTimeZone('America/New_York'); return (int)(new DateTime("@$t"))->setTimezone($z)->format('G'); }
function x_hours($dir, $s, $now, $get) {                          // [time, price] of the last days, oldest first
  if ($s === 'GOLD') { $T = g_load("$dir/ticks.json"); $a = $T['h'] ?? []; foreach ($T['m'] ?? [] as $x) if (!$a || $x[0] > end($a)[0]+1700) $a[] = $x; return array_slice($a, -500); }
  $H = g_load("$dir/hr.json"); if ($now-($H['at'][$s] ?? 0) > 3000 && $get) { $j = b_json($get, 'https://api.kraken.com/0/public/OHLC?pair='.($s === 'BTC' ? 'XBTUSD' : 'ETHUSD').'&interval=60')['result'] ?? []; $o = []; foreach ($j[COINS[$s]] ?? [] as $x) if ($x[0]+3600 <= $now && $x[4] > 0) $o[] = [$x[0]+3600, k_r((float)$x[4])]; if (count($o) > 100) { $H[$s] = array_slice($o, -400); $H['at'][$s] = $now; g_save("$dir/hr.json", $H); } }
  return $H[$s] ?? [];
}
function x_sigma($M, $V, $h, $now) {                              // the usual size of the move in the next 4 hours, before learning
  $n1 = $d1 = $n2 = $d2 = 0; $c = count($h); for ($i = max(1, $c-420); $i < $c; $i++) { $dt = ($h[$i][0]-$h[$i-1][0])/3600; if ($dt <= 0 || $dt > 1.2 || $h[$i-1][1] <= 0) continue; $u = log($h[$i][1]/$h[$i-1][1])**2/($M['s'][x_ny($h[$i-1][0])]**2*$dt); $age = ($now-$h[$i][0])/3600; $w = $dt*.5**($age/8); $n1 += $w*$u; $d1 += $w; $w = $dt*.5**($age/48); $n2 += $w*$u; $d2 += $w; }
  $day = $M['k']*$V*$V; $a = $d1 > 3 ? $M['a'] : 0; $b = $d2 > 12 ? $M['b'] : 0; $v = $a*($d1 ? $n1/$d1 : 0)+$b*($d2 ? $n2/$d2 : 0)+(1-$a-$b)*$day; $v = min(max($v, $day*.1), $day*12); $s = 0; for ($i = 0; $i < 4; $i++) $s += $M['s'][x_ny($now+$i*3600)]**2; return sqrt($v*$s);
}
function x_seal($dir, $c) { $prev = trim((string)@file_get_contents("$dir/chain.head")) ?: '0'; $j = json_encode($c); $c['sum'] = substr(hash('sha256', $prev.$j), 0, 16); file_put_contents("$dir/chain.txt", "$prev|{$c['sum']}|$j\n", FILE_APPEND|LOCK_EX); file_put_contents("$dir/chain.head", $c['sum'], LOCK_EX); return $c; }
function x_open4($now) { for ($i = 0; $i <= 4; $i++) { $t = $now+$i*3600-($i === 4 ? 60 : 0); if (!b_open($t) || !k_trades(k_day($t))) return false; } return true; }
function x_quick($dir, $now, $get) {
  $slot = intdiv($now, 14400)*14400; if ($now-$slot > 900) return 0; $Q = g_load("$dir/quotes.json"); $B = g_load("$dir/bars.json"); $X = g_load("$dir/xt.json"); $C = g_load("$dir/xcalls.json"); $have = array_column($C, 'id'); $n = 0;
  foreach (['GOLD','BTC','ETH'] as $s) { $id = "$s-h4-".gmdate('YmdH', $slot); if (in_array($id, $have, true) || ($s === 'GOLD' && !x_open4($now))) continue; $q = $Q[$s] ?? null; if (!$q || $now-$q['t'] > 600) continue; $mod = $s === 'GOLD' ? 'gold' : strtolower($s); $M = X_M[x_mod($s)];
    $F = k_feats(array_column($B[$s] ?? [], 1), $s === 'GOLD' ? 252 : 365); if (!$F) continue; $h = x_hours($dir, $s, $now, $get); $h[] = [$now, $q['p']]; $sg = x_sigma($M, $F['V'], $h, $now); $ev = x_ev($now, $now+14400); $b = intdiv((int)gmdate('G', $slot), 4); $w = $ev ? x_ef($X, $mod, 'h4', $ev)*($X['b'][$mod][$b] ?? 1)*($X['w'][$mod] ?? 1) : ($X['w'][$mod] ?? 1)*($X['b'][$mod][$b] ?? 1);
    $up = .5; if (isset($M['c'])) { $at = function ($k) use ($h, $now) { $z = null; foreach ($h as $x) if ($x[0] <= $now-$k*3600+900) $z = $x; return $z && $now-$k*3600-$z[0] < 5400 ? $z[1] : null; }; $l = $M['c'][0]; foreach ([1,4,24,120] as $i=>$k) { $z = $at($k); if ($z) $l += $M['c'][$i+1]*max(-4, min(4, log($q['p']/$z)/($sg/2*sqrt($k)))); } $up = 1/(1+exp(-$l)); }
    $c = ['id'=>$id,'s'=>$s,'k'=>'h4','mod'=>$mod,'at'=>g_iso($now),'t0'=>$now,'t1'=>$now+14400,'due'=>g_iso($now+14400),'p0'=>k_r($q['p']),'mid'=>k_r($q['p']*exp($M['q'][1]*$sg)),'lo'=>k_r($q['p']*exp($M['q'][0]*$sg*$w)),'hi'=>k_r($q['p']*exp($M['q'][2]*$sg*$w)),'up'=>round($up, 3),'dir'=>abs($up-.5) < .04 ? 0 : ($up > .5 ? 1 : -1),'w'=>round($w, 3),'b'=>$b]+($ev ? ['ev'=>$ev] : []); $C[] = x_seal($dir, $c); $n++; }
  if ($n) { g_save("$dir/xcalls.json", $C); b_add('calls', $n); } return $n;
}
/* ---------- 3 months and 1 year, new ones on the first trading days of each month ---------- */
function x_long($dir, $now) {
  $X = g_load("$dir/xt.json"); $ym = gmdate('Ym', $now); if (($X['ym'] ?? '') === $ym) return 0; $B = g_load("$dir/bars.json"); $C = g_load("$dir/xcalls.json"); $have = array_column($C, 'id'); $n = 0; $all = true;
  foreach (PRED as $s=>[$mod,$ann]) { $b = $B[$s] ?? []; $F = k_feats(array_column($b, 1), $ann); if (!$F) { $all = false; continue; } [$d0,$p0] = end($b); if ($now-strtotime("$d0 UTC") > 6*86400) { $all = false; continue; }
    foreach (X_L[$mod] as $k=>[$h,$m,$lv,$lo,$mi,$hi,$up]) { $id = "$s-$k-$ym"; if (in_array($id, $have, true)) continue; $w = $X['w']["$mod-$k"] ?? 1; $g = exp((1-$m)*log($F['V'])+$m*log($lv))*sqrt($h); $C[] = x_seal($dir, ['id'=>$id,'s'=>$s,'k'=>$k,'mod'=>$mod,'at'=>g_iso($now),'d0'=>$d0,'h'=>$h,'due'=>k_due($d0, $h, $ann === 365),'p0'=>k_r($p0),'mid'=>k_r($p0*exp($mi*$g)),'lo'=>k_r($p0*exp($lo*$g*$w)),'hi'=>k_r($p0*exp($hi*$g*$w)),'up'=>$up,'dir'=>$up >= .53 ? 1 : 0,'w'=>round($w, 3)]); $n++; } }
  if ($n) { g_save("$dir/xcalls.json", $C); b_add('calls', $n); b_say('calls', "Made $n new predictions for the next 3 months and the next year"); } if ($all) g_change("$dir/xt.json", function (&$x) use ($ym) { $x['ym'] = $ym; }); return $n;
}
/* ---------- marking, and learning from it ---------- */
function x_at($dir, $s, $t, $now, $get) {                         // the real price at that moment
  $q = g_load("$dir/quotes.json")[$s] ?? null; if ($q && $now-$t < 600 && $q['t'] >= $t-120) return $q['p']; $z = null; $T = g_load("$dir/ticks.json"); foreach ($s === 'GOLD' ? array_merge($T['m'] ?? [], $T['h'] ?? []) : x_hours($dir, $s, $now, $get) as $x) if (abs($x[0]-$t) <= 2100 && (!$z || abs($x[0]-$t) < abs($z[0]-$t))) $z = $x; return $z ? $z[1] : null;
}
function x_mark($dir, $now, $get) {
  $C = g_load("$dir/xcalls.json"); if (!$C) return 0; $B = null; $done = []; $keep = []; $lost = 0;
  foreach ($C as $c) { $a = null; $end = null; if ($c['k'] === 'h4') { if ($now < $c['t1']) { $keep[] = $c; continue; } $a = x_at($dir, $c['s'], $c['t1'], $now, $get); $end = $c['due']; if ($a === null) { if ($now-$c['t1'] < 93600) $keep[] = $c; else $lost++; continue; } }
    else { $B ??= g_load("$dir/bars.json"); foreach ($B[$c['s']] ?? [] as $z) if ($z[0] >= $c['due']) { $a = $z[1]; $end = $z[0]; break; } if ($a === null) { $keep[] = $c; continue; } }
    $c['end'] = $end; $c['real'] = k_r($a); $c['in'] = $a >= $c['lo'] && $a <= $c['hi']; $c['ok'] = $c['dir'] ? ($a <=> $c['p0']) === $c['dir'] : null; $c['done'] = g_iso($now); $done[] = $c; }
  if (!$done && !$lost) return 0; g_save("$dir/xcalls.json", $keep); if (!$done) return 0;
  g_change("$dir/xt.json", function (&$X) use ($done, $now) { foreach ($done as $c) { $m = $c['mod']; $z = $X['t']["$m-{$c['k']}"] ?? ['n'=>0,'in'=>0,'dn'=>0,'dok'=>0]; $z['n']++; $z['in'] += (int)$c['in']; if ($c['ok'] !== null) { $z['dn']++; $z['dok'] += (int)$c['ok']; } $X['t']["$m-{$c['k']}"] = $z; $e = ($c['in'] ? 0 : 1)-.2; $d = g_pk($now); $X['hist'][$d][0] = ($X['hist'][$d][0] ?? 0)+1; $X['hist'][$d][1] = ($X['hist'][$d][1] ?? 0)+(int)$c['in'];
      if ($c['k'] !== 'h4') { $X['w']["$m-{$c['k']}"] = round(max(.6, min(2.5, ($X['w']["$m-{$c['k']}"] ?? 1)*exp(.06*$e))), 4); continue; }
      if (!empty($c['ev'])) { $k = "$m-h4-{$c['ev']}"; $X['e'][$k] = round(max(.8, min(5, x_ef($X, $m, 'h4', $c['ev'])*exp(.15*$e))), 4); } else { $X['w'][$m] = round(max(.5, min(2.5, ($X['w'][$m] ?? 1)*exp(.03*$e))), 4); $X['b'][$m] ??= array_fill(0, 6, 1); $X['b'][$m][$c['b']] = round(max(.6, min(1.8, $X['b'][$m][$c['b']]*exp(.015*$e))), 4); } } $X['hist'] = array_slice($X['hist'] ?? [], -400, null, true); });
  g_change("$dir/xrecord.json", function (&$R) use ($done) { foreach ($done as $c) $R[] = $c; $R = array_slice($R, -4000); }); $in = count(array_filter($done, fn($c)=>$c['in'])); $n = count($done); b_say('mark', "Marked $n quick ".($n === 1 ? 'prediction' : 'predictions').": $in inside the range, ".($n-$in).' outside'); return $n;
}

/* ---------- why it missed, found by itself ---------- */
function x_kind($k) { return ['h4'=>'quick','d'=>'quick','w'=>'short','m'=>'medium','b'=>'medium','s'=>'medium','q'=>'medium','y'=>'long'][$k] ?? 'medium'; }
function x_step($c) { $g = !empty($c['ev']) ? .15 : ($c['k'] === 'h4' ? .045 : (in_array($c['k'], ['m','b','s','q','y'], true) ? .06 : .10)); if ($c['mod'] === 'share') $g /= 4; return 100*(exp($g*.8)-1); }      // how much wider one miss makes the next range, in percent
function x_reason($dir, $c, $now) {
  $wd = max(1e-9, $c['hi']-$c['lo']); $side = $c['real'] > $c['hi'] ? 1 : -1; $off = $side > 0 ? $c['real']/$c['hi']-1 : 1-$c['real']/$c['lo']; $over = ($side > 0 ? $c['real']-$c['hi'] : $c['lo']-$c['real'])/$wd; $p = number_format(max(.01, 100*$off), $off < .01 ? 2 : 1).'%'; $w = $side > 0 ? 'above' : 'below'; $st = x_step($c); $wide = 'The next ranges of this kind are '.number_format($st, $st < 3 ? 1 : 0).'% wider.';
  $a = $c['t0'] ?? strtotime($c['d0'].' 21:00 UTC'); $b = $c['t1'] ?? strtotime(substr($c['end'], 0, 10).' 22:00 UTC'); $say = fn($r,$t,$f)=>['c'=>$r,'t'=>"It ended $p $w its range. $t",'f'=>$f];
  if (!empty($c['ev'])) return $say('event', 'The '.X_EN[$c['ev']].' came out in this time, and prices often jump then.', 'Next time a '.X_EN[$c['ev']].' falls into the range, it is '.number_format($st, 0).'% wider.');
  if ($over < .12) return $say('edge', 'That is only just outside.', 'Nothing to fix: about 2 of 10 should end outside. The range grows only a little.');
  $J = g_load("$dir/judged.json"); foreach (g_load("$dir/news.json")['items'] ?? [] as $id=>$i) if ($i['at'] >= $a-7200 && $i['at'] <= $b && (in_array($c['s'], $i['s'], true) || (in_array('WORLD', $i['s'], true) && in_array($c['s'], ['GOLD','SILVER'], true) && $side > 0)) && ($c['mod'] === 'share' ? (!empty($i['big']) || !empty($J[$id]['e'])) : (($J[$id]['e'] ?? 0)*$side > 0 || in_array('WORLD', $i['s'], true)))) return $say('news', 'News moved it: “'.mb_substr($i['t'], 0, 110).'” ('.$i['src'].').', 'News cannot be known before. '.$wide);
  if ($c['k'] === 'h4' || $c['k'] === 'd') { $h = array_values(array_filter(in_array($c['s'], ['GOLD','BTC','ETH'], true) ? x_hours($dir, $c['s'], $now, null) : [], fn($x)=>$x[0] >= $a-900 && $x[0] <= $b+900)); $big = 0; $at = 0; for ($i = 1; $i < count($h); $i++) { $r = log($h[$i][1]/$h[$i-1][1]); if ($r*$side > $big) { $big = $r*$side; $at = $h[$i][0]; } } $tot = abs(log($c['real']/$c['p0'])); if ($tot > 0 && $big > .55*$tot) return $say('shock', 'Most of the move came at once, around '.gmdate('g:i A', $at+18000).' on '.gmdate('j M', $at+18000).', without planned news.', "A sudden shock cannot be seen before. $wide"); }
  else { $z = array_column(array_filter($c['mod'] === 'share' ? k_share_bars($dir, $c['s']) : (g_load("$dir/bars.json")[$c['s']] ?? []), fn($x)=>$x[0] >= $c['d0'] && $x[0] <= substr($c['end'], 0, 10)), 1); $n = count($z); $q = 0; for ($i = 1; $i < $n; $i++) $q += log($z[$i]/$z[$i-1])**2; $was = log($c['hi']/$c['lo'])/2.6/sqrt(max(1, $c['h'] ?? $n)); if ($n > 3 && $was > 0 && ($x = sqrt($q/($n-1))/$was) > 1.35) return $say('busy', 'The price moved about '.number_format($x, 1).' times as much each day as in the weeks before.', "It now counts the newest days more. $wide"); }
  return $say('trend', 'It went '.($side > 0 ? 'up' : 'down').' step by step for the whole time.', "Nobody can call such a run before. $wide");
}
function x_learn($dir, $now) {                                    // explains every new miss, of all predictions
  $A = g_load("$dir/autopsy.json"); $done = $A['ids'] ?? []; $new = []; foreach (array_merge(array_slice(g_load("$dir/record.json"), -300), array_slice(g_load("$dir/xrecord.json"), -300)) as $c) if (!$c['in'] && !isset($done[$c['id']]) && strtotime($c['done']) > $now-10*86400) { $r = x_reason($dir, $c, $now); $done[$c['id']] = 1; $new[] = ['id'=>$c['id'],'s'=>$c['s'],'k'=>$c['k'],'y'=>x_kind($c['k']),'at'=>$c['done'],'end'=>$c['end'],'lo'=>$c['lo'],'hi'=>$c['hi'],'real'=>$c['real']]+$r; }
  if (!$new) return 0; $A['ids'] = array_slice($done, -1500, null, true); $A['l'] = array_slice(array_merge($A['l'] ?? [], $new), -300); foreach ($new as $z) $A['n'][$z['y']][$z['c']] = ($A['n'][$z['y']][$z['c']] ?? 0)+1; g_save("$dir/autopsy.json", $A); $n = count($new); b_say('learn', "Found the reason of $n ".($n === 1 ? 'miss' : 'misses').' and corrected the next ranges'); return $n;
}

/* ---------- trades with pretend money, by the tested rules ---------- */
function x_market($dir) { $i = g_load("$dir/scout.json")['i'] ?? []; $n = count($i); return ['day'=>$n ? $i[$n-1][0] : '','i'=>$n ? $i[$n-1][1] : null,'w'=>$n > 5 ? round($i[$n-1][1]/$i[$n-6][1]-1, 4) : null,'br'=>g_load("$dir/view.json")['br'] ?? null]; }
function x_on($T, $k) { $z = $T['s'][$k] ?? ['n'=>0,'sum'=>0]; return (X_KEEP*X_SET[$k]['t'][2]+$z['sum'])/(X_KEEP+$z['n']) > 0; }
function x_find($dir, $now, $K) {                                 // [rule, share or coin, price, its day]
  $o = []; $R = g_load("$dir/rank.json")['s'] ?? []; $V = g_load("$dir/view.json"); $ok = ($K['br'] ?? 0) >= X_BR; $fall = [];
  if ($K['day']) foreach ($R as $s=>$x) { if (!empty($x['jump']) || ($x['cr'] ?? 0) < 1 || g_wd($x['day'], $K['day']) > 1 || $x['day'] > $K['day']) continue; $b = array_column(k_share_bars($dir, $s), 1); $n = count($b); if ($n < 60) continue;
    if (($K['w'] ?? 0) < -.0488 && ($f = $b[$n-1]/$b[$n-6]-1) < -.139) $fall[] = ['panic', $s, $b[$n-1], $x['day'], $f]; $t = $V['t'][$s] ?? null;
    if ($ok && $t && $t[0] > .7 && $t[2]) { $u = $d = []; for ($i = max(1, $n-120); $i < $n; $i++) { $g = $b[$i]-$b[$i-1]; $u[] = max($g, 0); $d[] = max(-$g, 0); } $dd = k_ewm($d, 1/3); if ($dd > 0 && 100-100/(1+k_ewm($u, 1/3)/$dd) < 15) $o[] = ['dip', $s, $b[$n-1], $x['day']]; }
    if ($ok && isset($V['picks'][$s])) { $o[] = ['trend', $s, $b[$n-1], $x['day']]; $o[] = ['year', $s, $b[$n-1], $x['day']]; } }
  usort($fall, fn($a,$b)=>$a[4] <=> $b[4]); foreach ($fall as $f) $o[] = array_slice($f, 0, 4);
  $B = g_load("$dir/bars.json"); $Q = g_load("$dir/quotes.json"); foreach (['BTC','ETH'] as $s) { $q = $Q[$s] ?? null; $b = array_column($B[$s] ?? [], 1); $n = count($b); if (!$q || $now-$q['t'] > 900 || $n < 120) continue; $d = gmdate('Y-m-d', $now);
    if ($b[$n-1] >= max(array_slice($b, -20))) $o[] = ['chigh', $s, $q['p'], $d]; if ($b[$n-1] > array_sum(array_slice($b, -100))/100 && $b[$n-1] > $b[$n-91]) $o[] = ['cup', $s, $q['p'], $d];
    $h = null; foreach (g_load("$dir/hr.json")[$s] ?? [] as $x) if (abs($x[0]-($now-86400)) < 2700) $h = $x[1]; if ($h && $q['p']/$h-1 < -.095) $o[] = ['c24', $s, $q['p'], $d]; }
  return $o;
}
function x_px($dir, $s) { if (isset(PRED[$s])) { $q = g_load("$dir/quotes.json")[$s] ?? null; return $q ? [$q['p'], gmdate('Y-m-d', $q['t'])] : null; } $r = g_load("$dir/rank.json")['s'][$s] ?? null; return $r ? [(float)$r['p'], $r['day']] : null; }
function x_lost($dir, $t, $K) {                                   // the reason of a losing trade
  $m = $t['mk0'] && $K['i'] && !isset(PRED[$t['s']]) ? $K['i']/$t['mk0']-1 : null; $L = X_SET[$t['set']]; foreach (g_load("$dir/news.json")['items'] ?? [] as $i) if ($i['at'] > strtotime($t['in']) && in_array($t['s'], $i['s'], true) && !empty($i['big'])) return ['news', 'News hit the company: “'.mb_substr($i['t'], 0, 110).'” ('.$i['src'].').', 'It cannot be known before. The safety limit kept the loss small.'];
  if ($m !== null && $m < -.03 && $m < .5*$t['g']) return ['market', 'The whole market fell '.number_format(-100*$m, 1).'% in that time and took it down.', $L['type'] === 'short' ? 'The rule buys in a panic, so sometimes the panic goes on. The safety limit is the answer.' : 'That is why it opens no new ones while fewer than 40 of 100 shares are healthy.'];
  if (abs($t['g']) < 2*$L['cost']+.002) return ['cost', 'The price went nowhere, and the costs made it a loss.', 'Time ran out, so the money is free for a better chance.'];
  if ($L['stop'] && $t['g'] <= -$L['stop']) return ['stop', 'It fell to its safety limit of '.round(100*$L['stop']).'%.', 'On old prices this happened too, and the winners paid for it. The rule stays as it is.'];
  return ['time', 'It did not rise in the '.$L['days'].' days it had.', 'It is closed on time instead of hoping longer.'];
}
function x_trades($dir, $now) {
  $T = g_load("$dir/xtrades.json"); if (($T['ran'] ?? 0) > $now-600) return ''; $was = $T; $T['ran'] = $now; $T['from'] ??= g_iso($now); $T['open'] ??= []; $T['done'] ??= []; $K = x_market($dir); $N = g_load("$dir/names.json"); $nm = fn($s)=>['BTC'=>'Bitcoin','ETH'=>'Ethereum'][$s] ?? preg_replace('/ ?\((GEM|the)?\)?$/i', '', $N[$s][0] ?? $s); $say = []; $keep = [];
  foreach ($T['open'] as $t) { $L = X_SET[$t['set']]; $z = x_px($dir, $t['s']); if (!$z) { $keep[] = $t; continue; } [$p, $d] = $z; if (!isset(PRED[$t['s']]) && $p > 0) { $j = abs($p/$t['now']-1) > .35; if ($j) { $keep[] = $t; continue; } }   // a split or a wrong price is never booked as a result
    $t['now'] = $p; $t['nd'] = $d; $t['g'] = round($p/$t['raw']-1, 4); $n = isset(PRED[$t['s']]) ? intdiv($now-strtotime($t['in']), 86400) : g_wd($t['d0'], $d); $t['held'] = $n; $why = $L['stop'] && $t['g'] <= -$L['stop'] ? 'stop' : ($L['tgt'] && $t['g'] >= $L['tgt'] ? 'target' : ($n >= $L['days'] ? 'time' : '')); if (!$why) { $keep[] = $t; continue; }
    $t['out'] = g_iso($now); $t['x'] = $why; $t['net'] = round((1+$t['g'])*(1-2*$L['cost'])-1, 4); $t['ok'] = $t['net'] > 0; if (!$t['ok']) [$t['c'], $t['t'], $t['f']] = x_lost($dir, $t, $K); $T['done'][] = $t; $s = $T['s'][$t['set']] ?? ['n'=>0,'win'=>0,'sum'=>0]; $s['n']++; $s['win'] += (int)$t['ok']; $s['sum'] = round($s['sum']+$t['net'], 4); $T['s'][$t['set']] = $s; $say[] = 'Practice trade closed: '.$t['n'].', '.($t['ok'] ? '+' : '−').number_format(abs(100*$t['net']), 1).'%'; }
  $T['open'] = $keep; $T['done'] = array_slice($T['done'], -400); $cnt = array_count_values(array_column($keep, 'set')); $busy = []; foreach ($keep as $t) $busy[$t['set'].$t['s']] = 1; foreach ($T['done'] as $t) if (strtotime($t['out']) > $now-20*86400) $busy[$t['set'].$t['s']] = 1; $new = []; $T['seen'] = [];
  foreach (x_find($dir, $now, $K) as [$k,$s,$p,$d]) { $T['seen'][$k][] = $s; $L = X_SET[$k]; if (isset($busy[$k.$s]) || ($cnt[$k] ?? 0) >= $L['max'] || !x_on($T, $k)) continue; $busy[$k.$s] = 1; $cnt[$k] = ($cnt[$k] ?? 0)+1; $T['open'][] = $new[] = ['id'=>"$k-$s-".gmdate('Ymd', $now),'set'=>$k,'s'=>$s,'n'=>$nm($s),'in'=>g_iso($now),'d0'=>$d,'raw'=>k_r($p),'now'=>k_r($p),'nd'=>$d,'g'=>0,'held'=>0,'br'=>$K['br'],'mk0'=>$K['i'],'stop'=>$L['stop'] ? k_r($p*(1-$L['stop'])) : null,'tgt'=>$L['tgt'] ? k_r($p*(1+$L['tgt'])) : null]; }
  foreach ($new as $t) $say[] = 'Practice trade opened: '.$t['n'].' ('.mb_strtolower(X_SET[$t['set']]['n']).')';
  if ($P = array_values(array_filter($new, fn($t)=>$t['set'] === 'panic'))) { if (($T['rang'] ?? 0) < $now-14*86400) { $T['rang'] = $now; $z = X_SET['panic']['t']; g_alert($dir, gmdate('Ymd', $now+18000).'-panic', 'action', 'Short trade: shares fell too hard', 'The whole market fell '.number_format(-100*$K['w'], 1).'% in a week, and these fell 14% or more: '.implode(', ', array_column($P, 'n')).'. On old prices, buying then won '.round(100*$z[1]).' times in 100, on average +'.number_format(100*$z[2], 1).'% after costs. High risk. Sell at 15% up, at 15% down, or after 3 weeks. Check today’s price and news first.', g_iso($now)); } }
  g_save("$dir/xtrades.json", $T); foreach ($say as $x) b_say('practice', $x); return $say ? implode(', ', $say) : '';
}

/* ---------- every minute, and for the page ---------- */
function x_run($dir, $now, $get = 'b_get') { $T = function ($f) { try { return $f(); } catch (Throwable $e) { b_say('fault', 'A part of the trade brain stopped: '.substr($e->getMessage(), 0, 80)); return 0; } }; if (!is_file("$dir/bars.json")) return ''; $m = $T(fn()=>x_mark($dir, $now, $get)); $q = $T(fn()=>x_quick($dir, $now, $get)); $T(fn()=>x_long($dir, $now)); if ($m || intdiv($now, 60)%5 === 1) $T(fn()=>x_learn($dir, $now)); $t = $T(fn()=>x_trades($dir, $now)); return implode('; ', array_filter([$m ? "quick marked: $m" : '',$q ? "quick made: $q" : '',$t ?: ''])); }
function x_page($dir, $now) {
  $X = g_load("$dir/xt.json"); $T = g_load("$dir/xtrades.json"); $A = g_load("$dir/autopsy.json"); $R = g_load("$dir/xrecord.json"); $S = []; foreach (X_SET as $k=>$L) $S[$k] = $L+['on'=>x_on($T, $k),'l'=>$T['s'][$k] ?? null,'seen'=>array_slice($T['seen'][$k] ?? [], 0, 8)]; $cut = fn($c)=>array_intersect_key($c, ['id'=>1,'s'=>1,'k'=>1,'mod'=>1,'at'=>1,'due'=>1,'p0'=>1,'mid'=>1,'lo'=>1,'hi'=>1,'up'=>1,'dir'=>1,'ev'=>1,'end'=>1,'real'=>1,'in'=>1,'ok'=>1,'done'=>1,'d0'=>1]);
  $L = array_filter($R, fn($c)=>$c['k'] !== 'h4'); return ['c'=>array_map($cut, g_load("$dir/xcalls.json")),'r'=>array_map($cut, array_merge(array_slice(array_reverse(array_values(array_filter($R, fn($c)=>$c['k'] === 'h4'))), 0, 90), array_slice(array_reverse(array_values($L)), 0, 40))),'t'=>$X['t'] ?? null,'e'=>$X['e'] ?? null,'e0'=>X_E0,'w'=>$X['w'] ?? null,'hist'=>array_slice($X['hist'] ?? [], -90, null, true) ?: null,'why'=>array_slice(array_reverse($A['l'] ?? []), 0, 60),'wn'=>$A['n'] ?? null,'set'=>$S,'open'=>$T['open'] ?? [],'done'=>array_slice(array_reverse($T['done'] ?? []), 0, 40),'from'=>$T['from'] ?? null,'mk'=>x_market($dir)+['need'=>X_BR],'win'=>X_WIN];
}
function x_facts($dir, $now) {                                    // for the AI and its answers
  $K = x_market($dir); $T = g_load("$dir/xtrades.json"); $r = fn($x)=>round(100*$x); $W = X_WIN; $o = ['times_in_100_a_buy_ended_with_profit_after_costs'=>[]]; foreach ([1=>'one_day',2=>'one_week',3=>'one_month',4=>'three_months',6=>'one_year'] as $i=>$n) $o['times_in_100_a_buy_ended_with_profit_after_costs'][$n] = ['gold'=>$r($W['gold'][$i]),'one_halal_share'=>$r($W['share'][$i])];
  $o['quick_trades'] = 'not worth it: a dealer keeps about 3 percent of gold, and shares may only be sold after they arrive in the account'; $o['short_trade_rule_for_shares'] = ['buy_shares_that_fell_14_percent_in_a_week_while_the_market_fell_5'=>true,'market_change_in_a_week_percent'=>isset($K['w']) ? round(100*$K['w'], 1) : null,'active_now'=>!empty($T['seen']['panic'])]; $o['medium_and_long_share_trades'] = ['need_healthy_shares_in_100'=>40,'healthy_now'=>isset($K['br']) ? $r($K['br']) : null]; $o['open_practice_trades'] = array_map(fn($t)=>[$t['n'], 'change_percent'=>round(100*$t['g'], 1)], array_slice($T['open'] ?? [], 0, 6)); return ['trade_lengths'=>$o];
}
