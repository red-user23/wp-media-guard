# WP Media Guard Assets

## Default Watermark

This directory should contain a default watermark PNG file named `default-watermark.png`.

### Creating the Default Watermark

You can create a simple watermark PNG using any image editor. Here are the recommended specifications:

- **Format:** PNG with transparency
- **Recommended size:** 200x200 pixels (will be scaled automatically)
- **Background:** Transparent
- **Content:** Simple logo or text (e.g., "© Your Site")

### Using ImageMagick (Command Line)

If you have ImageMagick installed, you can create a simple text watermark:

```bash
convert -size 200x50 xc:none -font Arial -pointsize 20 -fill "rgba(255,255,255,0.8)" \
  -gravity center -annotate +0+0 "© Protected" default-watermark.png
```

### Using PHP GD (Script)

Create and run this PHP script to generate a simple watermark:

```php
<?php
$width = 200;
$height = 50;

$image = imagecreatetruecolor($width, $height);
imagesavealpha($image, true);

$transparent = imagecolorallocatealpha($image, 0, 0, 0, 127);
imagefill($image, 0, 0, $transparent);

$white = imagecolorallocatealpha($image, 255, 255, 255, 40);
$font = 5; // Built-in font

$text = '© Protected';
$textWidth = imagefontwidth($font) * strlen($text);
$textHeight = imagefontheight($font);

$x = ($width - $textWidth) / 2;
$y = ($height - $textHeight) / 2;

imagestring($image, $font, $x, $y, $text, $white);

imagepng($image, 'default-watermark.png');
imagedestroy($image);

echo "Watermark created: default-watermark.png\n";
```

Save this as `create-watermark.php` in this directory and run:

```bash
php create-watermark.php
```

### Using Online Tools

You can also create a watermark using online tools like:
- Canva (https://www.canva.com)
- Photopea (https://www.photopea.com)
- GIMP (free desktop software)

Just make sure to export as PNG with transparency enabled.

### SVG Template

A simple SVG version is included (`default-watermark.svg`) that you can convert to PNG using:

```bash
# Using ImageMagick
convert -background none default-watermark.svg default-watermark.png

# Using Inkscape
inkscape default-watermark.svg --export-png=default-watermark.png --export-width=200
```

## Note

If no watermark is found, the watermark feature will simply be disabled. You can always upload a custom watermark via the WordPress admin settings.
