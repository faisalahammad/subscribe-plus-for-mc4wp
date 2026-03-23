<?php
/**
 * Runtime integration loader.
 *
 * @package SPMC4WP\Runtime
 */

declare(strict_types=1);

namespace SPMC4WP\Runtime;

use SPMC4WP\Services\Settings;

final class IntegrationLoader {
	/**
	 * Register runtime hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'plugins_loaded', array( $this, 'register_integrations' ), 20 );
	}

	/**
	 * Register supported integrations with MC4WP when dependencies are available.
	 *
	 * @return void
	 */
	public function register_integrations(): void {
		if ( ! Settings::is_enabled( 'wishlist-member-x' ) ) {
			return;
		}

		if ( ! function_exists( 'mc4wp_register_integration' ) || ! function_exists( 'wishlistmember_instance' ) ) {
			return;
		}

		mc4wp_register_integration(
			'wishlist-member-x',
			'\SPMC4WP\Integrations\WishlistMemberX\Integration'
		);
	}
}
