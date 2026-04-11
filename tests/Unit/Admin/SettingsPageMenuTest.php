<?php
declare(strict_types=1);

if ( ! function_exists( '__' ) ) {
	function __( $text ) {
		return $text;
	}
}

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

require_once dirname( __DIR__, 3 ) . '/app/Admin/SettingsPage.php';

use SPMC4WP\Admin\SettingsPage;
use SPMC4WP\Tests\Support\LegacyTestCase;

/**
 * @runInSeparateProcess
 * @preserveGlobalState disabled
 */
final class SettingsPageMenuTest extends LegacyTestCase {
	public function test_add_menu_item_matches_legacy_expectations(): void {
		$page  = new SettingsPage();
		$items = $page->add_menu_item( array() );

		$this->assertSame( 'mailchimp-for-wp', $items[0]['parent_slug'] );
		$this->assertSame( 'subscribe-plus', $items[0]['slug'] );
		$this->assertFalse( method_exists( $page, 'register_settings' ) );
	}
}
