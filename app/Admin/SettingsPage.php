<?php
/**
 * Admin settings page.
 *
 * @package SPMC4WP\Admin
 */

declare(strict_types=1);

namespace SPMC4WP\Admin;

/**
 * Registers the Subscribe Plus admin submenu page.
 */
final class SettingsPage {
	/**
	 * Slug for the settings page.
	 */
	private const PAGE_SLUG = 'subscribe-plus';

	/**
	 * Register admin hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'mc4wp_admin_menu_items', array( $this, 'add_menu_item' ) );
	}

	/**
	 * Add the plugin page under the MC4WP menu.
	 *
	 * @param array<int, array<string, mixed>> $items Existing MC4WP menu items.
	 * @return array<int, array<string, mixed>>
	 */
	public function add_menu_item( array $items ): array {
		$items[] = array(
			'title'       => __( 'Subscribe Plus', 'subscribe-plus-for-mc4wp' ),
			'text'        => __( 'Subscribe Plus', 'subscribe-plus-for-mc4wp' ),
			'slug'        => self::PAGE_SLUG,
			'parent_slug' => 'mailchimp-for-wp',
			'callback'    => array( $this, 'render_page' ),
			'position'    => 90,
		);

		return $items;
	}

	/**
	 * Render the plugin page.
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
			<p><?php echo esc_html__( 'Additional settings for Subscribe Plus will live here in a future update.', 'subscribe-plus-for-mc4wp' ); ?></p>
			<p><?php echo esc_html__( 'For now, enable and configure integrations from the Mailchimp for WordPress Integrations screen.', 'subscribe-plus-for-mc4wp' ); ?></p>
		</div>
		<?php
	}
}
