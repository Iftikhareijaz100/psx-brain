<?php
/* Asks a language model, with the owner's own free key. The keys stay in keys.json on this server, outside the website folder, and travel only in the request header. */
if (!defined('GOLD')) { http_response_code(404); exit; }
const M_DEEP = ['gemini-4-hydrogen','gemini-3.8-flash','gemini-3.6-flash','gemini-3.5-flash-lite','gemini-2.5-flash-lite'];
const M_FAST = ['gemini-3.5-flash-lite','gemini-3.1-flash-lite','gemini-2.5-flash-lite','gemini-3.6-flash'];
function m_http($url, $head, $body, $t = 50) {
  $c = curl_init($url); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER=>1, CURLOPT_TIMEOUT=>$t, CURLOPT_CONNECTTIMEOUT=>8, CURLOPT_POST=>1, CURLOPT_POSTFIELDS=>json_encode($body, JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE), CURLOPT_HTTPHEADER=>array_merge(['Content-Type: application/json'], $head)]);
  $b = curl_exec($c); $r = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c); return [$r, (string)$b];
}
function m_json($t) { $a = strpos($t, '{'); $b = strrpos($t, '}'); if ($a === false || $b === false || $b <= $a) return null; $j = json_decode(substr($t, $a, $b-$a+1), true); return is_array($j) ? $j : null; }
function m_on($dir) { $K = g_load("$dir/keys.json"); return !empty($K['gemini']) || !empty($K['groq']); }
function m_llm($dir, $now, $sys, $user, $deep, $http = 'm_http', $t = 50) {   // tries one model after the other. Returns [the answer as text, the model]
  $K = g_load("$dir/keys.json"); $A = g_load("$dir/ai.json"); $day = gmdate('Y-m-d', $now-8*3600); if (($A['day'] ?? '') !== $day) { $A['day'] = $day; $A['n'] = []; } $out = ['', '']; $A['err'] = '';
  $try = []; if (!empty($K['gemini'])) foreach ($deep ? M_DEEP : M_FAST as $m) $try[] = ['gemini', $m]; if (!empty($K['groq'])) foreach (['openai/gpt-oss-120b','openai/gpt-oss-20b'] as $m) $try[] = ['groq', $m]; $calls = 0;
  foreach ($try as [$who, $m]) { if (($A['rest'][$m] ?? 0) > $now || ($A['rest'][$who] ?? 0) > $now) continue; if (++$calls > 4) break;
    if ($who === 'gemini') { [$r, $b] = $http("https://generativelanguage.googleapis.com/v1beta/models/$m:generateContent", ["x-goog-api-key: {$K['gemini']}"], ['systemInstruction'=>['parts'=>[['text'=>$sys]]],'contents'=>[['role'=>'user','parts'=>[['text'=>$user]]]],'generationConfig'=>['temperature'=>.2,'maxOutputTokens'=>6000]], $t); $j = json_decode($b, true); $x = ''; foreach ($j['candidates'][0]['content']['parts'] ?? [] as $p) if (empty($p['thought'])) $x .= $p['text'] ?? ''; }
    else { [$r, $b] = $http('https://api.groq.com/openai/v1/chat/completions', ["Authorization: Bearer {$K['groq']}"], ['model'=>$m,'temperature'=>.2,'max_completion_tokens'=>3000,'messages'=>[['role'=>'system','content'=>$sys],['role'=>'user','content'=>$user]]], $t); $x = json_decode($b, true)['choices'][0]['message']['content'] ?? ''; }
    $A['n'][$m] = ($A['n'][$m] ?? 0)+1; if ($r === 200 && $x !== '') { $A['ok'] = $now; $A['by'] = $m; $A['err'] = ''; $out = [$x, $m]; break; }
    $bad = $r === 401 || $r === 403 || ($r === 400 && stripos($b, 'API key') !== false); $A['err'] = $bad ? ($who === 'gemini' ? 'The Google key was not accepted. Check it and enter it again.' : 'The Groq key was not accepted.') : ($r === 429 ? 'The free questions of today are used up for one model.' : "No answer ($r).");
    if ($bad) $A['rest'][$who] = $now+3600; elseif ($r === 429) $A['rest'][$m] = stripos($b, 'PerDay') !== false || stripos($b, 'per day') !== false ? strtotime("$day UTC")+86400+8*3600+120 : $now+90; elseif ($r === 404 || $r === 400) $A['rest'][$m] = $now+86400; else $A['rest'][$m] = $now+600; }
  $A['rest'] = array_filter($A['rest'] ?? [], fn($z)=>$z > $now); g_save("$dir/ai.json", $A); return $out;
}
