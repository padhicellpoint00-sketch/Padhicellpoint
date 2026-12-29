<?php

/**
 * Resize and compress studio product images for fast mobile delivery during Docker build.
 */
$files = glob(__DIR__ . '/../public/images/*.{jpg,jpeg,png}', GLOB_BRACE) ?: [];

foreach ($files as $file) {
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $src = ($ext === 'png') ? @imagecreatefrompng($file) : @imagecreatefromjpeg($file);
    if (!$src) {
        continue;
    }

    $w = imagesx($src);
    $h = imagesy($src);
    if ($w <= 0 || $h <= 0) {
        imagedestroy($src);
        continue;
    }

    $maxW = 720;
    $nw = ($w > $maxW) ? $maxW : $w;
    $nh = max(1, (int) round($h * ($nw / $w)));

    $dst = imagecreatetruecolor($nw, $nh);
    if ($ext === 'png') {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $nw, $nh, $transparent);
    }

    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

    if ($ext === 'png') {
        imagepng($dst, $file, 8);
    } else {
        imageinterlace($dst, true);
        imagejpeg($dst, $file, 80);
    }

    imagedestroy($src);
    imagedestroy($dst);
}
