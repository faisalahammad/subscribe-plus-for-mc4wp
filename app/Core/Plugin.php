<?php
/**
 * Core plugin bootstrap.
 *
 * @package SPMC4WP\Core
 */

declare(strict_types=1);

namespace SPMC4WP\Core;

use SPMC4WP\Admin\SettingsPage;
use SPMC4WP\Integrations\WsForm\Bootstrap as WsFormBootstrap;
use SPMC4WP\Integrations\WishlistMemberX\IntegrationAdminSettings;
use SPMC4WP\Runtime\IntegrationLoader;

/**
 * Boots the plugin runtime and admin integrations.
 */
final class Plugin {
	/**
	 * Plugin instance.
	 *
	 * @var Plugin|null
	 */
	private static ?Plugin $instance = null;

	/**
	 * Boot the plugin.
	 *
	 * @return Plugin
	 */
	public static function boot(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->register();
		}

		return self::$instance;
	}

	/**
	 * Prevent direct instantiation from outside bootstrap flow.
	 */
	private function __construct() {
	}

	/**
	 * Register bootstrap hooks.
	 *
	 * @return void
	 */
	private function register(): void {
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'plugins_loaded', array( $this, 'register_admin' ) );
		( new WsFormBootstrap() )->register();
		( new IntegrationLoader() )->register();
	}

	/**
	 * Load plugin translations.
	 *
	 * @return void
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain(
			'subscribe-plus-for-mc4wp',
			false,
			dirname( plugin_basename( SPMC4WP_FILE ) ) . '/languages'
		);
	}

	/**
	 * Register admin features.
	 *
	 * @return void
	 */
	public function register_admin(): void {
		if ( ! is_admin() ) {
			return;
		}

		( new SettingsPage() )->register();
		( new IntegrationAdminSettings() )->register();
	}
}
