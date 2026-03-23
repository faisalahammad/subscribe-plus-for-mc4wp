<?php
/**
 * Settings helper.
 *
 * @package SPMC4WP\Services
 */

declare(strict_types=1);

namespace SPMC4WP\Services;

final class Settings {
	/**
	 * Plugin option name.
	 */
	public const OPTION_NAME = 'spmc4wp_settings';

	/**
	 * Return saved settings merged with defaults.
	 *
	 * @return array<string, bool>
	 */
	public static function all(): array {
		$defaults = IntegrationRegistry::defaults();
		$settings = get_option( self::OPTION_NAME, array() );

		if ( ! is_array( $settings ) ) {
			return $defaults;
		}

		foreach ( array_keys( $defaults ) as $slug ) {
			$defaults[ $slug ] = ! empty( $settings[ $slug ] );
		}

		return $defaults;
	}

	/**
	 * Check whether an integration is enabled in this plugin.
	 *
	 * @param string $slug Integration slug.
	 * @return bool
	 */
	public static function is_enabled( string $slug ): bool {
		$settings = self::all();

		return ! empty( $settings[ $slug ] );
	}
}
