<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Integrations/EventinPro/SubscriptionDataBuilder.php';

use SPMC4WP\Integrations\EventinPro\SubscriptionDataBuilder;

function assert_same($expected, $actual, string $message): void {
	if ($expected !== $actual) {
		fwrite(STDERR, $message . PHP_EOL . 'Expected: ' . var_export($expected, true) . PHP_EOL . 'Actual: ' . var_export($actual, true) . PHP_EOL);
		exit(1);
	}
}

$payload = SubscriptionDataBuilder::build(
	array(
		'attendee_name'  => 'Ada Lovelace',
		'attendee_email' => 'ada@example.com',
		'event_title'    => 'AI Summit',
		'rsvp_status'    => 'going',
		'attendee_count' => 3,
	)
);

assert_same('ada@example.com', $payload['EMAIL'], 'EMAIL should come from the primary attendee email.');
assert_same('Ada Lovelace', $payload['NAME'], 'NAME should come from the primary attendee name.');
assert_same('Ada', $payload['FNAME'], 'FNAME should contain the first token of the attendee name.');
assert_same('Lovelace', $payload['LNAME'], 'LNAME should contain the remaining attendee name.');
assert_same('AI Summit', $payload['ETNEVENT'], 'ETNEVENT should contain the Eventin event title.');
assert_same('going', $payload['ETNSTATUS'], 'ETNSTATUS should preserve the RSVP status.');
assert_same('3', $payload['ETNCOUNT'], 'ETNCOUNT should be stored as a string for MC4WP merge data.');

$fallback_payload = SubscriptionDataBuilder::build(
	array(
		'attendee_name'  => '',
		'attendee_email' => 'grace@example.com',
		'event_title'    => 'Launch Day',
		'rsvp_status'    => 'maybe',
		'attendee_count' => 1,
	)
);

assert_same('grace@example.com', $fallback_payload['EMAIL'], 'EMAIL should still use the attendee email.');
assert_same('grace', $fallback_payload['NAME'], 'NAME should fall back to the local part when no attendee name exists.');
assert_same('grace', $fallback_payload['FNAME'], 'FNAME should fall back to the local part when no attendee name exists.');
assert_same('', $fallback_payload['LNAME'], 'LNAME should be empty when the attendee name is unavailable.');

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

assert_same('linus@example.com', $order_payload['EMAIL'], 'Order payloads should use the purchaser email.');
assert_same('Linus Torvalds', $order_payload['NAME'], 'Order payloads should build the purchaser name from first and last names.');
assert_same('Linus', $order_payload['FNAME'], 'Order payloads should expose the purchaser first name.');
assert_same('Torvalds', $order_payload['LNAME'], 'Order payloads should expose the purchaser last name.');
assert_same('completed', $order_payload['ETNSTATUS'], 'Order payloads should map the order status.');
assert_same('2', $order_payload['ETNCOUNT'], 'Order payloads should map the ticket count.');

echo 'EventinProSubscriptionDataBuilderTest passed' . PHP_EOL;
