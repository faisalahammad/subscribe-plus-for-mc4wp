<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Integrations/WishlistMemberX/SyncPayloadBuilder.php';

use SPMC4WP\Integrations\WishlistMemberX\SyncPayloadBuilder;

function assert_same($expected, $actual, string $message): void {
	if ($expected !== $actual) {
		fwrite(STDERR, $message . PHP_EOL . 'Expected: ' . var_export($expected, true) . PHP_EOL . 'Actual: ' . var_export($actual, true) . PHP_EOL);
		exit(1);
	}
}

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

assert_same('member@example.com', $payload['EMAIL'], 'EMAIL should be mapped from the user.');
assert_same('Mina', $payload['FNAME'], 'FNAME should be mapped from the user.');
assert_same('Member', $payload['LNAME'], 'LNAME should be mapped from the user.');
assert_same('cancelled', $payload['WLMSTATUS'], 'WLMSTATUS should store the lifecycle status.');
assert_same('101|205', $payload['WLMLEVELS'], 'WLMLEVELS should be pipe-delimited and stable.');
assert_same('Gold Access|VIP Coaching', $payload['WLMLEVELNAMES'], 'WLMLEVELNAMES should contain the resolved names.');
assert_same(
	array(
		'wlm-event-cancelled',
		'wlm-status-cancelled',
		'wlm-level-101',
		'wlm-level-205',
		'wlm-level-gold-access',
		'wlm-level-vip-coaching',
		'wlm-inactive-205',
	),
	$payload['TAGS'],
	'Tags should include lifecycle, level, and inactive markers.'
);

echo 'WishlistMemberXPayloadBuilderTest passed' . PHP_EOL;
