<?php
declare(strict_types=1);

if ( ! function_exists( 'is_email' ) ) {
	function is_email( string $email ): bool {
		return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
	}
}

if ( ! class_exists( 'FrmEntryMeta', false ) ) {
	final class FrmEntryMeta {
		public static array $values = array();

		public static function get_entry_meta_by_field( $entry, $field_id ) {
			unset( $entry );

			return self::$values[ (string) $field_id ] ?? '';
		}
	}
}

require_once dirname( __DIR__, 4 ) . '/app/Integrations/Formidable/SubscriptionDataBuilder.php';

use SPMC4WP\Integrations\Formidable\SubscriptionDataBuilder;
use SPMC4WP\Tests\Support\LegacyTestCase;

/**
 * @runInSeparateProcess
 * @preserveGlobalState disabled
 */
final class FormidableSubscriptionDataBuilderTest extends LegacyTestCase {
	public function test_build_maps_formidable_entry_data(): void {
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
		$this->assertSame( 'jane@example.com', $payload['EMAIL'] );
		$this->assertSame( 'Jane Doe', $payload['NAME'] );
		$this->assertSame( 'Jane', $payload['FNAME'] );
		$this->assertSame( 'Doe', $payload['LNAME'] );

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
		$this->assertSame( 'alex@example.com', $fallback_payload['EMAIL'] );
		$this->assertSame( 'Alex Morgan', $fallback_payload['NAME'] );
		$this->assertSame( 'Alex', $fallback_payload['FNAME'] );
		$this->assertSame( 'Morgan', $fallback_payload['LNAME'] );
	}
}
