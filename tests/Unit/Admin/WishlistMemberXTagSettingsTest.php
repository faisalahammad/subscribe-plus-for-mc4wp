<?php
declare(strict_types=1);

require_once dirname( __DIR__, 3 ) . '/app/Integrations/WishlistMemberX/TagSettings.php';

use SPMC4WP\Integrations\WishlistMemberX\TagSettings;
use SPMC4WP\Tests\Support\LegacyTestCase;

/**
 * @runInSeparateProcess
 * @preserveGlobalState disabled
 */
final class WishlistMemberXTagSettingsTest extends LegacyTestCase {
	public function test_resolve_tags_and_mode_sanitization(): void {
		$automatic = array( 'wlm-event-registered', 'wlm-status-registered' );

		$this->assertSame(
			array(),
			TagSettings::resolve_tags(
				array(
					'tag_mode'    => 'none',
					'custom_tags' => 'vip, customer',
				),
				$automatic
			)
		);

		$this->assertSame(
			array( 'vip', 'customer' ),
			TagSettings::resolve_tags(
				array(
					'tag_mode'    => 'custom',
					'custom_tags' => ' vip, customer , vip ,, ',
				),
				$automatic
			)
		);

		$this->assertSame(
			array( 'wlm-event-registered', 'wlm-status-registered', 'vip', 'customer' ),
			TagSettings::resolve_tags(
				array(
					'tag_mode'    => 'auto_custom',
					'custom_tags' => 'vip, customer',
				),
				$automatic
			)
		);

		$this->assertSame( 'none', TagSettings::sanitize_mode( 'unexpected' ) );
	}
}
