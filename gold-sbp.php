<?php
/* One question to the open data service of the State Bank of Pakistan, with the owner's own free key. The key stays in keys.json on this server, outside the website folder. */
if (!defined('GOLD')) { http_response_code(404); exit; }
function e_sbp_get($key, $id, $now) { $c = curl_init('https://easydata.sbp.org.pk/api/v1/series/'.$id.'/data?'.http_build_query(['api_key'=>$key,'format'=>'json','start_date'=>gmdate('Y-m-d', $now-800*86400),'end_date'=>gmdate('Y-m-d', $now)])); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER=>1,CURLOPT_TIMEOUT=>20,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_USERAGENT=>'PSX-Brain personal reader (1 user, daily)']); $b = curl_exec($c); $r = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c); return [$r, (string)$b]; }
