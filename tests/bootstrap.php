<?php
/**
 * PHPUnit bootstrap.
 *
 * @package SPMC4WP\Tests
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || define( 'ABSPATH', __DIR__ . '/' );

require_once dirname(__DIR__) . '/vendor/autoload.php';

// Core functions the plugin calls that several suites need.
if ( ! function_exists( '__' ) ) {
	function __( $text ) {
		return $text;
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $text ) {
		return trim( strip_tags( (string) $text ) );
	}
}

if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $value ) {
		return $value;
	}
}

if ( ! function_exists( 'map_deep' ) ) {
	function map_deep( $value, $callback ) {
		if ( is_array( $value ) ) {
			return array_map( static fn( $item ) => map_deep( $item, $callback ), $value );
		}

		return is_string( $value ) ? $callback( $value ) : $value;
	}
}
