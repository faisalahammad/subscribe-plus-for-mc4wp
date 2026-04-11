<?php
declare(strict_types=1);

$GLOBALS['spmc4wp_event_tickets_provider'] = new class() {
	public function get_attendees_by_order_id( string $order_id ): array {
		if ( 'order-123' !== $order_id ) {
			return array();
		}

		return array(
			array(
				'attendee_id'  => 101,
				'event_id'     => 55,
				'holder_name'  => 'Ada Lovelace',
				'holder_email' => 'ada@example.com',
				'order_status' => 'yes',
			),
			array(
				'attendee_id'  => 102,
				'event_id'     => 55,
				'holder_name'  => 'Grace Hopper',
				'holder_email' => 'grace@example.com',
				'order_status' => 'yes',
			),
		);
	}
};

if ( ! function_exists( 'tribe' ) ) {
	function tribe( string $service ) {
		return $GLOBALS['spmc4wp_event_tickets_provider'];
	}
}

require_once dirname( __DIR__, 4 ) . '/app/Integrations/EventTickets/OrderContextService.php';

use SPMC4WP\Integrations\EventTickets\OrderContextService;
use SPMC4WP\Tests\Support\LegacyTestCase;

/**
 * @runInSeparateProcess
 * @preserveGlobalState disabled
 */
final class OrderContextServiceTest extends LegacyTestCase {
	public function test_builds_rsvp_order_context(): void {
		$GLOBALS['spmc4wp_event_tickets_provider'] = new class() {
			public function get_attendees_by_order_id( string $order_id ): array {
				if ( 'order-123' !== $order_id ) {
					return array();
				}

				return array(
					array(
						'attendee_id'  => 101,
						'event_id'     => 55,
						'holder_name'  => 'Ada Lovelace',
						'holder_email' => 'ada@example.com',
						'order_status' => 'yes',
					),
					array(
						'attendee_id'  => 102,
						'event_id'     => 55,
						'holder_name'  => 'Grace Hopper',
						'holder_email' => 'grace@example.com',
						'order_status' => 'yes',
					),
				);
			}
		};

		$service = new OrderContextService();
		$context = $service->get_by_order_id( 'order-123' );

		$this->assertSame( 'order-123', $context['order_id'] );
		$this->assertSame( 55, $context['post_id'] );
		$this->assertSame( array( 101, 102 ), $context['attendee_ids'] );
		$this->assertSame( 'ada@example.com', $context['primary_attendee']['holder_email'] );
	}
}
