#!/usr/bin/env php
<?php
declare(strict_types=1);

function fail(string $message): never {
    fwrite(STDERR, "Error: $message\n");
    exit(1);
}

$options = getopt('', ['output:', 'quality:', 'help'], $index);
if (isset($options['help'])) {
    echo "Usage: panorama [--output=./output] [--quality=95] <image>\n";
    exit(0);
}
$input = $argv[$index] ?? '';
$output = $options['output'] ?? './output';
$quality = filter_var($options['quality'] ?? 95, FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1, 'max_range' => 100]]);
if ($quality === false || !is_file($input) || !is_readable($input)) {
    fail('Invalid input file or JPEG quality.');
}
try {
    $image = new Imagick();
    $image->readImage($input . '[0]');
    // Normalize all EXIF orientations without relying on autoOrientImage().
    switch ($image->getImageOrientation()) {
        case Imagick::ORIENTATION_TOPRIGHT:
            $image->flopImage();
            break;
        case Imagick::ORIENTATION_BOTTOMRIGHT:
            $image->rotateImage(new ImagickPixel('none'), 180);
            break;
        case Imagick::ORIENTATION_BOTTOMLEFT:
            $image->flipImage();
            break;
        case Imagick::ORIENTATION_LEFTTOP:
            $image->transposeImage();
            break;
        case Imagick::ORIENTATION_RIGHTTOP:
            $image->rotateImage(new ImagickPixel('none'), 90);
            break;
        case Imagick::ORIENTATION_RIGHTBOTTOM:
            $image->transverseImage();
            break;
        case Imagick::ORIENTATION_LEFTBOTTOM:
            $image->rotateImage(new ImagickPixel('none'), 270);
            break;
    }
    $image->setImageOrientation(Imagick::ORIENTATION_TOPLEFT);
    $image->setImagePage(0, 0, 0, 0);
    $image->transformImageColorspace(Imagick::COLORSPACE_SRGB);
    $width = $image->getImageWidth();
    $height = $image->getImageHeight();
    // Use the largest valid slide count to approach the ideal 4:5 ratio.
    $count = min(20, (int) floor(($width * 5) / ($height * 4)));
    if ($count < 1 || $width / ($height * $count) > 1.91) {
        fail('Cannot fit image into 1–20 slides with aspect ratios from 0.8 to 1.91.');
    }
    $slideWidth = 1080;
    $slideHeight = max(566, min(1350, (int) round($height * $slideWidth * $count / $width)));
    if (!is_dir($output) && !mkdir($output, 0755, true) && !is_dir($output)) {
        fail('Cannot create output directory.');
    }
    $image->resizeImage($slideWidth * $count, $slideHeight, Imagick::FILTER_LANCZOS, 1);
    $image->setImageBackgroundColor(new ImagickPixel('white'));
    $image->setImageAlphaChannel(Imagick::ALPHACHANNEL_REMOVE);
    $basename = pathinfo($input, PATHINFO_FILENAME);
    for ($i = 0; $i < $count; $i++) {
        $slide = clone $image;
        $slide->cropImage($slideWidth, $slideHeight, $i * $slideWidth, 0);
        $slide->setImagePage(0, 0, 0, 0);
        $slide->setImageFormat('jpeg');
        $slide->setImageDepth(8);
        $slide->setImageCompressionQuality($quality);
        $slide->setSamplingFactors(['1x1', '1x1', '1x1']);
        $profiles = $slide->getImageProfiles('icc', true);
        $slide->stripImage();
        foreach ($profiles as $name => $profile) {
            $slide->profileImage($name, $profile);
        }
        $filename = sprintf('%s/%s_%02d.jpg', rtrim($output, '/'), $basename, $i + 1);
        if (!$slide->writeImage($filename)) {
            fail("Cannot write $filename");
        }
        $slide->clear();
        echo "$filename\n";
    }
    printf("%d slides, %dx%d\n", $count, $slideWidth, $slideHeight);
} catch (Throwable $e) {
    fail($e->getMessage());
}
