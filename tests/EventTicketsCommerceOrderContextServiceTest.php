<?php
declare(strict_types=1);

class SPMC4WP_Tickets_Commerce_Order_Service_Stub {
	public static string $purchaser_full_name_meta_key = '_tec_tc_order_purchaser_full_name';
	public static string $purchaser_email_meta_key     = '_tec_tc_order_purchaser_email';
}

class SPMC4WP_Tickets_Commerce_Module_Service_Stub {
	public function get_attendees_by_order_id(int $order_id): array {
		if (801 !== $order_id) {
			return array();
		}

		return array(
			array(
				'attendee_id'      => 301,
				'event_id'         => 55,
				'purchaser_name'   => 'Grace Hopper',
				'purchaser_email'  => 'grace@example.com',
			),
			array(
				'attendee_id'      => 302,
				'event_id'         => 55,
				'purchaser_name'   => 'Grace Hopper',
				'purchaser_email'  => 'grace@example.com',
			),
		);
	}
}

class_alias('SPMC4WP_Tickets_Commerce_Order_Service_Stub', 'TEC\\Tickets\\Commerce\\Order');
class_alias('SPMC4WP_Tickets_Commerce_Module_Service_Stub', 'TEC\\Tickets\\Commerce\\Module');

$GLOBALS['spmc4wp_event_tickets_provider'] = new SPMC4WP_Tickets_Commerce_Module_Service_Stub();
$GLOBALS['spmc4wp_post_meta']              = array(
	801 => array(
		'_tec_tc_order_purchaser_full_name' => 'Grace Hopper',
		'_tec_tc_order_purchaser_email'     => 'grace@example.com',
	),
);

function tribe(string $service) {
	if ('TEC\\Tickets\\Commerce\\Module' !== ltrim($service, '\\')) {
		fwrite(STDERR, 'Unexpected tribe() service lookup: ' . $service . PHP_EOL);
		exit(1);
	}

	return $GLOBALS['spmc4wp_event_tickets_provider'];
}

function get_post_meta($post_id, $meta_key, $single = false) {
	unset($single);

	return $GLOBALS['spmc4wp_post_meta'][(int) $post_id][$meta_key] ?? '';
}

require_once dirname(__DIR__) . '/app/Integrations/EventTickets/CommerceOrderContextService.php';

use SPMC4WP\Integrations\EventTickets\CommerceOrderContextService;

function assert_same($expected, $actual, string $message): void {
	if ($expected !== $actual) {
		fwrite(STDERR, $message . PHP_EOL . 'Expected: ' . var_export($expected, true) . PHP_EOL . 'Actual: ' . var_export($actual, true) . PHP_EOL);
		exit(1);
	}
}

$service = new CommerceOrderContextService();
$context = $service->get_by_order_id(801);

assert_same(801, $context['order_id'], 'Commerce order context should preserve the Tickets Commerce order ID.');
assert_same(55, $context['post_id'], 'Commerce order context should expose the event/post ID from the first attendee.');
assert_same(array(301, 302), $context['attendee_ids'], 'Commerce order context should expose attendee IDs for later consent persistence.');
assert_same('grace@example.com', $context['primary_attendee']['purchaser_email'], 'Commerce order context should expose the purchaser email on the primary attendee.');

echo 'EventTicketsCommerceOrderContextServiceTest passed' . PHP_EOL;
