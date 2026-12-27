<?php
/**
 * WS Form builder bootstrap.
 *
 * @package SPMC4WP\Integrations\WsForm
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\WsForm;

defined( 'ABSPATH' ) || exit;

/**
 * Boots WS Form-specific builder extensions.
 */
final class Bootstrap {
	/**
	 * Register plugin hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'plugins_loaded', array( $this, 'boot' ), 30 );
	}

	/**
	 * Boot field and action registration when WS Form is available.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( ! defined( 'WS_FORM_VERSION' ) && ! class_exists( '\WS_Form_Action' ) ) {
			return;
		}

		( new FieldRegistrar() )->register();

		if ( class_exists( '\WS_Form_Action' ) ) {
			new Action();
		}
	}
}
