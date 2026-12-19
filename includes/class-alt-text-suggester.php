<?php
/**
 * Filename-to-alt-text suggestion logic.
 *
 * Pure PHP with no WordPress dependencies, so it can be unit tested
 * with plain `php` CLI. Suggestions are only ever a starting point:
 * the admin UI presents them in editable fields and nothing is
 * written until a user reviews and submits the form.
 *
 * @package WP_Alt_Text_Auditor
 */

if ( ! class_exists( 'WPATA_Alt_Text_Suggester' ) ) {

	/**
	 * Builds a human-readable alt-text suggestion from an image filename.
	 */
	class WPATA_Alt_Text_Suggester {

		/**
		 * Tokens that carry no descriptive meaning in a filename.
		 *
		 * @var string[]
		 */
		private static $noise_tokens = array(
			'img',
			'image',
			'images',
			'photo',
			'photos',
			'pic',
			'pics',
			'dsc',
			'dscn',
			'pxl',
			'screenshot',
			'untitled',
			'final',
			'edited',
			'edit',
			'copy',
			'scaled',
			'resized',
			'compressed',
			'optimized',
			'optimised',
			'web',
			'www',
			'http',
			'https',
			'com',
			'png',
			'jpg',
			'jpeg',
			'gif',
			'webp',
			'svg',
			'avif',
		);

		/**
		 * Suggest alt text from a filename (or path/URL).
		 *
		 * Examples:
		 *  - "steel-cabinet-handle-1200x800.jpg"  -> "Steel cabinet handle"
		 *  - "IMG_20240101_kitchen_sink.webp"     -> "Kitchen sink"
		 *  - "myProductPhoto-final-v2.png"        -> "My product"
		 *
		 * @param string $filename Filename, path, or URL of the image.
		 * @return string Suggestion, or empty string if nothing meaningful remains.
		 */
		public static function from_filename( $filename ) {
			$name = trim( (string) $filename );
			if ( '' === $name ) {
				return '';
			}

			// Strip query string / fragment, then take the basename.
			$name = preg_split( '/[?#]/', $name );
			$name = $name[0];
			$name = str_replace( '\\', '/', $name );
			$pos  = strrpos( $name, '/' );
			if ( false !== $pos ) {
				$name = substr( $name, $pos + 1 );
			}

			$name = rawurldecode( $name );

			// Strip the extension.
			$name = preg_replace( '/\.[a-zA-Z0-9]{2,5}$/', '', $name );

			// Split camelCase / PascalCase boundaries: myProduct -> my Product.
			$name = preg_replace( '/(?<=[a-z0-9])(?=[A-Z])/', ' ', $name );
			$name = preg_replace( '/(?<=[A-Z])(?=[A-Z][a-z])/', ' ', $name );

			// Separators become spaces.
			$name = str_replace( array( '-', '_', '+', '.' ), ' ', $name );

			// Drop dimension tokens such as 1200x800 or 800×600.
			$name = preg_replace( '/\b\d+\s*[x×]\s*\d+\b/u', ' ', $name );

			// Drop long hex/hash-like tokens (cache busters, upload hashes).
			$name = preg_replace( '/\b[a-f0-9]{8,}\b/i', ' ', $name );

			$words = preg_split( '/\s+/', strtolower( trim( $name ) ) );
			$kept  = array();

			foreach ( $words as $word ) {
				$word = trim( $word, " \t\n\r\0\x0B'\"()[]{}" );
				if ( '' === $word ) {
					continue;
				}
				// Pure numbers (dates, counters, sizes) are not descriptive.
				if ( preg_match( '/^\d+$/', $word ) ) {
					continue;
				}
				// Version markers: v2, ver3, rev1.
				if ( preg_match( '/^(v|ver|version|rev)\d+$/', $word ) ) {
					continue;
				}
				// Camera/app codes: wa0012, dsc0042, px12345.
				if ( preg_match( '/^[a-z]{1,3}\d{3,}$/', $word ) ) {
					continue;
				}
				// Trailing digits on a word: handle2 -> handle, but keep
				// meaningful alphanumerics such as "3d" or "4k".
				if ( preg_match( '/^([a-z]{3,})\d+$/', $word, $m ) ) {
					$word = $m[1];
				}
				if ( in_array( $word, self::$noise_tokens, true ) ) {
					continue;
				}
				// Skip immediate repeats: "handle handle".
				if ( ! empty( $kept ) && end( $kept ) === $word ) {
					continue;
				}
				$kept[] = $word;
			}

			if ( empty( $kept ) ) {
				return '';
			}

			$suggestion = implode( ' ', $kept );

			// Keep suggestions concise; alt text is not a caption essay.
			if ( strlen( $suggestion ) > 125 ) {
				$suggestion = rtrim( substr( $suggestion, 0, 125 ) );
				$last_space = strrpos( $suggestion, ' ' );
				if ( false !== $last_space && $last_space > 60 ) {
					$suggestion = substr( $suggestion, 0, $last_space );
				}
			}

			return ucfirst( $suggestion );
		}

		/**
		 * Suggest alt text, preferring the filename and falling back
		 * to the attachment title when the filename says nothing useful.
		 *
		 * @param string $filename Attachment filename, path, or URL.
		 * @param string $title    Attachment title, if any.
		 * @return string Suggestion, or empty string.
		 */
		public static function suggest( $filename, $title = '' ) {
			$suggestion = self::from_filename( $filename );
			if ( '' !== $suggestion ) {
				return $suggestion;
			}

			$title = trim( preg_replace( '/\s+/', ' ', (string) $title ) );
			if ( '' === $title ) {
				return '';
			}

			// Titles are often just the filename again; run them through
			// the same cleaning so "IMG_1234" does not slip through.
			return self::from_filename( $title );
		}
	}
}
