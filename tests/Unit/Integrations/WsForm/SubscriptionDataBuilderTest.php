<?php
declare(strict_types=1);

if ( ! class_exists( 'WS_Form_Action', false ) ) {
	abstract class WS_Form_Action {
		public static function get_submit_value( $submit, $submit_field, $default_value = '', $protected = false ) {
			unset( $protected );

			if ( ! isset( $submit->meta[ $submit_field ] ) ) {
				return $default_value;
			}

			$value = $submit->meta[ $submit_field ];

			if ( is_array( $value ) ) {
				return $value['value'] ?? $default_value;
			}

			return $value;
		}
	}
}

require_once dirname( __DIR__, 4 ) . '/app/Integrations/WsForm/Definition.php';
require_once dirname( __DIR__, 4 ) . '/app/Integrations/WsForm/SubscriptionDataBuilder.php';

use SPMC4WP\Integrations\WsForm\SubscriptionDataBuilder;
use SPMC4WP\Tests\Support\LegacyTestCase;

/**
 * @runInSeparateProcess
 * @preserveGlobalState disabled
 */
final class WsFormSubscriptionDataBuilderTest extends LegacyTestCase {
	public function test_build_maps_ws_form_submission_data(): void {
		$submit = $this->make_submit(
			array(
				'field_11' => array( 'value' => 'ada@example.com' ),
				'field_12' => array( 'value' => 'Ada' ),
				'field_13' => array( 'value' => 'Lovelace' ),
			),
			array(
				'email' => 'ada@example.com',
			),
			$this->make_form_object(
				array(
					array(
						'id'    => 99,
						'type'  => 'text',
						'label' => 'Full Name',
					),
				)
			)
		);

		$payload = SubscriptionDataBuilder::build(
			$submit,
			array(
				'email_field_id'    => 11,
				'field_mapping_rows' => array(
					array(
						'spmc4wp_mailchimp_merge_tag' => 'FNAME',
						'ws_form_field'          => '12',
					),
					array(
						'spmc4wp_mailchimp_merge_tag' => 'LNAME',
						'ws_form_field'          => '13',
					),
				),
			)
		);
		$this->assertSame( 'ada@example.com', $payload['EMAIL'] );
		$this->assertSame( 'Ada Lovelace', $payload['NAME'] );
		$this->assertSame( 'Ada', $payload['FNAME'] );
		$this->assertSame( 'Lovelace', $payload['LNAME'] );

		$fallback_submit = $this->make_submit(
			array(
				'field_21' => array(
					'value' => 'Grace Hopper',
				),
			),
			array(
				'email' => 'grace@example.com',
			),
			$this->make_form_object(
				array(
					array(
						'id'    => 21,
						'type'  => 'text',
						'label' => 'Your Name',
					),
				)
			)
		);

		$fallback_payload = SubscriptionDataBuilder::build( $fallback_submit );
		$this->assertSame( 'grace@example.com', $fallback_payload['EMAIL'] );
		$this->assertSame( 'Grace Hopper', $fallback_payload['NAME'] );
		$this->assertSame( 'Grace', $fallback_payload['FNAME'] );
		$this->assertSame( 'Hopper', $fallback_payload['LNAME'] );

		$email_only_submit = $this->make_submit(
			array(),
			array(
				'email' => 'sam@example.com',
			),
			$this->make_form_object( array() )
		);

		$email_only_payload = SubscriptionDataBuilder::build( $email_only_submit );
		$this->assertSame( 'sam@example.com', $email_only_payload['EMAIL'] );
		$this->assertSame( 'sam', $email_only_payload['NAME'] );
		$this->assertSame( 'sam', $email_only_payload['FNAME'] );
		$this->assertSame( '', $email_only_payload['LNAME'] );

		$empty_payload = SubscriptionDataBuilder::build(
			$this->make_submit(
				array(),
				array(),
				$this->make_form_object( array() )
			)
		);
		$this->assertSame( '', $empty_payload['EMAIL'] );
		$this->assertSame( '', $empty_payload['NAME'] );
		$this->assertSame( '', $empty_payload['FNAME'] );
		$this->assertSame( '', $empty_payload['LNAME'] );
	}

	private function make_submit( array $meta, array $values, object $form_object ): object {
		return new class( $meta, $values, $form_object ) {
			public object $form_object;
			public array $meta;
			private array $values;

			public function __construct( array $meta, array $values, object $form_object ) {
				$this->meta        = $meta;
				$this->values      = $values;
				$this->form_object = $form_object;
			}

			public function find_field_value( $field_type ) {
				return $this->values[ $field_type ] ?? false;
			}
		};
	}

	private function make_form_object( array $fields ): object {
		return (object) array(
			'groups' => array(
				(object) array(
					'sections' => array(
						(object) array(
							'fields' => array_map(
								static function ( array $field ): object {
									return (object) $field;
								},
								$fields
							),
						),
					),
				),
			),
		);
	}
}
