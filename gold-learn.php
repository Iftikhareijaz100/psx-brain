<?php
/* What the brain learns from its own results. After every marked prediction it writes down what went right and wrong and how it corrected itself.
   A practice account follows every buy and sell signal with pretend money, so the signals can be judged before real money is used.
   It never creates a signal and never rings the phone. */
if (!defined('GOLD')) { http_response_code(404); exit; }
const L_MOD = ['gold'=>'Gold','silver'=>'Silver','btc'=>'Bitcoin','eth'=>'Ethereum','share'=>'Shares'];
const L_KEY = ['d'=>'next day','w'=>'one week','m'=>'one month','b'=>'best buying price','s'=>'best selling price'];
const L_PART = 100000;                                            // pretend rupees in each practice buy
const L_FEE = .005;                                               // broker and charges on a share, each way

function l_run($dir, $now, $S) {
  l_practice($dir, $now, $S);
  $W = g_load("$dir/score.json"); $day = g_pk($now); $L = g_load("$dir/learn.json"); $n = 0; foreach ($W['t']['all'] ?? [] as $z) $n += $z['n'];
  if (isset($L['n']) && $L['n'] === $n && ($L['day'] ?? '') === $day) return '';
  $R = g_load("$dir/record.json"); $G = []; foreach ($R as $r) $G["{$r['mod']}-{$r['k']}"][] = $r;
  $old = $L['g'] ?? []; $g = []; $N = $L['notes'] ?? []; $first = !isset($L['n']);
  foreach ($G as $k=>$x) { $z = array_slice($x, -30); $g[$k] = ['n'=>count($x),'in'=>count(array_filter($x, fn($r)=>$r['in'])),'n30'=>count($z),'in30'=>count(array_filter($z, fn($r)=>$r['in'])),'w'=>round($W['w'][$k] ?? 1, 3)];
    $c = count($x)-($old[$k]['n'] ?? 0); if ($c < 1 || $first && $c > 40) continue; $t = l_note($k, array_slice($x, -$c), $old[$k]['w'] ?? 1, $g[$k]['w']); if ($t) $N[] = [$now, $k] + $t; }
  $H = $L['hist'] ?? []; $a = $b = 0; foreach ($g as $z) { $a += $z['n']; $b += $z['in']; } if ($a) $H[$day] = [$a, $b];
  g_save("$dir/learn.json", ['at'=>g_iso($now),'day'=>$day,'n'=>$n,'g'=>$g,'hist'=>array_slice($H, -400, null, true),'notes'=>array_slice($N, -120)]);
  if ($n > ($L['n'] ?? 0) && !$first) b_say('learn', 'Learned from '.($n-$L['n']).' new '.($n-$L['n'] === 1 ? 'result' : 'results').' and corrected its next ranges');
  return '';
}
function l_miss($r) {                                             // how far outside the range, as a part of the price
  return $r['real'] < $r['lo'] ? $r['real']/$r['lo']-1 : ($r['real'] > $r['hi'] ? $r['real']/$r['hi']-1 : 0);
}
function l_note($k, $new, $w0, $w1) {                             // one plain sentence about new results; the page reads the parts
  [$m, $h] = explode('-', $k); $in = count(array_filter($new, fn($r)=>$r['in'])); $c = count($new); $bad = null; foreach ($new as $r) if (!$r['in'] && (!$bad || abs(l_miss($r)) > abs(l_miss($bad)))) $bad = $r;
  $x = $w0 > 0 ? $w1/$w0-1 : 0; $t = L_MOD[$m].', '.L_KEY[$h].': '.($c === 1 ? ($in ? 'right' : 'missed') : "$in of $c right").'.';
  if ($bad) { $q = l_miss($bad); $t .= ($m === 'share' ? " {$bad['s']} ended " : ' It ended ').number_format(max(.1, 100*abs($q)), 1).'% '.($q > 0 ? 'above' : 'below').' its range.'; }
  $t .= abs($x) < .004 ? ' Its ranges stay as they are.' : ($bad ? ' So its' : ' Its').' next ranges are '.number_format(100*abs($x), 0).'% '.($x > 0 ? 'wider.' : 'tighter.'); return [2=>$t, 3=>$in, 4=>$c];
}

/* ---------- the practice account ---------- */
function l_px($dir, $S, $s) {                                     // the price now: gold as a dealer asks, shares from the newest daily price
  if ($s === 'GOLD') { $L = $S['last'] ?? null; $P = g_load("$dir/plan.json"); return $L && !empty($S['fx']) && !empty($P['street']) ? round($L['p']*.375*$S['fx']*$P['street'], 0) : null; }
  $a = g_load("$dir/prices.json")[$s] ?? null; $b = g_load("$dir/rank.json")['s'][$s] ?? null; if ($b && (!$a || $b['day'] >= substr($a['at'], 0, 10))) return (float)$b['p']; return $a ? (float)$a['p'] : null;
}
function l_signals($dir, $now, $S) {                              // the same rules that send the alerts
  $o = []; foreach ([1,2,3] as $i) if (!empty($S['sent']["buy$i"])) $o["GOLD-$i-".gmdate('Ymd', $S['sent']["buy$i"])] = ['GOLD', "Gold, part $i"];
  $br = g_load("$dir/brain.json"); if (!$br) return $o; $px = g_load("$dir/prices.json");
  foreach ($br['brain']['companies'] as $c) { $s = $c['s']; $r = $br['data']['read'][$s] ?? null; $q = $px[$s] ?? null; if (!$r || !$q || $now-strtotime($q['at']) > 5*86400) continue; $bad = array_filter(array_diff_key($r['pass'], ['value'=>1,'fresh'=>1]), fn($z)=>!$z);
    if ($q['p'] <= $r['fair'] && !$bad && !preg_match('/open question|bad news/i', $c['v'])) $o[$s] = [$s, explode(',', $c['n'])[0]]; }
  foreach (g_ideas($dir, $now) as $i) if ($i['go']) $o[$i['s']] = [$i['s'], $i['n']];
  return $o;
}
function l_practice($dir, $now, $S) {
  $P = g_load("$dir/practice.json"); if (($P['ran'] ?? 0) > $now-600) return; $was = $P; $P['ran'] = $now; $P['from'] ??= g_iso($now); $P['t'] ??= []; $say = []; $since = strtotime($P['from']);
  $B = g_load("$dir/brain.json")['data'] ?? []; $R = g_load("$dir/rank.json")['s'] ?? []; $e = $S['e200'] ?? null; $close = $S['close'] ?? null; $sp = g_load("$dir/plan.json")['spread'] ?? .03;
  foreach ($P['t'] as &$t) { if ($t['left'] <= 0) continue; $p = l_px($dir, $S, $t['s']); if (!$p) continue; $g = $t['s'] === 'GOLD'; $sell = $g ? $p*(1-$sp) : $p*(1-L_FEE); $t['now'] = round($sell, 2); $t['at'] = $now; $c = $p/$t['raw']-1; $fund = ($B['val'][$t['s']]['kind'] ?? '') === 'fund'; $out = 0; $why = '';
    $low = $g ? $e && $close && $close < $e*.95 : ($R[$t['s']]['a200'] ?? 0) < -.05;
    if ($fund) { if ($now-strtotime($t['in']) > 3*365*86400) { $out = $t['left']; $why = 'held 3 years'; } }
    elseif (!$g && $c <= -.3) { $out = $t['left']; $why = 'down 30%'; }
    elseif ($t['left'] >= 1 && $c >= ($g ? .2 : .5)) { $out = .5; $why = $g ? 'up 20%' : 'up 50%'; }
    elseif ($t['left'] < 1 && $low) { $out = $t['left']; $why = 'the long-term trend turned down'; }
    if ($out > 0) { $t['out'][] = [g_iso($now), round($sell, 2), $out, $why]; $t['left'] = round($t['left']-$out, 2); $say[] = ($t['left'] > 0 ? 'Practice account sold half of ' : 'Practice account sold ').$t['n'].": $why"; } }
  unset($t); $have = array_column($P['t'], 'id'); $open = []; foreach ($P['t'] as $t) if ($t['left'] > 0) $open[$t['s']] = ($open[$t['s']] ?? 0)+1;
  foreach (l_signals($dir, $now, $S) as $id=>[$s,$n]) { $g = $s === 'GOLD'; if (!$g) { if (!empty($open[$s])) continue; $id = "$s-".gmdate('Ymd', $now); $x = array_filter($P['t'], fn($t)=>$t['s'] === $s && strtotime($t['in']) > $now-45*86400); if ($x) continue; } else { $w = $S['sent']['buy'.explode('-', $id)[1]]; if ($w < $since-86400 || ($open['GOLD'] ?? 0) >= 3) continue; }
    if (in_array($id, $have, true)) continue; $p = l_px($dir, $S, $s); if (!$p) continue; $pay = $g ? $p : $p*(1+L_FEE);
    $P['t'][] = ['id'=>$id,'s'=>$s,'n'=>$n,'in'=>g_iso($now),'raw'=>$p,'p'=>round($pay, 2),'q'=>round(L_PART/$pay, 6),'left'=>1,'now'=>round($g ? $p*(1-$sp) : $p*(1-L_FEE), 2),'at'=>$now,'out'=>[]]; $say[] = "Practice account bought $n at Rs ".g_n($p); }
  g_save("$dir/practice.json", $P); foreach ($say as $x) b_say('practice', $x);
}
function l_worth($P) {                                            // money put in, and what it is worth now
  $in = $v = 0; $done = $win = 0; foreach ($P['t'] ?? [] as $t) { $in += L_PART; $x = $t['q']*$t['left']*$t['now']; foreach ($t['out'] as $o) $x += $t['q']*$o[2]*$o[1]; $v += $x; if ($t['left'] <= 0) { $done++; if ($x > L_PART) $win++; } } return ['in'=>round($in),'v'=>round($v),'n'=>count($P['t'] ?? []),'done'=>$done,'win'=>$win];
}
function l_missed($dir, $now, $n = 6) {                           // the biggest misses of the last four days, for the evening study to explain
  $done = array_column(g_load("$dir/lessons.json"), 'id'); $o = []; foreach (array_slice(g_load("$dir/record.json"), -400) as $r) if (!$r['in'] && strtotime($r['done']) > $now-4*86400 && !in_array($r['id'], $done, true)) $o[] = ['id'=>$r['id'],'s'=>$r['s'],'kind'=>L_KEY[$r['k']],'made'=>$r['d0'],'ended'=>$r['end'],'lo'=>$r['lo'],'hi'=>$r['hi'],'real'=>$r['real'],'off'=>round(100*l_miss($r), 2)];
  usort($o, fn($a,$b)=>abs($b['off']) <=> abs($a['off'])); return array_slice($o, 0, $n);
}
function l_take($dir, $now, $L) {                                 // the reasons found by the evening study
  $ids = array_column(array_filter(g_load("$dir/record.json"), fn($r)=>!$r['in']), null, 'id'); $n = 0;
  g_change("$dir/lessons.json", function (&$x) use ($L,$ids,$now,&$n) { $have = array_column($x, 'id'); foreach (array_slice($L, 0, 6) as $l) { $id = (string)($l['id'] ?? ''); $t = trim((string)($l['t'] ?? '')); $c = (string)($l['c'] ?? ''); if (!isset($ids[$id]) || in_array($id, $have, true) || strlen($t) < 20 || strlen($t) > 320 || !in_array($c, ['news','size','trend','data','chance'], true)) continue; $r = $ids[$id]; $x[] = ['id'=>$id,'s'=>$r['s'],'k'=>$r['k'],'c'=>$c,'t'=>$t,'at'=>g_iso($now)]; $n++; } $x = array_slice($x, -300); return $n > 0; });
  if ($n) b_say('learn', "The evening study explained $n of its misses"); return $n;
}
function l_page($dir) { $L = g_load("$dir/learn.json"); $P = g_load("$dir/practice.json"); return ['g'=>$L['g'] ?? null,'hist'=>array_slice($L['hist'] ?? [], -120, null, true) ?: null,'notes'=>array_slice(array_reverse($L['notes'] ?? []), 0, 24),'why'=>array_slice(array_reverse(g_load("$dir/lessons.json")), 0, 12),'practice'=>$P ? l_worth($P) + ['from'=>$P['from'],'t'=>array_slice(array_reverse($P['t']), 0, 30)] : null]; }
