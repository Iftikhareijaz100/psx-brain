<?php
// Runs once: fetches the page's free font (Archivo, open licence) and draws its icons. Safe to run again.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$out = $argv[1] ?? __DIR__.'/domains/solarrequests.com/public_html/gold'; $say = [];
if (!is_file("$out/font.woff2")) {
  $c = curl_init('https://cdn.jsdelivr.net/npm/@fontsource-variable/archivo@5.3.1/files/archivo-latin-standard-normal.woff2'); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER=>1, CURLOPT_TIMEOUT=>30]); $f = (string)curl_exec($c); curl_close($c);
  if (hash('sha256', $f) === 'e3a28eade21a900c7155a247757f4b2834c07bb7ef07ad7efa55cebaac1e8f5e') { file_put_contents("$out/font.woff2", $f); $say[] = 'font ok'; } else $say[] = 'font not the expected one, '.strlen($f).' bytes';
} else $say[] = 'font there';
function icon($n, $file, $badge) {
  $k = 4*$n; $u = $k/256; $m = imagecreatetruecolor($k, $k); imagesavealpha($m, true); imagealphablending($m, false);
  $bg = $badge ? imagecolorallocatealpha($m,0,0,0,127) : imagecolorallocate($m,255,199,44); $ink = $badge ? imagecolorallocate($m,255,255,255) : imagecolorallocate($m,0,0,0); imagefill($m,0,0,$bg);
  $s = $badge ? .95 : .72; $o = 128*(1-$s); $X = fn($x)=>(int)round(($x*$s+$o)*$u); imagefilledrectangle($m, $badge ? $X(0) : 0, $X(168), $badge ? $X(256) : $k, $X(184), $ink);
  $p = [[20,66],[84,120],[132,84],[182,176],[242,40]]; $w = 13*$s*$u;
  foreach ($p as $i=>[$x,$y]) { imagefilledellipse($m, $X($x), $X($y), (int)(2*$w), (int)(2*$w), $ink); if (!$i) continue; [$a,$b] = $p[$i-1]; $dx = $X($x)-$X($a); $dy = $X($y)-$X($b); $l = hypot($dx,$dy); $nx = -$dy/$l*$w; $ny = $dx/$l*$w;
    imagefilledpolygon($m, array_map('intval', [$X($a)+$nx,$X($b)+$ny,$X($x)+$nx,$X($y)+$ny,$X($x)-$nx,$X($y)-$ny,$X($a)-$nx,$X($b)-$ny]), $ink); }
  $r = imagecreatetruecolor($n, $n); imagesavealpha($r, true); imagealphablending($r, false); imagecopyresampled($r, $m, 0,0,0,0, $n,$n,$k,$k); return imagepng($r, $file);
}
if (function_exists('imagecreatetruecolor')) { icon(192, "$out/icon-192.png", false); icon(512, "$out/icon-512.png", false); icon(96, "$out/badge.png", true); $say[] = 'icons ok'; } else $say[] = 'no picture support';
echo implode(', ', $say), "\n";
