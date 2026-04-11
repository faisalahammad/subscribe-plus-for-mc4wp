<?php
declare(strict_types=1);

require_once dirname( __DIR__, 4 ) . '/app/Integrations/EventinPro/SubscriptionDataBuilder.php';

use SPMC4WP\Integrations\EventinPro\SubscriptionDataBuilder;
use SPMC4WP\Tests\Support\LegacyTestCase;

/**
 * @runInSeparateProcess
 * @preserveGlobalState disabled
 */
final class EventinProSubscriptionDataBuilderTest extends LegacyTestCase {
	public function test_build_maps_rsvp_and_order_payloads(): void {
		$payload = SubscriptionDataBuilder::build(
			array(
				'attendee_name'  => 'Ada Lovelace',
				'attendee_email' => 'ada@example.com',
				'event_title'    => 'AI Summit',
				'rsvp_status'    => 'going',
				'attendee_count' => 3,
			)
		);

		$this->assertSame( 'ada@example.com', $payload['EMAIL'] );
		$this->assertSame( 'Ada Lovelace', $payload['NAME'] );
		$this->assertSame( 'Ada', $payload['FNAME'] );
		$this->assertSame( 'Lovelace', $payload['LNAME'] );
		$this->assertSame( 'AI Summit', $payload['ETNEVENT'] );
		$this->assertSame( 'going', $payload['ETNSTATUS'] );
		$this->assertSame( '3', $payload['ETNCOUNT'] );

		$fallback_payload = SubscriptionDataBuilder::build(
			array(
				'attendee_name'  => '',
				'attendee_email' => 'grace@example.com',
				'event_title'    => 'Launch Day',
				'rsvp_status'    => 'maybe',
				'attendee_count' => 1,
			)
		);

		$this->assertSame( 'grace', $fallback_payload['NAME'] );
		$this->assertSame( 'grace', $fallback_payload['FNAME'] );
		$this->assertSame( '', $fallback_payload['LNAME'] );

		$order_payload = SubscriptionDataBuilder::build(
			array(
				'customer_email' => 'linus@example.com',
				'customer_fname' => 'Linus',
				'customer_lname' => 'Torvalds',
				'event_title'    => 'KernelConf',
				'status'         => 'completed',
				'total_ticket'   => 2,
			)
		);

		$this->assertSame( 'linus@example.com', $order_payload['EMAIL'] );
		$this->assertSame( 'Linus Torvalds', $order_payload['NAME'] );
		$this->assertSame( 'Linus', $order_payload['FNAME'] );
		$this->assertSame( 'Torvalds', $order_payload['LNAME'] );
		$this->assertSame( 'completed', $order_payload['ETNSTATUS'] );
		$this->assertSame( '2', $order_payload['ETNCOUNT'] );
	}
}
