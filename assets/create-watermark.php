#!/usr/bin/env php
<?php
/**
 * Simple script to create a default watermark PNG
 * Run: php create-watermark.php
 */

$width = 200;
$height = 50;
$outputFile = __DIR__ . '/default-watermark.png';

if (!extension_loaded('gd')) {
    die("Error: GD extension is not loaded. Please install it first.\n");
}

// Create transparent image
$image = imagecreatetruecolor($width, $height);
imagesavealpha($image, true);

// Fill with transparent background
$transparent = imagecolorallocatealpha($image, 0, 0, 0, 127);
imagefill($image, 0, 0, $transparent);

// Create semi-transparent white color for text
$white = imagecolorallocatealpha($image, 255, 255, 255, 40);

// Use built-in font
$font = 5;
$text = '© Protected';

// Calculate text position (centered)
$textWidth = imagefontwidth($font) * strlen($text);
$textHeight = imagefontheight($font);
$x = (int)(($width - $textWidth) / 2);
$y = (int)(($height - $textHeight) / 2);

// Draw text
imagestring($image, $font, $x, $y, $text, $white);

// Save PNG
if (imagepng($image, $outputFile)) {
    echo "✓ Watermark created successfully: $outputFile\n";
    echo "  Size: {$width}x{$height} pixels\n";
    echo "  Format: PNG with transparency\n";
} else {
    echo "✗ Failed to create watermark file.\n";
}

// Clean up
imagedestroy($image);
