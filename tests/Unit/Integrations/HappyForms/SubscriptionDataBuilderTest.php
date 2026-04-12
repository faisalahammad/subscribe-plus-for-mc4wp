<?php
declare(strict_types=1);

if ( ! function_exists( 'is_email' ) ) {
	function is_email( string $email ): bool {
		return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
	}
}

require_once dirname( __DIR__, 4 ) . '/app/Integrations/HappyForms/SubscriptionDataBuilder.php';

use SPMC4WP\Integrations\HappyForms\SubscriptionDataBuilder;
use SPMC4WP\Tests\Support\LegacyTestCase;

/**
 * @runInSeparateProcess
 * @preserveGlobalState disabled
 */
final class HappyFormsSubscriptionDataBuilderTest extends LegacyTestCase {
	public function test_build_maps_happyforms_submission_data(): void {
		$payload = SubscriptionDataBuilder::build(
			array(
				'ID'    => 44,
				'parts' => array(
					array(
						'id'    => 'first_name',
						'type'  => 'single_line_text',
						'label' => 'First Name',
					),
					array(
						'id'    => 'last_name',
						'type'  => 'single_line_text',
						'label' => 'Last Name',
					),
					array(
						'id'    => 'email_1',
						'type'  => 'email',
						'label' => 'Email Address',
					),
				),
			),
			array(
				'first_name' => 'Ada',
				'last_name'  => 'Lovelace',
				'email_1'    => 'ada@example.com',
			)
		);

		$this->assertSame( 'ada@example.com', $payload['EMAIL'] );
		$this->assertSame( 'Ada Lovelace', $payload['NAME'] );
		$this->assertSame( 'Ada', $payload['FNAME'] );
		$this->assertSame( 'Lovelace', $payload['LNAME'] );

		$fallback_payload = SubscriptionDataBuilder::build(
			array(
				'ID'    => 55,
				'parts' => array(
					array(
						'id'    => 'full_name',
						'type'  => 'single_line_text',
						'label' => 'Your Name',
					),
					array(
						'id'    => 'contact_email',
						'type'  => 'single_line_text',
						'label' => 'Contact Email',
					),
				),
			),
			array(
				'full_name'     => 'Grace Hopper',
				'contact_email' => 'grace@example.com',
			)
		);

		$this->assertSame( 'grace@example.com', $fallback_payload['EMAIL'] );
		$this->assertSame( 'Grace Hopper', $fallback_payload['NAME'] );
		$this->assertSame( 'Grace', $fallback_payload['FNAME'] );
		$this->assertSame( 'Hopper', $fallback_payload['LNAME'] );

		$email_only_payload = SubscriptionDataBuilder::build(
			array(
				'ID'    => 77,
				'parts' => array(
					array(
						'id'    => 'email_1',
						'type'  => 'email',
						'label' => 'Email',
					),
				),
			),
			array(
				'email_1' => 'sam@example.com',
			)
		);

		$this->assertSame( 'sam@example.com', $email_only_payload['EMAIL'] );
		$this->assertSame( 'sam', $email_only_payload['NAME'] );
		$this->assertSame( 'sam', $email_only_payload['FNAME'] );
		$this->assertSame( '', $email_only_payload['LNAME'] );

		$empty_payload = SubscriptionDataBuilder::build(
			array(
				'ID'    => 99,
				'parts' => array(),
			),
			array()
		);

		$this->assertSame( '', $empty_payload['EMAIL'] );
		$this->assertSame( '', $empty_payload['NAME'] );
	}
}
