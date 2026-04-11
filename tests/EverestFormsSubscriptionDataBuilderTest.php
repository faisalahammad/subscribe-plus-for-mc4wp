<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Integrations/EverestForms/SubscriptionDataBuilder.php';

use SPMC4WP\Integrations\EverestForms\SubscriptionDataBuilder;

function assert_same($expected, $actual, string $message): void {
	if ($expected !== $actual) {
		fwrite(STDERR, $message . PHP_EOL . 'Expected: ' . var_export($expected, true) . PHP_EOL . 'Actual: ' . var_export($actual, true) . PHP_EOL);
		exit(1);
	}
}

$payload = SubscriptionDataBuilder::build(
	array(
		10 => array(
			'type'     => 'email',
			'meta_key' => 'email_address',
			'name'     => 'Email',
			'value'    => 'ada@example.com',
		),
		11 => array(
			'type'     => 'first-name',
			'meta_key' => 'first_name',
			'name'     => 'First Name',
			'value'    => 'Ada',
		),
		12 => array(
			'type'     => 'last-name',
			'meta_key' => 'last_name',
			'name'     => 'Last Name',
			'value'    => 'Lovelace',
		),
	),
	array(
		'id' => 42,
	)
);

assert_same('ada@example.com', $payload['EMAIL'], 'EMAIL should resolve from the normalized email field.');
assert_same('Ada Lovelace', $payload['NAME'], 'NAME should combine first-name and last-name fields.');
assert_same('Ada', $payload['FNAME'], 'FNAME should use the first-name field.');
assert_same('Lovelace', $payload['LNAME'], 'LNAME should use the last-name field.');

$fallback_payload = SubscriptionDataBuilder::build(
	array(
		5 => array(
			'type'     => 'text',
			'meta_key' => 'full_name',
			'name'     => 'Full Name',
			'value'    => 'Grace Hopper',
		),
		6 => array(
			'type'     => 'email',
			'meta_key' => 'email',
			'name'     => 'Email',
			'value'    => 'grace@example.com',
		),
	),
	array(
		'id' => 77,
	)
);

assert_same('grace@example.com', $fallback_payload['EMAIL'], 'Fallback payload should still resolve the email address.');
assert_same('Grace Hopper', $fallback_payload['NAME'], 'Fallback payload should use the first text-like name field.');
assert_same('Grace', $fallback_payload['FNAME'], 'Fallback payload should split the display name into FNAME.');
assert_same('Hopper', $fallback_payload['LNAME'], 'Fallback payload should split the display name into LNAME.');

$email_only_payload = SubscriptionDataBuilder::build(
	array(
		9 => array(
			'type'     => 'email',
			'meta_key' => 'email',
			'name'     => 'Email',
			'value'    => 'linus@example.com',
		),
	),
	array(
		'id' => 15,
	)
);

assert_same('linus@example.com', $email_only_payload['EMAIL'], 'Email-only payload should preserve the email address.');
assert_same('linus', $email_only_payload['NAME'], 'Email-only payload should fall back to the local-part.');
assert_same('linus', $email_only_payload['FNAME'], 'Email-only payload should expose the local-part as FNAME.');
assert_same('', $email_only_payload['LNAME'], 'Email-only payload should leave LNAME empty.');

echo 'EverestFormsSubscriptionDataBuilderTest passed' . PHP_EOL;
