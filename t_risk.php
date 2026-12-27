<?php // which shares are dangerous: the marks, the stop on buy signals, the alert for a share you own, and its own record
define('GOLD', 1); foreach (['gold-lib','gold-feed','gold-shares','gold-news','gold-brain','gold-markets','gold-learn','gold-scout','gold-desk','gold-trade','gold-risk'] as $f) require __DIR__."/$f.php";
$n = 0; $bad = 0; $t = function ($w, $c) use (&$n, &$bad) { $n++; if (!$c) { $bad++; echo "FAIL $w\n"; } }; $now = strtotime('2026-12-24 14:00 UTC');
$D = []; for ($x = strtotime('2026-12-24 UTC'); count($D) < 240; $x -= 86400) if (gmdate('N', $x) < 6) array_unshift($D, gmdate('Y-m-d', $x));
/* a market of 40 shares: move(i) is the move of share k on day i */
$mk = function ($own = []) use ($D) { mt_srand(7); $d = sys_get_temp_dir().'/ri'.bin2hex(random_bytes(4)); mkdir("$d/sh", 0700, true); $R = []; $rnd = fn()=>mt_rand(-1000, 1000)/1000; $m = array_map(fn($i)=>.008*$rnd(), $D); $m[200] = -.095; $m[201] = .07;      // one panic of the whole market
  for ($k = 0; $k < 40; $k++) { $s = "S$k"; $p = 100; $b = []; foreach ($D as $i=>$day) { $p *= exp(isset($own[$s]) ? $own[$s]($i, $m[$i]) : $m[$i]+.015*$rnd()); $b[] = [$day, round($p, 4), 1e6]; } g_save("$d/sh/$s.json", $b); $R[$s] = ['p'=>$p,'day'=>end($D),'cr'=>5,'jump'=>false]; }
  g_save("$d/rank.json", ['at'=>1000,'n'=>40,'s'=>$R]); g_save("$d/names.json", ['S1'=>['Rocket Mills'],'S2'=>['Quiet Foods']]); return $d; };
$own = ['S1'=>fn($i, $m)=>$i > 222 ? ($i%2 ? .094 : -.05) : ($i > 180 ? .03 : $m),'S2'=>fn($i, $m)=>$m+($i%2 ? .004 : -.004),'S3'=>fn($i, $m)=>$i === 230 || $i === 234 ? .094 : $m+($i%2 ? .01 : -.01),'S4'=>fn($i, $m)=>$i > 185 ? $m+.007 : $m];
$d = $mk($own); $R = g_load("$d/rank.json")['s']; [$S, $days] = j_calc($d, $R);
$t('a rocket is dangerous', $S['S1'][0] === 3 && $S['S1'][2] >= 4 && $S['S1'][1] > .03); $t('a quiet share is calm', $S['S2'][0] === 0 && $S['S2'][1] < .012); $t('two limit days: careful', $S['S3'][0] === 2 && $S['S3'][2] === 2); $t('a steep rise: careful', $S['S4'][0] === 2 && $S['S4'][3] > .35);
$t('most shares are neither', count(array_filter($S, fn($x)=>$x[0] === 3)) === 1 && count($days) === 239);
$P = array_map(fn($b)=>array_slice($b, 0, 203), array_combine(array_keys($R), array_map(fn($s)=>g_load("$d/sh/$s.json"), array_keys($R)))); $q = $mk(); foreach ($P as $s=>$b) g_save("$q/sh/$s.json", $b); [$Z] = j_calc($q, $R); $t('a panic of the whole market makes nobody dangerous', count(array_filter($Z, fn($x, $s)=>$x[0] === 3 && $s !== 'S1', ARRAY_FILTER_USE_BOTH)) === 0);

/* the run: once for every round of prices, a mark once a week */
g_save("$d/mine.json", ['S1'=>['p'=>50,'d'=>'2026-12-01'],'S2'=>['p'=>50,'d'=>'2026-12-01']]); j_run($d, $now); $X = g_load("$d/risk.json"); $L = g_load("$d/risklog.json"); $A = g_load("$d/alerts.json");
$t('saved, with a first mark', $X['of'] === 1000 && count($X['s']) === 40 && count($L['o']) === 1 && $L['o'][0]['s']['S1'] === 3); $t('one alert, for the dangerous share you own', count($A) === 1 && str_contains($A[0]['title'], 'Rocket Mills') && str_contains($A[0]['body'], 'does not say up or down') && !preg_match('/\b(sell now|buy)\b/i', $A[0]['body']));
j_run($d, $now+60); $t('nothing new, nothing done', g_load("$d/risklog.json") === $L && count(g_load("$d/alerts.json")) === 1); $K = g_load("$d/rank.json"); $K['at'] = 2000; g_save("$d/rank.json", $K); j_run($d, $now+3600); $t('new round, same week: no second mark and no second alert', count(g_load("$d/risklog.json")['o']) === 1 && count(g_load("$d/alerts.json")) === 1);
$t('the stop', j_lvl($d, 'S1') === 3 && !j_ok($d, 'S1') && j_ok($d, 'S2') && j_ok($d, 'NONE'));

/* a month later the mark is checked: the rocket fell, the others did not */
$x = strtotime(end($D).' UTC'); $M = []; while (count($M) < 23) { $x += 86400; if (gmdate('N', $x) < 6) $M[] = gmdate('Y-m-d', $x); }
foreach (array_keys($R) as $s) { $b = g_load("$d/sh/$s.json"); $p = end($b)[1]; foreach ($M as $i=>$day) $b[] = [$day, round($s === 'S1' ? $p*(1-.02*$i) : $p*(1+.001*$i), 4), 1e6]; g_save("$d/sh/$s.json", $b); $K['s'][$s]['day'] = end($M); } $K['at'] = 3000; g_save("$d/rank.json", $K); j_run($d, strtotime(end($M).' 14:00 UTC')); $L = g_load("$d/risklog.json");
$t('checked after a month', count($L['r']) === 1 && $L['r'][0]['w'][3] === [1,1,1] && $L['r'][0]['w'][0][1] === 0 && array_sum(array_column($L['r'][0]['w'], 0)) === 40); $t('and a new mark was made', count($L['o']) === 1 && $L['o'][0]['d'] === end($M));
$t('counted from the first price you could buy at', abs(j_low(g_load("$d/sh/S1.json"), end($D))-((1-.02*21)/1-1)) < .001); $t('not before the month is over', j_low(array_slice(g_load("$d/sh/S1.json"), 0, -3), end($D)) === null);

/* what the page and the AI get */
$g = j_page($d); $t('for the page', count($g['s']) === 40 && $g['odd'] === J_ODD && $g['log'][3] === [1,1,1] && count($g['s']['S2']) === 4); $f = j_facts($q = $d, fn($s)=>$s, 'S2'); $t('for the AI', isset($f['dangerous_shares_never_suggest_them'], $f['how_risky_is_this_share']['level']));
/* no buy signal for a dangerous share */
$d = $mk($own); j_run($d, $now); g_save("$d/view.json", ['br'=>.6,'t'=>['S1'=>[.99,3,1,50,1,1],'S2'=>[.95,3,1,50,1,1]],'picks'=>['S1'=>['d'=>'x','p0'=>1],'S2'=>['d'=>'x','p0'=>1]]]); $o = x_find($d, $now, ['day'=>end($D),'br'=>.6,'w'=>.01]); $t('no trend trade in it, but in the calm one', $o && !in_array('S1', array_column($o, 1), true) && in_array('S2', array_column($o, 1), true));
$i = fn($s)=>['s'=>$s,'n'=>$s,'eps'=>50,'dps'=>0,'g'=>[0,.1,.2],'pe'=>[8,20,22],'for'=>'x','against'=>'y','src'=>['a','b'],'at'=>g_iso($now)]; g_save("$d/ideas.json", ['S1'=>$i('S1'),'S2'=>$i('S2')]); g_save("$d/halal.json", ['at'=>g_iso($now),'ok'=>['S1','S2']]); $q = fn($c)=>['c'=>$c,'day'=>end($D),'falling'=>false,'cr'=>5]; g_save("$d/scan.json", ['S1'=>$q(10),'S2'=>$q(10)]); $I = array_column(g_ideas($d, $now), null, 's'); $t('cheap, but dangerous: no idea to buy', $I['S2']['go'] === true && $I['S1']['go'] === false && $I['S1']['ck']['steady'] === false);
$e = sys_get_temp_dir().'/ri'.bin2hex(random_bytes(4)); mkdir($e); $t('nothing there, nothing breaks', j_run($e, $now) === '' && j_page($e) === null && j_facts($e, fn($s)=>$s) === [] && j_ok($e, 'S1'));
echo "$n tests, $bad failed\n";
