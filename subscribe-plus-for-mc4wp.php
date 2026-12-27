<?php
/**
 * Plugin Name:      Subscribe Plus for MC4WP
 * Plugin URI:       https://github.com/faisalahammad/subscribe-plus-for-mc4wp
 * Description:      Adds Mailchimp for WordPress (MC4WP) sign-ups to popular form, membership and event plugins.
 * Version:          1.0.0
 * Requires at least: 6.3
 * Requires PHP:     8.0
 * Requires Plugins: mailchimp-for-wp
 * Author:           Faisal Ahammad
 * Author URI:       https://github.com/faisalahammad
 * License:          GPL-2.0-or-later
 * License URI:      https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:      subscribe-plus-for-mc4wp
 * Domain Path:      /languages
 *
 * @package SPMC4WP
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SPMC4WP_FILE', __FILE__ );
define( 'SPMC4WP_PATH', plugin_dir_path( __FILE__ ) );
define( 'SPMC4WP_URL', plugin_dir_url( __FILE__ ) );
define( 'SPMC4WP_VERSION', '1.0.0' );

$spmc4wp_autoloader = SPMC4WP_PATH . 'vendor/autoload.php';

if ( file_exists( $spmc4wp_autoloader ) ) {
	require_once $spmc4wp_autoloader;
} else {
	spl_autoload_register(
		static function ( string $fqcn ): void {
			$prefix = 'SPMC4WP\\';

			if ( 0 !== strpos( $fqcn, $prefix ) ) {
				return;
			}

			$relative_class = substr( $fqcn, strlen( $prefix ) );
			$relative_path  = str_replace( '\\', DIRECTORY_SEPARATOR, $relative_class );
			$file           = SPMC4WP_PATH . 'app/' . $relative_path . '.php';

			if ( file_exists( $file ) ) {
				require_once $file;
			}
		}
	);
}

if ( class_exists( '\SPMC4WP\Core\Plugin' ) ) {
	\SPMC4WP\Core\Plugin::boot();
}
