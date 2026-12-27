<?php
/* Which halal shares are dangerous? Some shares at PSX shoot up, hit their daily limit again and again, and then crash. That cannot be timed, but it can be seen.
   Test on 160 halal shares, 248 trading days to 24 Dec 2026 (research/risk.py): of 100 shares with these signs, 31 were 20% lower at some point within a month, of 100 calm ones none. The order calm, normal, careful, danger was the same in both halves of the year.
   The 8 strongest shares of the last 6 months lost 9.1% in the next month, without the dangerous ones 1.7%. It is one year only, so this may stop a buy but never makes one.
   It writes its marks down once a week and checks them a month later. */
if (!defined('GOLD')) { http_response_code(404); exit; }
const J_ODD = [[0,13],[2,21],[8,40],[31,56]];                    // calm, normal, careful, danger: how many of 100 were 20% lower, and 10% lower, at some close within a month
const J_N = 160; const J_H = 21; const J_L = ['calm','normal','careful','danger'];

function j_med($a) { sort($a); $n = count($a); return $n ? ($n%2 ? $a[intdiv($n, 2)] : ($a[$n/2-1]+$a[$n/2])/2) : 0; }
function j_calc($dir, $R) {                                      // [the marks of every share, the trading days]. Only its own jumps count, so a panic of the whole market does not make every share dangerous
  $B = []; $D = []; foreach ($R as $s=>$x) { $b = k_share_bars($dir, $s); $n = count($b); if ($n < 65) continue; $r = []; for ($i = 1; $i < $n; $i++) if ($b[$i-1][1] > 0 && $b[$i][1] > 0) $r[$b[$i][0]] = log($b[$i][1]/$b[$i-1][1]); $B[$s] = [$b, $r]; if (($x['cr'] ?? 0) >= .5) foreach ($r as $d=>$v) $D[$d][] = $v; }
  $M = array_map('j_med', $D); ksort($M); $o = []; $a = 1-exp(log(.5)/20);
  foreach ($B as $s=>[$b, $r]) { $q = array_map(fn($d, $v)=>min(($v-($M[$d] ?? 0))**2, .01), array_keys($r), $r); $l = 0; $z = array_slice($r, -20, null, true); foreach ($z as $d=>$v) if (abs($v) > .09 && abs($M[$d] ?? 0) < .03) $l++;
    $sd = sqrt(k_ewm($q, $a)); $n = count($b); $m = log($b[$n-1][1]/$b[$n-61][1]); $v = $sd >= .045 || $l >= 4 ? 3 : ($sd >= .037 || $l >= 2 || $m > log(1.35) ? 2 : ($sd < .018 && !$l ? 0 : 1)); $o[$s] = [$v, round(j_med(array_map(fn($x)=>abs(exp($x)-1), $z)), 4), $l, round(exp($m)-1, 3), round($sd, 5)]; }
  return [$o, array_keys($M)];
}
function j_s($dir) { static $c = []; $f = "$dir/risk.json"; clearstatcache(true, $f); $m = @filemtime($f).'-'.@filesize($f); if (($c[$dir][0] ?? '') !== $m) $c[$dir] = [$m, g_load($f)['s'] ?? []]; return $c[$dir][1]; }
function j_lvl($dir, $s) { return j_s($dir)[$s][0] ?? 1; }        // 0 calm, 1 normal or not known, 2 careful, 3 danger
function j_ok($dir, $s) { return j_lvl($dir, $s) < 3; }           // may a buy signal be given at all

/* ---------- its own record: the marks of a week, checked after a month ---------- */
function j_low($b, $d) {                                         // the lowest close of the next month, from the first close you could buy at
  $i = -1; foreach ($b as $k=>$x) { if ($x[0] > $d) break; $i = $k; } $z = array_column(array_slice($b, $i+1, J_H+1), 1); return $i >= 0 && count($z) === J_H+1 && $z[0] > 0 ? min(array_slice($z, 1))/$z[0]-1 : null;
}
function j_log($dir, $R, $S, $days) {
  $L = g_load("$dir/risklog.json"); $day = end($days); if (!$day) return; $keep = [];
  foreach ($L['o'] ?? [] as $o) { $after = count(array_filter($days, fn($d)=>$d > $o['d'])); if ($after < J_H+1) { $keep[] = $o; continue; } $w = array_fill(0, 4, [0,0,0]); foreach ($o['s'] as $s=>$l) { $x = j_low(k_share_bars($dir, $s), $o['d']); if ($x === null) continue; $w[$l][0]++; $w[$l][1] += (int)($x <= -.2); $w[$l][2] += (int)($x <= -.1); } $L['r'][] = ['d'=>$o['d'],'w'=>$w]; if (function_exists('b_say')) b_say('mark', 'Checked the danger marks of '.gmdate('j M', strtotime($o['d'])).": {$w[3][1]} of {$w[3][0]} dangerous shares fell 20% within a month"); }
  $last = $keep ? end($keep)['d'] : ''; if ($last === '' || strtotime($day)-strtotime($last) >= 7*86400) { $s = []; foreach ($S as $k=>$x) if (($R[$k]['cr'] ?? 0) >= .5) $s[$k] = $x[0]; if ($s) $keep[] = ['d'=>$day,'s'=>$s]; }
  $L['o'] = $keep; $L['r'] = array_slice($L['r'] ?? [], -300); g_save("$dir/risklog.json", $L);
}
function j_run($dir, $now) {                                     // after every new round of share prices
  try { $K = g_load("$dir/rank.json"); $R = $K['s'] ?? []; if (!$R) return ''; $X = g_load("$dir/risk.json"); if (($X['of'] ?? 0) === $K['at'] && ($X['v'] ?? 0) === 1) return ''; $was = $X['s'] ?? null; [$S, $days] = j_calc($dir, $R); if (count($S) < 20) return ''; g_save("$dir/risk.json", ['v'=>1,'of'=>$K['at'],'day'=>end($days),'s'=>$S]); j_log($dir, $R, $S, $days);
    $N = g_load("$dir/names.json"); $nm = fn($s)=>$N[$s][0] ?? $s; $bad = array_keys(array_filter($S, fn($x, $s)=>$x[0] === 3 && ($R[$s]['cr'] ?? 0) >= .5, ARRAY_FILTER_USE_BOTH)); $new = $was === null ? $bad : array_values(array_filter($bad, fn($s)=>($was[$s][0] ?? 1) < 3)); if ($new && function_exists('b_say')) b_say('risk', (count($new) === 1 ? 'A share became dangerous: ' : count($new).' shares became dangerous: ').implode(', ', array_map($nm, array_slice($new, 0, 4))));
    foreach (array_filter(g_load("$dir/mine.json"), fn($m)=>empty($m['sold'])) as $s=>$m) { if (($S[$s][0] ?? 1) < 3 || strtotime($R[$s]['day'] ?? '2000-01-01') < $now-6*86400) continue; $go = false; g_change("$dir/told.json", function (&$x) use ($s,$now,&$go) { if (($x["risk-$s"] ?? 0) > $now-60*86400) return false; $x["risk-$s"] = $now; $go = true; });     // a share you own
      if ($go) g_alert($dir, gmdate('Ymd', $now+18000)."-risk-$s", 'action', $nm($s).', which you own, has become dangerous', 'It moves about '.number_format(100*$S[$s][1], 1).'% on a usual day'.($S[$s][2] ? " and hit its daily limit {$S[$s][2]} ".($S[$s][2] === 1 ? 'time' : 'times').' in 20 trading days' : '').'. In the last year '.J_ODD[3][0].' of 100 such shares were 20% lower at some point within a month. Check the price where you sell. This does not say up or down.', g_iso($now)); }
    return ''; } catch (Throwable $e) { if (function_exists('b_say')) b_say('fault', 'The part that finds dangerous shares stopped: '.substr($e->getMessage(), 0, 80)); return ''; }
}

/* ---------- for the page and for the AI ---------- */
function j_page($dir) {
  $X = g_load("$dir/risk.json"); if (empty($X['s'])) return null; $L = g_load("$dir/risklog.json"); $w = array_fill(0, 4, [0,0,0]); foreach ($L['r'] ?? [] as $r) foreach ($r['w'] as $i=>$z) foreach ($z as $k=>$v) $w[$i][$k] += $v;
  return ['day'=>$X['day'],'s'=>array_map(fn($x)=>array_slice($x, 0, 4), $X['s']),'odd'=>J_ODD,'n'=>J_N,'log'=>$w,'open'=>count($L['o'] ?? [])];
}
function j_facts($dir, $nm, $about = '') {
  $S = j_s($dir); if (!$S) return []; $R = g_load("$dir/rank.json")['s'] ?? []; $say = fn($s)=>['name'=>$nm($s),'usual_move_in_a_day_percent'=>round(100*$S[$s][1], 1),'limit_days_in_the_last_20'=>$S[$s][2],'change_in_60_days_percent'=>round(100*$S[$s][3])]; $b = array_filter(array_keys($S), fn($s)=>$S[$s][0] === 3 && ($R[$s]['cr'] ?? 0) >= .5);
  $o = ['dangerous_shares_never_suggest_them'=>['why'=>'they jump so much that '.J_ODD[3][0].' of 100 such shares were 20% lower at some point within a month; it does not say up or down','shares'=>array_map($say, array_slice(array_values($b), 0, 8))]]; if ($about && isset($S[$about])) $o['how_risky_is_this_share'] = $say($about)+['level'=>J_L[$S[$about][0]],'such_shares_were_20_percent_lower_within_a_month_times_in_100'=>J_ODD[$S[$about][0]][0]]; return $o;
}
