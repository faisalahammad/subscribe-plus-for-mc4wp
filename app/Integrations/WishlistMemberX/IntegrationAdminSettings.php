<?php
/**
 * WishList Member integration admin settings hooks.
 *
 * @package SPMC4WP\Integrations\WishlistMemberX
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\WishlistMemberX;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the WishList Member X admin settings section.
 */
final class IntegrationAdminSettings {
	/**
	 * Integration slug.
	 */
	private const SLUG = 'wishlist-member-x';

	/**
	 * Register admin hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'mc4wp_admin_after_' . self::SLUG . '_integration_settings', array( $this, 'render' ), 10, 2 );
		add_filter( 'pre_update_option_mc4wp_integrations', array( $this, 'sanitize_saved_options' ), 10, 2 );
	}

	/**
	 * Render tag settings on the MC4WP integration page.
	 *
	 * @param object               $integration Integration instance.
	 * @param array<string, mixed> $opts       Current options.
	 * @return void
	 */
	public function render( $integration, array $opts ): void {
		if ( ! is_object( $integration ) || empty( $integration->slug ) || self::SLUG !== $integration->slug ) {
			return;
		}

		$markup = TagSettingsRenderer::render( self::SLUG, $opts );
		echo $markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer returns escaped admin settings HTML.
	}

	/**
	 * Sanitize our custom option keys before MC4WP saves them.
	 *
	 * @param mixed $new_value New option value.
	 * @param mixed $old_value Previous option value.
	 * @return mixed
	 */
	public function sanitize_saved_options( $new_value, $old_value ) {
		unset( $old_value );

		if ( ! is_array( $new_value ) || empty( $new_value[ self::SLUG ] ) || ! is_array( $new_value[ self::SLUG ] ) ) {
			return $new_value;
		}

		$new_value[ self::SLUG ] = array_merge(
			$new_value[ self::SLUG ],
			TagSettings::sanitize_options( $new_value[ self::SLUG ] )
		);

		return $new_value;
	}
}
