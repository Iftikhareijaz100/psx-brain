<?php
/* The company check: profit, debt and dividends of halal companies, as printed in the papers and on the companies' own websites.
   The evening study brings the numbers; every number is checked here before it is kept. They are facts, not a tested sign: they never make a buy signal and never change a price or a trade rule.
   All quarters are kept, so that they can be tested later. Money is in million rupees, "eps" and "d12" are rupees a share. */
if (!defined('GOLD')) { http_response_code(404); exit; }
const Y_BAD = '/(^|\.)(psx\.com\.pk|metalcharts\.org|psxlens\.com|psxterminal\.com|capitalist\.pk|tradingview\.com|twelvedata\.com)$/';     // never a source here
const Y_ASK = 3;                                                 // companies the evening study is asked for

function y_bank($s) { return function_exists('c_sec') && (c_sec()[$s] ?? '') === 'Banks and funds'; }      // a bank lives from borrowed money, so its debt says nothing
function y_num($v, $max) { return (is_int($v) || is_float($v)) && is_finite((float)$v) && abs($v) <= $max; }
function y_src($L) {                                             // only open links, never one of the banned places
  $o = []; foreach ((array)$L as $u) if (is_string($u) && strlen($u) < 400 && preg_match('~^https://[^\s"<>]+$~', $u) && ($h = strtolower((string)parse_url($u, PHP_URL_HOST))) && !preg_match(Y_BAD, $h)) $o[$u] = 1; return array_slice(array_keys($o), 0, 4);
}
/* one company's results. Gives [the clean row, ''] or [null, why it was refused] */
function y_check($x, $now) {
  $no = fn($w)=>[null, $w]; $t = trim(preg_replace('/\s+/u', ' ', strip_tags((string)($x['t'] ?? '')))); $end = g_day($x['end'] ?? ''); $m = $x['m'] ?? 0; $bank = y_bank((string)$x['s']);
  if (!$end || !in_array(substr($end, 5), ['03-31','06-30','09-30','12-31'], true)) return $no('the results do not end with a quarter');
  if ($end > g_pk($now) || strtotime("$end UTC") < $now-460*86400) return $no('the results are too old or from the future');
  if (!in_array($m, [3,6,9,12], true)) return $no('the number of months is wrong'); if (!is_bool($x['grp'] ?? null)) return $no('it does not say if these are the figures of the whole group');
  foreach (['pat'=>900000,'eps'=>20000] as $k=>$max) if (!y_num($x[$k] ?? null, $max)) return $no("no usable number for $k: profit in million rupees, eps in rupees a share"); foreach (['pat0'=>900000,'eps0'=>20000,'eps12'=>40000,'debt'=>5000000,'eq'=>5000000] as $k=>$max) if (isset($x[$k]) && !y_num($x[$k], $max)) return $no("no usable number for $k: money in million rupees, eps in rupees a share");
  $n = []; foreach ([['pat','eps'],['pat0','eps0']] as [$a, $b]) { if (!isset($x[$a], $x[$b])) { $n[] = null; continue; } if ($x[$a]*$x[$b] < 0) return $no('one says profit and the other says loss'); $n[] = abs($x[$b]) >= .2 ? $x[$a]/$x[$b] : null; }      // profit / profit a share = millions of shares
  foreach ($n as $z) if ($z !== null && ($z < 1.5 || $z > 60000)) return $no('profit and profit a share do not fit, maybe a wrong unit'); if ($n[0] && $n[1] && ($n[0]/$n[1] > 3 || $n[0]/$n[1] < .33)) return $no('profit and profit a share do not fit with the year before');
  if (!y_num($x['d12'] ?? null, 5000) || $x['d12'] < 0) return $no('no usable dividend'); if (isset($x['debt']) && ($x['debt'] < 0 || !isset($x['eq']))) return $no('debt without the owners’ money');
  $yr = max(abs($x['pat']), abs($x['pat0'] ?? 0))*12/$m; if (isset($x['eq']) && $yr > 0 && (abs($x['eq'])/$yr > 700 || abs($x['eq'])/$yr < .02)) return $no('the owners’ money does not fit with the profit, maybe a wrong unit');
  if (isset($x['eps12']) && ($m === 12 ? abs($x['eps12']-$x['eps']) > .02*abs($x['eps'])+.02 : abs($x['eps12']) > 8*max(abs($x['eps']), abs($x['eps0'] ?? 0))+5)) return $no('the profit of four quarters does not fit');
  $bs = g_day($x['bs'] ?? '') ?: null; if (isset($x['debt']) && (!$bs || $bs > g_pk($now) || strtotime("$bs UTC") < $now-560*86400)) return $no('debt without a good date');
  $src = y_src($x['src'] ?? []); if (count($src) < 2) return $no('fewer than two open sources'); if (mb_strlen($t) < 20 || mb_strlen($t) > 280 || preg_match('/\b((buy|sell|hold) (it|now|this|the (share|stock)s?)|should (buy|sell)|target price|guarantee\w*|undervalued)\b/i', $t)) return $no('its sentence is missing or gives advice');
  $f = fn($k, $d = 2)=>isset($x[$k]) ? round((float)$x[$k], $d) : null; $debt = $bank ? null : $f('debt', 0);
  return [['m'=>$m,'grp'=>$x['grp'],'pat'=>$f('pat', 1),'pat0'=>$f('pat0', 1),'eps'=>$f('eps'),'eps0'=>$f('eps0'),'eps12'=>$m === 12 ? $f('eps') : $f('eps12'),'d12'=>$f('d12'),'debt'=>$debt,'eq'=>$debt === null ? null : $f('eq', 0),'bs'=>$debt === null ? null : $bs,'t'=>str_replace([' — ','—',' – '], [', ',', ',', '], $t),'src'=>$src], ''];
}

/* which companies the study should read next: what the owner has, then the followed ones, then the valued ones, then the strongest */
function y_next($dir, $now) {
  $C = g_load("$dir/co.json"); $h = g_load("$dir/halal.json")['ok'] ?? []; $nm = g_load("$dir/names.json"); $b = g_load("$dir/brain.json"); $R = g_load("$dir/rank.json")['s'] ?? []; $id = g_load("$dir/ideas.json"); $day = g_pk($now); $L = [];
  foreach (g_load("$dir/mine.json") as $s=>$m) if (empty($m['sold'])) $L[] = $s; if (function_exists('ps_want')) foreach (ps_want($dir) as $s=>$g) if ($g < 3) $L[] = (string)$s; foreach ($b['brain']['companies'] ?? [] as $c) $L[] = $c['s']; foreach ($id as $s=>$i) if (!isset($i['skip'])) $L[] = $s; foreach (array_keys(g_load("$dir/view.json")['picks'] ?? []) as $s) $L[] = $s;
  $z = array_filter($R, fn($r)=>($r['cr'] ?? 0) >= 1 && ($r['rank'] ?? 0)); uasort($z, fn($a,$b)=>$a['rank'] <=> $b['rank']); $L = array_merge($L, array_slice(array_keys($z), 0, 40), array_keys($id)); $N = [];
  foreach (g_load("$dir/news.json")['items'] ?? [] as $i) if (($i['ev'] ?? '') === 'Results') foreach ($i['s'] as $s) $N[$s] = max($N[$s] ?? 0, $i['at']); $o = [];
  foreach ($L as $s) { $s = (string)$s; if (isset($o[$s]) || in_array($s, ['GOLD','SILVER','BTC','ETH'], true) || ($b['data']['val'][$s]['kind'] ?? '') === 'fund' || (y_bank($s) && preg_match('/fund|etf|modaraba|reit|index/i', $nm[$s][0] ?? '')) || ($h && !in_array($s, $h, true))) continue;
    $c = $C[$s] ?? []; $try = (int)($c['try'] ?? 0); $e = !empty($c['h']) ? max(array_keys($c['h'])) : ''; if ($e === '') { if ($try > $now-20*86400) continue; }
    else { $q = gmdate('Y-m-t', strtotime(substr($e, 0, 7).'-01 UTC +3 month')); $out = ($N[$s] ?? 0) > max($try, strtotime("$q UTC")); if (!$out && (strtotime("$q UTC") > $now-28*86400 || $try > $now-12*86400)) continue; if ($out && $try > $now-2*86400) continue; }      // the next quarter: papers print it about a month after it ends
    $o[$s] = ['s'=>$s,'n'=>$nm[$s][0] ?? $c['n'] ?? $s,'bank'=>y_bank($s),'have'=>$e ?: null] + ($e ? ['group_figures'=>$c['h'][$e]['grp']] : []); if (count($o) >= Y_ASK) break; }
  return array_values($o);
}

/* takes in what the study found. $asked = what it was asked for, so a company without good figures is left alone for a while */
function y_take($dir, $now, $L, $asked = null) {
  $nm = g_load("$dir/names.json"); $ok = []; $no = []; $known = array_flip(array_merge(array_keys($nm), array_column(g_load("$dir/brain.json")['brain']['companies'] ?? [], 's')));
  g_change("$dir/co.json", function (&$C) use ($L, $now, $nm, $asked, $known, &$ok, &$no) {
    if ($asked !== null) { if (($C['_']['at'] ?? 0) < $now-6*3600) foreach ($asked as $a) { $s = (string)($a['s'] ?? ''); if (isset($known[$s])) $C[$s]['try'] = $now; } $C['_'] = ['at'=>$now]; }      // a study sent twice in one evening does not use up the next companies
    foreach (array_slice(array_values((array)$L), 0, 8) as $x) { $s = is_array($x) ? (string)($x['s'] ?? '') : ''; if (!isset($known[$s])) { $no[$s ?: '?'] = 'not a company I follow'; continue; } $C[$s]['n'] = $nm[$s][0] ?? mb_substr(strip_tags((string)($x['n'] ?? $s)), 0, 60); $C[$s]['try'] = $now;
      if (isset($x['skip'])) { $C[$s]['skip'] = mb_substr(trim(strip_tags((string)$x['skip'])), 0, 220); $no[$s] = $C[$s]['skip']; continue; }
      try { [$r, $why] = y_check($x, $now); } catch (Throwable $e) { [$r, $why] = [null, 'it could not be read']; } if (!$r) { $no[$s] = $why; continue; } $e = g_day($x['end']); $old = $C[$s]['h'][$e] ?? null;
      if ($old && $old['grp'] && !$r['grp']) { $no[$s] = 'the figures of the whole group are here already'; continue; } $C[$s]['h'][$e] = $r + ['at'=>$now]; ksort($C[$s]['h']); $C[$s]['h'] = array_slice($C[$s]['h'], -16, null, true); unset($C[$s]['skip']); $ok[] = $s; }
    return true; });
  if (function_exists('b_say') && $ok) b_say('company', 'Read the results of '.implode(', ', array_map(fn($s)=>$nm[$s][0] ?? $s, array_slice($ok, 0, 4)))); return ['ok'=>$ok, 'no'=>$no];
}

/* the plain reading of one company. Limits: 10% for a change that counts, debt under 0.3 or over 1 rupee for each rupee of the owners */
function y_read($c, $p = null) {
  $H = $c['h'] ?? []; if (!$H) return null; ksort($H); $e = array_key_last($H); $r = $H[$e]; $a = $r['pat']; $b = $r['pat0']; $g = $b !== null && $b > 0 ? round($a/$b-1, 4) : null;
  $k = $a < 0 ? 'loss' : ($b !== null && $b <= 0 ? 'back' : ($g === null ? 'new' : ($g > .1 ? 'up' : ($g < -.1 ? 'down' : 'flat')))); $B = null; foreach (array_reverse($H, true) as $q) if ($q['debt'] !== null) { $B = $q; break; }      // the newest balance sheet that was found
  $x = $B ? ($B['eq'] > 0 ? round($B['debt']/$B['eq'], 2) : null) : null; $dk = !$B ? null : ($B['eq'] <= 0 ? 'neg' : ($x < .3 ? 'low' : ($x <= 1 ? 'mid' : 'high')));
  return ['n'=>$c['n'],'end'=>$e,'m'=>$r['m'],'grp'=>$r['grp'],'pat'=>$a,'pat0'=>$b,'eps'=>$r['eps'],'eps0'=>$r['eps0'],'g'=>$g,'k'=>$k,'debt'=>$B['debt'] ?? null,'eq'=>$B['eq'] ?? null,'bs'=>$B['bs'] ?? null,'x'=>$x,'dk'=>$dk,'d12'=>$r['d12'],'y'=>$p ? round($r['d12']/$p, 4) : null,'pe'=>$p && $r['eps12'] > 0 ? round($p/$r['eps12'], 1) : null,'t'=>$r['t'],'src'=>$r['src'],'at'=>$r['at']];
}
function y_all($dir) { $R = g_load("$dir/rank.json")['s'] ?? []; $P = g_load("$dir/prices.json"); $o = []; foreach (g_load("$dir/co.json") as $s=>$c) if ($z = y_read($c, $R[$s]['p'] ?? $P[$s]['p'] ?? null)) $o[$s] = $z + ['bank'=>y_bank((string)$s)]; uasort($o, fn($a,$b)=>[$b['at'],$b['end']] <=> [$a['at'],$a['end']]); return $o; }
function y_page($dir) { return (object)array_slice(y_all($dir), 0, 150, true); }
function y_fact($dir, $s) {                                      // for the AI, in words that need no explaining
  $z = y_all($dir)[$s] ?? null; if (!$z) return null; return array_filter(['months'=>$z['m'],'until'=>$z['end'],'figures_of'=>$z['grp'] ? 'the whole group' : 'the company alone','profit_million_rs'=>$z['pat'],'profit_a_year_before_million_rs'=>$z['pat0'],'profit_change_percent'=>$z['g'] === null ? null : round(100*$z['g'], 1),'profit_a_share_rs'=>$z['eps'],'borrowed_million_rs'=>$z['debt'],'owners_money_million_rs'=>$z['eq'],'borrowed_for_each_rupee_of_the_owners'=>$z['x'],'dividends_of_a_year_rs_a_share'=>$z['d12'],'dividend_percent_of_the_price'=>$z['y'] === null ? null : round(100*$z['y'], 1),'price_for_each_rupee_of_yearly_profit'=>$z['pe'],'what_changed_it'=>$z['t'],'note'=>'facts, not a tested buy signal'], fn($v)=>$v !== null);
}
