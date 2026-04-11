<?php
declare(strict_types=1);

if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $value ) {
		return json_encode( $value );
	}
}

require_once dirname( __DIR__, 4 ) . '/app/Integrations/FluentForms/SubscriptionDataBuilder.php';

use SPMC4WP\Integrations\FluentForms\SubscriptionDataBuilder;
use SPMC4WP\Tests\Support\LegacyTestCase;

/**
 * @runInSeparateProcess
 * @preserveGlobalState disabled
 */
final class FluentFormsSubscriptionDataBuilderTest extends LegacyTestCase {
	public function test_build_maps_structured_and_raw_form_definitions(): void {
		$form = (object) array(
			'id'     => 12,
			'fields' => array(
				'fields' => array(
					array(
						'element'    => 'input_name',
						'attributes' => array( 'name' => 'names' ),
						'fields'     => array(
							'first_name' => array(
								'attributes' => array( 'name' => 'first_name' ),
								'settings'   => array( 'visible' => true ),
							),
							'last_name'  => array(
								'attributes' => array( 'name' => 'last_name' ),
								'settings'   => array( 'visible' => true ),
							),
						),
					),
					array(
						'element'    => 'input_email',
						'attributes' => array( 'name' => 'email_address' ),
					),
				),
			),
		);

		$payload = SubscriptionDataBuilder::build(
			$form,
			array(
				'email_address' => 'jane@example.com',
				'names'         => array(
					'first_name' => 'Jane',
					'last_name'  => 'Doe',
				),
			)
		);

		$this->assertSame( 'jane@example.com', $payload['EMAIL'] );
		$this->assertSame( 'Jane Doe', $payload['NAME'] );
		$this->assertSame( 'Jane', $payload['FNAME'] );
		$this->assertSame( 'Doe', $payload['LNAME'] );

		$fallback_payload = SubscriptionDataBuilder::build(
			(object) array(
				'id'     => 33,
				'fields' => array(
					'fields' => array(
						array(
							'element'    => 'input_email',
							'attributes' => array( 'name' => 'email' ),
						),
					),
				),
			),
			array(
				'email'      => 'sam@example.com',
				'first_name' => 'Sam',
				'last_name'  => 'Taylor',
			)
		);

		$this->assertSame( 'Sam Taylor', $fallback_payload['NAME'] );
		$this->assertSame( 'Sam', $fallback_payload['FNAME'] );
		$this->assertSame( 'Taylor', $fallback_payload['LNAME'] );

		$raw_form_payload = SubscriptionDataBuilder::build(
			(object) array(
				'id'          => 44,
				'form_fields' => wp_json_encode(
					array(
						'fields' => array(
							array(
								'element'    => 'input_email',
								'attributes' => array( 'name' => 'work_email' ),
							),
							array(
								'element'    => 'input_name',
								'attributes' => array( 'name' => 'full_name' ),
								'fields'     => array(
									'first_name' => array(
										'attributes' => array( 'name' => 'first_name' ),
										'settings'   => array( 'visible' => true ),
									),
									'last_name'  => array(
										'attributes' => array( 'name' => 'last_name' ),
										'settings'   => array( 'visible' => true ),
									),
								),
							),
						),
					)
				),
			),
			array(
				'work_email' => 'alex@example.com',
				'full_name'  => array(
					'first_name' => 'Alex',
					'last_name'  => 'Morgan',
				),
			)
		);

		$this->assertSame( 'alex@example.com', $raw_form_payload['EMAIL'] );
		$this->assertSame( 'Alex Morgan', $raw_form_payload['NAME'] );
	}
}
