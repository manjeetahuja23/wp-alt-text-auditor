<?php
/**
 * Unit tests for WPATA_Alt_Text_Suggester.
 *
 * Pure PHP, no WordPress required:
 *   php tests/test-suggester.php
 *
 * Exits 0 when every case passes, 1 otherwise.
 *
 * @package WP_Alt_Text_Auditor
 */

require_once dirname( __DIR__ ) . '/includes/class-alt-text-suggester.php';

$cases = array(
	// filename => expected suggestion.
	'steel-cabinet-handle-1200x800.jpg'        => 'Steel cabinet handle',
	'IMG_20240101_kitchen_sink.webp'           => 'Kitchen sink',
	'myProductPhoto-final-v2.png'              => 'My product',
	'red-running-shoes-side-view.jpeg'         => 'Red running shoes side view',
	'/wp-content/uploads/2026/12/team-photo-rajkot-office.jpg' => 'Team rajkot office',
	'https://example.com/uploads/blue%20ceramic%20mug.jpg?ver=3' => 'Blue ceramic mug',
	'DSC_0042.JPG'                             => '',
	'IMG_1234.png'                             => '',
	'untitled.png'                             => '',
	''                                         => '',
	'3d-face-roller-massager-800x800-scaled.jpg' => '3d face roller massager',
	'handle-handle-brass.jpg'                  => 'Handle brass',
	'IMG-20231225-WA0012.jpg'                  => '',
	'hero-banner-homepage-v3-final-edited.webp' => 'Hero banner homepage',
	'crunch-fitness-kitchener-personal-training.jpg' => 'Crunch fitness kitchener personal training',
);

$failures = 0;
foreach ( $cases as $input => $expected ) {
	$actual = WPATA_Alt_Text_Suggester::from_filename( $input );
	if ( $actual === $expected ) {
		echo "PASS  {$input}  =>  \"{$actual}\"\n";
	} else {
		$failures++;
		echo "FAIL  {$input}  =>  \"{$actual}\" (expected \"{$expected}\")\n";
	}
}

// suggest() falls back to a cleaned title when the filename says nothing.
$fallback_cases = array(
	array( 'IMG_1234.jpg', 'Brass Cabinet Handle', 'Brass cabinet handle' ),
	array( 'steel-handle.jpg', 'Ignored Title Here', 'Steel handle' ),
	array( 'IMG_1234.jpg', '', '' ),
);

foreach ( $fallback_cases as $case ) {
	list( $file, $title, $expected ) = $case;
	$actual = WPATA_Alt_Text_Suggester::suggest( $file, $title );
	if ( $actual === $expected ) {
		echo "PASS  suggest({$file}, {$title})  =>  \"{$actual}\"\n";
	} else {
		$failures++;
		echo "FAIL  suggest({$file}, {$title})  =>  \"{$actual}\" (expected \"{$expected}\")\n";
	}
}

$total = count( $cases ) + count( $fallback_cases );
echo "\n" . ( $total - $failures ) . "/{$total} tests passed.\n";

exit( $failures > 0 ? 1 : 0 );
