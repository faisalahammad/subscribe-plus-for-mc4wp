<?php
/**
 * Admin settings page.
 *
 * @package SPMC4WP\Admin
 */

declare(strict_types=1);

namespace SPMC4WP\Admin;

use SPMC4WP\Services\IntegrationRegistry;

final class SettingsPage {
	/**
	 * Option name used to persist settings.
	 */
	private const OPTION_NAME = 'spmc4wp_settings';

	/**
	 * Slug for the settings page.
	 */
	private const PAGE_SLUG = 'spmc4wp-settings';

	/**
	 * Register admin hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Add the plugin settings page.
	 *
	 * @return void
	 */
	public function add_menu_page(): void {
		add_options_page(
			__( 'Subscribe Plus for MC4WP', 'subscribe-plus-for-mc4wp' ),
			__( 'Subscribe Plus for MC4WP', 'subscribe-plus-for-mc4wp' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register plugin settings.
	 *
	 * @return void
	 */
	public function register_settings(): void {
		register_setting(
			'spmc4wp_settings_group',
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => IntegrationRegistry::defaults(),
			)
		);
	}

	/**
	 * Enqueue settings page assets.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		if ( 'settings_page_' . self::PAGE_SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'spmc4wp-admin-settings',
			SPMC4WP_URL . 'assets/build/admin-settings.css',
			array(),
			SPMC4WP_VERSION
		);

		wp_enqueue_script(
			'spmc4wp-admin-settings',
			SPMC4WP_URL . 'assets/build/admin-settings.js',
			array( 'wp-components', 'wp-element', 'wp-i18n' ),
			SPMC4WP_VERSION,
			true
		);

		wp_localize_script(
			'spmc4wp-admin-settings',
			'spmc4wpAdminSettings',
			array(
				'optionName'   => self::OPTION_NAME,
				'integrations' => IntegrationRegistry::all(),
				'values'       => $this->get_settings(),
				'strings'      => array(
					'title'       => __( 'Integration Toggles', 'subscribe-plus-for-mc4wp' ),
					'description' => __( 'Enable only the integrations you want the plugin to load.', 'subscribe-plus-for-mc4wp' ),
					'enabled'     => __( 'Enabled', 'subscribe-plus-for-mc4wp' ),
					'disabled'    => __( 'Disabled', 'subscribe-plus-for-mc4wp' ),
				),
			)
		);
	}

	/**
	 * Render the settings page.
	 *
	 * @return void
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap spmc4wp-settings-page">
			<h1><?php echo esc_html__( 'Subscribe Plus for MC4WP', 'subscribe-plus-for-mc4wp' ); ?></h1>
			<p><?php echo esc_html__( 'Control which integrations are available to the plugin runtime.', 'subscribe-plus-for-mc4wp' ); ?></p>

			<form method="post" action="options.php">
				<?php settings_fields( 'spmc4wp_settings_group' ); ?>
				<div id="spmc4wp-settings-root"></div>
				<?php submit_button( __( 'Save Changes', 'subscribe-plus-for-mc4wp' ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Sanitize submitted settings.
	 *
	 * @param mixed $settings Raw settings payload.
	 * @return array<string, bool>
	 */
	public function sanitize_settings( $settings ): array {
		$defaults  = IntegrationRegistry::defaults();
		$sanitized = $defaults;

		if ( ! is_array( $settings ) ) {
			return $sanitized;
		}

		foreach ( array_keys( $defaults ) as $slug ) {
			$sanitized[ $slug ] = ! empty( $settings[ $slug ] );
		}

		return $sanitized;
	}

	/**
	 * Return saved settings merged with defaults.
	 *
	 * @return array<string, bool>
	 */
	private function get_settings(): array {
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
}
