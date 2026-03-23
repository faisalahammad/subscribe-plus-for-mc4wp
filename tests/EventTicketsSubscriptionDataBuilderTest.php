<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Integrations/EventTickets/SubscriptionDataBuilder.php';

use SPMC4WP\Integrations\EventTickets\SubscriptionDataBuilder;

function assert_same($expected, $actual, string $message): void {
	if ($expected !== $actual) {
		fwrite(STDERR, $message . PHP_EOL . 'Expected: ' . var_export($expected, true) . PHP_EOL . 'Actual: ' . var_export($actual, true) . PHP_EOL);
		exit(1);
	}
}

$payload = SubscriptionDataBuilder::build(
	array(
		'holder_name'  => 'Ada Lovelace',
		'holder_email' => 'ada@example.com',
	)
);

assert_same('ada@example.com', $payload['EMAIL'], 'EMAIL should come from the RSVP attendee email.');
assert_same('Ada Lovelace', $payload['NAME'], 'NAME should come from the RSVP attendee name.');
assert_same('Ada', $payload['FNAME'], 'FNAME should contain the first token of the RSVP attendee name.');
assert_same('Lovelace', $payload['LNAME'], 'LNAME should contain the remaining RSVP attendee name.');

$fallback_payload = SubscriptionDataBuilder::build(
	array(
		'purchaser_name'  => '',
		'purchaser_email' => 'grace@example.com',
	)
);

assert_same('grace@example.com', $fallback_payload['EMAIL'], 'EMAIL should fall back to the purchaser email.');
assert_same('grace', $fallback_payload['NAME'], 'NAME should fall back to the local-part when no attendee name exists.');
assert_same('grace', $fallback_payload['FNAME'], 'FNAME should fall back to the local-part when no attendee name exists.');
assert_same('', $fallback_payload['LNAME'], 'LNAME should be empty when no attendee last name exists.');

echo 'EventTicketsSubscriptionDataBuilderTest passed' . PHP_EOL;
