<?php
/* The trade brain for bigger trades of days to weeks in coins. Three plans, tested on all 570 coins that traded against the dollar from 2017 to 2026, dead ones too (research/finder.py):
   STRONG MONTH: Bitcoin or Ethereum rose more than 20% in 30 days, stands above its 50-day average, and Bitcoin is above its 100-day average.
   CRASH WEEK: one of the 10 most traded coins fell more than 25% in 7 days, and at least half of the 30 biggest fell more than 20%. A coin that crashes alone won only 50 of 100, so it is left alone.
   BREAKOUT: one of the 10 most traded coins closed above its highest price of 20 days with at least twice its usual money traded, and Bitcoin is above its 100-day average.
   The day ends at 0:00 UTC, 5 in the morning in Pakistan. Buying 4 to 12 hours later worked as well as buying at once, so the owner has until 5 in the afternoon.
   Every signal is followed twice with pretend money: bought and paid in full (spot), and with futures at 2x. The futures side is practice only and never makes a signal.
   It never places a trade and never says how much money to use. */
if (!defined('GOLD')) { http_response_code(404); exit; }
/* stop, tgt: how many usual days away; old, new: the test until June 2022 and after it [trades, won, average, a usual win, a usual loss], after costs, bought four hours after the day began, as a person can. The first plan counts first */
const S_P = ['strong'=>['n'=>'Strong month', 'stop'=>3, 'tgt'=>3, 'days'=>30, 'old'=>[68, .69, .060, .15, -.16], 'new'=>[36, .69, .047, .11, -.08]],
  'crash'=>['n'=>'Crash week', 'stop'=>4, 'tgt'=>1.5, 'days'=>15, 'old'=>[105, .74, .074, .14, -.11], 'new'=>[31, .77, .081, .11, -.08]],
  'break'=>['n'=>'Breakout', 'stop'=>4, 'tgt'=>1.5, 'days'=>15, 'old'=>[144, .67, .024, .10, -.17], 'new'=>[164, .74, .027, .07, -.10]]];
const S_MAX = 4; const S_COST = .004; const S_FEE = .0015; const S_LEV = 2; const S_UP = .2; const S_FALL = -.25; const S_TOP = 10; const S_BIG = 30; const S_HALF = .5; const S_DROP = -.2; const S_VOL = 2; const S_STILL = .004;      // a coin that hardly moves is money, not a coin
/* coins that may be bought */
const S_C = ['BTC'=>'Bitcoin','ETH'=>'Ethereum','SOL'=>'Solana','XRP'=>'XRP','BNB'=>'BNB','ADA'=>'Cardano','TRX'=>'Tron','AVAX'=>'Avalanche','LINK'=>'Chainlink','DOT'=>'Polkadot','LTC'=>'Litecoin','BCH'=>'Bitcoin Cash','XLM'=>'Stellar','SUI'=>'Sui','HBAR'=>'Hedera','TON'=>'Toncoin','NEAR'=>'NEAR Protocol','ICP'=>'Internet Computer','ETC'=>'Ethereum Classic','FIL'=>'Filecoin','ATOM'=>'Cosmos','ALGO'=>'Algorand','ZEC'=>'Zcash','APT'=>'Aptos','ARB'=>'Arbitrum','OP'=>'Optimism','TAO'=>'Bittensor','RENDER'=>'Render','INJ'=>'Injective','VET'=>'VeChain','FET'=>'Fetch.ai'];
/* coins that count when the biggest are chosen, but are never bought: jokes, and coins that live from lending with interest or from betting */
const S_X = ['DOGE'=>['Dogecoin','a joke coin'],'SHIB'=>['Shiba Inu','a joke coin'],'PEPE'=>['Pepe','a joke coin'],'WIF'=>['dogwifhat','a joke coin'],'BONK'=>['Bonk','a joke coin'],'FLOKI'=>['Floki','a joke coin'],'TRUMP'=>['Trump coin','a joke coin'],'PENGU'=>['Pudgy Penguins','a joke coin'],'PUMP'=>['Pump.fun','it lives from joke coins'],
  'AAVE'=>['Aave','it lives from lending with interest'],'ENA'=>['Ethena','it lives from interest'],'ONDO'=>['Ondo','it lives from interest'],'HYPE'=>['Hyperliquid','it lives from futures bets'],'UNI'=>['Uniswap','not checked for halal'],'WLD'=>['Worldcoin','not checked for halal'],'CRV'=>['Curve','it lives from lending with interest']];
const S_NO = ['USDC','FDUSD','TUSD','USDP','DAI','USD1','EUR','EURI','AEUR','PAXG','XAUT','WBTC','WBETH','BUSD','USDE','RLUSD','XUSD','BFUSD','U','USDS','PYUSD','GBP','TRY','BRL','BNSOL','BTTC','LUNC','USTC','RWUSD'];      // money, gold and wrapped coins are no coins of their own
const S_BAD = '/\b(bankrupt\w*|insolven\w*|de-?peg\w*|outage|delist\w*|rug ?pull|ponzi|51% attack)\b|\bhalt(s|ed)\b.{0,30}\b(trading|withdrawals?|deposits?|network|chain|blockchain|blocks?)\b|\b(trading|withdrawals?|deposits?|network|chain|blockchain)\b.{0,30}\bhalted\b/i';      // the coin itself is in trouble: no buy for five days
const S_HACK = '/\b(hack(ed|ers?)?|exploit(ed)?|drain(ed|s)?|stolen|theft|breach|fraud)\b/i';      // written nearly every week about somebody who uses the coin: only a warning

/* ---------- daily candles ----------
   first choice: Binance's open market data, the same source as in the test. If it does not answer, Kraken. The two are never mixed */
function s_off($dir) { return !empty(g_load("$dir/swing-set.json")['off']); }
function s_name($s) { return S_C[$s] ?? S_X[$s][0] ?? $s; }
function s_list($W) { return array_merge(array_keys(S_C), array_keys(S_X), $W['extra'] ?? []); }
function s_kr($s) { return (['BTC'=>'XBT','DOGE'=>'XDG'][$s] ?? $s).'USD'; }
function s_r($x) { return (float)sprintf('%.7g', $x); }      // seven digits that count: a coin can cost 0.0000039 dollars
function s_d($x) { return '$'.number_format($x, $x >= 1000 ? 0 : ($x >= 1 ? 2 : ($x >= .01 ? 4 : 7))); }
function s_day($now) { return intdiv($now, 86400)*86400; }         // the start of this day, UTC
function s_rows($j, $src, $now) {                                 // [day, open, high, low, close, money traded], only finished days
  if ($src === 'k') { $j = $j['result'] ?? []; unset($j['last']); $j = is_array($j) ? reset($j) : []; } $o = [];
  foreach (is_array($j) ? $j : [] as $x) { if (!is_array($x) || count($x) < 7) continue; $t = (int)($src === 'k' ? $x[0] : $x[0]/1000); [$a, $h, $l, $c] = [(float)$x[1], (float)$x[2], (float)$x[3], (float)$x[4]]; $v = $src === 'k' ? (float)$x[5]*(float)$x[6] : (float)($x[7] ?? 0);
    if ($t%86400 || $t+86400 > $now || min($a, $h, $l, $c) <= 0 || $h < max($a, $c)*(1-1e-9) || $l > min($a, $c)*(1+1e-9)) continue; $o[$t] = [$t, s_r($a), s_r($h), s_r($l), s_r($c), round($v)]; }
  return $o;
}
function s_get($dir, $now, $get, &$W) {
  if ($now < s_day($now)+60) return 0; if (!is_dir("$dir/sw")) @mkdir("$dir/sw", 0700); $y = s_day($now)-86400; $src = $W['src'] ?? 'b'; $q = $n = 0;
  if (($W['pv'] ?? 0) < 2) { $W['pv'] = 2; $W['last'] = $W['ask'] = $W['fs'] = []; }      // the first version cut very small prices to zero: load everything once more
  if ($src === 'k' && $now >= $y+86400+13*3600 && ($W['back'] ?? 0) < $now-20*3600) { $W['back'] = $now; if (s_rows(b_json($get, 'https://data-api.binance.vision/api/v3/klines?symbol=BTCUSDT&interval=1d&limit=3'), 'b', $now)) { $W['src'] = $src = 'b'; $W['dead'] = 0; $W['last'] = $W['ask'] = $W['no'] = $W['miss'] = []; b_say('check', 'The first source of coin prices works again'); } }      // once a day, after the signals of the day
  foreach (s_list($W) as $s) { if ($q >= 4) break; if (($W['last'][$s] ?? 0) >= $y || ($W['ask'][$s] ?? 0) > $now-600 || ($W['no'][$s] ?? 0) > $now) continue; $W['ask'][$s] = $now; $q++;
    $f = "$dir/sw/$s.json"; $have = ($W['fs'][$s] ?? '') === $src ? array_column(g_load($f), null, 0) : []; $k = $have ? min(1000, intdiv($y-max(array_keys($have)), 86400)+3) : 1000;
    $o = s_rows(b_json($get, $src === 'k' ? 'https://api.kraken.com/0/public/OHLC?pair='.s_kr($s).'&interval=1440' : "https://data-api.binance.vision/api/v3/klines?symbol={$s}USDT&interval=1d&limit=$k"), $src, $now);
    if (!$o) { $W['miss'][$s] = ($W['miss'][$s] ?? 0)+1; if ($W['miss'][$s] >= 3) { $W['no'][$s] = $now+($have ? 3600 : 7*86400); $W['miss'][$s] = 0; } $W['dead'] = ($W['dead'] ?? 0)+1; continue; }      // a coin that was here yesterday is tried again after an hour: the line may be down
    $W['dead'] = 0; unset($W['miss'][$s]); $o += $have; ksort($o); $o = array_slice(array_values($o), -1000); g_save($f, $o); $W['fs'][$s] = $src; $W['last'][$s] = $e = end($o)[0]; $n++; if ($e < $y-4*86400) $W['no'][$s] = $now+7*86400; }      // a coin that is not traded there any more is put aside for a week
  if (($W['dead'] ?? 0) >= 6 && $now >= $y+86400+1800 && !array_filter($W['last'] ?? [], fn($x)=>$x >= $y)) {      // a few coins that it does not have are no reason to leave a source
    $W['src'] = $src === 'k' ? 'b' : 'k'; $W['back'] = $now; $W['dead'] = 0; $W['last'] = $W['ask'] = $W['no'] = $W['miss'] = []; b_say('check', 'The coin prices did not arrive, so the trade brain changed to its second source'); }
  return $n;
}
function s_more($now, $get, &$W) {                                // once a week: is there a new big coin that this list does not know? It counts among the biggest, but nobody has checked it, so it is never bought
  if (($W['src'] ?? 'b') !== 'b' || ($W['more'] ?? 0) > $now-7*86400 || empty($W['last'])) return; $W['more'] = $now; $o = []; foreach (b_json($get, 'https://data-api.binance.vision/api/v3/ticker/24hr?type=MINI') as $x) if (is_array($x) && preg_match('/^([A-Z0-9]{1,12})USDT$/', (string)($x['symbol'] ?? ''), $m) && !in_array($m[1], S_NO, true)) $o[$m[1]] = (float)($x['quoteVolume'] ?? 0);
  if (count($o) < 50) return; arsort($o); $W['extra'] = array_values(array_slice(array_filter(array_keys(array_slice($o, 0, 30, true)), fn($s)=>!isset(S_C[$s]) && !isset(S_X[$s])), 0, 12));
}

/* ---------- the signs, the same sums as in the test ---------- */
function s_sma($x, $n) { $o = []; $s = 0.0; foreach ($x as $i=>$v) { $s += $v; if ($i >= $n) $s -= $x[$i-$n]; $o[] = $i >= $n-1 ? $s/$n : null; } return $o; }
function s_feat($b) {                                             // for every day: the usual daily move, averages, change in 7 and 30 days, money traded in 20 and 60 days, the highest price of the 20 days before, and how many times the usual money was traded
  $k = 0; for ($i = 1, $n = count($b); $i < $n; $i++) if ($b[$i][0]-$b[$i-1][0] > 4*86400 || abs(log($b[$i][4]/$b[$i-1][4])) > 1.6) $k = $i; $b = array_slice($b, $k); $n = count($b); if ($n < 201) return null;      // a coin that was swapped starts anew
  $c = array_map('floatval', array_column($b, 4)); $tr = []; foreach ($b as $i=>$x) { $p = $i ? $c[$i-1] : $c[0]; $tr[] = (max($x[2], $p)-min($x[3], $p))/$p; } $v = array_column($b, 5); $d = function ($h) use ($c, $n) { $o = []; for ($i = 0; $i < $n; $i++) $o[] = $i >= $h ? $c[$i]/$c[$i-$h]-1 : null; return $o; };
  $u = s_sma($v, 20); $hi = $vr = []; for ($i = 0; $i < $n; $i++) { $hi[] = $i >= 20 ? max(array_column(array_slice($b, $i-20, 20), 2)) : null; $vr[] = $i && ($u[$i-1] ?? 0) > 0 ? $v[$i]/$u[$i-1] : null; }
  return ['b'=>$b, 'c'=>$c, 'h20'=>$hi, 'vr'=>$vr, 'a'=>s_sma($tr, 14), 'm50'=>s_sma($c, 50), 'm100'=>s_sma($c, 100), 'm200'=>s_sma($c, 200), 'd7'=>$d(7), 'd30'=>$d(30), 'u20'=>$u, 'u60'=>s_sma($v, 60)];
}
function s_ok($b) { try { $f = s_feat($b); return $f && end($f['a']) > S_STILL ? $f : null; } catch (Throwable $e) { return null; } }      // a coin with broken prices is left out and never stops the others
function s_fell($L) { usort($L, fn($a, $b)=>$b[0] <=> $a[0]); $L = array_slice($L, 0, S_BIG); return $L ? count(array_filter($L, fn($x)=>$x[1] < S_DROP))/count($L) : 0; }      // coins as [money traded, change in 7 days]
function s_sig($s, $F, $i, $rank, $up, $min, $fell) {              // which plan says yes on this day. fell: the part of the 30 biggest coins that lost more than 20% in this week
  if ($F['m200'][$i] === null || $F['u20'][$i] < $min) return ''; if (($s === 'BTC' || $s === 'ETH') && $up && $F['d30'][$i] > S_UP && $F['c'][$i] > $F['m50'][$i]) return 'strong';
  if ($rank > S_TOP) return ''; if ($F['d7'][$i] < S_FALL && $fell >= S_HALF) return 'crash'; return $up && $F['h20'][$i] !== null && $F['c'][$i] > $F['h20'][$i] && ($F['vr'][$i] ?? 0) > S_VOL ? 'break' : '';
}
function s_sim($F, $i, $L) {                                      // one trade of the test: bought at the next opening price. If one day touched both ends, the loss counts
  $b = $F['b']; $e = $b[$i+1][1]; $s = $e*(1-$L['stop']*$F['a'][$i]); $g = $e*(1+$L['tgt']*$F['a'][$i]); for ($k = $i+1; $k <= $i+$L['days']; $k++) { if ($b[$k][1] <= $s) return [$k, $b[$k][1]/$e-1]; if ($b[$k][3] <= $s) return [$k, $s/$e-1]; if ($b[$k][2] >= $g) return [$k, max($b[$k][1], $g)/$e-1]; } return [$i+$L['days'], $b[$i+$L['days']][4]/$e-1];
}
function s_back($files, $min, $skip = [], $from = 0) {            // every plan on all kept prices. files: coin => daily candles. Gives plan => [[day bought, coin, result after costs]]
  $F = $V = []; foreach ($files as $s=>$b) if ($f = s_ok($b)) { $F[$s] = $f; foreach ($f['b'] as $i=>$x) if ($f['u60'][$i] !== null) $V[$x[0]][] = [$f['u60'][$i], $f['d7'][$i] ?? 0]; } if (!isset($F['BTC'])) return []; $up = $fell = []; foreach ($F['BTC']['b'] as $i=>$x) $up[$x[0]] = $F['BTC']['m100'][$i] !== null && $F['BTC']['c'][$i] > $F['BTC']['m100'][$i]; $o = array_map(fn($x)=>[], S_P);
  foreach ($F as $s=>$f) { $last = array_map(fn($x)=>-1, S_P); $n = count($f['c']); for ($i = 200; $i < $n; $i++) { $t = $f['b'][$i][0]; if ($t < $from || $f['m200'][$i] === null) continue; $u = $up[$t] ?? false; $two = $s === 'BTC' || $s === 'ETH'; if (!($two && $u) && $f['d7'][$i] >= S_FALL && !($u && $f['c'][$i] > $f['h20'][$i])) continue;
      $r = 1; foreach ($V[$t] ?? [] as $x) $r += (int)($x[0] > $f['u60'][$i]); $k = s_sig($s, $f, $i, $r, $u, $min, $fell[$t] ??= s_fell($V[$t] ?? [])); if (!$k || isset($skip[$s]) || $i <= $last[$k] || $i+S_P[$k]['days'] >= $n) continue; [$e, $g] = s_sim($f, $i, S_P[$k]); $last[$k] = $e; $o[$k][] = [$f['b'][$i+1][0], $s, round($g-S_COST, 5)]; } }
  return $o;
}

/* ---------- prices of the coins it follows, every minute ---------- */
function s_px($now, $get, &$W, $L) {
  if (!$L) return; $o = []; if (($W['src'] ?? 'b') === 'b') foreach (b_json($get, 'https://data-api.binance.vision/api/v3/ticker/price?symbols='.rawurlencode(json_encode(array_map(fn($s)=>$s.'USDT', $L)))) as $x) if (is_array($x) && is_numeric($x['price'] ?? null)) $o[substr((string)$x['symbol'], 0, -4)] = (float)$x['price'];
  if (!$o) foreach ($L as $s) { $j = b_json($get, 'https://api.kraken.com/0/public/Ticker?pair='.s_kr($s))['result'] ?? []; $p = is_array($j) && $j ? reset($j)['c'][0] ?? 0 : 0; if (is_numeric($p)) $o[$s] = (float)$p; }
  foreach ($L as $s) { $p = $o[$s] ?? 0; if ($p <= 0) continue; $z = $W['px'][$s] ?? null; if ($z && $now-$z[1] < 3600 && abs($p/$z[0]-1) > .12) { $W['odd'][$s] = ($W['odd'][$s] ?? 0)+1; if ($W['odd'][$s] < 3) continue; } unset($W['odd'][$s]); $W['px'][$s] = [$p, $now]; }      // a sudden jump must be seen three times before it counts
}
function s_live($W, $s, $now) { $z = $W['px'][$s] ?? null; return $z && $now-$z[1] < 600 ? $z[0] : null; }

/* ---------- the checker: it may stop a trade, never make one ---------- */
function s_check($dir, $W, $s, $now) {
  $no = ''; $w = []; foreach (g_load("$dir/swing-news.json")['items'] ?? [] as $i) if (in_array($s, $i['s'], true) && $i['at'] > $now-5*86400) { $x = '“'.mb_substr($i['t'], 0, 110).'” ('.$i['src'].').'; if (!empty($i['bad']) && $s !== 'BTC' && $s !== 'ETH') { $no = "Bad news about this coin: $x"; break; } if (!$w && (!empty($i['bad']) || preg_match(S_HACK, $i['t']))) $w[] = "In the news: $x"; }
  $q = g_load("$dir/quotes.json")[$s] ?? null; $p = s_live($W, $s, $now); if (!$no && $q && $p && $now-$q['t'] < 900 && abs($q['p']/$p-1) > .03) $no = 'Two price sources do not agree, so the price cannot be trusted now.';
  if (function_exists('x_ev') && ($e = x_ev($now, $now+30*3600))) $w[] = 'The '.(X_EN[$e] ?? 'US news').' comes within a day. The price can jump both ways.';
  $f = $W['f']['BTC'] ?? null; if ($f && $s !== 'BTC' && $f['d7'] < -.12) $w[] = 'Bitcoin itself fell '.round(-100*$f['d7']).'% this week, so this is not only about this coin.'; $c = $W['crowd'][$s] ?? $W['crowd']['BTC'] ?? null; if ($c && ($c['f'] ?? 0) > .0005) $w[] = 'Many people are betting on a rise with borrowed money. Such a crowd can be thrown out fast.';
  return ['no'=>$no, 'w'=>$w];
}

/* ---------- once a day, after the last candle has arrived ---------- */
function s_decide($dir, $now, &$W) {
  $d0 = s_day($now); $y = $d0-86400; $A = array_filter(s_list($W), fn($s)=>($W['no'][$s] ?? 0) <= $now); $in = array_filter($A, fn($s)=>($W['last'][$s] ?? 0) >= $y); if (($W['day'] ?? 0) >= $y && ($W['pl'] ?? 0) >= 3 && (!empty($W['offer']) || count($in) <= 1.1*($W['in'] ?? 0))) return;      // once a day, and once more if many coins came late or the plans are new
  if (array_filter($A, fn($s)=>($W['ask'][$s] ?? 0) < $d0)) return;      // every coin is asked first, or the ten biggest would be the wrong ones
  if ($now < $d0+10800 && (count($in) < .95*count($A) || array_filter(s_list($W), fn($s)=>($W['no'][$s] ?? 0) > $now && $W['no'][$s] <= $now+3600))) return;      // some coins did not answer yet: wait for them, until 8 in the morning at the latest
  if (($W['last']['BTC'] ?? 0) < $y || ($W['last']['ETH'] ?? 0) < $y || count($in) < 12) return; $F = []; foreach ($in as $s) if ($f = s_ok(g_load("$dir/sw/$s.json"))) $F[$s] = $f; if (!isset($F['BTC'], $F['ETH'])) return;
  $l = fn($f)=>count($f['c'])-1; $U = array_map(fn($f)=>$f['u60'][$l($f)], $F); arsort($U); $rk = array_flip(array_keys($U)); $b = $F['BTC']; $i = $l($b); $up = $b['c'][$i] > $b['m100'][$i]; $min = ($W['src'] ?? 'b') === 'b' ? 2e7 : 1e6; $W['f'] = []; $S = []; $fell = s_fell(array_map(fn($f)=>[$f['u60'][$l($f)], $f['d7'][$l($f)] ?? 0], array_values($F))); $W['fell'] = round($fell, 3); $W['pl'] = 3;
  foreach ($F as $s=>$f) { $i = $l($f); $r = $rk[$s]+1; $k = s_sig($s, $f, $i, $r, $up, $min, $fell); if ($r <= 15 || $s === 'ETH' || $s === 'BTC') $W['f'][$s] = ['r'=>$r, 'c'=>$f['c'][$i], 'd7'=>round($f['d7'][$i], 4), 'd30'=>round($f['d30'][$i], 4), 'a'=>round($f['a'][$i], 5), 'm50'=>s_r($f['m50'][$i]), 'm100'=>s_r($f['m100'][$i]), 'c30'=>$f['c'][$i-29], 'c7'=>$f['c'][$i-6], 'h20'=>$f['h20'][$i], 'vr'=>round($f['vr'][$i] ?? 0, 2)]; if ($k) $S[] = [$k, $s, $r, $f['a'][$i], $f['c'][$i]]; }
  uasort($W['f'], fn($a, $b)=>$a['r'] <=> $b['r']); $W['up'] = $up; $W['day'] = $y; $W['n'] = count($F); $W['in'] = count($in); $W['seen'] = []; $W['offer'] = []; $no = array_flip(array_keys(S_P)); usort($S, fn($a, $b)=>[$no[$a[0]], $a[2]] <=> [$no[$b[0]], $b[2]]); b_say('trade', 'Looked at '.count($F).' coins for a bigger trade: '.($S ? implode(', ', array_map(fn($x)=>s_name($x[1]), $S)).' fit a plan' : 'no plan says yes'));
  s_worth($dir, $now, $W); if ($now >= $d0+43200 || s_off($dir)) { foreach ($S as [$k, $s]) $W['seen'][] = [$k, $s, s_off($dir) ? 'Coin trades are switched off.' : 'It came too late today.']; return; }
  $busy = array_column($W['open'] ?? [], 's'); foreach ($W['done'] ?? [] as $t) if (s_day($t['t1']) >= $y) $busy[] = $t['s']; $free = S_MAX-count($W['open'] ?? []);
  foreach ($S as [$k, $s, $r, $a, $c]) { if (!isset(S_C[$s])) { $W['seen'][] = [$k, $s, 'Left out: '.(S_X[$s][1] ?? 'nobody has checked if it is halal').'.']; continue; } if (in_array($s, $busy, true)) continue; if (!s_on($W, $k)) { $W['seen'][] = [$k, $s, 'This plan has stopped itself, because it lost its edge.']; continue; } if ($free < 1) { $W['seen'][] = [$k, $s, 'Four trades are the most at one time.']; continue; } $z = s_check($dir, $W, $s, $now); if ($z['no']) { $W['seen'][] = [$k, $s, $z['no']]; continue; }
    $free--; $busy[] = $s; $L = S_P[$k]; $W['offer'][] = ['set'=>$k, 's'=>$s, 'n'=>s_name($s), 'r'=>$r, 'a'=>round($a, 5), 'c'=>$c, 'up'=>round($L['tgt']*$a, 4), 'dn'=>round($L['stop']*$a, 4), 'till'=>$d0+43200, 'end'=>$d0+$L['days']*86400, 'w'=>$z['w'], 'd'=>round($W['f'][$s][['strong'=>'d30', 'crash'=>'d7', 'break'=>'vr'][$k]], 4)]; }
  if ($O = $W['offer']) { $p = fn($x)=>round(100*$x).'%'; $one = fn($o)=>$o['n'].' (now about '.s_d($o['c']).'): sell at '.$p($o['up']).' above what you paid, or at '.$p($o['dn']).' below, or on '.gmdate('j M', $o['end']).' at the latest'; $T = array_unique(array_map(fn($o)=>round(100*S_P[$o['set']]['new'][1]), $O)); sort($T);
    g_alert($dir, gmdate('Ymd', $now+18000).'-swing', 'action', count($O) === 1 ? 'Buy signal: '.$O[0]['n'].', '.mb_strtolower(S_P[$O[0]['set']]['n']) : 'Buy signals: '.implode(', ', array_column($O, 'n')), 'Buy today until 5 PM'.(in_array('break', array_column($O, 'set'), true) ? ', the earlier the better' : '').'. '.implode('. ', array_map($one, $O)).'. Since 2022 such trades won '.implode(' to ', $T).' times in 100 on old prices. High risk, pay in full, no borrowed money. When you buy, enter both selling prices as orders too. Look at the trade card first.', g_iso($now)); }
}
function s_worth($dir, $now, &$W) {                               // the value of both practice accounts and of only holding Bitcoin, once a day. 100 at the start
  $c = $W['f']['BTC']['c'] ?? 0; if (!$c) return; $W['c0'] ??= $c; $W['cash'] ??= ['s'=>100.0, 'f'=>100.0]; $v = $W['cash']; foreach ($W['open'] ?? [] as $t) { $v['s'] += $t['m']['s']*(1+$t['g']); $v['f'] += $t['m']['f']*max(0, 1+S_LEV*($t['g']-$t['fu'])); } $W['h'][gmdate('Y-m-d', $W['day'])] = [round($v['s'], 2), round($v['f'], 2), round(100*$c/$W['c0'], 2)]; $W['h'] = array_slice($W['h'], -900, null, true);
}

/* ---------- buying and following, every minute ---------- */
function s_open($dir, $now, &$W) {                                // the practice trade is bought at 8 in the morning, when the owner could really do it
  if (empty($W['offer']) || s_off($dir)) return; $d0 = s_day($now); $keep = []; foreach ($W['offer'] as $o) { if ($now >= $o['till']) continue; $p = s_live($W, $o['s'], $now); if (!empty($o['in']) || !empty($o['no']) || $now < $d0+10800 || !$p) { $keep[] = $o; continue; }
    $z = s_check($dir, $W, $o['s'], $now); if ($z['no']) { $o['no'] = $z['no']; $keep[] = $o; g_alert($dir, gmdate('Ymd', $now+18000)."-no-{$o['s']}", 'action', 'Do not buy '.$o['n'].' now', 'The buy signal of this morning is taken back. '.$z['no'].' If you already bought it, keep to your two selling prices.', g_iso($now)); continue; }      // looked at once more, just before the buy
    $W['cash'] ??= ['s'=>100.0, 'f'=>100.0]; $m = []; foreach (['s', 'f'] as $k) { $v = $W['cash'][$k]; foreach ($W['open'] ?? [] as $t) $v += $t['m'][$k]*max(0, 1+($k === 'f' ? S_LEV*($t['g']-$t['fu']) : $t['g'])); $m[$k] = round(min($W['cash'][$k], $v/S_MAX), 4); $W['cash'][$k] = round($W['cash'][$k]-$m[$k], 4); }
    $W['open'][] = ['id'=>$o['set'].'-'.$o['s'].'-'.gmdate('Ymd', $now), 'set'=>$o['set'], 's'=>$o['s'], 'n'=>$o['n'], 'in'=>g_iso($now), 't0'=>$now, 'raw'=>s_r($p), 'a'=>$o['a'], 'stop'=>s_r($p*(1-$o['dn'])), 'tgt'=>s_r($p*(1+$o['up'])), 'end'=>$o['end'], 'now'=>s_r($p), 'g'=>0, 'lo'=>0, 'hi'=>0, 'fu'=>0, 'fa'=>$now, 'b0'=>s_live($W, 'BTC', $now) ?? $W['f']['BTC']['c'], 'w'=>$o['w'], 'crowd'=>$W['crowd'][$o['s']] ?? $W['crowd']['BTC'] ?? null, 'd'=>$o['d'], 'r'=>$o['r'], 'm'=>$m];
    $o['in'] = 1; $keep[] = $o; b_say('practice', 'Followed from now on: '.$o['n'].', '.mb_strtolower(S_P[$o['set']]['n'])); }
  $W['offer'] = $keep;
}
function s_lost($dir, $t, $W, $now) {                              // the reason of a losing trade, and what follows from it
  $L = S_P[$t['set']]; $b = ($W['px']['BTC'][0] ?? $W['f']['BTC']['c'] ?? $t['b0'])/$t['b0']-1; foreach (g_load("$dir/swing-news.json")['items'] ?? [] as $i) if ($i['at'] > $t['t0'] && !empty($i['bad']) && in_array($t['s'], $i['s'], true)) return ['news', 'Bad news hit the coin: “'.mb_substr($i['t'], 0, 110).'” ('.$i['src'].').', 'It could not be known before. From now on this coin is left alone for five days after such news.'];
  if ($t['s'] !== 'BTC' && $b < -.05 && $b < .4*$t['g']) return ['market', 'The whole coin market fell. Bitcoin lost '.number_format(-100*$b, 1).'% in that time.', $t['set'] === 'crash' ? 'A crash sometimes goes on. The safety limit is the answer to that.' : 'The plan only buys while Bitcoin is above its 100-day average. That stays the guard.'];
  if (abs($t['g']) <= S_COST) return ['cost', 'The price went nowhere, and the costs made it a loss.', 'It is closed, so the place is free for a better trade.'];
  if ($t['x'] === 'stop') return ['stop', ['strong'=>'The strong rise ended soon after the buy.', 'crash'=>'The crash went on after the buy.', 'break'=>'The breakout failed: the price fell back below its old high.'][$t['set']], 'About 3 of 10 end like this, also on old prices, and the winners paid for them. One loss changes nothing. The monthly test decides.']; return ['time', 'It did not reach its target in '.$L['days'].' days.', 'It is closed on time instead of hoping longer.'];
}
function s_shut(&$W, $dir, $t, $p, $why, $now) {                    // closes one practice trade on both accounts and tells the phone
  $t['now'] = s_r($p); $t['g'] = round($p/$t['raw']-1, 5); $t['x'] = $why; $t['t1'] = $now; $t['out'] = g_iso($now); $t['net'] = round($t['g']-S_COST, 4); $t['ok'] = $t['net'] > 0; $W['cash']['s'] = round($W['cash']['s']+$t['m']['s']*(1+$t['net']), 4);
  $t['fnet'] = !empty($t['gone']) ? -1 : round(max(-1, S_LEV*($t['g']-$t['fu']-S_FEE)), 4); $W['cash']['f'] = round($W['cash']['f']+$t['m']['f']*(1+$t['fnet']), 4); if (!$t['ok']) [$t['c'], $t['t'], $t['f']] = s_lost($dir, $t, $W, $now);
  $s = $W['s'][$t['set']] ?? ['n'=>0, 'win'=>0, 'sum'=>0, 'fsum'=>0]; $s['n']++; $s['win'] += (int)$t['ok']; $s['sum'] = round($s['sum']+$t['net'], 4); $s['fsum'] = round($s['fsum']+$t['fnet'], 4); $W['s'][$t['set']] = $s; $W['done'][] = $t; $W['done'] = array_slice($W['done'], -300);
  $r = ($t['net'] > 0 ? '+' : '−').number_format(abs(100*$t['net']), 1).'%'; g_alert($dir, gmdate('Ymd-Hi', $now+18000)."-out-{$t['s']}", 'action', 'Sell signal: '.$t['n'].', '.['target'=>'target reached', 'stop'=>'safety limit reached', 'time'=>'time is over'][$why], 'If you bought it, sell it now. It is about '.s_d($p).', from '.s_d($t['raw'])." when the trade began. Result after costs: $r.".($t['ok'] ? '' : ' '.$t['t']), g_iso($now)); b_say('practice', "Bigger trade closed: {$t['n']}, $r");
}
function s_follow($dir, $now, &$W) {
  $keep = []; foreach ($W['open'] ?? [] as $t) { $p = s_live($W, $t['s'], $now); if ($p) { $g = $p/$t['raw']-1; $t['now'] = s_r($p); $t['g'] = round($g, 5); $t['lo'] = round(min($t['lo'], $g), 5); $t['hi'] = round(max($t['hi'], $g), 5); }
    if ($now-$t['fa'] >= 28800) { $t['fu'] = round($t['fu']+intdiv($now-$t['fa'], 28800)*($W['crowd'][$t['s']]['f'] ?? .00027), 6); $t['fa'] += intdiv($now-$t['fa'], 28800)*28800; }      // the funding fee of futures, every 8 hours. Not known: the average of the test
    if (empty($t['gone']) && $t['lo']-$t['fu'] < -(1/S_LEV-.01)) $t['gone'] = $now; $why = ''; if ($p) $why = $p <= $t['stop'] ? 'stop' : ($p >= $t['tgt'] ? 'target' : ($now >= $t['end'] ? 'time' : ''));
    if (!$why && ($l = $W['last'][$t['s']] ?? 0) > ($t['cd'] ?? $t['t0'])) { $t['cd'] = $l; foreach (array_slice(g_load("$dir/sw/{$t['s']}.json"), -4) as $x) if ($x[0] > $t['t0']) { if ($x[3] <= $t['stop']) { $why = 'stop'; $p = min($t['stop'], $x[1]); break; } if ($x[2] >= $t['tgt']) { $why = 'target'; $p = max($t['tgt'], $x[1]); break; } } }      // a touch between two looks is found in the candle of the day
    if ($why) s_shut($W, $dir, $t, $p, $why, $now); else $keep[] = $t; }
  $W['open'] = $keep;
}

/* ---------- the second opinion: what the futures crowd does. Written down with every trade, no vote until it has proved itself ---------- */
function s_crowd($dir, $now, $get, &$W) {
  if (($W['ca'] ?? 0) > $now-4*3600) return; $W['ca'] = $now; $d = gmdate('Y-m-d', $now); $n = 0; foreach (array_unique(array_merge(['BTC', 'ETH'], array_column($W['open'] ?? [], 's'), array_column($W['offer'] ?? [], 's'))) as $s) { $f = b_json($get, "https://www.okx.com/api/v5/public/funding-rate?instId=$s-USDT-SWAP")['data'][0] ?? []; $hr = ((float)($f['nextFundingTime'] ?? 0)-(float)($f['fundingTime'] ?? 0))/3.6e6; $f = $f['fundingRate'] ?? null; if (!is_numeric($f) || abs($f) > .05) { if (!$n) break; continue; } if ($hr >= 1 && $hr < 8) $f *= 8/$hr;      // always the fee of 8 hours
    $o = ['f'=>round((float)$f, 6), 'at'=>$now]; $n++;
    if ($s === 'BTC' || $s === 'ETH') { $l = b_json($get, "https://www.okx.com/api/v5/rubik/stat/contracts/long-short-account-ratio?ccy=$s&period=1D")['data'][0][1] ?? null; if (is_numeric($l) && $l > .05 && $l < 20) $o['l'] = round((float)$l, 3); $i = b_json($get, "https://www.okx.com/api/v5/rubik/stat/contracts/open-interest-volume?ccy=$s&period=1D")['data'][0][1] ?? null; if (is_numeric($i) && $i > 1e6) $o['o'] = round((float)$i); g_change("$dir/crowd.json", function (&$x) use ($s, $d, $o) { $x[$s][$d] = [$o['f'], $o['l'] ?? null, $o['o'] ?? null]; $x[$s] = array_slice($x[$s], -1500, null, true); }); } $W['crowd'][$s] = $o; }
  $W['cn'] = $n;
}

/* ---------- coin news, once an hour: only headlines, their link and source ---------- */
const S_FEED = [['CoinDesk', 'https://www.coindesk.com/arc/outboundfeeds/rss/'], ['Cointelegraph', 'https://cointelegraph.com/rss'], ['Decrypt', 'https://decrypt.co/feed']];
function s_about($t) { $o = []; foreach (S_C as $s=>$n) { if ($s === 'ETH' && preg_match('/\bethereum classic\b/i', $t) || $s === 'BTC' && preg_match('/\bbitcoin cash\b/i', $t)) continue; if (preg_match('/\b'.preg_quote($n, '/').'\b/'.(in_array($s, ['NEAR', 'SUI', 'OP', 'RENDER', 'TON', 'ATOM'], true) ? '' : 'i'), $t) || strlen($s) > 2 && preg_match('/\b'.$s.'\b/', $t)) $o[] = $s; } return count($o) > 3 ? [] : $o; }
function s_news($dir, $now, $get = 'n_get') {
  $N = g_load("$dir/swing-news.json"); if (($N['ran'] ?? 0) > $now-3600) return; $N['ran'] = $now; $A = $N['items'] ?? []; foreach (S_FEED as $k=>[$src, $u]) { $f = $N['feeds'][$k] ?? []; if (($f['bad'] ?? 0) >= 5 && $now-($f['at'] ?? 0) < 86400) continue; [$r, $b, $tag] = $get($u, $f['tag'] ?? ''); $f['at'] = $now; $f['code'] = $r; if ($r === 304) { $f['bad'] = 0; $N['feeds'][$k] = $f; continue; } $L = $r === 200 ? n_items($b, $now, '(coindesk|cointelegraph)\.com|decrypt\.co') : null; if ($L === null) { $f['bad'] = ($f['bad'] ?? 0)+1; $N['feeds'][$k] = $f; continue; }
    $f['bad'] = 0; $f['tag'] = $tag; $f['n'] = count($L); $N['feeds'][$k] = $f; foreach ($L as [$t, $l, $at]) { $s = s_about($t); if (!$s) continue; $A[substr(hash('sha256', mb_strtolower($t)), 0, 12)] ??= ['t'=>$t, 'u'=>strtok($l, '?'), 'src'=>$src, 'at'=>$at, 's'=>$s, 'bad'=>(bool)preg_match(S_BAD, $t) && !preg_match(GUESS, $t)]; } }
  $A = array_filter($A, fn($i)=>$i['at'] > $now-14*86400); uasort($A, fn($a, $b)=>$b['at'] <=> $a['at']); $N['items'] = array_slice($A, 0, 120, true); g_save("$dir/swing-news.json", $N);
}

/* ---------- big moves of Bitcoin and Ethereum in a day: about two alerts a month ---------- */
const S_MOVE = ['BTC'=>.08, 'ETH'=>.10];
function s_moves($dir, $now, &$W) {
  $Q = g_load("$dir/quotes.json"); foreach (S_MOVE as $s=>$lim) { $q = $Q[$s] ?? null; if (!$q || $now-$q['t'] > 300) continue; $o = null; foreach (array_reverse(array_slice(g_load("$dir/cd/{$s}_1h.json"), -30)) as $x) if ($x[0]+3600 <= $now-86400+1800) { if ($x[0]+3600 >= $now-86400-5400) $o = $x[4]; break; } if (!$o) continue; $c = $q['p']/$o-1; $W['mv'][$s] = round($c, 4); $dir1 = $c < 0 ? -1 : 1; $z = $W['told'][$s] ?? null;
    if (abs($c) < $lim || s_off($dir)) { $W['hit'][$s] = 0; continue; } if ($z && $z[1] === $dir1 && $now-$z[0] < 3*86400 && $dir1*($q['p']/$z[2]-1) < $lim) continue; $W['hit'][$s] = ($W['hit'][$s] ?? 0)+1; if ($W['hit'][$s] < 3) continue; $W['hit'][$s] = 0; $W['told'][$s] = [$now, $dir1, $q['p']];
    $nw = ''; foreach (g_load("$dir/swing-news.json")['items'] ?? [] as $i) if (in_array($s, $i['s'], true) && $i['at'] > $now-86400) { $nw = " In the news: {$i['t']} ({$i['src']})."; break; } $n = s_name($s);
    g_alert($dir, gmdate('Ymd-Hi', $now+18000)."-coin-$s", 'big', "$n ".($dir1 < 0 ? 'fell' : 'rose').' '.number_format(100*abs($c), 1).'% in a day', 'It is now '.s_d($q['p']).', from '.s_d($o).".$nw This is news, not a signal. ".($dir1 < 0 ? 'A crash signal comes only when a big coin has lost 25% in a week and most others fell too.' : 'A buy signal comes only when a tested plan says yes. The brain looks again tomorrow at 5 in the morning.'), g_iso($now)); }
}

/* ---------- once a month every plan is tested again on the prices kept here. A plan that stops working stops itself ---------- */
function s_test($dir, $now, &$W) {
  $m = gmdate('Y-m', $now); if (($W['tm'] ?? '') === $m && ($W['tp'] ?? 0) === count(S_P) || count($W['last'] ?? []) < 25 || (int)gmdate('G', $now) < 1) return; $W['tm'] = $m; $W['tp'] = count(S_P); $B = []; foreach (s_list($W) as $s) if (is_file("$dir/sw/$s.json")) $B[$s] = g_load("$dir/sw/$s.json"); $R = s_back($B, ($W['src'] ?? 'b') === 'b' ? 2e7 : 1e6, S_X+array_flip($W['extra'] ?? [])); $o = []; foreach ($R as $k=>$L) { $r = array_column($L, 2); $n = count($r); $o[$k] = ['n'=>$n, 'win'=>$n ? round(count(array_filter($r, fn($x)=>$x > 0))/$n, 3) : null, 'avg'=>$n ? round(array_sum($r)/$n, 4) : null, 'from'=>$n ? gmdate('Y-m', min(array_column($L, 0))) : null]; } $W['test'][$m] = $o; $W['test'] = array_slice($W['test'], -24, null, true); b_say('learn', 'Tested the '.count(S_P).' coin plans again on '.count($B).' coins');
}
function s_on($W, $k) { $L = S_P[$k]; $z = $W['s'][$k] ?? ['n'=>0, 'sum'=>0]; if ((30*$L['new'][2]+$z['sum'])/(30+$z['n']) <= 0) return false; $t = !empty($W['test']) ? end($W['test'])[$k] ?? null : null; return !($t && $t['n'] >= 12 && $t['avg'] <= 0); }      // the test counts like 30 live trades

function s_run($dir, $now, $get = 'b_get', $news = 'n_get') {
  $W = g_load("$dir/swing.json"); $W += ['from'=>g_pk($now), 'open'=>[], 'done'=>[], 'offer'=>[], 'seen'=>[], 'test'=>[]]; $was = $W; $T = function ($f) { try { $f(); } catch (Throwable $e) { b_say('fault', 'A part of the trade brain for coins stopped: '.substr($e->getMessage(), 0, 80)); } }; $m = intdiv($now, 60);
  $T(function () use ($dir, $now, $get, &$W) { s_get($dir, $now, $get, $W); s_more($now, $get, $W); }); $L = array_unique(array_merge(array_column($W['open'], 's'), array_column($W['offer'], 's'))); if ($L) $T(function () use ($now, $get, &$W, $L) { s_px($now, $get, $W, array_values(array_unique(array_merge($L, ['BTC'])))); });
  if (($W['nx'] ?? 0) <= $m) { $T(fn()=>s_news($dir, $now, $news)); $W['nx'] = $m+10; } $T(function () use ($dir, $now, $get, &$W) { s_crowd($dir, $now, $get, $W); }); $T(function () use ($dir, $now, &$W) { s_follow($dir, $now, $W); }); $T(function () use ($dir, $now, &$W) { s_decide($dir, $now, $W); }); $T(function () use ($dir, $now, &$W) { s_open($dir, $now, $W); }); if ($m%5 === 4) $T(function () use ($dir, $now, &$W) { s_moves($dir, $now, $W); }); $T(function () use ($dir, $now, &$W) { s_test($dir, $now, $W); });
  $g = md5(json_encode([$W['day'] ?? 0, array_map(fn($o)=>[$o['s'], $o['no'] ?? '', $o['in'] ?? 0], $W['offer']), array_column($W['open'], 'id'), count($W['done']), $W['seen'], $W['test'], s_off($dir)])); if (($W['sig'] ?? '') !== $g) { $W['sig'] = $g; g_save("$dir/swing-mark.json", ['at'=>$now]); }      // the open page reads everything again only when something really changed
  if ($W !== $was) g_save("$dir/swing.json", $W); return '';
}

/* ---------- for the page and for the AI ---------- */
function s_page($dir, $now) {
  $W = g_load("$dir/swing.json"); if (!$W) return null; $f = $W['f'] ?? []; $P = []; foreach (S_P as $k=>$L) $P[$k] = $L+['on'=>s_on($W+['test'=>[]], $k), 'l'=>$W['s'][$k] ?? null]; $N = g_load("$dir/swing-news.json"); $bt = fn($s)=>$f[$s] ?? null; $X = array_filter($f, fn($x)=>$x['r'] <= S_TOP);
  return ['at'=>$W['day'] ?? null, 'src'=>$W['src'] ?? 'b', 'n'=>$W['n'] ?? 0, 'have'=>count($W['last'] ?? []), 'all'=>count(s_list($W)), 'off'=>s_off($dir), 'p'=>$P, 'offer'=>array_values(array_filter($W['offer'] ?? [], fn($o)=>$now < $o['till'])), 'open'=>$W['open'] ?? [], 'done'=>array_slice(array_reverse($W['done'] ?? []), 0, 30), 'seen'=>array_map(fn($x)=>[$x[0], s_name($x[1]), $x[2]], $W['seen'] ?? []),
    'up'=>$W['up'] ?? null, 'strong'=>array_filter(['BTC'=>$bt('BTC'), 'ETH'=>$bt('ETH')]), 'crash'=>array_map(fn($s)=>[$s, s_name($s), $X[$s]['d7'], isset(S_C[$s]), $X[$s]['a'], $X[$s]['c'], $X[$s]['h20'] ?? null, $X[$s]['vr'] ?? null], array_keys($X)), 'fell'=>$W['fell'] ?? null, 'crowd'=>array_intersect_key($W['crowd'] ?? [], ['BTC'=>1, 'ETH'=>1]) ?: null, 'h'=>array_slice($W['h'] ?? [], -400, null, true) ?: null, 'from'=>$W['from'] ?? null, 'test'=>empty($W['test']) ? null : [array_key_last($W['test']), end($W['test'])], 'mv'=>$W['mv'] ?? null,
    'news'=>array_slice(array_values(array_map(fn($i)=>array_intersect_key($i, ['t'=>1, 'u'=>1, 'src'=>1, 'at'=>1, 's'=>1, 'bad'=>1]), $N['items'] ?? [])), 0, 12), 'max'=>S_MAX, 'lev'=>S_LEV];
}
function s_facts($dir, $now) {
  $W = g_load("$dir/swing.json"); if (empty($W['f'])) return []; $r = fn($x)=>round(100*$x, 1); $o = ['plans'=>['strong_month'=>'buy bitcoin or ethereum after a rise of more than 20 percent in 30 days in a rising market, won 69 of 100 since july 2022 on old prices', 'crash_week'=>'buy one of the 10 most traded coins after a fall of more than 25 percent in a week, but only when at least half of the 30 biggest coins fell more than 20 percent too, won 77 of 100 since july 2022 on old prices', 'breakout'=>'buy one of the 10 most traded coins when it closes above its highest price of 20 days with twice its usual trading, only while bitcoin is above its 100-day average, won 74 of 100 since july 2022 on old prices, small wins and bigger losses'], 'bitcoin_above_its_100_day_average'=>$W['up'] ?? null, 'buy_signals_today'=>s_off($dir) ? 'switched off by the owner' : array_column(array_filter($W['offer'] ?? [], fn($x)=>$now < $x['till']), 'n'), 'open_trades'=>array_map(fn($t)=>[$t['n'], 'change_percent'=>$r($t['g'])], $W['open'] ?? []), 'bitcoin_30_days_percent'=>$r($W['f']['BTC']['d30']), 'ethereum_30_days_percent'=>$r($W['f']['ETH']['d30'] ?? 0)];
  $w = array_map(fn($x)=>$x['d7'], array_filter($W['f'], fn($x)=>$x['r'] <= S_TOP)); if ($w) { asort($w); $s = array_key_first($w); $o['weakest_big_coin_this_week'] = [s_name($s), $r($w[$s])]; } $o['about_futures_and_margin'] = 'practice only, never a signal: in the test the same trades with 3 times borrowed money fell 99 percent at some point, with 5 times everything was lost, and selling short was not reliable. Many scholars say futures, interest loans and crypto are not halal.'; return ['bigger_coin_trades'=>$o];
}
