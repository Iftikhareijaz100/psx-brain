<?php
/* Headlines about gold and the shares, from the newspapers' own public RSS feeds, once an hour. Keeps the headline, its link and its source, nothing else. */
if (!defined('GOLD')) { http_response_code(404); exit; }
const FEEDS = [['Business Recorder','https://www.brecorder.com/feeds/latest-news'],['Business Recorder','https://www.brecorder.com/feeds/markets'],['Express Tribune','https://tribune.com.pk/feed/business'],['The News','https://www.thenews.com.pk/rss/1/4']];      // Nasdaq and Dawn refuse this server
const WORDS = [                                                  // full names anywhere near the top of the story; short codes only in the headline
  'GOLD'=>['\b(gold|bullion)\b(?![ -](medal|cup|standard|card|loan|award|smuggl|heist|theft))',''],
  'FFC'=>['\bfauji fertili[sz]er\b(?! bin)','FFC'],'MEBL'=>['\bmeezan bank\b','MEBL'],'GHNI'=>['\bghandhara industries\b','GHNI'],'ILP'=>['\binterloop\b','ILP'],'MARI'=>['\bmari (petroleum|energies|gas)\b','MARI'],
  'EFERT'=>['\bengro fertili[sz]ers?\b','EFERT'],'FABL'=>['\bfaysal bank\b','FABL'],'HUBC'=>['\b(hub power|hubco)\b','HUBC'],'MTL'=>['\bmillat tractors?\b','MTL'],'FCCL'=>['\bfauji cement\b','FCCL'],
  'SYS'=>['\bsystems (limited|ltd)\b(?=.{0,200}\b(IT|software|tech|share|profit|PSX)\b)','SYS'],'PAEL'=>['\b(pak elektron|PEL)\b','PAEL'],'MZNPETF'=>['\bmeezan pakistan (etf|exchange)','MZNPETF'],
  'CNERGY'=>['\bcnergyico\b','CNERGY'],'PPL'=>['\bpakistan petroleum\b','PPL'],'OGDC'=>['\b(oil (&|and) gas development|OGDCL)\b','OGDC'],'MLCF'=>['\bmaple leaf cement\b','MLCF'],'DGKC'=>['\bd\.? ?g\.? khan cement\b','DGKC'],
  'ATRL'=>['\battock refinery\b','ATRL'],'PSO'=>['\bpakistan state oil\b','PSO'],'LUCK'=>['\blucky cement\b','LUCK'],'ENGROH'=>['\bengro (holdings|corp)','ENGROH'],'GAL'=>['\bghandhara automobiles\b','GAL'],
  'THCCL'=>['\bthatta cement\b','THCCL'],'SAZEW'=>['\bsazgar\b','SAZEW'],'NML'=>['\bnishat mills\b','NML'],'SSGC'=>['\bsui southern\b','SSGC'],'PIBTL'=>['\bpakistan international bulk\b','PIBTL'],'SNGP'=>['\bsui northern\b','SNGP'],
  'SEARL'=>['\bsearle\b','SEARL'],'NCPL'=>['\bnishat chunian power\b','NCPL'],'LOTCHEM'=>['\blotte chemical\b','LOTCHEM'],'FATIMA'=>['\bfatima fertili[sz]er\b',''],'HCAR'=>['\bhonda atlas\b','HCAR'],'CPHL'=>['\bciti pharma\b','CPHL'],
  'CHCC'=>['\bcherat cement\b','CHCC'],'GLAXO'=>['\bglaxosmithkline pakistan\b',''],'AGP'=>['\bAGP limited\b','AGP'],'FFL'=>['\bfauji foods?\b','FFL'],'PIOC'=>['\bpioneer cement\b','PIOC'],'POWER'=>['\bpower cement\b',''],
  'ISL'=>['\binternational steels\b','ISL'],'TGL'=>['\btariq glass\b','TGL'],'APL'=>['\battock petroleum\b','APL'],'SRVI'=>['\bservice industries\b','SRVI']];
const STRONG = '/\b(profits?|loss(es)?|earnings|results?|dividends?|bonus|right(s)? (shares?|issue)|EPS|acqui\w+|merge\w*|takeover|stake|fraud|default\w*|shut\w*|halt\w*|suspen\w+|penalt\w+|fined?|probe|strike|fire|explosion|discover\w*|delist\w*|buy-?back|resign\w*|plunge\w*|surge\w*|SECP|court)\b/i';

const TOP = [                                                    // rare, very big headlines; guesses and demands do not count
  'rate'=>'/\b(SBP|State Bank|MPC)\b.*\b(cuts?|raises?|hikes?|keeps?|holds?|maintains?|slashes|reduces?|increases?)\b.*\brates?\b|\bpolicy rate\b.*\b(cut|raised|hiked|unchanged|kept|reduced|increased)\b/i',
  'gold'=>'/\bgold\b.*\b(import|export|sales) (ban|duty|tax|restriction)|\b(bans?|duty|tax|GST) on gold\b/i',
  'market'=>'/\b(PSX|KSE-?100|stock exchange)\b.*\b(halt\w*|suspend\w*|circuit breaker|crash\w*|biggest.{0,20}(fall|drop|loss)|worst.{0,12}day)\b/i',
  'imf'=>'/\bIMF\b.*\b(approves?|rejects?|suspends?|halts?|delays?)\b.*\b(tranche|programme|program|loan|review|disburse\w*)\b/i'];
const PAK = '/\b(SBP|State Bank|policy rate|T-?bills?|IMF|rupee|PKR|inflation|CPI|SPI|remittances?|forex reserves|foreign (exchange )?reserves|current account|trade deficit|FBR|petrol prices?|power tariff|circular debt|KSE-?100|PSX|Eurobond|Moody|Fitch|credit rating)\b/i';      // headlines about the country itself, only for the Pakistan brain of the team
const GUESS = '/\b(likely|expect\w*|may|might|could|should|poll|survey|ahead|seen|urges?|demands?|seeks?|wants?|calls? for|analysts?|if)\b/i';

function n_top($t) { if (preg_match(GUESS, $t)) return ''; foreach (TOP as $k=>$r) if (preg_match($r, $t)) return $k; return ''; }
function n_get($url, $tag) {
  $h = []; $c = curl_init($url); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER=>1, CURLOPT_TIMEOUT=>15, CURLOPT_CONNECTTIMEOUT=>6, CURLOPT_FOLLOWLOCATION=>1, CURLOPT_MAXREDIRS=>2, CURLOPT_ENCODING=>'', CURLOPT_USERAGENT=>'PSX-Brain personal feed reader (1 user, hourly)', CURLOPT_HTTPHEADER=>$tag ? ["If-None-Match: $tag"] : [],
    CURLOPT_HEADERFUNCTION=>function ($c, $l) use (&$h) { if (stripos($l, 'etag:') === 0) $h['tag'] = trim(substr($l, 5)); return strlen($l); }]);
  $b = curl_exec($c); $r = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c); return [$r, (string)$b, $h['tag'] ?? ''];
}
function n_text($s) { return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string)$s), ENT_QUOTES|ENT_HTML5, 'UTF-8')) ?? ''); }
function n_items($xml, $now, $host = '(brecorder|dawn)\.com|(tribune|thenews)\.com\.pk') {                                   // [title, link, time, opening words]
  if (strlen($xml) > 3000000 || stripos($xml, '<!ENTITY') !== false) return null; libxml_use_internal_errors(true); $x = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET|LIBXML_NOCDATA); libxml_clear_errors(); if (!$x || !isset($x->channel->item)) return null; $o = [];
  foreach ($x->channel->item as $i) { $t = n_text($i->title); $u = trim((string)$i->link); $at = strtotime((string)$i->pubDate); $h = strtolower((string)parse_url($u, PHP_URL_HOST));
    if ($t === '' || !$at || $at > $now+3600 || $at < $now-5*86400 || !str_starts_with($u, 'https://') || !preg_match('/(^|\.)('.$host.')$/', $h)) continue;
    $o[] = [mb_substr($t, 0, 180), $u, $at, mb_substr(n_text(substr((string)$i->description, 0, 1500)), 0, 260), mb_substr(n_text(preg_replace('/<[^>]*>/', ' ', substr((string)$i->description, 0, 9000)) ?? ''), 0, 4500)]; }
  return $o;
}
function n_about($t, $d) {                                       // which items a story is about
  $o = []; foreach (WORDS as $s=>[$n, $c]) if (preg_match('/'.$n.'/iu', $t) || ($c && preg_match('/\b'.$c.'\b/', $t)) || ($s !== 'GOLD' && preg_match('/'.$n.'/iu', "$t. $d"))) $o[] = $s;
  return count($o) > 4 ? [] : $o;                                // a list of many companies is a market report
}
function n_run($dir, $now, $get = 'n_get') {
  $N = g_load("$dir/news.json"); if (($N['ran'] ?? 0) > $now-3540) return ''; $N['ran'] = $now; $all = $N['items'] ?? []; $new = [];
  foreach (FEEDS as $k=>[$src, $url]) { $f = $N['feeds'][$k] ?? []; if (($f['u'] ?? '') !== $url) $f = ['u'=>$url]; if (($f['bad'] ?? 0) >= 5 && $now-($f['at'] ?? 0) < 86400) continue;
    [$r, $b, $tag] = $get($url, $f['tag'] ?? ''); $f['at'] = $now; $f['code'] = $r; $L = $r === 200 ? n_items($b, $now) : null;
    if ($r === 304) $f['bad'] = 0; elseif ($L === null) $f['bad'] = ($f['bad'] ?? 0)+1; else { $f['bad'] = 0; $f['tag'] = $tag; $f['n'] = count($L); if (function_exists('r_take')) try { r_take($dir, $now, $L, $src); } catch (Throwable $e) { if (function_exists('b_say')) b_say('fault', 'The official rates could not be read: '.substr($e->getMessage(), 0, 80)); } if (function_exists('ps_news')) try { ps_news($dir, $now, $L, $src); } catch (Throwable $e) {} $wn = 0;
      foreach ($L as [$t,$u,$at,$d]) { $id = substr(hash('sha256', mb_strtolower($t)), 0, 12); if ($at > $now-4*86400 && preg_match(PAK, $t)) $N['pak'][$id] = [$t, $src, $at]; if (isset($all[$id])) continue; if (preg_match('~/(\d{6,})[/-]~', $u, $q)) foreach ($all as $o=>$z) if ($z['src'] === $src && str_contains($z['u'], "/$q[1]")) { $all[$o]['t'] = $t; $all[$o]['at'] = $at; continue 2; }      // the paper changed the headline of a story we have
        $about = n_about($t, $d); if (function_exists('r_cos') && !$about) { $about = r_cos($dir, $t, $d); if (!$about && $wn < 3 && $at > $now-86400 && r_world($t)) { $about = ['WORLD']; $wn++; } } $top = n_top($t); if (($about || $top) && function_exists('e_same')) foreach ($all as $z) if (abs($z['at']-$at) < 72000 && e_same($z['t'], $t)) continue 2; if ($about || $top) $all[$id] = $new[$id] = ['t'=>$t,'u'=>$u,'src'=>$src,'at'=>$at,'s'=>$about ?: ['MARKET'],'big'=>(bool)preg_match(STRONG, $t)] + ($top ? ['top'=>$top] : []) + (function_exists('r_kind') && !array_intersect($about, ['GOLD','WORLD']) && $about && ($rk = r_kind($t)) ? ['ev'=>$rk] : []); } if (function_exists('b_add')) b_add('news', count($L)); }
    $N['feeds'][$k] = $f; }
  if (!empty($N['pak'])) { $N['pak'] = array_filter($N['pak'], fn($x)=>$x[2] > $now-4*86400); uasort($N['pak'], fn($a, $b)=>$b[2] <=> $a[2]); $N['pak'] = array_slice($N['pak'], 0, 30, true); }
  $all = array_filter($all, fn($i)=>$i['at'] > $now-21*86400); uasort($all, fn($a,$b)=>$b['at'] <=> $a['at']); $one = []; foreach ($all as $o=>$z) if (preg_match('~/(\d{6,})[/-]~', $z['u'], $q)) { if (isset($one[$z['src'].$q[1]])) unset($all[$o]); $one[$z['src'].$q[1]] = 1; } $N['items'] = array_slice($all, 0, 250, true); if (!g_save("$dir/news.json", $N)) return 'news could not be saved';
  $mine = array_filter(g_load("$dir/mine.json"), fn($m)=>empty($m['sold'])); $told = false;                    // your phone hears about big news only on shares you own
  foreach ($new as $id=>$i) { $s = array_values(array_intersect($i['s'], array_diff(array_keys($mine), ['GOLD']))); if ($i['big'] && $s && $i['at'] > $now-86400) $told = g_alert($dir, "news-$id", 'news', "News about {$s[0]}, which you own", "{$i['t']} ({$i['src']}). This is not a signal to sell. The next study looks at it.", g_iso($now)) || $told; }
  if (function_exists('b_say')) b_say('news', $new ? 'Read the news: '.count($new).' new about gold or your shares' : 'Read the news: nothing new about gold or your shares');
  return $new ? 'news: '.count($new) : '';
}
