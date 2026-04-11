<?php
declare(strict_types=1);

require_once dirname( __DIR__, 4 ) . '/app/Integrations/EverestForms/SubscriptionDataBuilder.php';

use SPMC4WP\Integrations\EverestForms\SubscriptionDataBuilder;
use SPMC4WP\Tests\Support\LegacyTestCase;

/**
 * @runInSeparateProcess
 * @preserveGlobalState disabled
 */
final class EverestFormsSubscriptionDataBuilderTest extends LegacyTestCase {
	public function test_build_maps_legacy_everest_fields(): void {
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
			array( 'id' => 42 )
		);

		$this->assertSame( 'ada@example.com', $payload['EMAIL'] );
		$this->assertSame( 'Ada Lovelace', $payload['NAME'] );
		$this->assertSame( 'Ada', $payload['FNAME'] );
		$this->assertSame( 'Lovelace', $payload['LNAME'] );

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
			array( 'id' => 77 )
		);

		$this->assertSame( 'Grace Hopper', $fallback_payload['NAME'] );
		$this->assertSame( 'Grace', $fallback_payload['FNAME'] );
		$this->assertSame( 'Hopper', $fallback_payload['LNAME'] );

		$email_only_payload = SubscriptionDataBuilder::build(
			array(
				9 => array(
					'type'     => 'email',
					'meta_key' => 'email',
					'name'     => 'Email',
					'value'    => 'linus@example.com',
				),
			),
			array( 'id' => 15 )
		);

		$this->assertSame( 'linus', $email_only_payload['NAME'] );
		$this->assertSame( 'linus', $email_only_payload['FNAME'] );
		$this->assertSame( '', $email_only_payload['LNAME'] );
	}
}
