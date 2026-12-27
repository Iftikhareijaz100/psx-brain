<?php
/* The scout. Looks at all halal shares after new prices: how the whole market is doing, which shares do something unusual, what comes next, and a report of the week.
   Only signs that held up on 25 years of old prices are used, and each carries its real odds. It informs; it never makes a buy signal. */
if (!defined('GOLD')) { http_response_code(404); exit; }
const C_SEC = ['Cement'=>'ACPL CHCC DCL DGKC FCCL FECTC FLYNG GWLC LUCK MLCF PIOC POWER THCCL SMCPL','Oil and gas'=>'APL ATRL BPL CNERGY HTL MARI NRL OGDC POML PPL PRL PSO SNGP SPSL SSGC WAFI','Power'=>'EPQL GEMBCEM HUBC KOHE NCPL SEL','Fertilizer'=>'EFERT ENGROH FATIMA FFC','Banks and funds'=>'BFMOD BIPL DCR FABL FANM FECM FEM FFLM FHAM FIBLM FIMM FNBM FPJM FPRM FTMM FTSM IREIT MEBL MIIETF MZNPETF NNAR OLPM ORM PAKQATAR PIM PQGTL SINDM SRR TPLRF1 TRSM WASL','Cars'=>'AGIL AGTL ATBA BWHL EXIDE GAL GHNI GTYR HCAR HINO LOADS MTL PTL SAZEW SLM','Medicine'=>'ABOT AGP BFBIO CPHL FEROZ GLAXO HALEON HINOON HPL IBLHL LIVEN MACTER OTSU SEARL SHFA',
  'Food and sugar'=>'AABS ADAMS ALNRS ASC BAFS BBFL BFAGRO BNL CLOV FCEPL FFL FRSM GDL GIL HRPL ISIL JSML KPUS MFFL MIRKS MRNS NESTLE PREMA QUICE RMPL SANSM SASML SHEZ SHSML SKRS SML SOYASUP SSOM TICL TOMCL UPFL WAHDAT','Textiles'=>'AHTM ANL ANTM ARCTM ASHT ASTM AWTX BHAT BNWM BTL CCM CFL CRTM DFSM DINT ELCM FML FZCM GADT GATI GATM GFIL HAEL HATM IBFL IDRT ILP IMAGE JATM JDMT JUBS KHYT KOHTM KSTM KTML MSOT MUBT NCML NML NSRM OML PSYL QUET REDCO REWM RUBY RUPL SAPT SERT SHCM SHDT SSML STJT STYLERS SUHJ SURC SZTM TATM TOWL ZAHID ZTL',
  'Steel and machines'=>'ASL BCL BECO CSAP CWHC FCL GAMON GEMMEL IDEAL INIL ISL ITTEFAQ KSBP MSCL MUGHAL PAEL PECO SIEM WAVES WAVESAPP','Chemicals and paint'=>'ARPL BERG BIFO BUXL COLG DAAG DOL DYNO EPCL GCIL GCWL ICCI ICL LCI LOTCHEM LPGL NRSL PAKOXY SARC SITC SPL WAHN ZIL','Glass and tiles'=>'DADX EMCO FRCL GGGL GGL GHGL GVGL KCL STCL TGL','Technology'=>'AVN BLUEX GEMPACRA ITANZ NETSOL OCTOPUS PAKD QTECH STL SYM SYS TELE TISL ZAL','Paper and packing'=>'CEPB CPPL DBSL ECOP GEMPAPL IPAK MACFL MERIT MWMP PKGS PPP RPL SPEL'];   // my own grouping by what each company does
const C_DAY = ['2027-01-27'=>'US interest rate decision','2027-03-17'=>'US interest rate decision','2027-04-28'=>'US interest rate decision','2027-06-09'=>'US interest rate decision','2027-07-28'=>'US interest rate decision','2027-09-15'=>'US interest rate decision',
  '2027-01-25'=>'State Bank of Pakistan rate decision','2027-03-08'=>'State Bank of Pakistan rate decision','2027-04-26'=>'State Bank of Pakistan rate decision','2027-06-17'=>'State Bank of Pakistan rate decision'];
const C_SIGN = ['quiet'=>[1,56,2.6,367],'high'=>[1,53,2.1,744],'dump'=>[-1,44,-2.6,503],'low'=>[-1,47,-1.4,348]];   // direction, times in 100 it beat the typical halal share in the next 3 months, average lead in %, cases since 2001

function c_sec() { static $m = null; if ($m === null) { $m = []; foreach (C_SEC as $n=>$l) foreach (explode(' ', $l) as $s) $m[$s] = $n; } return $m; }
function c_med($a) { sort($a); $n = count($a); return $n ? ($n%2 ? $a[intdiv($n,2)] : ($a[$n/2-1]+$a[$n/2])/2) : 0; }

/* ---------- is a market open, why not, and when does that change. New York time for metals, so summer time is right; Pakistan time for PSX ---------- */
const C_PSX = ['2026-12-25'=>'Quaid-e-Azam Day','2027-02-05'=>'Kashmir Day','2027-03-10'=>'Eid ul-Fitr','2027-03-11'=>'Eid ul-Fitr','2027-03-12'=>'Eid ul-Fitr','2027-03-23'=>'Pakistan Day','2027-11-09'=>'Iqbal Day'];   // Eid follows the moon: the evening study replaces it with the days PSX announces
const C_RMZ = ['2027-02-08','2027-03-09'];                       // shorter days in Ramazan, with the hours of 2026
function c_shut($e) { return is_string($e['t'] ?? null) && g_day($e['d'] ?? '') !== '' && preg_match('/^PSX (is )?closed/i', $e['t']) === 1; }   // "PSX closed: Eid ul-Fitr"
function c_psx($dir) {                                            // days PSX is closed
  $o = C_PSX; $n = []; foreach (g_load("$dir/events.json") as $e) if (c_shut($e)) $n[trim(preg_replace('/^PSX (is )?closed( for)?:?/i', '', substr($e['t'], 0, 60)))][] = g_day($e['d']);
  foreach ($n as $t=>$D) { $o = array_filter($o, fn($x)=>$x !== $t); foreach ($D as $d) $o[$d] = $t; } ksort($o); return $o;
}
function c_hol($dir, $m, $d) { if ($m === 'PSX') return c_psx($dir)[$d] ?? ''; if (!in_array($d, SHUT, true)) return ''; $k = substr($d, 5); return $k === '12-24' || $k === '12-25' ? 'Christmas' : ($k === '01-01' || $k === '12-31' ? 'New Year' : 'Good Friday'); }
function c_ses($dir, $m, $d) {                                    // the trading hours that belong to one day
  $n = (int)gmdate('N', strtotime("$d UTC")); if ($n > 5 || c_hol($dir, $m, $d) !== '') return [];
  if ($m === 'PSX') { $t = fn($x)=>strtotime("$d $x UTC")-18000; if ($d >= C_RMZ[0] && $d <= C_RMZ[1]) return [[$t('09:17'), $t($n === 5 ? '12:30' : '13:30')]]; return $n === 5 ? [[$t('09:17'), $t('12:00')], [$t('14:32'), $t('16:30')]] : [[$t('09:32'), $t('15:30')]]; }
  $z = new DateTimeZone('America/New_York'); return [[(new DateTime("$d 18:00", $z))->modify('-1 day')->getTimestamp(), $d === '2026-12-24' ? strtotime('2026-12-24 18:45 UTC') : (new DateTime("$d 17:00", $z))->getTimestamp()]];
}
function c_mkt($dir, $m, $now) {
  if (!in_array($m, ['GOLD','SILVER','PSX'], true)) return ['o'=>1]; $k = $m === 'PSX' ? 18000 : 0; $d = strtotime(gmdate('Y-m-d', $now+$k).' UTC');
  for ($i = 0; $i < 16; $i++) foreach (c_ses($dir, $m, gmdate('Y-m-d', $d+$i*86400)) as [$a,$b]) {
    if ($now >= $b) continue; if ($now >= $a) return ['o'=>1,'from'=>$a,'to'=>g_iso($b),'day'=>gmdate('Y-m-d', $d+$i*86400)]; $w = ''; $we = false; for ($j = 0; $j <= $i; $j++) { $w = $w ?: c_hol($dir, $m, gmdate('Y-m-d', $d+$j*86400)); $we = $we || gmdate('N', $d+$j*86400) > 5; }
    $l = null; for ($j = 0; $j < 16 && !$l; $j++) foreach (c_ses($dir, $m, gmdate('Y-m-d', $d-$j*86400)) as $x) if ($x[1] <= $now) $l = gmdate('Y-m-d', $d-$j*86400);   // the last day it traded
    return ['o'=>0,'day'=>$l,'at'=>g_iso($a),'why'=>$w !== '' ? $w : ($we ? 'weekend' : ($m !== 'PSX' ? 'break' : ($i === 0 && gmdate('N', $d) == 5 && gmdate('G', $a+18000) > 12 ? 'Friday prayers' : 'night')))]; }
  return ['o'=>0];
}
/* ---------- the gold price itself: is it still moving, and a second source that takes over when the first one stops or freezes ---------- */
function c_gold($j, $dir, $now, $get = 'b_get') {
  $X = $was = g_load("$dir/pulse.json"); $p = $j['price'] ?? null; $good = is_numeric($p) && $p > 500 && $p < 50000 && strtotime((string)($j['updatedAt'] ?? '')) > $now-1200; $m = c_mkt($dir, 'GOLD', $now); $two = g_load("$dir/second.json"); $news = false;
  if ($good && !isset($X['p'])) { $X['p'] = (float)$p; $X['t'] = $now; $T = g_load("$dir/ticks.json")['m'] ?? []; for ($i = count($T)-1; $i >= 0 && abs($T[$i][1]-$p) < .006; $i--) $X['t'] = $T[$i][0]; if (($two['at'] ?? 0) > $now-1000) $X['two'] = $two['p']; }   // first run: since when has it stood here
  if ($good) { $X['ok'] = $now; if ($X['p'] != $p) { $news = true; $X['p'] = (float)$p; $X['t'] = $now; if (($two['at'] ?? 0) > $now-1000) $X['two'] = $two['p'];
    if ($m['o'] && $news && ($two['at'] ?? 0) > $now-130) { $r = $p/$two['p']; if (abs($r-1) < .03) $X['r'] = round(isset($X['r']) ? $X['r']+.03*($r-$X['r']) : $r, 6); } } }   // the usual gap between the two sources, learned while both move
  $out = $j; $use = false;
  if ($m['o'] && !empty($X['r'])) { $down = !$good && $now-max($X['ok'] ?? 0, $m['from']) >= 600; $ice = false;
    if ($good && $now-max($X['t'] ?? 0, $m['from']) >= 5400 && !empty($X['two'])) { $s = b_second($dir, $now, $get, 150); $ice = $s && $now-$s['at'] < 400 && abs($s['p']/$X['two']-1) >= .005; }
    if ($down || $ice || (!empty($X['by']) && $good && !$news)) { $s = b_second($dir, $now, $get, 100); if ($s && $now-$s['at'] < 400) { $use = true; $out = ['symbol'=>'XAU','currency'=>'USD','price'=>round($s['p']*$X['r'], 2),'updatedAt'=>gmdate('Y-m-d\TH:i:s\Z', $s['at'])]; } } }
  if ($use && empty($X['by'])) { $X['by'] = $now; b_say('gold', 'The first gold source stopped, so the second one took over'); } elseif (!$use && !empty($X['by']) && ($news || !$m['o'])) { unset($X['by']); b_say('gold', 'The first gold source works again'); }
  if ($X !== $was) g_save("$dir/pulse.json", $X); return $out;
}

/* ---------- proof that it was awake: how many minutes of each hour it ran ---------- */
function c_awake($dir, $now) {
  g_change("$dir/awake.json", function (&$x) use ($now) { $d = g_pk($now); $h = (int)gmdate('G', $now+18000); $x['from'] ??= $now; $m = intdiv($now, 60); if (($x['m'] ?? 0) === $m) return false; $x['m'] = $m; $x['d'][$d] ??= array_fill(0, 24, 0); $x['d'][$d][$h]++; $x['d'] = array_slice($x['d'], -35, null, true); });
}
function c_awake_page($dir, $now) {                               // the last 24 hours, and the share of minutes since it started counting
  $x = g_load("$dir/awake.json"); if (!$x) return null; $o = []; for ($i = 23; $i >= 0; $i--) { $t = $now+18000-$i*3600; $a = intdiv($t, 3600)*3600-18000; $can = (int)ceil((min($now+60, $a+3600)-max($a, $x['from']))/60);   // minutes it could have worked in that hour since counting began
    $o[] = [(int)gmdate('G', $t), $can > 0 ? ($x['d'][gmdate('Y-m-d', $t)][(int)gmdate('G', $t)] ?? 0) : null, max(1, min(60, $can))]; }
  $n = 0; foreach ($x['d'] as $r) $n += array_sum($r); $all = max(1, min(35*1440, ($now-$x['from'])/60)); return ['h'=>$o,'from'=>g_iso($x['from']),'part'=>round(min(1, $n/$all), 4),'n'=>$n];
}

/* ---------- one share: what it does now ---------- */
function c_look($b) {                                             // bars [day, close, pieces], oldest first
  $n = count($b); if ($n < 100) return null; $c = array_column($b, 1); $v = array_map(fn($z)=>$z[1]*($z[2] ?? 0), $b); $m60 = []; $e = []; $var = null; $a = 1-exp(log(.5)/20); $hi = $lo = $c[0];
  for ($i = 1; $i < $n; $i++) { $r = log($c[$i]/$c[$i-1]); $sd = $var === null ? null : sqrt($var); if ($i >= $n-11) { $m = c_med(array_slice($v, max(0,$i-60), min(60,$i))); if ($m >= 1e7) { if ($i >= $n-10 && $sd && $v[$i] >= 3*$m && $r <= -2*$sd) $e[] = ['dump', $b[$i][0], round(exp($r)-1, 4), round($v[$i]/$m, 1)]; if ($i >= 230) { if ($c[$i] > $hi) $new = 'high'; elseif ($c[$i] < $lo) $new = 'low'; else $new = ''; if ($i >= $n-10 && $new && ($was ?? '') !== $new) $e[] = [$new, $b[$i][0], round(exp($r)-1, 4), round($v[$i]/$m, 1)]; $was = $new; } } }
    $var = $var === null ? $r*$r : $var*(1-$a)+$r*$r*$a; $hi = max($hi, $c[$i]); $lo = min($lo, $c[$i]); }
  $m = c_med(array_slice($v, -60)); $k = $c[$n-1]; if ($m >= 1e7 && $n >= 230 && $k > $hi*.95 && c_med(array_slice($v, -10)) < .6*$m) $e[] = ['quiet', $b[$n-1][0], round($k/$c[$n-22]-1, 4), round(c_med(array_slice($v, -10))/$m, 1)];
  $w = 0; $top = $c[0]; foreach ($c as $x) { $top = max($top, $x); $w = min($w, $x/$top-1); } return ['e'=>$e,'m'=>$m,'fall'=>round($w, 3),'up'=>$n >= 200 ? $k > array_sum(array_slice($c, -200))/200 : null];
}
/* ---------- the whole halal market ---------- */
function c_market($dir, $now) {
  $R = g_load("$dir/rank.json"); $X = g_load("$dir/scout.json"); if (!$R || ($X['of'] ?? 0) === $R['at'] || !is_dir("$dir/sh")) return ''; $sec = c_sec(); $E = $D = $F = []; $up = $n = 0; $S = [];
  foreach (scandir("$dir/sh") as $f) { if (!str_ends_with($f, '.json')) continue; $s = substr($f, 0, -5); $r = $R['s'][$s] ?? null; if (!$r || $r['jump']) continue; $b = g_load("$dir/sh/$f"); $l = c_look($b); if (!$l) continue; $F[$s] = $l['fall']; $liq = $l['m'] >= 1e7;
    if ($liq) { if ($l['up'] !== null) { $n++; $up += (int)$l['up']; } for ($i = 1; $i < count($b); $i++) { $x = $b[$i][1]/$b[$i-1][1]-1; if (abs($x) < .2) $D[$b[$i][0]][] = $x; } $S[$sec[$s] ?? 'Other'][] = [$s, $r['m'], $r['cr']]; }
    foreach ($l['e'] as $e) if (strtotime($e[1]) > $now-12*86400) $E[] = ['s'=>$s,'k'=>$e[0],'d'=>$e[1],'c'=>$e[2],'x'=>$e[3]]; }
  ksort($D); $v = 100; $I = []; foreach ($D as $d=>$a) if (count($a) >= 15) { $v *= 1+array_sum($a)/count($a); $I[] = [$d, round($v, 2)]; } $I = array_slice($I, -250); $br = $n ? round($up/$n, 3) : null;
  $T = []; foreach ($S as $k=>$a) { usort($a, fn($p,$q)=>$q[1] <=> $p[1]); $T[] = ['n'=>$k,'c'=>count($a),'m'=>round(c_med(array_column($a, 1)), 4),'cr'=>round(array_sum(array_column($a, 2)), 1),'top'=>$a[0][0]]; } usort($T, fn($a,$b)=>$b['m'] <=> $a['m']);
  $one = []; usort($E, fn($a,$b)=>$b['d'] <=> $a['d']); foreach ($E as $e) $one["{$e['s']}-{$e['k']}"] ??= $e; $E = array_values($one); $H = $X['hist'] ?? []; if ($br !== null) $H[g_pk($now)] = [$br, $n];
  $old = array_map(fn($e)=>"{$e['s']}-{$e['k']}-{$e['d']}", $X['e'] ?? []); $new = array_filter($E, fn($e)=>$e['k'] !== 'quiet' && !in_array("{$e['s']}-{$e['k']}-{$e['d']}", $old, true));
  g_save("$dir/scout.json", ['of'=>$R['at'],'at'=>$now,'e'=>array_slice($E, 0, 60),'i'=>$I,'up'=>$br,'n'=>$n,'sec'=>$T,'fall'=>$F,'hist'=>array_slice($H, -400, null, true)]);
  if ($X && $new) b_say('scout', 'Scout: '.count($new).' unusual '.(count($new) === 1 ? 'move' : 'moves').' among the halal shares'); c_warn($dir, $now, $E); return '';
}
function c_warn($dir, $now, $E) {                                 // rings only for a share you own
  $M = array_filter(g_load("$dir/mine.json"), fn($m)=>empty($m['sold'])); $N = g_load("$dir/names.json"); foreach ($E as $e) { if ($e['k'] !== 'dump' || !isset($M[$e['s']]) || strtotime($e['d']) < $now-6*86400) continue; $k = "dump-{$e['s']}-{$e['d']}"; $go = false; g_change("$dir/told.json", function (&$x) use ($k,$now,&$go) { if (!empty($x[$k])) return false; $x[$k] = $now; $go = true; }); if (!$go) continue;
    $nm = $N[$e['s']][0] ?? $e['s']; g_alert($dir, gmdate('Ymd-Hi', $now+18000)."-$k", 'big', "Heavy selling in $nm, which you own", 'It fell '.number_format(100*abs($e['c']), 1).'% on '.gmdate('j M', strtotime($e['d'])).' with '.number_format($e['x'], 0).' times its usual trading. This is a warning, not a sell signal: look for the news behind it. Your plan and your safety limit stay the same.', g_iso($now)); }
}

/* ---------- what your things were worth, once a day ---------- */
function c_worth($dir, $now, $S) {
  $M = array_filter(g_load("$dir/mine.json"), fn($m)=>empty($m['sold']) && !empty($m['q'])); $O = g_load("$dir/worth.json"); $d = g_pk($now); if (!$M || ($O['t'] ?? 0) > $now-3000) return; $v = $c = 0;
  foreach ($M as $s=>$m) { $p = $s === 'SILVER' ? (($q = g_load("$dir/quotes.json")['SILVER']['p'] ?? null) && !empty($S['fx']) ? $q*.375*$S['fx']*(function_exists('r_ag') ? r_ag($dir) : 1) : null) : l_px($dir, $S, $s); if (!$p) return; $v += $p*$m['q']; $c += $m['p']*$m['q']; }
  $O['t'] = $now; $O['d'][$d] = [round($v), round($c)]; $O['d'] = array_slice($O['d'], -800, null, true); g_save("$dir/worth.json", $O);
}

/* ---------- the report of the week, every Saturday morning. It never rings ---------- */
function c_week($dir, $now, $S) {
  $W = g_load("$dir/week.json"); $t = $now+18000; $sat = strtotime(gmdate('Y-m-d', $t).' UTC'); while (gmdate('N', $sat) != 6) $sat -= 86400; if ($t < $sat+9*3600) $sat -= 7*86400; $k = gmdate('Y-m-d', $sat); if (!$W) $k = g_pk($now); elseif (end($W)['d'] >= $k) return;
  $end = strtotime("$k UTC"); $from = gmdate('Y-m-d', $end-7*86400); $B = g_load("$dir/bars.json"); $ch = function ($b) use ($k,$from) { $x = $y = null; foreach ($b ?? [] as $z) { if ($z[0] <= $from) $x = $z[1]; if ($z[0] <= $k) $y = $z[1]; } return $x && $y ? round($y/$x-1, 4) : null; };
  $C = g_load("$dir/scout.json"); $r = array_filter(g_load("$dir/record.json"), fn($r)=>strtotime($r['done']) > $end-7*86400 && strtotime($r['done']) <= $now); $mv = []; $br = g_load("$dir/brain.json")['data'] ?? []; $fair = array_map(fn($x)=>$x['fair'] ?? null, $br['read'] ?? []); foreach (g_ideas($dir, $now) as $i) if ($i['p']) $fair[$i['s']] = $i['fair'];
  $near = null; foreach ($fair as $s=>$f) { if ($s === 'GOLD' || !$f) continue; $c = $ch(k_share_bars($dir, $s)); if ($c !== null) $mv[$s] = $c; $p = l_px($dir, $S, $s); if ($p && (!$near || $p/$f-1 < $near[1])) $near = [$s, round($p/$f-1, 4)]; } arsort($mv); $P = g_load("$dir/practice.json");
  $W[] = ['d'=>$k,'from'=>$from,'gold'=>$ch($B['GOLD'] ?? null),'silver'=>$ch($B['SILVER'] ?? null),'btc'=>$ch($B['BTC'] ?? null),'halal'=>$ch($C['i'] ?? null),'up'=>$C['up'] ?? null,'n'=>count($r),'in'=>count(array_filter($r, fn($x)=>$x['in'])),'best'=>$mv ? [array_key_first($mv), reset($mv)] : null,'worst'=>$mv ? [array_key_last($mv), end($mv)] : null,'near'=>$near,'practice'=>$P ? l_worth($P) : null,'why'=>count(array_filter(g_load("$dir/lessons.json"), fn($l)=>strtotime($l['at']) > $end-7*86400))];
  g_save("$dir/week.json", array_slice($W, -104)); b_say('week', 'Wrote the report of the week');
}

/* ---------- is every source fresh ---------- */
function c_health($dir, $now, $S) {
  $o = []; $f = fn($n)=>(int)@filemtime("$dir/$n.json"); $add = function ($n, $t, $max) use (&$o, $now) { if ($t) $o[] = [$n, g_iso($t), $now-$t <= $max]; }; $L = $S['last']['t'] ?? 0; $G = c_mkt($dir, 'GOLD', $now); $wk = $G['o'] ? max(900, min(3600, $now-$G['from']+900)) : 110*3600; $B = g_load("$dir/brain.json"); $X = g_load("$dir/pulse.json"); $e = 0; for ($i = 1; $i < 16 && !$e; $i++) foreach (c_ses($dir, 'PSX', gmdate('Y-m-d', $now+18000-$i*86400)) as $x) $e = $x[1];   // the last PSX day that is certainly complete
  $add(empty($X['by']) ? 'Gold price' : 'Gold price, from the second source', $L, $wk); $add('Second gold source', g_load("$dir/second.json")['at'] ?? 0, 7200); $add('Silver', g_load("$dir/quotes.json")['SILVER']['t'] ?? 0, $wk); $add('Crypto', g_load("$dir/quotes.json")['BTC']['t'] ?? 0, 900); $nw = g_load("$dir/news.json"); $bad = []; foreach ($nw['feeds'] ?? [] as $z) if (($z['bad'] ?? 0) >= 3) $bad[] = preg_replace('/^www\./', '', (string)parse_url($z['u'] ?? '', PHP_URL_HOST)); $add('News'.($bad && $bad[0] ? ', no answer from '.implode(' and ', array_unique($bad)) : ''), $nw['ran'] ?? 0, count($bad) > 2 ? -1 : 7200); $add('World news', g_load("$dir/world-news.json")['ok'] ?? 0, 8*3600); $add('Market story', g_load("$dir/mind.json")['at'] ?? 0, 26*3600); if (function_exists('r_load')) { $z = r_load($dir); $e2 = end($z['g']); $add('Official gold rate', $e2[3] ?? 0, 4*86400); } $add('Rupee rate', $f('fx'), 30*3600); $add('US rates and dollar', $f('drivers'), 4*86400);
  $add('Share prices', $f('rank'), $now-min($now-86400, $e-10*3600)); if ($z = g_load("$dir/swing.json")['day'] ?? 0) $add('Daily look at the coins', $z+86400, 27*3600); $add('Evening study', isset($B['at']) ? strtotime($B['at']) : 0, 4*86400); return $o;
}
function c_run($dir, $now, $S) { c_awake($dir, $now); if (!function_exists('l_px')) return ''; c_market($dir, $now); c_worth($dir, $now, $S); c_week($dir, $now, $S); return ''; }
function c_page($dir, $now) {
  $X = g_load("$dir/scout.json"); unset($X['hist']); $S = g_load("$dir/state.json"); $ev = []; $d = g_pk($now); $gp = ''; $said = array_column(array_filter(g_load("$dir/events.json"), 'c_shut'), 't', 'd'); foreach (c_psx($dir) as $k=>$t) { if ($t !== $gp) $ev["$k|psx"] = ['d'=>$k,'t'=>"PSX closed: $t".(!isset($said[$k]) && str_starts_with($t, 'Eid') ? ', expected' : '')]; $gp = $t; } foreach (SHUT as $k) $ev["$k|gold"] = ['d'=>$k,'t'=>'World gold market closed: '.c_hol($dir, 'GOLD', $k)]; foreach (C_DAY+(defined('E_US') ? E_US : []) as $k=>$t) $ev["$k|".substr($t, 0, 7)] = ['d'=>$k,'t'=>$t]; foreach (g_load("$dir/events.json") as $e) if (g_day($e['d'] ?? '') && is_string($e['t'] ?? null) && !c_shut($e)) $ev[$e['d'].'|'.substr($e['t'], 0, 7)] = ['d'=>$e['d'],'t'=>substr($e['t'], 0, 90)]; $ev = array_values(array_filter($ev, fn($e)=>$e['d'] >= $d)); usort($ev, fn($a,$b)=>$a['d'] <=> $b['d']);
  $seen = []; $ev = array_values(array_filter($ev, function ($e) use (&$seen) { $k = $e['d'].(str_contains($e['t'], 'US ') ? 'us' : (str_contains($e['t'], 'State Bank') ? 'sbp' : $e['t'])); return isset($seen[$k]) ? false : $seen[$k] = true; }));
  return ['x'=>$X ?: null,'sign'=>C_SIGN,'sec'=>c_sec(),'awake'=>c_awake_page($dir, $now),'week'=>array_slice(array_reverse(g_load("$dir/week.json")), 0, 8),'worth'=>g_load("$dir/worth.json")['d'] ?? null,'ev'=>array_slice($ev, 0, 16),'mkt'=>['GOLD'=>c_mkt($dir, 'GOLD', $now),'PSX'=>c_mkt($dir, 'PSX', $now)],'health'=>c_health($dir, $now, $S)];
}
