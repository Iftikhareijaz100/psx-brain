<?php
/* The keeper: looks after every other part, every five minutes. It knows when each part must have worked last, writes down who is late and since when,
   gives a late part a fresh start (it clears the "try again later" of that part, nothing else, at most every three hours and three times a day), and writes down when it is back.
   A missing evening study is said the same evening in the alert list. It does not ring: a ring stays for real chances and big events. It never touches a price, a plan, a signal or a record. */
if (!defined('GOLD')) { http_response_code(404); exit; }
const Z_G = ['price'=>'Prices', 'news'=>'News and money', 'think'=>'Thinking', 'safe'=>'Studies and safety'];
/* the names of gold-scout.php's list, what they are here: [id, group, what stops when it is late] */
const Z_H = ['Gold price'=>['gold','price','Gold alerts wait until it is back'], 'Second gold source'=>['second','price','The first source still works alone'], 'Silver'=>['silver','price','Only the silver page is older'], 'Crypto'=>['coins','price','Coin prices are older'], 'News'=>['news','news','New headlines come later'], 'World news'=>['world','news','World headlines come later'],
  'Market story'=>['story','think','The story of today is the older one'], 'Official gold rate'=>['rate','price','The last official rate is shown'], 'Rupee rate'=>['rupee','price','Prices in rupees use the last rate'], 'US rates and dollar'=>['drivers','news','The view on what moves gold is older'], 'Share prices'=>['shares','price','Share prices are from the day before'], 'Daily look at the coins'=>['swing','think','New coin signals wait'], 'Evening study'=>['study','safe','Share values and new share ideas are older']];

function z_due($now, $h, $m, $late, $week = false) {             // the last time a daily job had to be ready: hour and minute in Pakistan, minutes it may take, only Monday to Friday
  $d = strtotime(g_pk($now).' UTC')-18000; for ($i = 0; $i < 8; $i++) { $t = $d-$i*86400+$h*3600+$m*60; if ($t+$late*60 > $now || ($week && (int)gmdate('N', $t+18000) > 5)) continue; return $t; } return 0;
}
function z_parts($dir, $now, $S) {                               // [id => [group, name, worked last, is it fine, what stops meanwhile]]
  $o = []; $add = function ($id, $g, $n, $t, $ok, $w) use (&$o) { if ($t > 0) $o[$id] = [$g, $n, (int)$t, (bool)$ok, $w]; };
  if (function_exists('c_health')) foreach (c_health($dir, $now, $S) as [$n, $t, $ok]) foreach (Z_H as $k=>[$id, $g, $w]) if (!isset($o[$id]) && str_starts_with($n, $k)) { $add($id, $g, $n, strtotime($t), $ok, $w); break; }
  if (isset($o['study'])) $o['study'][3] = $o['study'][2] >= z_due($now, 17, 41, 150, true)-600;       // the study of the last weekday must be here two and a half hours after its start
  $mo = 0; foreach (g_load("$dir/alerts.json") as $a) if (str_ends_with($a['id'] ?? '', '-morning')) $mo = max($mo, strtotime($a['at'])); $add('morning', 'safe', 'Morning check', $mo, $mo >= z_due($now, 8, 43, 90)-600, 'The night news were not checked twice');
  $c = 0; foreach (g_load("$dir/cd/ask.json") as $k=>$t) if (str_starts_with($k, 'last-BTC') && str_ends_with($k, '-1h')) $c = $t+3600; if (!$c) foreach (g_load("$dir/cd/ask.json") as $k=>$t) if (str_starts_with($k, 'last-') && str_ends_with($k, '-1h')) $c = max($c, $t+3600); $add('candle', 'think', 'Candle reader', $c, $c > $now-3*3600, 'Candles are older');
  $A = g_load("$dir/ai.json"); $K = g_load("$dir/keys.json"); if (!empty($K['gemini']) || !empty($K['groq'])) { $add('ai', 'think', 'AI key', $A['ok'] ?? 0, ($A['ok'] ?? 0) > $now-10*3600, 'Stories and the team wait for free questions'); $W = g_load("$dir/team.json"); $t = max([0]+array_column($W['v'] ?? [], 'at')); $add('team', 'think', 'AI team', $t, $t > $now-14*3600, 'The views of the team are older'); }
  $m = 0; foreach (g_load("$dir/xcalls.json") as $x) if (($x['t1'] ?? $now) < $now-5400) $m = $m ? min($m, $x['t1']) : $x['t1']; $l = 0; foreach (array_slice(g_load("$dir/xrecord.json"), -5) as $x) $l = max($l, strtotime($x['done'] ?? '')); $add('mark', 'think', 'Marking predictions', $m ?: $l, !$m, 'Results come later');
  $F = g_load("$dir/flow.json")['got'] ?? []; if ($F) $add('flow', 'news', 'Money flow of coins', min($F), min($F) > $now-30*3600, 'The money flow is older'); $L = g_load("$dir/links.json")['at'] ?? 0; $add('link', 'think', 'Links between markets', $L, $L > $now-30*3600, 'The links are older'); $P = g_load("$dir/past.json")['got'] ?? 0; $add('past', 'news', 'Gold since 1971', $P, $P > $now-25*86400, 'The long history is older');
  $B = g_load("$dir/board.json"); $t = max(array_column($B['seen'] ?? [], 0) ?: [0]); $add('board', 'think', 'Trade board', $t, $t > $now-30*3600, 'New practice ideas wait'); $t = g_load("$dir/big.json")['at'] ?? 0; $add('big', 'think', 'Big move brain', $t, $t > $now-3600, 'The odds of big moves are older'); $t = g_load("$dir/psx.json")['at'] ?? 0; $add('psx', 'think', 'PSX brain', $t, $t > $now-3600, 'The lists of shares are older');
  $b = 0; foreach (is_dir("$dir/backup") ? scandir("$dir/backup") : [] as $x) if (preg_match('/^\d{4}-\d\d-\d\d$/', $x)) $b = max($b, (int)filemtime("$dir/backup/$x")); $add('copy', 'safe', 'Safety copy', $b, $b > $now-30*3600, 'The newest copy is older'); $X = g_load("$dir/self.json"); $add('page', 'safe', 'This page opens and is locked', $X['at'] ?? 0, empty($X['bad']) && ($X['at'] ?? 0) > $now-8*3600, 'Alerts still come'); return $o;
}
function z_fix($dir, $now, $id) {                                // a fresh start for one part: it may ask again at once. Nothing else is changed
  $un = function ($f, $do) use ($dir) { return is_file("$dir/$f.json") && g_change("$dir/$f.json", $do); };
  return match ($id) { 'drivers'=>$un('drivers', function (&$x) { $x['try'] = 0; }), 'flow'=>$un('flow', function (&$x) { unset($x['ask']); }), 'news'=>$un('news', function (&$x) { $x['ran'] = 0; foreach ($x['feeds'] ?? [] as $k=>$f) unset($x['feeds'][$k]['bad']); }), 'story'=>$un('mind', function (&$x) { unset($x['try']); }), 'candle'=>$un('cd/ask', function (&$x) { foreach ($x as $k=>$v) if (!str_starts_with($k, 'last')) unset($x[$k]); }),
    'team'=>$un('team', function (&$x) use ($now) { unset($x['quiet']); if (isset($x['job']) && $x['job']['at'] < $now-7200) unset($x['job']); }), 'link'=>$un('links', function (&$x) { unset($x['try'], $x['d']); }), 'past'=>$un('past', function (&$x) { unset($x['try']); }), 'page'=>$un('self', function (&$x) { $x['at'] = 0; }), default=>false };
}
function z_run($dir, $now, $S) {
  $K = g_load("$dir/keep.json"); if (($K['at'] ?? 0) > $now-280) return ''; $P = z_parts($dir, $now, $S); if (!$P) return ''; $d = g_pk($now); $K['at'] = $now; $K['from'] ??= $now; $log = function ($id, $what, $x = null) use (&$K, $now) { $K['log'][] = $x === null ? [$now, $id, $what] : [$now, $id, $what, $x]; };
  foreach ($P as $id=>[$g, $n, $t, $ok, $w]) { $L = $K['late'][$id] ?? null;
    if ($ok) { if ($L) { if ($L['said']) { $log($id, 'back', $now-$L['t']); if (function_exists('b_say')) b_say('keep', "$n works again"); } unset($K['late'][$id]); } continue; }
    if (!$L) { $K['late'][$id] = ['t'=>$now, 'said'=>false, 'n'=>0, 'try'=>0]; continue; }            // one bad look is no fault yet
    if (!$L['said'] && $now-$L['t'] >= 900) { $K['late'][$id]['said'] = true; $log($id, 'late'); $K['d'][$d][$id] = 1; if (function_exists('b_say')) b_say('keep', "$n is late"); }
    if ($K['late'][$id]['said']) { $K['d'][$d][$id] = 1; if ($L['try'] < $now-10800 && ($K['tr'][$d][$id] ?? 0) < 3 && z_fix($dir, $now, $id)) { $K['late'][$id]['try'] = $now; $K['late'][$id]['n']++; $K['tr'][$d][$id] = ($K['tr'][$d][$id] ?? 0)+1; $log($id, 'try'); } } }
  foreach (array_keys($K['late'] ?? []) as $id) if (!isset($P[$id])) unset($K['late'][$id]);
  $h = (int)gmdate('G', $now+18000); if ($h >= 20 && isset($P['study']) && !$P['study'][3] && !empty($K['late']['study']['said'])) g_alert($dir, gmdate('Ymd', $now+18000).'-2030-nostudy', 'note', 'Tonight’s study did not arrive', 'Gold, coins, news and all alerts work as always. Only the values of shares and new share ideas are from '.gmdate('j M', $P['study'][2]+18000).'. The study runs again on the next working day.', g_iso($now));
  $K['d'][$d] ??= []; $K['d'] = array_slice($K['d'], -30, null, true); $K['tr'] = array_slice($K['tr'] ?? [], -2, null, true); $K['log'] = array_slice($K['log'] ?? [], -80); $K['ok'] = [count(array_filter($P, fn($x)=>$x[3])), count($P)]; $K['p'] = $P; g_save("$dir/keep.json", $K); return '';
}
function z_page($dir, $now) {
  $K = g_load("$dir/keep.json"); if (empty($K['p'])) return null; $o = []; $nm = fn($id)=>$K['p'][$id][1] ?? $id; foreach ($K['p'] as $id=>[$g, $n, $t, $ok, $w]) $o[] = [$g, $n, $t, $ok, $ok ? '' : $w, $K['late'][$id]['n'] ?? 0];
  $s = []; for ($i = 13; $i >= 0; $i--) { $d = g_pk($now-$i*86400); if ($d >= g_pk($K['from'])) $s[] = [$d, array_map($nm, array_keys($K['d'][$d] ?? []))]; }
  return ['at'=>$K['at'], 'from'=>$K['from'], 'g'=>Z_G, 'p'=>$o, 'ok'=>$K['ok'], 'days'=>$s, 'log'=>array_map(fn($x)=>[$x[0], $nm($x[1])]+array_slice($x, 0, 4), array_slice(array_reverse($K['log'] ?? []), 0, 14))];
}
