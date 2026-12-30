<?php
/* Daily prices of all halal shares from EODHD, only when the owner has entered a key.
   Free plan: 20 requests a day (19 are used) and 500 welcome requests, which pay for one full scan of every halal share.
   Every trading day: the shares the owner has, then DAILY. The other halal shares share the rest, the one that waited longest first. On days without trading all 19 go to them.
   Paid plan: the whole exchange every evening. */
if (!defined('GOLD')) { http_response_code(404); exit; }
/* the 13 the evening study values. Their real closing prices are in history.json, so they prove that the source is right */
const OWN = ['FFC','MEBL','GHNI','ILP','MARI','EFERT','FABL','HUBC','MTL','FCCL','SYS','PAEL','MZNPETF'];
/* the owner's list of 30 Dec: a new price every trading day */
const DAILY = ['FFC','EFERT','MEBL','OGDC','PPL','MARI','HUBC','LUCK','FCCL','SYS','ENGROH','PSO','ATRL','SAZEW','MZNPETF'];
/* how fast the wait counts: hardly traded shares slower, shares close to their buy price or on the owner's list faster. All 1 means strictly the oldest first */
const F_WAIT = ['quiet'=>1/6, 'busy'=>1, 'fast'=>3];
const LOOK = [['CNERGY','Cnergyico PK Limited'],['PPL','Pakistan Petroleum Limited'],['OGDC','Oil & Gas Development Co. Ltd'],['MLCF','Maple Leaf Cement Factory'],['DGKC','D.G. Khan Cement Co. Ltd'],['ATRL','Attock Refinery Ltd'],['PSO','Pakistan State Oil Co. Ltd'],['LUCK','Lucky Cement Ltd'],['ENGROH','Engro Holdings Limited'],['GAL','Ghandhara Automobiles Ltd'],['THCCL','Thatta Cement Company'],['SAZEW','Sazgar Engineering Works'],['NML','Nishat Mills Ltd'],['SSGC','Sui Southern Gas Co. Ltd'],['PIBTL','Pakistan International Bulk Terminal Ltd'],['SNGP','Sui Northern Gas Pipelines Ltd'],['SEARL','Searle Company Ltd'],['NCPL','Nishat Chunian Power Ltd'],['LOTCHEM','Lotte Chemical Pakistan Ltd'],['FATIMA','Fatima Fertilizer Co. Ltd'],['JVDC','Javedan Corporation Ltd'],['HCAR','Honda Atlas Cars'],['CPHL','Citi Pharma Limited'],['CHCC','Cherat Cement Co. Ltd'],['GLAXO','GlaxoSmithKline Pakistan'],['AGP','AGP Limited'],['TPLRF1','TPL REIT Fund 1'],['FFL','Fauji Foods Ltd'],['PIOC','Pioneer Cement Ltd'],['POWER','Power Cement Ltd'],['ISL','International Steels Ltd'],['TGL','Tariq Glass Industries Ltd'],['APL','Attock Petroleum Ltd'],['SRVI','Service Industries Ltd']];

function f_get($s, $key, $from) {
  $c = curl_init("https://eodhd.com/api/eod/$s.KAR?".http_build_query(['api_token'=>$key,'fmt'=>'json','period'=>'d','from'=>$from]));
  curl_setopt_array($c, [CURLOPT_RETURNTRANSFER=>1, CURLOPT_TIMEOUT=>15, CURLOPT_CONNECTTIMEOUT=>6, CURLOPT_USERAGENT=>'gold-watch/1 (personal)']);
  $b = curl_exec($c); $r = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c); return [$r, json_decode((string)$b, true)];
}
function f_measure($b) {                                         // trend and trading size from one year of days
  $n = count($b); if ($n < 120) return null; $c = array_column($b, 0); $v = array_column($b, 1); $e = $f = $c[0]; $hi = 0; $jump = false;
  foreach ($c as $i=>$x) { $e += ($x-$e)*2/201; $f += ($x-$f)*2/51; $hi = max($hi,$x); if ($i && abs(log($x/$c[$i-1])) > .16) $jump = true; }
  $a = array_sum(array_slice($c, 0, 60))/60; $e += 0; $last = end($c); $t = []; for ($i = max(0,$n-60); $i < $n; $i++) $t[] = $c[$i]*$v[$i]; sort($t);
  return ['c'=>$last,'day'=>array_key_last($b),'vs200'=>round(100*($last/$e-1),1),'falling'=>$last < $e && $f < $e,'dd'=>round(100*($last/$hi-1),1),'cr'=>round($t[intdiv(count($t),2)]/1e7,2),'jump'=>$jump];
}
function f_acct($key) {                                          // costs nothing: what this key may still use
  $c = curl_init('https://eodhd.com/api/user?'.http_build_query(['api_token'=>$key,'fmt'=>'json'])); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER=>1, CURLOPT_TIMEOUT=>12, CURLOPT_CONNECTTIMEOUT=>6, CURLOPT_USERAGENT=>'gold-watch/1 (personal)']);
  $b = curl_exec($c); $r = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c); return [$r, json_decode((string)$b, true)];
}
function f_bulk($key) {
  $c = curl_init('https://eodhd.com/api/eod-bulk-last-day/KAR?'.http_build_query(['api_token'=>$key,'fmt'=>'json'])); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER=>1, CURLOPT_TIMEOUT=>30, CURLOPT_CONNECTTIMEOUT=>6, CURLOPT_USERAGENT=>'gold-watch/1 (personal)']);
  $b = curl_exec($c); $r = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c); return [$r, json_decode((string)$b, true)];
}
