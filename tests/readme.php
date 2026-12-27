<?php
/**
 * WordPress.org cuts readme sections that are too long. It adds sections it
 * does not know, such as "External services", to the description.
 *
 * php tests/readme.php [file]
 *
 * @package Mantrio
 */

$mantrio_file  = isset( $argv[1] ) ? $argv[1] : dirname( __DIR__ ) . '/readme.txt';
$mantrio_parts = preg_split( '/^==\s*([^=].*?)\s*==\s*$/m', file_get_contents( $mantrio_file ), -1, PREG_SPLIT_DELIM_CAPTURE ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
$mantrio_known = array(
	'description'                => 'description',
	'installation'               => 'installation',
	'frequently asked questions' => 'faq',
	'screenshots'                => 'screenshots',
	'changelog'                  => 'changelog',
	'upgrade notice'             => 'upgrade notice',
);
$mantrio_limit = array(
	'faq'       => 5000,
	'changelog' => 5000,
);
$mantrio_texts = array();

for ( $mantrio_i = 1, $mantrio_n = count( $mantrio_parts ); $mantrio_i < $mantrio_n; $mantrio_i += 2 ) {
	$mantrio_name = strtolower( $mantrio_parts[ $mantrio_i ] );
	$mantrio_key  = isset( $mantrio_known[ $mantrio_name ] ) ? $mantrio_known[ $mantrio_name ] : 'description';

	$mantrio_texts[ $mantrio_key ] = ( isset( $mantrio_texts[ $mantrio_key ] ) ? $mantrio_texts[ $mantrio_key ] . "\n" . $mantrio_parts[ $mantrio_i ] : '' ) . $mantrio_parts[ $mantrio_i + 1 ];
}

$mantrio_bad = 0;

foreach ( $mantrio_texts as $mantrio_key => $mantrio_text ) {
	$mantrio_words = count( preg_split( '/\s+/u', trim( $mantrio_text ) ) );
	$mantrio_max   = isset( $mantrio_limit[ $mantrio_key ] ) ? $mantrio_limit[ $mantrio_key ] : 2500;
	$mantrio_long  = $mantrio_words >= $mantrio_max;
	$mantrio_bad  += $mantrio_long ? 1 : 0;

	printf( "%s %s: %d of %d words\n", $mantrio_long ? 'TOO LONG' : 'ok', $mantrio_key, $mantrio_words, $mantrio_max ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

exit( $mantrio_bad ? 1 : 0 );
