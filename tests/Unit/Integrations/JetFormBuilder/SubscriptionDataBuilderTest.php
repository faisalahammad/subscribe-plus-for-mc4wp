<?php
declare(strict_types=1);

if ( ! function_exists( 'is_email' ) ) {
	function is_email( string $email ): bool {
		return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
	}
}

require_once dirname( __DIR__, 4 ) . '/app/Integrations/JetFormBuilder/SubscriptionDataBuilder.php';

use SPMC4WP\Integrations\JetFormBuilder\SubscriptionDataBuilder;
use SPMC4WP\Tests\Support\LegacyTestCase;

final class SubscriptionDataBuilderTest extends LegacyTestCase {
	public function test_builds_payload_from_explicit_email_and_name_parts(): void {
		$payload = SubscriptionDataBuilder::build(
			array(
				'email_address' => 'ada@example.com',
				'first_name'    => 'Ada',
				'last_name'     => 'Lovelace',
			)
		);

		$this->assertSame( 'ada@example.com', $payload['EMAIL'] );
		$this->assertSame( 'Ada Lovelace', $payload['NAME'] );
		$this->assertSame( 'Ada', $payload['FNAME'] );
		$this->assertSame( 'Lovelace', $payload['LNAME'] );
	}

	public function test_builds_payload_from_name_field_when_first_and_last_are_missing(): void {
		$payload = SubscriptionDataBuilder::build(
			array(
				'contact_email' => 'grace@example.com',
				'full_name'     => 'Grace Hopper',
			)
		);

		$this->assertSame( 'grace@example.com', $payload['EMAIL'] );
		$this->assertSame( 'Grace Hopper', $payload['NAME'] );
		$this->assertSame( 'Grace', $payload['FNAME'] );
		$this->assertSame( 'Hopper', $payload['LNAME'] );
	}

	public function test_falls_back_to_local_part_when_name_is_missing(): void {
		$payload = SubscriptionDataBuilder::build(
			array(
				'user_email' => 'newsletter@example.com',
			)
		);

		$this->assertSame( 'newsletter@example.com', $payload['EMAIL'] );
		$this->assertSame( 'newsletter', $payload['NAME'] );
		$this->assertSame( 'newsletter', $payload['FNAME'] );
		$this->assertSame( '', $payload['LNAME'] );
	}
}
