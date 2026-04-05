<?php
declare(strict_types=1);

/**
 * Bit Form SubscriptionDataBuilder test.
 *
 * Runs without a WordPress environment.
 */

function is_email( string $email ): bool {
	return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
}

require_once dirname( __DIR__ ) . '/app/Integrations/BitForm/SubscriptionDataBuilder.php';

use SPMC4WP\Integrations\BitForm\SubscriptionDataBuilder;

function assert_same( $expected, $actual, string $message ): void {
	if ( $expected !== $actual ) {
		fwrite( STDERR, $message . PHP_EOL . 'Expected: ' . var_export( $expected, true ) . PHP_EOL . 'Actual: ' . var_export( $actual, true ) . PHP_EOL );
		exit( 1 );
	}
}

// ── Helper: build a minimal FormManager stub ──────────────────────────────────
function make_form_instance( array $field_label_map ): object {
	return new class( $field_label_map ) {
		private array $map;

		public function __construct( array $map ) {
			$this->map = $map;
		}

		public function getFieldLabel(): array {
			return $this->map;
		}
	};
}

// ── Test 1: email and name resolved via field-type metadata ───────────────────
$form = make_form_instance(
	array(
		'b-1-1' => array( 'type' => 'text',  'label' => 'Full Name',     'key' => 'b-1-1' ),
		'b-1-2' => array( 'type' => 'email', 'label' => 'Email Address', 'key' => 'b-1-2' ),
		'b-1-3' => array( 'type' => 'name',  'label' => 'Name Field',    'key' => 'b-1-3' ),
	)
);

$payload = SubscriptionDataBuilder::build(
	$form,
	array(
		'b-1-1' => 'Jane Doe',
		'b-1-2' => 'jane@example.com',
		'b-1-3' => 'Jane Doe',
	)
);

assert_same( 'jane@example.com', $payload['EMAIL'], 'Builder should locate email via field type metadata.' );
assert_same( 'Jane Doe', $payload['NAME'], 'Builder should prefer a name-type field.' );
assert_same( 'Jane', $payload['FNAME'], 'Builder should split first name.' );
assert_same( 'Doe', $payload['LNAME'], 'Builder should split last name.' );

// ── Test 2: email-only form — name derived from local-part ────────────────────
$email_only = make_form_instance(
	array(
		'b-2-1' => array( 'type' => 'email', 'label' => 'Email', 'key' => 'b-2-1' ),
	)
);

$email_only_payload = SubscriptionDataBuilder::build(
	$email_only,
	array(
		'b-2-1' => 'sam@example.com',
	)
);

assert_same( 'sam@example.com', $email_only_payload['EMAIL'], 'Email-only form should resolve email.' );
assert_same( 'sam', $email_only_payload['NAME'], 'Email-only form should derive name from local-part.' );

// ── Test 3: flat first_name/last_name fallback ────────────────────────────────
$flat_form = make_form_instance(
	array(
		'b-3-1' => array( 'type' => 'email', 'label' => 'Email', 'key' => 'b-3-1' ),
	)
);

$flat_payload = SubscriptionDataBuilder::build(
	$flat_form,
	array(
		'b-3-1'      => 'alex@example.com',
		'first_name' => 'Alex',
		'last_name'  => 'Morgan',
	)
);

assert_same( 'alex@example.com', $flat_payload['EMAIL'], 'Flat fields: email should be resolved.' );
assert_same( 'Alex Morgan', $flat_payload['NAME'], 'Flat fields: name should be built from first_name and last_name.' );
assert_same( 'Alex', $flat_payload['FNAME'], 'Flat fields: FNAME should be Alex.' );
assert_same( 'Morgan', $flat_payload['LNAME'], 'Flat fields: LNAME should be Morgan.' );

// ── Test 4: value-scan email fallback (no metadata) ──────────────────────────
$no_meta_form = make_form_instance( array() );

$fallback_payload = SubscriptionDataBuilder::build(
	$no_meta_form,
	array(
		'b-4-1' => 'not-an-email',
		'b-4-2' => 'fallback@example.com',
	)
);

assert_same( 'fallback@example.com', $fallback_payload['EMAIL'], 'Value-scan should find the first valid email in submitted data.' );

// ── Test 5: empty submitted data returns empty strings ────────────────────────
$empty_payload = SubscriptionDataBuilder::build(
	make_form_instance( array() ),
	array()
);

assert_same( '', $empty_payload['EMAIL'], 'Empty data should yield an empty EMAIL.' );
assert_same( '', $empty_payload['NAME'], 'Empty data should yield an empty NAME.' );

echo 'BitFormSubscriptionDataBuilderTest passed' . PHP_EOL;
