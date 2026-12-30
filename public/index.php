<?php
/* PSX Brain, private page. Everything of value lives outside the website folder; this file only checks the password and passes data. */
define('GOLD', 1);
$home = getenv('GOLD_HOME') ?: dirname(__DIR__, 4); $dir = "$home/gold-watch-data"; $local = (bool)getenv('GOLD_HOME');
header('X-Robots-Tag: noindex, nofollow, noarchive'); header('Referrer-Policy: no-referrer'); header('X-Content-Type-Options: nosniff'); header('X-Frame-Options: DENY');
header('Cache-Control: no-store, private, max-age=0'); header('X-LiteSpeed-Cache-Control: no-cache'); header('CDN-Cache-Control: no-store'); header('Strict-Transport-Security: max-age=31536000');
$host = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]);
if (!$local && $host !== 'gold.solarrequests.com') { header('Location: https://gold.solarrequests.com/', true, 302); exit; }
if (!$local && ($_SERVER['HTTPS'] ?? '') !== 'on' && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') !== 'https') { header('Location: https://gold.solarrequests.com/', true, 302); exit; }
if (!@is_file("$home/gold-lib.php")) { http_response_code(503); exit('Setting up.'); }
require "$home/gold-lib.php"; if (is_file("$home/gold-markets.php")) require "$home/gold-markets.php"; if (is_file("$home/gold-local.php")) require_once "$home/gold-local.php"; if (is_file("$home/gold-chart.php")) require_once "$home/gold-chart.php"; if (is_file("$home/gold-candle.php")) require_once "$home/gold-candle.php"; if (is_file("$home/gold-swing.php")) require_once "$home/gold-swing.php"; if (is_file("$home/gold-co.php")) require_once "$home/gold-co.php"; if (is_file("$home/gold-vol.php")) require_once "$home/gold-vol.php"; if (is_file("$home/gold-risk.php")) require_once "$home/gold-risk.php"; foreach (['past','link','keep','board','big','team','psx'] as $f) if (is_file("$home/gold-$f.php")) require_once "$home/gold-$f.php"; $now = time(); $nonce = b64u(random_bytes(16));
header("Content-Security-Policy: default-src 'none'; script-src 'nonce-$nonce'; style-src 'self' 'unsafe-inline'; font-src 'self'; img-src 'self' data:; connect-src 'self'; manifest-src 'self'; worker-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
$ck = $local ? 'gold' : '__Host-gold'; $A = g_load("$dir/auth.json"); $ip = substr(hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '').($A['salt'] ?? '')), 0, 16);
$tok = (string)($_COOKIE[$ck] ?? ''); $sid = $tok !== '' ? hash('sha256', $tok) : ''; $in = $sid && isset($A['pass'], $A['in'][$sid]) && $A['in'][$sid] > $now - 180*86400;

function send($t) { if (strlen($t) > 1200 && str_contains($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') && function_exists('gzencode') && !ini_get('zlib.output_compression')) { header('Content-Encoding: gzip'); header('Vary: Accept-Encoding'); $t = gzencode($t, 6); } echo $t; exit; }   // about a quarter of the size on the way
function out($x, $c = 200) { http_response_code($c); header('Content-Type: application/json; charset=utf-8'); send(json_encode($x, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)); }
function enter($dir, $ck, $now, $local) {                        // a new long-lived sign-in on this device
  $t = b64u(random_bytes(32)); g_change("$dir/auth.json", function (&$x) use ($t,$now) { $x['in'][hash('sha256',$t)] = $now; arsort($x['in']); $x['in'] = array_slice($x['in'], 0, 12, true); $x['bad'] = []; });
  setcookie($ck, $t, ['expires'=>$now+180*86400,'path'=>'/','secure'=>!$local,'httponly'=>true,'samesite'=>'Lax']); header('Location: /', true, 303); exit;
}
function tries($A, $ip, $now) { $m = 0; $all = 0; foreach ($A['bad'] ?? [] as [$i,$t]) if ($t > $now-900) { $all++; if ($i === $ip) $m++; } return $m >= 8 || $all >= 60; }
function miss($dir, $ip, $now) { g_change("$dir/auth.json", function (&$x) use ($ip,$now) { $x['bad'] = array_slice(array_merge(array_values(array_filter($x['bad'] ?? [], fn($b)=>$b[1] > $now-900)), [[$ip,$now]]), -80); }); usleep(400000); }

$a = (string)($_GET['a'] ?? ''); $post = $_SERVER['REQUEST_METHOD'] === 'POST'; $say = '';
if ($post && $a === '') {                                        // the two plain forms: first password, and sign in
  $o = $_SERVER['HTTP_ORIGIN'] ?? ''; if ($o !== '' && $o !== 'null' && strtolower((string)parse_url($o, PHP_URL_HOST)) !== $host) { http_response_code(403); exit; }
  $p = (string)($_POST['password'] ?? '');
  if (tries($A, $ip, $now)) $say = 'Too many tries. Wait 15 minutes, then try again.';
  elseif (isset($_POST['setup'])) {
    $okk = !isset($A['pass']) && isset($A['setup']) && ($A['until'] ?? 0) > $now && hash_equals($A['setup'], hash('sha256', (string)$_POST['setup']));
    if (!$okk) { miss($dir, $ip, $now); $say = 'This setup link has been used or is too old. Ask Claude for a new one.'; }
    elseif (strlen($p) < 10) $say = 'Use at least 10 characters.'; elseif (strlen($p) > 200) $say = 'Use fewer than 200 characters.';
    elseif (!hash_equals($p, (string)($_POST['again'] ?? ''))) $say = 'The two passwords are not the same.';
    else { $h = password_hash($p, PASSWORD_DEFAULT); $done = false;
      g_change("$dir/auth.json", function (&$x) use ($h,&$done) { if (isset($x['pass'])) return false; $x['pass'] = $h; $x['salt'] = b64u(random_bytes(12)); unset($x['setup'],$x['until']); $x['in'] = []; $done = true; });
      if ($done) enter($dir, $ck, $now, $local); }
  } elseif (isset($A['pass']) && strlen($p) <= 200 && password_verify($p, $A['pass'])) enter($dir, $ck, $now, $local);
  else { miss($dir, $ip, $now); $say = 'That password is not right.'; }
}
if ($a !== '') {
  if (!$in) out(['error'=>'signed out'], 401);
  $S = g_load("$dir/state.json"); $last = $S['last'] ?? null;
  if (!$post) {
    if ($a === 'latest') { $x = g_load("$dir/alerts.json"); $N = g_load("$dir/notify.json"); $r = array_values(array_filter($x, fn($z)=>in_array($z['id'], $N['last'] ?? [], true) && ($N['at'] ?? 0) > $now-90000)); if (!$r && $x) { $c = array_values(array_filter($x, fn($z)=>$z['kind'] === 'action')); $r = $c ? [end($c)] : []; } $t = g_load("$dir/ping.json"); if (($t['at'] ?? 0) > $now-120) $r = [['id'=>'test','title'=>'Notifications work','body'=>'Gold is Rs '.g_n(round(($last['p'] ?? 0)*.375*($S['fx'] ?? 0)*(g_load("$dir/plan.json")['prem'] ?? 1), -2)).' a tola. Alerts will look like this.','at'=>g_iso($now)]]; out(['alerts'=>array_slice($r, -3)]); }
    if ($a === 'live') {                                         // small and quick, asked every few seconds while the page is open
      $m = 0; foreach (['brain','alerts','closes','prices','ideas','mine','news','targets','drivers','feed','calls','record','rank','fx','world','scout','week','lessons','events','worth','view','fund','views','mind','judged','cot','keys','wait','eco','xcalls','xtrades','autopsy','local','chart','chart-log','chart-test','co','wild','skill','newslog','risk','risklog','candle','swing-mark','swing-set','team','team-ask','flow','past','links','keep','psx-my','psx-team','psx-news'] as $f) $m = max($m, (int)@filemtime("$dir/$f.json")); $L = g_load("$dir/log.json"); $M = g_load("$dir/moves.json"); $Z = g_load("$dir/pulse.json");
      out(['usd'=>$last['p'] ?? null,'at'=>isset($last['t']) ? gmdate('c',$last['t']) : null,'fx'=>$S['fx'] ?? null,'ran'=>gmdate('c', $S['ran'] ?? 0),'late'=>$now-($S['ran'] ?? 0) > 900,'sick'=>!empty($S['sick']),'stamp'=>$m,'n'=>($L['day'] ?? '') === g_pk($now) ? (object)$L['n'] : (object)[],'ev'=>array_slice(array_reverse($L['ev'] ?? []), 0, 14),'d'=>$M['d'] ?? null,'w'=>$M['w'] ?? null,'second'=>g_load("$dir/second.json") ?: null,'moved'=>$Z['t'] ?? null,'by'=>$Z['by'] ?? null,'sw'=>array_map(fn($z)=>$z[0], g_load("$dir/swing.json")['px'] ?? []) ?: null,'q'=>array_diff_key(g_load("$dir/quotes.json"), ['_try'=>1])]);
    }
    if ($a === 'copy' && function_exists('k_page')) { require_once "$home/gold-desk.php"; header('Content-Disposition: attachment; filename="psx-brain-my-data-'.g_pk($now).'.json"'); out(e_copy($dir, $now)); }
    if ($a === 'share') { $s = (string)($_GET['s'] ?? ''); out(['s'=>$s,'bars'=>function_exists('k_share_bars') ? array_map(fn($z)=>[$z[0],$z[1]], k_share_bars($dir, $s)) : [],'chart'=>function_exists('p_share') ? p_share($dir, $s) : null,'cd'=>function_exists('w_one') ? w_one($dir, $s, $now) : null]); }
    if ($a === 'candles') out(['cd'=>function_exists('w_one') ? w_one($dir, (string)($_GET['s'] ?? ''), $now) : null]);
    if ($a === 'history') { header('Cache-Control: private, max-age=3600'); out(g_load("$dir/history.json")); }
    if ($a === 'all') {
      $F = g_load("$dir/feed.json"); $b = g_load("$dir/brain.json"); $P = g_load("$dir/plan.json"); $m = $P['email'] ?? ''; $v = g_vapid($dir); $sc = g_load("$dir/scan.json"); $id = g_load("$dir/ideas.json"); $nw = g_load("$dir/news.json");
      out(['brain'=>$b['brain'] ?? null,'data'=>$b['data'] ?? null,'alerts'=>array_reverse(g_load("$dir/alerts.json")),'closes'=>(object)g_load("$dir/closes.json"),'journal'=>g_load("$dir/journal.json") ?: null,
        'mine'=>(object)array_filter(g_load("$dir/mine.json"), fn($z)=>empty($z['sold'])),'prices'=>(object)g_load("$dir/prices.json"),'live'=>$last ? ['usd'=>$last['p'],'at'=>gmdate('c', $last['t'])] : null,'fx'=>$S['fx'] ?? null,
        'watch'=>['ran'=>gmdate('c', $S['ran'] ?? 0),'late'=>$now-($S['ran'] ?? 0) > 1800,'sick'=>!empty($S['sick'])],'feed'=>['on'=>!empty($F['key']),'state'=>$F['state'] ?? '','n'=>count($F['last'] ?? []),'paid'=>($F['plan']['day'] ?? 0) >= 1000,'fix'=>$F['fix'] ?? [],'no'=>(object)array_map(fn($z)=>$z[0], $F['no'] ?? []),'ask'=>(object)array_map(fn($t)=>g_pk($t), $F['ask'] ?? [])],
        'ideas'=>g_ideas($dir, $now),'skipped'=>array_values(array_map(fn($z)=>['n'=>$z['n'],'s'=>$z['s'],'skip'=>$z['skip'],'at'=>$z['at']], array_filter($id, fn($z)=>isset($z['skip'])))),'news'=>array_map(fn($z)=>['t'=>$z['t'],'u'=>$z['u'],'src'=>$z['src'],'at'=>gmdate('c',$z['at']),'s'=>$z['s']]+(isset($z['ev']) ? ['ev'=>$z['ev']] : []), array_slice(array_values($nw['items'] ?? []), 0, 120)),'ticks'=>g_load("$dir/ticks.json") ?: null,'drivers'=>g_load("$dir/drivers.json") ?: null,'moves'=>g_load("$dir/moves.json") ?: null,'rupee'=>g_load("$dir/rupee.json") ?: null,'fed'=>g_load("$dir/fed.json")['last'] ?? null,'targets'=>(object)g_load("$dir/targets.json"),'low'=>$S['lo'] ?? null,'high'=>$S['hi'] ?? null,'newsAt'=>isset($nw['ran']) ? gmdate('c', $nw['ran']) : null,'scan'=>['n'=>count($sc),'ok'=>count(array_filter($sc, fn($z)=>!$z['falling'] && $z['cr'] >= 1))],'email'=>$m ? substr($m,0,3).'…'.strstr($m,'@') : '','vapid'=>$v['pub'] ?? '','devices'=>count(g_load("$dir/subs.json")),'mk'=>function_exists('k_page') ? k_page($dir, $now) : null,'chart'=>function_exists('p_page') ? p_page($dir) : null,'co'=>function_exists('y_page') ? y_page($dir) : null,'vol'=>function_exists('v_page') ? v_page($dir) : null,'risk'=>function_exists('j_page') ? j_page($dir) : null,'candle'=>function_exists('w_page') ? w_page($dir) : null,'swing'=>function_exists('s_page') ? s_page($dir, $now) : null,'team'=>function_exists('t_page') ? t_page($dir, $now) : null,'psx'=>function_exists('ps_page') ? ps_page($dir, $now) : null,'past'=>function_exists('h_page') ? h_page($dir) : null,'link'=>function_exists('q_page') ? q_page($dir) : null,'keep'=>function_exists('z_page') ? z_page($dir, $now) : null,'bd'=>function_exists('a_page') ? a_page($dir, $now) : null,'big'=>function_exists('bm_page') ? bm_page($dir) : null,'now'=>gmdate('c', $now)]);
    }
    out(['error'=>'unknown'], 404);
  }
  $o = strtolower((string)parse_url($_SERVER['HTTP_ORIGIN'] ?? '', PHP_URL_HOST)); if (($_SERVER['HTTP_X_GOLD'] ?? '') !== '1' || ($o !== '' && $o !== $host)) out(['error'=>'refused'], 403);
  $j = json_decode((string)file_get_contents('php://input', false, null, 0, 8000), true); if (!is_array($j)) out(['error'=>'bad request'], 400);
  $names = array_merge(['GOLD'], array_column(g_load("$dir/brain.json")['brain']['companies'] ?? [], 's')); $s = (string)($j['s'] ?? ''); $more = array_merge($names, array_keys(g_load("$dir/names.json")));
  $num = fn($z)=>is_numeric($z) && $z > 0 && $z < 1e8;
  switch ($a) {
    case 'own': if (!in_array($s, array_merge($more, ['SILVER'], array_keys(g_load("$dir/ideas.json"))), true) || !$num($j['p'] ?? null) || !g_day($j['d'] ?? '') || g_day($j['d']) > g_pk($now)) out(['error'=>'Check the price and the date.'], 400);
      out(['ok'=>g_change("$dir/mine.json", function (&$x) use ($s,$j,$now,$num) { $q = $num($j['q'] ?? null) ? (float)$j['q'] : null; $p = (float)$j['p']; $d = g_day($j['d']); $o = $x[$s] ?? null;
        if (!empty($j['add']) && $o && empty($o['sold']) && $q && !empty($o['q'])) { $p = round(($o['p']*$o['q']+$p*$q)/($o['q']+$q), 2); $q += $o['q']; $d = min($d, $o['d']); }   // another part bought: average price, first date
        $x[$s] = ['p'=>$p,'d'=>$d,'at'=>g_iso($now)] + ($q ? ['q'=>$q] : []) + (function_exists('r_set') && !in_array($s, ['GOLD','SILVER'], true) ? (isset($j['k']) ? r_set((string)$j['k'], $j['x'] ?? null, $j['g'] ?? null, $d) : array_intersect_key($o ?? [], ['k'=>1,'x'=>1,'g'=>1,'end'=>1])) : []); })]);
    case 'guard': if (!function_exists('r_set') || in_array($s, ['GOLD','SILVER'], true)) out(['error'=>'This part is not installed yet.'], 503);     // change how long you keep a share, and when you sell it
      out(['ok'=>g_change("$dir/mine.json", function (&$x) use ($s,$j,$now) { if (!isset($x[$s]) || !empty($x[$s]['sold'])) return false; $m = array_diff_key($x[$s], ['k'=>1,'x'=>1,'g'=>1,'end'=>1]); $x[$s] = $m+(($j['k'] ?? '') === '' ? [] : r_set((string)$j['k'], $j['x'] ?? null, $j['g'] ?? null, max($m['d'], !empty($j['now']) ? g_pk($now) : ''))); })]);
    case 'target': if (!in_array($s, array_merge($more, ['SILVER','BTC','ETH']), true) || !$num($j['p'] ?? null) || !in_array($j['dir'] ?? '', ['below','above'], true)) out(['error'=>'Check the price.'], 400); if (count(g_load("$dir/targets.json")) >= 20) out(['error'=>'Twenty price alerts is the most.'], 400);
      out(['ok'=>g_change("$dir/targets.json", function (&$x) use ($s,$j,$now) { $x[substr(hash('sha256', $s.$j['dir'].$j['p']), 0, 10)] = ['s'=>$s,'p'=>(float)$j['p'],'dir'=>$j['dir'],'at'=>g_iso($now)]; })]);
    case 'coins': out(['ok'=>g_change("$dir/swing-set.json", function (&$x) use ($j) { if (empty($j['on'])) $x['off'] = 1; else unset($x['off']); })]);      // buy signals for coins on or off
    case 'team': if (!function_exists('t_want')) out(['error'=>'This part is not installed yet.'], 503); if (!in_array($s, $more, true) && !isset(S_C[$s])) out(['error'=>'The team does not know this one.'], 400); $r = t_want($dir, $now, $s); out($r ? ['error'=>$r] : ['ok'=>true], $r ? 429 : 200);
    case 'idea': if (!is_file("$home/gold-idea.php")) out(['error'=>'This part is not installed yet.'], 503); require_once "$home/gold-idea.php"; if (!in_array($s, $more, true) && !isset(S_C[$s])) out(['error'=>'Choose gold, a coin or a halal share.'], 400); $r = i_test($dir, $now, $j); out($r, isset($r['error']) ? 400 : 200);
    case 'untarget': out(['ok'=>g_change("$dir/targets.json", function (&$x) use ($j) { unset($x[(string)($j['id'] ?? '')]); })]);
    case 'psx': if (!function_exists('ps_set')) out(['error'=>'This part is not installed yet.'], 503); $r = ps_set($dir, $now, $j, $more); out($r ? ['error'=>$r] : ['ok'=>true], $r ? 400 : 200);      // the owner's list, a price typed from the broker's app, the evening report
    case 'sold': if (function_exists('ps_sold') && !empty($j['p'])) ps_sold($dir, $now, $s, $j['p']); out(['ok'=>g_change("$dir/mine.json", function (&$x) use ($s,$now) { if (!isset($x[$s])) return false; $x[$s]['sold'] = g_iso($now); })]);
    case 'price': $D = g_load("$dir/brain.json")['data'] ?? []; if ($s === 'GOLD' || !in_array($s, $names, true) || !$num($j['p'] ?? null) || abs($j['p']/$D['read'][$s]['close']-1) > .45) out(['error'=>'This is very far from the last price. Check the number.'], 400);
      out(['ok'=>g_change("$dir/prices.json", function (&$x) use ($s,$j,$now) { $x[$s] = ['p'=>(float)$j['p'],'at'=>g_iso($now),'by'=>'you']; })]);
    case 'key': $k = trim((string)($j['key'] ?? '')); if ($k === '') out(['ok'=>g_save("$dir/feed.json", ['off'=>1])]); if (!preg_match('/^[A-Za-z0-9._-]{10,80}$/', $k)) out(['error'=>'That does not look like an EODHD key.'], 400);
      out(['ok'=>g_save("$dir/feed.json", ['key'=>$k,'state'=>'Key saved. The first prices arrive in a minute.'])]);
    case 'ai': $w = ($j['who'] ?? '') === 'groq' ? 'groq' : 'gemini'; $k = trim((string)($j['key'] ?? '')); if ($k === '') out(['ok'=>g_change("$dir/keys.json", function (&$x) use ($w) { unset($x[$w]); })]);     // the free AI key: tried once before it is kept
      if (!preg_match('/^[A-Za-z0-9._-]{20,220}$/', $k)) out(['error'=>'That does not look like a key. Copy it again from the page.'], 400); if (!function_exists('m_llm') && is_file("$home/gold-mind.php")) require "$home/gold-mind.php"; if (!function_exists('m_llm')) out(['error'=>'This part is not installed yet.'], 503);
      if (!function_exists('b_say')) { function b_say($a, $b) {} } $old = g_load("$dir/keys.json"); g_change("$dir/keys.json", function (&$x) use ($w,$k) { $x = [$w=>$k]; }); g_change("$dir/ai.json", function (&$x) { unset($x['rest']); }); [$t] = m_llm($dir, $now, 'Answer with one word.', 'Say: ready', false, 'm_http', 20); $er = g_load("$dir/ai.json")['err'] ?? '';
      $bad = $t === '' && str_contains($er, 'not accepted'); g_change("$dir/keys.json", function (&$x) use ($old,$w,$k,$bad) { $x = $bad ? $old : [$w=>$k]+$old; }); if ($bad) g_change("$dir/ai.json", function (&$x) { unset($x['rest']); }); if ($bad) out(['error'=>$er], 400); g_change("$dir/mind.json", function (&$x) { unset($x['try']); }); out(['ok'=>true,'ready'=>$t !== '','say'=>$t !== '' ? 'It works. The first story comes in a minute' : 'Saved, but the AI did not answer yet. It tries again by itself']);
    case 'sbp': $k = trim((string)($j['key'] ?? '')); if ($k !== '' && !preg_match('/^[A-Za-z0-9._-]{16,120}$/', $k)) out(['error'=>'That does not look like a State Bank key. Copy it again from the page.'], 400); g_change("$dir/eco.json", function (&$x) { unset($x['next'], $x['err']); });
      out(['ok'=>g_change("$dir/keys.json", function (&$x) use ($k) { unset($x['sbp']); if ($k !== '') $x['sbp'] = $k; })]);
    case 'back': if (!is_file("$home/gold-desk.php")) out(['error'=>'This part is not installed yet.'], 503); require_once "$home/gold-desk.php"; [$n, $t] = e_back($dir, $now, $j); if (!$n && !$t) out(['error'=>'There is nothing in this file that can be put back.'], 400); out(['ok'=>true,'n'=>$n,'t'=>$t]);
    case 'others': out(['ok'=>g_change("$dir/auth.json", function (&$x) use ($sid) { $x['in'] = array_intersect_key($x['in'] ?? [], [$sid=>1]); })]);
    case 'ask': @set_time_limit(90); foreach (['gold-shares','gold-learn','gold-scout','gold-desk','gold-trade','gold-local','gold-mind'] as $f) if (is_file("$home/$f.php") && !in_array("$home/$f.php", get_included_files(), true)) require_once "$home/$f.php"; if (!function_exists('m_ask')) out(['error'=>'This part is not installed yet.'], 503); if (!function_exists('b_say')) { function b_say($a, $b) {} }
      $r = m_ask($dir, $now, $S, (string)($j['q'] ?? ''), $s, 'm_http', $j['prev'] ?? null); out($r, isset($r['error']) ? 400 : 200);
    case 'sub': if (!g_push_ok($j['u'] ?? '')) out(['error'=>'This browser cannot get notifications.'], 400); $id = substr(hash('sha256', $j['u']), 0, 24);
      g_change("$dir/subs.json", function (&$x) use ($id,$j,$now) { $x[$id] = ['u'=>$j['u'],'at'=>$now]; uasort($x, fn($p,$q)=>$q['at'] <=> $p['at']); $x = array_slice($x, 0, 10, true); }); out(['ok'=>true,'id'=>$id]);
    case 'unsub': $id = substr(hash('sha256', (string)($j['u'] ?? '')), 0, 24); out(['ok'=>g_change("$dir/subs.json", function (&$x) use ($id) { unset($x[$id]); })]);
    case 'test': $id = substr(hash('sha256', (string)($j['u'] ?? '')), 0, 24); if ($now-(g_load("$dir/ping.json")['at'] ?? 0) < 10) out(['error'=>'Wait a few seconds.'], 429); g_save("$dir/ping.json", ['at'=>$now]); out(g_push($dir, $now, 'g_post', $id));
    case 'leave': g_change("$dir/auth.json", function (&$x) use ($sid) { unset($x['in'][$sid]); }); setcookie($ck, '', ['expires'=>1,'path'=>'/','secure'=>!$local,'httponly'=>true,'samesite'=>'Lax']); out(['ok'=>true]);
  }
  out(['error'=>'unknown'], 404);
}
header('Content-Type: text/html; charset=utf-8');
if ($in) { $t = (string)@file_get_contents("$dir/app.html"); if ($t === '') { http_response_code(503); exit('Setting up.'); } foreach ([2,3,4,5,8,9,11,12,13,10,6,7] as $z) $t .= (string)@file_get_contents("$dir/app$z.html"); send(str_replace('__NONCE__', $nonce, $t)); }
$set = (string)($_GET['setup'] ?? $_POST['setup'] ?? ''); $first = $set !== '' && !isset($A['pass']); $e = fn($z)=>htmlspecialchars($z, ENT_QUOTES);
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>PSX Brain</title><link rel="icon" href="/icon-192.png"><link rel="apple-touch-icon" href="/icon-192.png"><link rel="manifest" href="/app.webmanifest"><meta name="theme-color" content="#ffc72c">
<style>
@font-face{font-family:Archivo;src:url(/font.woff2) format("woff2");font-weight:100 900;font-stretch:62% 125%;font-display:swap}
*{box-sizing:border-box}html,body{height:100%}body{margin:0;background:#ffc72c;color:#000;font:17px/1.5 Archivo,"Segoe UI",system-ui,sans-serif;display:grid;align-content:center;padding:24px}
main{width:100%;max-width:400px;margin:auto}h1{font-size:44px;line-height:1;font-weight:700;font-stretch:118%;letter-spacing:-.02em;margin:0 0 10px}p{margin:0 0 22px}label{display:block;font-weight:600;margin-bottom:14px}
input{display:block;width:100%;min-height:50px;font:inherit;font-size:17px;padding:0 12px;border:2px solid #000;background:#fff;color:#000;border-radius:4px;margin-top:5px}button{font:inherit;font-weight:650;width:100%;min-height:52px;border:0;border-radius:4px;background:#000;color:#fff;cursor:pointer;margin-top:6px}
:focus-visible{outline:3px solid #000;outline-offset:3px}.bad{background:#d3132a;color:#fff;padding:10px 14px;border-radius:4px;font-weight:600}
</style></head><body><main><h1>PSX Brain</h1>
<?php if ($say) echo '<p class="bad" role="alert">'.$e($say).'</p>';
if ($first) { ?><p>Choose a password for your private page. Use one that you do not use anywhere else.</p><form method="post" action="/"><input type="hidden" name="setup" value="<?= $e($set) ?>"><label>New password, at least 10 characters<input type="password" name="password" autocomplete="new-password" minlength="10" maxlength="200" required autofocus></label><label>The same password again<input type="password" name="again" autocomplete="new-password" minlength="10" maxlength="200" required></label><button>Save and open</button></form>
<?php } elseif (isset($A['pass'])) { ?><script nonce="<?= $nonce ?>">try{localStorage.removeItem('c-all')}catch(e){}</script><p>This page is private.</p><form method="post" action="/"><label>Password<input type="password" name="password" autocomplete="current-password" maxlength="200" required autofocus></label><button>Open</button></form>
<?php } else { ?><p>This page is private and not set up yet. Open it once with the setup link.</p><?php } ?>
</main></body></html>
