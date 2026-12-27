<?php
declare(strict_types=1);

require_once dirname( __DIR__, 4 ) . '/app/Integrations/WishlistMemberX/SyncPayloadBuilder.php';

use SPMC4WP\Integrations\WishlistMemberX\SyncPayloadBuilder;
use SPMC4WP\Tests\Support\LegacyTestCase;

/**
 * @runInSeparateProcess
 * @preserveGlobalState disabled
 */
final class SyncPayloadBuilderTest extends LegacyTestCase {
	public function test_build_maps_user_and_tags(): void {
		$user = (object) array(
			'user_email' => 'member@example.com',
			'user_login' => 'member-login',
			'first_name' => 'Mina',
			'last_name'  => 'Member',
		);

		$payload = SyncPayloadBuilder::build(
			$user,
			array( '101', '205' ),
			array(
				'101' => 'Gold Access',
				'205' => 'VIP Coaching',
			),
			'cancelled',
			array( '205' )
		);

		$this->assertSame( 'member@example.com', $payload['EMAIL'] );
		$this->assertSame( 'Mina', $payload['FNAME'] );
		$this->assertSame( 'Member', $payload['LNAME'] );
		$this->assertSame( 'cancelled', $payload['WLMSTATUS'] );
		$this->assertSame( '101|205', $payload['WLMLEVELS'] );
		$this->assertSame( 'Gold Access|VIP Coaching', $payload['WLMLEVELNAMES'] );
		$this->assertSame(
			array(
				'wlm-event-cancelled',
				'wlm-status-cancelled',
				'wlm-level-101',
				'wlm-level-gold-access',
				'wlm-inactive-205',
			),
			$payload['TAGS']
		);
	}

	public function test_username_is_never_sent_as_the_name(): void {
		$user = (object) array(
			'user_email' => 'member@example.com',
			'user_login' => 'member@example.com',
			'first_name' => '',
			'last_name'  => '',
		);
		$this->assertSame( '', SyncPayloadBuilder::build( $user, array(), array(), 'registered' )['NAME'] );

		$user->last_name = 'Member';
		$this->assertSame( 'Member', SyncPayloadBuilder::build( $user, array(), array(), 'registered' )['NAME'] );
	}

	public function test_only_outdated_automatic_tags_are_stale(): void {
		$current = array( 'wlm-event-added', 'wlm-status-added', 'wlm-level-101', 'wlm-level-gold-access', 'vip' );

		$this->assertSame(
			array( 'wlm-event-registered', 'wlm-level-205', 'wlm-level-U-9', 'wlm-inactive-101' ),
			SyncPayloadBuilder::find_stale_tags(
				array( 'vip', 'newsletter', 'wlm-friends', 'wlm-event-added', 'wlm-event-registered', 'wlm-level-101', 'wlm-level-205', 'wlm-level-U-9', 'wlm-inactive-101', 'wlm-inactive-205' ),
				$current
			)
		);
	}
}
