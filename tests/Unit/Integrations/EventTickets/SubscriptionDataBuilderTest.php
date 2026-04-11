<?php
declare(strict_types=1);

require_once dirname( __DIR__, 4 ) . '/app/Integrations/EventTickets/SubscriptionDataBuilder.php';

use SPMC4WP\Integrations\EventTickets\SubscriptionDataBuilder;
use SPMC4WP\Tests\Support\LegacyTestCase;

/**
 * @runInSeparateProcess
 * @preserveGlobalState disabled
 */
final class EventTicketsSubscriptionDataBuilderTest extends LegacyTestCase {
	public function test_build_maps_attendee_and_fallback_payloads(): void {
		$payload = SubscriptionDataBuilder::build(
			array(
				'holder_name'  => 'Ada Lovelace',
				'holder_email' => 'ada@example.com',
			)
		);

		$this->assertSame( 'ada@example.com', $payload['EMAIL'] );
		$this->assertSame( 'Ada Lovelace', $payload['NAME'] );
		$this->assertSame( 'Ada', $payload['FNAME'] );
		$this->assertSame( 'Lovelace', $payload['LNAME'] );

		$fallback_payload = SubscriptionDataBuilder::build(
			array(
				'purchaser_name'  => '',
				'purchaser_email' => 'grace@example.com',
			)
		);

		$this->assertSame( 'grace@example.com', $fallback_payload['EMAIL'] );
		$this->assertSame( 'grace', $fallback_payload['NAME'] );
		$this->assertSame( 'grace', $fallback_payload['FNAME'] );
		$this->assertSame( '', $fallback_payload['LNAME'] );
	}
}
