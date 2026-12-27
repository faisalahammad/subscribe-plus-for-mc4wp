<?php
/**
 * WishList Member tag settings helper.
 *
 * @package SPMC4WP\Integrations\WishlistMemberX
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\WishlistMemberX;

defined( 'ABSPATH' ) || exit;

/**
 * Defines and sanitizes WishList Member tag configuration.
 */
final class TagSettings {
	/**
	 * Disable all tags.
	 */
	public const MODE_NONE = 'none';

	/**
	 * Use only custom tags.
	 */
	public const MODE_CUSTOM = 'custom';

	/**
	 * Use automatic and custom tags.
	 */
	public const MODE_AUTO_CUSTOM = 'auto_custom';

	/**
	 * Return default tag settings.
	 *
	 * @return array<string, string>
	 */
	public static function defaults(): array {
		return array(
			'tag_mode'    => self::MODE_NONE,
			'custom_tags' => '',
		);
	}

	/**
	 * Sanitize the saved options for this integration.
	 *
	 * @param array<string, mixed> $options Raw options.
	 * @return array<string, string>
	 */
	public static function sanitize_options( array $options ): array {
		$defaults                = self::defaults();
		$defaults['tag_mode']    = self::sanitize_mode( (string) ( $options['tag_mode'] ?? '' ) );
		$defaults['custom_tags'] = implode( ', ', self::parse_custom_tags( $options['custom_tags'] ?? '' ) );

		return $defaults;
	}

	/**
	 * Sanitize the selected tag mode.
	 *
	 * @param string $mode Raw mode.
	 * @return string
	 */
	public static function sanitize_mode( string $mode ): string {
		$allowed = array(
			self::MODE_NONE,
			self::MODE_CUSTOM,
			self::MODE_AUTO_CUSTOM,
		);

		if ( in_array( $mode, $allowed, true ) ) {
			return $mode;
		}

		return self::MODE_NONE;
	}

	/**
	 * Parse and sanitize a comma-separated tag list.
	 *
	 * @param mixed $value Raw tag value.
	 * @return array<int, string>
	 */
	public static function parse_custom_tags( $value ): array {
		if ( is_array( $value ) ) {
			$value = implode( ',', $value );
		}

		$value = trim( (string) $value );
		if ( '' === $value ) {
			return array();
		}

		$parts = array_map( 'sanitize_text_field', explode( ',', $value ) );
		$parts = array_values( array_filter( $parts, 'strlen' ) );

		return array_values( array_unique( $parts ) );
	}

	/**
	 * Resolve the final tags to apply based on current settings.
	 *
	 * @param array<string, mixed> $options         Integration options.
	 * @param array<int, string>   $automatic_tags  Automatic tags generated from membership state.
	 * @return array<int, string>
	 */
	public static function resolve_tags( array $options, array $automatic_tags ): array {
		$sanitized   = self::sanitize_options( $options );
		$custom_tags = self::parse_custom_tags( $sanitized['custom_tags'] );

		switch ( $sanitized['tag_mode'] ) {
			case self::MODE_CUSTOM:
				return $custom_tags;

			case self::MODE_AUTO_CUSTOM:
				return array_values( array_unique( array_merge( $automatic_tags, $custom_tags ) ) );

			case self::MODE_NONE:
			default:
				return array();
		}
	}
}
