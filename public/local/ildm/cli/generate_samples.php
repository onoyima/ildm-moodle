<?php
/**
 * Generate synthetic sample profile images for ILDM demo testing.
 *
 * Run with: php public/local/ildm/cli/generate_samples.php
 *
 * These are fictional illustrations, not real people. They are suitable for
 * testing upload, storage and capture flows. Use real front-facing photos for
 * production face verification.
 */

$dir = dirname(__DIR__) . '/samples';
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}

function colour($image, string $hex) {
    $hex = ltrim($hex, '#');
    return imagecolorallocate($image,
        hexdec(substr($hex, 0, 2)),
        hexdec(substr($hex, 2, 2)),
        hexdec(substr($hex, 4, 2))
    );
}

function draw_sample(string $path, array $person): void {
    $image = imagecreatetruecolor(640, 640);
    $background = colour($image, '#e8edf1');
    imagefill($image, 0, 0, $background);

    $skin = colour($image, $person['skin']);
    $skinshade = colour($image, $person['shade']);
    $hair = colour($image, $person['hair']);
    $shirt = colour($image, $person['shirt']);
    $dark = colour($image, '#26313a');
    $white = colour($image, '#ffffff');
    $mouth = colour($image, '#8c4a4a');

    // Shoulders and neck.
    imagefilledellipse($image, 320, 770, 600, 400, $shirt);
    imagefilledrectangle($image, 265, 420, 375, 560, $skin);
    imagefilledellipse($image, 320, 500, 120, 90, $skinshade);

    // Hair behind the head for longer styles.
    if (!empty($person['longhair'])) {
        imagefilledellipse($image, 320, 285, 330, 430, $hair);
    }

    // Ears and face.
    imagefilledellipse($image, 186, 315, 46, 86, $skin);
    imagefilledellipse($image, 454, 315, 46, 86, $skin);
    imagefilledellipse($image, 320, 300, 268, 330, $skin);

    // Soft face shading.
    imagesetthickness($image, 1);
    imagefilledellipse($image, 372, 370, 120, 170, $skinshade);

    // Hair fringe / short hair.
    imagefilledellipse($image, 320, 176, 292, 190, $hair);
    imagefilledellipse($image, 208, 210, 110, 120, $hair);
    imagefilledellipse($image, 432, 210, 110, 120, $hair);

    // Eyebrows.
    imagesetthickness($image, 9);
    imageline($image, 245, 265, 292, 258, $hair);
    imageline($image, 348, 258, 395, 265, $hair);

    // Eyes.
    imagefilledellipse($image, 267, 300, 52, 30, $white);
    imagefilledellipse($image, 373, 300, 52, 30, $white);
    imagefilledellipse($image, 268, 301, 20, 22, $dark);
    imagefilledellipse($image, 372, 301, 20, 22, $dark);
    imagefilledellipse($image, 274, 294, 6, 6, $white);
    imagefilledellipse($image, 378, 294, 6, 6, $white);

    // Nose.
    imagesetthickness($image, 6);
    imageline($image, 320, 305, 314, 365, $skinshade);
    imagefilledellipse($image, 320, 370, 30, 18, $skinshade);

    // Mouth.
    imagesetthickness($image, 7);
    imagearc($image, 320, 415, 100, 46, 10, 170, $mouth);
    imagefilledellipse($image, 320, 420, 78, 8, $mouth);

    // Collar detail.
    imagesetthickness($image, 5);
    imageline($image, 265, 520, 320, 590, $white);
    imageline($image, 375, 520, 320, 590, $white);

    imagejpeg($image, $path, 92);
    imagedestroy($image);
    echo 'Created ' . basename($path) . PHP_EOL;
}

$people = [
    'sample-trainer.jpg' => [
        'skin' => '#c98d63', 'shade' => '#b97a52', 'hair' => '#2d2018',
        'shirt' => '#264a63', 'longhair' => false,
    ],
    'sample-learner1.jpg' => [
        'skin' => '#e0b090', 'shade' => '#cf9a78', 'hair' => '#4a2f1c',
        'shirt' => '#2f5b82', 'longhair' => true,
    ],
    'sample-learner2.jpg' => [
        'skin' => '#a86f4d', 'shade' => '#945e40', 'hair' => '#1b1714',
        'shirt' => '#4d5f3a', 'longhair' => false,
    ],
    'sample-learner3.jpg' => [
        'skin' => '#d9a07f', 'shade' => '#c68a6a', 'hair' => '#33221b',
        'shirt' => '#6f324a', 'longhair' => true,
    ],
];

foreach ($people as $filename => $person) {
    draw_sample($dir . '/' . $filename, $person);
}
