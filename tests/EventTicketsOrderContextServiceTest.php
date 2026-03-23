<?php
declare(strict_types=1);

$GLOBALS['spmc4wp_event_tickets_provider'] = new class() {
	public function get_attendees_by_order_id(string $order_id): array {
		if ('order-123' !== $order_id) {
			return array();
		}

		return array(
			array(
				'attendee_id'   => 101,
				'event_id'      => 55,
				'holder_name'   => 'Ada Lovelace',
				'holder_email'  => 'ada@example.com',
				'order_status'  => 'yes',
			),
			array(
				'attendee_id'   => 102,
				'event_id'      => 55,
				'holder_name'   => 'Grace Hopper',
				'holder_email'  => 'grace@example.com',
				'order_status'  => 'yes',
			),
		);
	}
};

function tribe(string $service) {
	if ('tickets.rsvp' !== $service) {
		fwrite(STDERR, 'Unexpected tribe() service lookup: ' . $service . PHP_EOL);
		exit(1);
	}

	return $GLOBALS['spmc4wp_event_tickets_provider'];
}

require_once dirname(__DIR__) . '/app/Integrations/EventTickets/OrderContextService.php';

use SPMC4WP\Integrations\EventTickets\OrderContextService;

function assert_same($expected, $actual, string $message): void {
	if ($expected !== $actual) {
		fwrite(STDERR, $message . PHP_EOL . 'Expected: ' . var_export($expected, true) . PHP_EOL . 'Actual: ' . var_export($actual, true) . PHP_EOL);
		exit(1);
	}
}

$service = new OrderContextService();
$context = $service->get_by_order_id('order-123');

assert_same('order-123', $context['order_id'], 'Order context should preserve the RSVP order ID.');
assert_same(55, $context['post_id'], 'Order context should expose the event/post ID from the primary attendee.');
assert_same(array(101, 102), $context['attendee_ids'], 'Order context should expose attendee IDs for later consent persistence.');
assert_same('ada@example.com', $context['primary_attendee']['holder_email'], 'Order context should expose the first attendee as the primary attendee.');

echo 'EventTicketsOrderContextServiceTest passed' . PHP_EOL;
