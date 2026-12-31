<?php
declare(strict_types=1);

if ( ! function_exists( 'esc_html__' ) ) {
	function esc_html__( $text ) {
		return $text;
	}
}

if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( $text ) {
		return $text;
	}
}

if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $text ) {
		return $text;
	}
}

if ( ! function_exists( 'esc_attr__' ) ) {
	function esc_attr__( $text ) {
		return $text;
	}
}

if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $data ) {
		return json_encode( $data );
	}
}

if ( ! function_exists( 'wp_print_inline_script_tag' ) ) {
	function wp_print_inline_script_tag( $script ) {
		echo '<script>' . $script . '</script>';
	}
}

if ( ! function_exists( 'checked' ) ) {
	function checked( $checked, $current = true, $display = true ) {
		unset( $display );

		if ( $checked === $current ) {
			return 'checked="checked"';
		}

		return '';
	}
}

require_once dirname( __DIR__, 3 ) . '/app/Integrations/WishlistMemberX/TagSettings.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/WishlistMemberX/TagSettingsRenderer.php';

use SPMC4WP\Integrations\WishlistMemberX\TagSettingsRenderer;
use SPMC4WP\Tests\Support\LegacyTestCase;

/**
 * @runInSeparateProcess
 * @preserveGlobalState disabled
 */
final class WishlistMemberXTagSettingsRendererTest extends LegacyTestCase {
	public function test_renders_expected_controls(): void {
		ob_start();
		TagSettingsRenderer::render(
			'wishlist-member-x',
			array(
				'tag_mode'    => 'custom',
				'custom_tags' => 'vip, customer',
			)
		);
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'mc4wp_integrations[wishlist-member-x][tag_mode]', $html );
		$this->assertStringContainsString( 'mc4wp_integrations[wishlist-member-x][custom_tags]', $html );
		$this->assertStringContainsString( 'Use custom tags only', $html );
		$this->assertStringContainsString( 'vip, customer', $html );
		$this->assertStringContainsString( 'selected.value !== "none"', $html );
	}
}
