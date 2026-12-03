<?php
/**
 * Manufacturer product photo → the store's gallery format: white square
 * 1000×1000, product centred, ~6% margin, WebP. Transparent pixels become
 * white; with --bg, a flat light studio background (e.g. Microsoft's
 * #f2f2f2) reachable from the edges is flood-filled to white.
 *
 *   php square-photo.php in.png out.webp [--bg]
 */
[$_, $in, $out] = $argv;
$flatten_bg = in_array('--bg', $argv, true);
$strict     = in_array('--strict', $argv, true); // refuse photos that are not on a white/light studio background

$src = imagecreatefromstring(file_get_contents($in));
$w = imagesx($src); $h = imagesy($src);

// Flatten onto white.
$img = imagecreatetruecolor($w, $h);
imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
imagecopy($img, $src, 0, 0, 0, 0, $w, $h);

$rgb = function ($x, $y) use ($img) { $c = imagecolorat($img, $x, $y); return [($c >> 16) & 255, ($c >> 8) & 255, $c & 255]; };

if ($flatten_bg) {
	[$r0, $g0, $b0] = $rgb(2, 2);
	$tol = 10; $white = imagecolorallocate($img, 255, 255, 255);
	$seen = array_fill(0, $w * $h, false); $stack = [];
	for ($x = 0; $x < $w; $x++) { $stack[] = [$x, 0]; $stack[] = [$x, $h - 1]; }
	for ($y = 0; $y < $h; $y++) { $stack[] = [0, $y]; $stack[] = [$w - 1, $y]; }
	while ($stack) {
		[$x, $y] = array_pop($stack);
		if ($x < 0 || $y < 0 || $x >= $w || $y >= $h) continue;
		$i = $y * $w + $x; if ($seen[$i]) continue; $seen[$i] = true;
		[$r, $g, $b] = $rgb($x, $y);
		if (abs($r - $r0) > $tol || abs($g - $g0) > $tol || abs($b - $b0) > $tol) continue;
		imagesetpixel($img, $x, $y, $white);
		$stack[] = [$x + 1, $y]; $stack[] = [$x - 1, $y]; $stack[] = [$x, $y + 1]; $stack[] = [$x, $y - 1];
	}
}

if ($strict) {
	// Border samples: a product shot on white has (almost) all of them white.
	$white = 0; $total = 0;
	foreach ([0.01, 0.5, 0.99] as $fx) foreach ([0.01, 0.99] as $fy) {
		foreach ([[$fx, $fy], [$fy, $fx]] as [$ax, $ay]) {
			[$r, $g, $b] = $rgb((int) ($ax * ($w - 1)), (int) ($ay * ($h - 1)));
			$total++; if ($r > 240 && $g > 240 && $b > 240) $white++;
		}
	}
	if ($white < $total - 1) { fwrite(STDERR, basename($in) . ": not on white, skipped\n"); exit(2); }
}

// Content box: anything not near-white.
$minx = $w; $miny = $h; $maxx = 0; $maxy = 0;
for ($y = 0; $y < $h; $y++) for ($x = 0; $x < $w; $x++) {
	[$r, $g, $b] = $rgb($x, $y);
	if ($r < 246 || $g < 246 || $b < 246) { $minx = min($minx, $x); $maxx = max($maxx, $x); $miny = min($miny, $y); $maxy = max($maxy, $y); }
}
$cw = $maxx - $minx + 1; $ch = $maxy - $miny + 1;

$S = 1000; $box = 880;
$scale = min($box / $cw, $box / $ch);
$nw = (int) round($cw * $scale); $nh = (int) round($ch * $scale);
$dst = imagecreatetruecolor($S, $S);
imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
imagecopyresampled($dst, $img, (int) (($S - $nw) / 2), (int) (($S - $nh) / 2), $minx, $miny, $nw, $nh, $cw, $ch);
imagewebp($dst, $out, 88);
printf("%s -> %s (content %dx%d, scale %.2f)\n", basename($in), basename($out), $cw, $ch, $scale);
