<?php
/**
 * Runtime integration loader.
 *
 * @package SPMC4WP\Runtime
 */

declare(strict_types=1);

namespace SPMC4WP\Runtime;

defined( 'ABSPATH' ) || exit;

/**
 * Runtime integration loader.
 */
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
		if ( ! function_exists( 'mc4wp_register_integration' ) ) {
			return;
		}

		mc4wp_register_integration(
			'wishlist-member-x',
			'\SPMC4WP\Integrations\WishlistMemberX\Integration'
		);

		mc4wp_register_integration(
			'event-tickets',
			'\SPMC4WP\Integrations\EventTickets\Integration'
		);

		mc4wp_register_integration(
			'fluent-forms',
			'\SPMC4WP\Integrations\FluentForms\Integration',
			true // Always on: the field in the form is the opt-in switch.
		);

		mc4wp_register_integration(
			'bit-form',
			'\SPMC4WP\Integrations\BitForm\Integration'
		);

		mc4wp_register_integration(
			'everest-forms',
			'\SPMC4WP\Integrations\EverestForms\Integration',
			true // Always on: the field in the form is the opt-in switch.
		);

		mc4wp_register_integration(
			'formidable',
			'\SPMC4WP\Integrations\Formidable\Integration',
			true // Always on: the field in the form is the opt-in switch.
		);

		mc4wp_register_integration(
			'forminator',
			'\SPMC4WP\Integrations\Forminator\Integration'
		);

		mc4wp_register_integration(
			'happyforms',
			'\SPMC4WP\Integrations\HappyForms\Integration',
			true // Always on: the field in the form is the opt-in switch.
		);

		mc4wp_register_integration(
			'jetformbuilder',
			'\SPMC4WP\Integrations\JetFormBuilder\Integration',
			true // Always on: the field in the form is the opt-in switch.
		);

		mc4wp_register_integration(
			'ws-form',
			'\SPMC4WP\Integrations\WsForm\Integration',
			true // Action-based: always on, the form action is the opt-in switch (same as MC4WP's Ninja Forms).
		);
	}
}
