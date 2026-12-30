<?php
/* Gold watcher. Runs every 5 minutes from the hosting timer, needs no laptop and no Claude.
   Reads the world gold price, follows the plan's prices and emails when one is reached.
   It never buys, sells or signs in anywhere. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
date_default_timezone_set('UTC');

const PRICE = 'https://api.gold-api.com/price/XAU';
const RUPEE = 'https://open.er-api.com/v6/latest/USD';           // Rates By Exchange Rate API, once a day

function get_json($url) {
  $c = curl_init($url);
  curl_setopt_array($c, [CURLOPT_RETURNTRANSFER=>1, CURLOPT_TIMEOUT=>12, CURLOPT_CONNECTTIMEOUT=>6, CURLOPT_USERAGENT=>'gold-watch/1 (personal)']);
  $b = curl_exec($c); $ok = curl_getinfo($c, CURLINFO_HTTP_CODE) === 200; curl_close($c);
  $j = $ok ? json_decode((string)$b, true) : null;
  return is_array($j) ? $j : null;
}
function send_mail($to, $from, $subject, $body) {                // the return address must match the sender, or Gmail distrusts it
  $id = bin2hex(random_bytes(12)).'@'.substr(strrchr($from, '@'), 1);
  $h = ["From: PSX Brain <$from>", "Reply-To: $from", "Message-ID: <$id>", 'Date: '.date('r'), 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: 8bit'];
  return mail($to, $subject, str_replace("\n", "\r\n", $body), implode("\r\n", $h), '-f'.escapeshellarg($from));
}
function save($f, $x) {                                          // whole file or nothing
  $t = "$f.tmp"; $s = json_encode($x, JSON_PRETTY_PRINT);
  return $s !== false && file_put_contents($t, $s) === strlen($s) && rename($t, $f);
}
function load($f) { $j = is_file($f) ? json_decode((string)file_get_contents($f), true) : null; return is_array($j) ? $j : null; }
function good_state($s) { return $s && isset($s['e200'],$s['close'],$s['day'],$s['last'],$s['sent'],$s['out']) && $s['e200']>500 && $s['e200']<50000 && $s['close']>500; }

function good_plan($P) {
  $t = $P['t'] ?? null;
  return is_array($t) && count($t)===3 && min($t)>500 && max($t)<50000 && $t[0]<=$t[1] && $t[1]<=$t[2]
    && isset($P['email'],$P['from'],$P['seed']['close'],$P['seed']['e200'],$P['seed']['day'],$P['seed']['fx']) && is_array($P['done'] ?? null)
    && ($P['spread'] ?? -1)>=0 && $P['spread']<.2 && ($P['prem'] ?? 0)>=.9 && $P['prem']<1.3 && ($P['street'] ?? 0)>=.9 && $P['street']<1.3;
}
function weekdays($a, $b) {                                      // weekdays after a, up to b
  $n = 0; for ($d = strtotime($a)+86400; $d <= strtotime($b); $d += 86400) if (date('N',$d) < 6) $n++;
  return $n;
}
function is_open($t) {                                           // world gold trades Sunday 23:00 to Friday 22:00 UTC
  $d = (int)date('N',$t); $h = (int)date('G',$t);
  if ($d===6 || ($d===7 && $h<23) || ($d===5 && $h>=22)) return false;
  return $h !== 22;
}
function levels($P) {
  $fair = round($P['t'][1]*(1-$P['spread'])/1.16);
  return [$fair, round($fair*.93), round($fair*.86)];
}
function rs($usd, $S, $P, $k='prem') { return 'Rs '.number_format(round($usd*.375*$S['fx']*$P[$k], -2)); }

function queue(&$S, $id, $subject, $lines, $now) {
  $S['out'][] = ['id'=>$id, 'subject'=>$subject, 'body'=>implode("\n\n", $lines), 'at'=>$now, 'try'=>0];
  $S['new'][] = [$id, $subject, implode(' ', $lines), $now];
}

function run_once($dir, $now, $fetch, $mail, $phone = null) {
  $lock = fopen("$dir/lock", 'c'); if (!$lock || !flock($lock, LOCK_EX|LOCK_NB)) return 'busy';
  $P = load("$dir/plan.json");
  if (good_plan($P)) { if ($P != load("$dir/plan.good.json")) save("$dir/plan.good.json", $P); }
  else { $P = load("$dir/plan.good.json"); if (!good_plan($P)) return 'no plan'; }   // a damaged plan: keep the last good one
  $S = load("$dir/state.json"); $how = '';
  if (!good_state($S)) { $S = load("$dir/state.bak.json"); $how = 'restored '; }
  if (!good_state($S)) { $S = $P['seed'] + ['last'=>null,'wait'=>[],'sent'=>[],'out'=>[],'hits'=>[],'okay'=>$now,'fresh'=>$now,'sick'=>false,'fxday'=>'','hi'=>null,'lo'=>null,'cur'=>'']; $how = 'started '; }

  // ---- rupee rate, once a day
  if ($S['fxday'] !== date('Y-m-d',$now) && ($S['fxtry'] ?? 0) < $now-3600) {
    $S['fxtry'] = $now; $r = $fetch(RUPEE); $v = $r['rates']['PKR'] ?? null;
    if (is_numeric($v) && $v>200 && $v<600 && abs($v/$S['fx']-1)<=.04) { $S['fx'] = round((float)$v,2); $S['fxday'] = date('Y-m-d',$now); }
  }

  if (isset($P['fx'],$P['fxat']) && $P['fxat'] > $now-4*86400 && $P['fx']>200 && $P['fx']<600) $S['fx'] = (float)$P['fx'];   // the same rupee rate as the study, so every price matches
  $R = load("$dir/rupee.json"); if (!empty($R['fxat']) && $R['fxat'] > ($P['fxat'] ?? 0) && $R['fxat'] > $now-4*86400) $S['fx'] = (float)$R['fx'];   // unless two sources agree that the rupee jumped since

  // ---- gold price
  $j = $fetch(PRICE); $p = $j['price'] ?? null; $at = isset($j['updatedAt']) ? strtotime((string)$j['updatedAt']) : false; $res = 'no price';
  if (is_numeric($p) && $p>500 && $p<50000 && $at && ($j['symbol'] ?? '')==='XAU' && ($j['currency'] ?? 'USD')==='USD') {
    $p = (float)$p; $S['okay'] = $now; $res = 'old price';
    if ($now-$at <= 1200 && $at <= $now+600 && is_open($at)) {
      $S['fresh'] = $now; $L = $S['last']; $gap = $L ? $now-$L['t'] : 0; $room = $gap>1800 || !$L ? .06 : .015;
      $ref = $L['p'] ?? $S['close']; $take = abs($p/$ref-1) <= $room;
      if (!$take) {                                              // a sudden jump must repeat three times
        $S['wait'] = array_values(array_filter($S['wait'], fn($w)=>abs($w/$p-1)<=.01)); $S['wait'][] = $p; $take = count($S['wait'])>=3;
      }
      $res = $take ? 'ok' : 'waiting for a jump to repeat';
      if ($take) { $S['wait'] = []; $res = follow($S, $P, $p, $now); }
    }
  }

  // ---- is the watcher itself healthy
  $down = $now-$S['okay'] > 6*3600; $stuck = is_open($now) && $now-$S['fresh'] > 108*3600;
  if (($down || $stuck) && !$S['sick']) { $S['sick'] = true;
    queue($S,'sick','Gold watcher: no price is coming in', ['The watcher has had no good gold price since '.date('j M, H:i', ($down ? $S['okay'] : $S['fresh'])+18000).' Pakistan time. It keeps trying every 5 minutes.','Until it is back, rely on the evening study and your dealer.'], $now); }
  elseif ($S['sick'] && !$down && !$stuck && $res[0]==='o') { $S['sick'] = false; queue($S,'well','Gold watcher: working again',['Gold prices are coming in again. Gold is '.rs($S['last']['p'],$S,$P).' a tola.'],$now); }

  // ---- save first, then post, so a crash can never send twice
  if (!$P['email']) $S['out'] = array_slice($S['out'], -20);
  $post = [];
  foreach ($S['out'] as $i=>$m) if ($P['email'] && $m['try']<=$now) { $post[$i] = $m; $S['out'][$i]['try'] = $now+900; }
  $new = $S['new'] ?? []; $S['new'] = [];
  $S['ran'] = $now; $S['result'] = $how.$res;
  if (!save("$dir/state.json", $S)) return 'could not save';
  if ($new && $phone) $phone($new);
  $done = 0;
  foreach ($post as $i=>$m) if ($mail($P['email'], $P['from'], $m['subject'], $m['body']."\n\nResearch, not personal advice. World price from gold-api.com. Rupee rate: Rates By Exchange Rate API, https://www.exchangerate-api.com")) { unset($S['out'][$i]); $done++; }
  $S['out'] = array_values($S['out']);
  if ($done) save("$dir/state.json", $S);
  if (($S['baktime'] ?? 0) < $now-3600) { $S['baktime'] = $now; save("$dir/state.json",$S); save("$dir/state.bak.json",$S); }
  flock($lock, LOCK_UN); return $S['result'];
}

function follow(&$S, $P, $p, $now) {                             // one good price
  $today = date('Y-m-d',$now); $L = levels($P);
  if ($S['cur'] !== $today) {                                    // the last trading day is complete
    if ($S['cur'] && $S['last'] && date('N',strtotime($S['cur']))<6 && $S['cur']>$S['day']) day_end($S, $P, $L, $now);
    $S['cur'] = $today; $S['hi'] = $S['lo'] = $p;
  }
  $S['hi'] = max($S['hi'],$p); $S['lo'] = min($S['lo'],$p); $S['last'] = ['p'=>$p,'t'=>$now];
  if (abs($p/$S['close']-1) > .08) {                             // over 8% from the last close: no signal on it, the brain reports the move itself
    if (($S['odd'] ?? '') !== $today) { $S['odd'] = $today; $S['hits'] = []; }
    return 'ok, unusual move';
  }
  $sure = fn()=>!isset($GLOBALS['CHECK']) || $GLOBALS['CHECK']($p);  // a second, separate price source must agree before any alert
  $names = ['first','second','third'];
  foreach ($L as $i=>$x) {
    $id = 'buy'.($i+1);
    if (in_array($i, $P['done'], true)) continue;
    if ($p <= $x) {                                              // three readings in a row
      $S['hits'][$id] = ($S['hits'][$id] ?? 0)+1;
      if ($S['hits'][$id]>=3 && empty($S['sent'][$id]) && $sure()) { $S['sent'][$id] = $now;
        queue($S,$id,"Gold reached your {$names[$i]} buy price: ".rs($p,$S,$P), [
          "Gold is ".rs($p,$S,$P)." a tola. Your {$names[$i]} buy price is ".rs($x,$S,$P).'.',
          'At a Karachi dealer that is about '.rs($p,$S,$P,'street').'. Pay up to about '.rs($x,$S,$P,'street').' for plain 24 karat gold, with full payment and delivery on the spot.',
          'The plan: put in one of your three parts, and hold 3 to 5 years. '.($i<2 ? 'Keep the next part for '.rs($L[$i+1],$S,$P).'.' : 'This is the last part.'),
          'Medium risk. It can fall further after you buy.'], $now); }
    } else {
      $S['hits'][$id] = 0; if ($p > $x*1.03 && !empty($S['sent'][$id]) && $now-$S['sent'][$id] > 7*86400) unset($S['sent'][$id]);
      $nr = "near$id";                                           // a chance to get ready, once per approach
      if ($p <= $x*1.01 && empty($S['sent'][$nr]) && empty($S['sent'][$id])) { $S['hits'][$nr] = ($S['hits'][$nr] ?? 0)+1;
        if ($S['hits'][$nr] >= 3 && $sure()) { $S['sent'][$nr] = $now;
          queue($S,$nr,"Get ready: gold is 1% from your {$names[$i]} buy price", [
            'Gold is '.rs($p,$S,$P)." a tola. Your {$names[$i]} buy price is ".rs($x,$S,$P).', about '.rs($x,$S,$P,'street').' at a Karachi dealer.',
            'Do not buy yet. Ask two dealers for today\'s 24 karat price so you are ready if it gets there.'], $now); }
      } elseif ($p > $x*1.01) { $S['hits'][$nr] = 0; if ($p > $x*1.03 && !empty($S['sent'][$nr]) && $now-$S['sent'][$nr] > 7*86400) unset($S['sent'][$nr]); }
    }
  }
  if (!empty($P['paid'])) {                                      // what was really paid, in rupees a tola at the dealer
    if (($S['paid'] ?? null) !== $P['paid']) { $S['paid'] = $P['paid']; unset($S['sent']['half'], $S['sent']['rest'], $S['hits']['half']); }
    $x = $P['paid']*1.2/(.375*$S['fx']*$P['street']);
    if ($p >= $x) { $S['hits']['half'] = ($S['hits']['half'] ?? 0)+1;
      if ($S['hits']['half']>=3 && empty($S['sent']['half']) && $sure()) { $S['sent']['half'] = $now;
        queue($S,'half','Gold is 20% above what you paid: sell half',['Karachi dealers are at about '.rs($p,$S,$P,'street').' a tola, 20% or more above the Rs '.number_format($P['paid']).' you paid.','The plan: sell half now. Keep the rest until gold closes 5% under its 200-day average.'],$now); }
    } else $S['hits']['half'] = 0;
  }
  return 'ok';
}

function day_end(&$S, $P, $L, $now) {                            // same average as the main engine
  $k = weekdays($S['day'],$S['cur']); $c = $S['last']['p'];
  $S['e200'] += ($c-$S['e200'])*(1-pow(1-2/201,$k)); $S['close'] = $c; $S['day'] = $S['cur'];
  $S['days'][] = [$S['cur'], round($S['hi'],2), round($S['lo'],2), round($c,2)]; $S['days'] = array_slice($S['days'], -400);
  $left = array_diff([0,1,2], $P['done']);
  if ($left && $c > $S['e200'] && empty($S['sent']['strong'])) { $S['sent']['strong'] = $now;
    queue($S,'strong','Gold closed above its 200-day average',['Gold closed at '.rs($c,$S,$P).' a tola, above its 200-day average of '.rs($S['e200'],$S,$P).'.','The plan: buy whatever parts are left now, and hold 3 to 5 years.','Medium risk. It can fall back after you buy.'],$now); }
  if ($c < $S['e200']*.97) unset($S['sent']['strong']);
  if (!empty($P['paid']) && !empty($S['sent']['half']) && empty($S['sent']['rest']) && $c < $S['e200']*.95) { $S['sent']['rest'] = $now;
    queue($S,'rest','Gold closed 5% under its 200-day average: sell the rest',['Gold closed at '.rs($c,$S,$P).' a tola.','The plan: sell the half you kept.'],$now); }
}

if (realpath($argv[0]) === __FILE__) {
  $dir = $argv[1] ?? __DIR__.'/gold-watch-data'; $now = time();
  if (!is_dir($dir)) mkdir($dir, 0700, true);
  $one = fopen("$dir/run.lock", 'c'); if (!$one || !flock($one, LOCK_EX|LOCK_NB)) { echo "busy\n"; exit; }   // it runs every minute, never twice at once
  $more = is_file(__DIR__.'/gold-lib.php'); $say = [];
  if ($more) { define('GOLD', 1); require __DIR__.'/gold-lib.php'; foreach (['gold-feed.php','gold-shares.php','gold-news.php','gold-brain.php','gold-markets.php','gold-learn.php','gold-scout.php','gold-desk.php','gold-trade.php','gold-local.php','gold-chart.php','gold-candle.php','gold-swing.php','gold-co.php','gold-vol.php','gold-risk.php','gold-mind.php','gold-past.php','gold-link.php','gold-keep.php','gold-board.php','gold-big.php','gold-team.php','gold-psx.php'] as $z) if (is_file(__DIR__."/$z")) require __DIR__."/$z"; }
  $safe = function ($f) use (&$say) { try { $r = $f(); if ($r) $say[] = is_string($r) ? $r : 'told'; } catch (Throwable $e) { $say[] = 'error: '.substr($e->getMessage(), 0, 120).' line '.$e->getLine(); } };
  if ($more && function_exists('b_mend')) $safe(fn()=>b_mend($dir, $now));      // a lost or broken record comes back from the safety copy before anything is read
  if ($more) $safe(fn()=>g_ingest($dir, $now));                  // first the newest study, then the price
  if ($more) $safe(function () use ($dir) { $m = g_load("$dir/mine.json")['GOLD'] ?? []; $v = empty($m['sold']) && !empty($m['p']) ? (float)$m['p'] : null; $P = g_load("$dir/plan.json"); if ($P && ($P['paid'] ?? null) != $v) { $P['paid'] = $v; g_save("$dir/plan.json", $P); } });
  $phone = !$more ? null : function ($new) use ($dir, $now) { try { $m = g_load("$dir/mailed.json"); foreach ($new as [$id,$t,$b,$at]) { $k = gmdate('Ymd-Hi', $at+18000)."-$id"; $m[] = $k; g_alert($dir, $k, $id === 'well' ? 'note' : ($id === 'sick' || str_starts_with($id, 'near') ? 'big' : 'action'), $t, $b, g_iso($at)); } g_save("$dir/mailed.json", $m); } catch (Throwable $e) {} };
  if ($more && function_exists('b_agree')) $GLOBALS['CHECK'] = fn($p)=>b_agree($dir, $now, 'b_get', $p);
  $read = $more && function_exists('c_gold') ? function ($u) use ($dir, $now) { $j = get_json($u); if ($u !== PRICE) return $j; try { return c_gold($j, $dir, $now); } catch (Throwable $e) { return $j; } } : 'get_json';   // a second source takes over if the first one stops
  array_unshift($say, run_once($dir, $now, $read, 'send_mail', $phone));
  if ($more) { $S = load("$dir/state.json");
    if (function_exists('f_run')) $safe(fn()=>f_run($dir, $now));
    if (function_exists('n_run')) $safe(fn()=>n_run($dir, $now));
    $safe(function () use ($dir, $now) { return g_shares($dir, $now) ? 'share alert' : ''; });
    $safe(function () use ($dir, $now) {                         // the watcher also watches the evening study
      $b = g_load("$dir/brain.json"); if (!$b || (int)gmdate('G', $now+18000) < 20) return ''; $d = $b['brain']['date'];
      if (g_wd($d, g_pk($now)) < 2) return ''; if (!g_alert($dir, "late-$d", 'action', 'The evening study has stopped arriving', 'The last one is from '.gmdate('j M', strtotime($d)).'. Gold is still watched every minute, but do not buy or sell shares from old levels. Ask Claude to check it.', g_iso($now))) return ''; return 'study is late'; });
    if (function_exists('k_run')) $safe(fn()=>k_run($dir, $now, $S));
    if (function_exists('l_run')) $safe(fn()=>l_run($dir, $now, $S));
    if (function_exists('c_run')) $safe(fn()=>c_run($dir, $now, $S));
    $safe(fn()=>g_inputs($dir, $now, $S));
    if (function_exists('d_run')) $safe(fn()=>d_run($dir, $now, $S));
    if (function_exists('e_run')) $safe(fn()=>e_run($dir, $now, $S));
    if (function_exists('x_run')) $safe(fn()=>x_run($dir, $now));
    if (function_exists('r_run')) $safe(fn()=>r_run($dir, $now));
    if (function_exists('p_run')) $safe(fn()=>p_run($dir, $now));
    if (function_exists('w_run')) $safe(fn()=>w_run($dir, $now));      // candles of 1 hour, 4 hours, a day and a week
    if (function_exists('s_run')) $safe(fn()=>s_run($dir, $now));      // the bigger coin trades of days to weeks
    if (function_exists('j_run')) $safe(fn()=>j_run($dir, $now));      // normally done right after new share prices; this catches a missed round
    if (function_exists('v_run')) $safe(fn()=>v_run($dir, $now));      // how big the next move will be, and the score against a simple guess
    if (function_exists('h_run')) $safe(fn()=>h_run($dir, $now));      // gold since 1971
    if (function_exists('q_run')) $safe(fn()=>q_run($dir, $now));      // which markets move together
    if (function_exists('t_run')) $safe(fn()=>t_run($dir, $now, $S));      // the AI team, where the money goes, and the scores
    if (function_exists('bm_run')) $safe(fn()=>bm_run($dir, $now));      // the odds of big moves and the levels to watch
    if (function_exists('a_run')) $safe(fn()=>a_run($dir, $now, $S));      // the trade board: practice ideas for days, weeks and months
    if (function_exists('ps_run')) $safe(fn()=>ps_run($dir, $now));      // the PSX brain: halal shares only, with its own team
    if (function_exists('b_run')) $safe(fn()=>b_run($dir, $now, $S, g_load("$dir/plan.json"), 'b_get', 'send_mail'));
    if (function_exists('z_run')) $safe(fn()=>z_run($dir, $now, $S));      // the keeper looks after all the others
    $safe(function () use ($dir, $now) { $r = g_push($dir, $now); return $r['sent'] ? 'phone told' : ''; });   // one place sends to the phone, and only what matters
    if (function_exists('g_heal')) $safe(fn()=>g_heal(__DIR__, $dir)); }
  echo implode('; ', $say), "\n";
}
