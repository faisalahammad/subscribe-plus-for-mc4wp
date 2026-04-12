<?php
declare(strict_types=1);

if ( ! function_exists( 'is_email' ) ) {
	function is_email( string $email ): bool {
		return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
	}
}

require_once dirname( __DIR__, 4 ) . '/app/Integrations/Forminator/SubscriptionDataBuilder.php';

use SPMC4WP\Integrations\Forminator\SubscriptionDataBuilder;
use SPMC4WP\Tests\Support\LegacyTestCase;

/**
 * @runInSeparateProcess
 * @preserveGlobalState disabled
 */
final class ForminatorSubscriptionDataBuilderTest extends LegacyTestCase {
	public function test_build_maps_forminator_entry_data(): void {
		$form = $this->make_form_instance(
			array(
				array(
					'element_id'  => 'name-1',
					'type'        => 'name',
					'field_label' => 'Full Name',
				),
				array(
					'element_id'  => 'email-1',
					'type'        => 'email',
					'field_label' => 'Email Address',
				),
			)
		);

		$payload = SubscriptionDataBuilder::build(
			$form,
			array(
				array(
					'name'  => 'name-1',
					'value' => array(
						'first_name' => 'Ada',
						'last_name'  => 'Lovelace',
					),
				),
				array(
					'name'  => 'email-1',
					'value' => 'ada@example.com',
				),
			)
		);

		$this->assertSame( 'ada@example.com', $payload['EMAIL'] );
		$this->assertSame( 'Ada Lovelace', $payload['NAME'] );
		$this->assertSame( 'Ada', $payload['FNAME'] );
		$this->assertSame( 'Lovelace', $payload['LNAME'] );

		$fallback_payload = SubscriptionDataBuilder::build(
			$this->make_form_instance(
				array(
					array(
						'element_id'  => 'first-name-1',
						'type'        => 'text',
						'field_label' => 'First Name',
					),
					array(
						'element_id'  => 'last-name-1',
						'type'        => 'text',
						'field_label' => 'Last Name',
					),
					array(
						'element_id'  => 'email-2',
						'type'        => 'text',
						'field_label' => 'Contact Email',
					),
				)
			),
			array(
				array(
					'name'  => 'first-name-1',
					'value' => 'Grace',
				),
				array(
					'name'  => 'last-name-1',
					'value' => 'Hopper',
				),
				array(
					'name'  => 'email-2',
					'value' => 'grace@example.com',
				),
			)
		);

		$this->assertSame( 'grace@example.com', $fallback_payload['EMAIL'] );
		$this->assertSame( 'Grace Hopper', $fallback_payload['NAME'] );
		$this->assertSame( 'Grace', $fallback_payload['FNAME'] );
		$this->assertSame( 'Hopper', $fallback_payload['LNAME'] );

		$email_only_payload = SubscriptionDataBuilder::build(
			$this->make_form_instance(
				array(
					array(
						'element_id'  => 'email-3',
						'type'        => 'email',
						'field_label' => 'Email',
					),
				)
			),
			array(
				array(
					'name'  => 'email-3',
					'value' => 'sam@example.com',
				),
			)
		);

		$this->assertSame( 'sam@example.com', $email_only_payload['EMAIL'] );
		$this->assertSame( 'sam', $email_only_payload['NAME'] );
		$this->assertSame( 'sam', $email_only_payload['FNAME'] );
		$this->assertSame( '', $email_only_payload['LNAME'] );

		$empty_payload = SubscriptionDataBuilder::build( $this->make_form_instance( array() ), array() );
		$this->assertSame( '', $empty_payload['EMAIL'] );
		$this->assertSame( '', $empty_payload['NAME'] );
	}

	private function make_form_instance( array $fields ): object {
		return new class( $fields ) {
			private array $fields;

			public function __construct( array $fields ) {
				$this->fields = $fields;
			}

			public function get_fields(): array {
				return array_map(
					static function ( array $field ): object {
						return new class( $field ) {
							private array $field;

							public function __construct( array $field ) {
								$this->field = $field;
							}

							public function to_formatted_array(): array {
								return $this->field;
							}
						};
					},
					$this->fields
				);
			}
		};
	}
}
