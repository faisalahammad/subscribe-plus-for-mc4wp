<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Integrations/Formidable/SubscriptionDataBuilder.php';

use SPMC4WP\Integrations\Formidable\SubscriptionDataBuilder;

function is_email( string $email ): bool {
	return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
}

final class FrmEntryMeta {
	/** @var array<string, mixed> */
	public static array $values = array();

	/**
	 * @param int|object|string $entry
	 * @param int|string        $field_id
	 * @return mixed
	 */
	public static function get_entry_meta_by_field( $entry, $field_id ) {
		unset( $entry );

		return self::$values[ (string) $field_id ] ?? '';
	}
}

function assert_same( $expected, $actual, string $message ): void {
	if ( $expected !== $actual ) {
		fwrite( STDERR, $message . PHP_EOL . 'Expected: ' . var_export( $expected, true ) . PHP_EOL . 'Actual: ' . var_export( $actual, true ) . PHP_EOL );
		exit( 1 );
	}
}

$entry  = (object) array(
	'id'    => 77,
	'metas' => array(),
);
$fields = array(
	(object) array(
		'id'        => 10,
		'type'      => 'email',
		'field_key' => 'email_address',
		'name'      => 'Email Address',
	),
	(object) array(
		'id'        => 11,
		'type'      => 'name',
		'field_key' => 'full_name',
		'name'      => 'Full Name',
	),
);

FrmEntryMeta::$values = array(
	'email_address' => 'jane@example.com',
	'full_name'     => array(
		'first' => 'Jane',
		'last'  => 'Doe',
	),
);

$payload = SubscriptionDataBuilder::build( $fields, $entry );

assert_same( 'jane@example.com', $payload['EMAIL'], 'Builder should resolve the configured email field.' );
assert_same( 'Jane Doe', $payload['NAME'], 'Builder should build a display name from Formidable name field arrays.' );
assert_same( 'Jane', $payload['FNAME'], 'Builder should resolve first name from a Formidable name field array.' );
assert_same( 'Doe', $payload['LNAME'], 'Builder should resolve last name from a Formidable name field array.' );

$fallback_fields = array(
	(object) array(
		'id'        => 21,
		'type'      => 'text',
		'field_key' => 'first_name',
		'name'      => 'First Name',
	),
	(object) array(
		'id'        => 22,
		'type'      => 'text',
		'field_key' => 'last_name',
		'name'      => 'Last Name',
	),
	(object) array(
		'id'        => 23,
		'type'      => 'text',
		'field_key' => 'contact_email',
		'name'      => 'Contact Email',
	),
);

FrmEntryMeta::$values = array(
	'first_name'    => 'Alex',
	'last_name'     => 'Morgan',
	'contact_email' => 'alex@example.com',
);

$fallback_payload = SubscriptionDataBuilder::build( $fallback_fields, $entry );

assert_same( 'alex@example.com', $fallback_payload['EMAIL'], 'Builder should fall back to email-like text values when no email field exists.' );
assert_same( 'Alex Morgan', $fallback_payload['NAME'], 'Builder should build a display name from flat first and last name fields.' );
assert_same( 'Alex', $fallback_payload['FNAME'], 'Builder should fall back to a flat first-name field.' );
assert_same( 'Morgan', $fallback_payload['LNAME'], 'Builder should fall back to a flat last-name field.' );

echo 'FormidableSubscriptionDataBuilderTest passed' . PHP_EOL;
