<?php
declare(strict_types=1);

if ( ! function_exists( 'is_email' ) ) {
	function is_email( string $email ): bool {
		return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
	}
}

require_once dirname( __DIR__, 4 ) . '/app/Integrations/BitForm/SubscriptionDataBuilder.php';

use SPMC4WP\Integrations\BitForm\SubscriptionDataBuilder;
use SPMC4WP\Tests\Support\LegacyTestCase;

/**
 * @runInSeparateProcess
 * @preserveGlobalState disabled
 */
final class BitFormSubscriptionDataBuilderTest extends LegacyTestCase {
	public function test_build_matches_legacy_scenarios(): void {
		$form = $this->makeFormInstance(
			array(
				'b-1-1' => array( 'type' => 'text', 'label' => 'Full Name', 'key' => 'b-1-1' ),
				'b-1-2' => array( 'type' => 'email', 'label' => 'Email Address', 'key' => 'b-1-2' ),
				'b-1-3' => array( 'type' => 'name', 'label' => 'Name Field', 'key' => 'b-1-3' ),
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

		$this->assertSame( 'jane@example.com', $payload['EMAIL'] );
		$this->assertSame( 'Jane Doe', $payload['NAME'] );
		$this->assertSame( 'Jane', $payload['FNAME'] );
		$this->assertSame( 'Doe', $payload['LNAME'] );

		$email_only_payload = SubscriptionDataBuilder::build(
			$this->makeFormInstance(
				array(
					'b-2-1' => array( 'type' => 'email', 'label' => 'Email', 'key' => 'b-2-1' ),
				)
			),
			array( 'b-2-1' => 'sam@example.com' )
		);

		$this->assertSame( 'sam@example.com', $email_only_payload['EMAIL'] );
		$this->assertSame( 'sam', $email_only_payload['NAME'] );

		$flat_payload = SubscriptionDataBuilder::build(
			$this->makeFormInstance(
				array(
					'b-3-1' => array( 'type' => 'email', 'label' => 'Email', 'key' => 'b-3-1' ),
				)
			),
			array(
				'b-3-1'      => 'alex@example.com',
				'first_name' => 'Alex',
				'last_name'  => 'Morgan',
			)
		);

		$this->assertSame( 'Alex Morgan', $flat_payload['NAME'] );
		$this->assertSame( 'Alex', $flat_payload['FNAME'] );
		$this->assertSame( 'Morgan', $flat_payload['LNAME'] );

		$fallback_payload = SubscriptionDataBuilder::build(
			$this->makeFormInstance( array() ),
			array(
				'b-4-1' => 'not-an-email',
				'b-4-2' => 'fallback@example.com',
			)
		);

		$this->assertSame( 'fallback@example.com', $fallback_payload['EMAIL'] );

		$empty_payload = SubscriptionDataBuilder::build( $this->makeFormInstance( array() ), array() );
		$this->assertSame( '', $empty_payload['EMAIL'] );
		$this->assertSame( '', $empty_payload['NAME'] );
	}

	private function makeFormInstance( array $field_label_map ): object {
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
}
