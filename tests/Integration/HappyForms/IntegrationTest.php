<?php
declare(strict_types=1);

class HappyForms_Form_Part {
	public $type        = '';
	public $label       = '';
	public $description = '';
}

class WP_Error {}

function happyforms_get_part_library(): object {
	static $library = null;

	$library = $library ?? new class() {
		public array $parts = array();

		public function register_part( $part_class, $index = -1 ): void {
			$this->parts[ $index ] = $part_class;
		}
	};

	return $library;
}

function happyforms_get_part_name( $part, $form ) {
	return $form['ID'] . '_' . $part['id'];
}

function happyforms_get_part_customize_fields( $fields ) {
	return $fields;
}

function happyforms_get_validation_message( $key ) {
	return $key;
}

use SPMC4WP\Integrations\HappyForms\Integration;
use SPMC4WP\Integrations\HappyForms\OptinField;
use SPMC4WP\Tests\Support\FormFieldTestCase;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class HappyFormsIntegrationTest extends FormFieldTestCase {
	private function form(): array {
		return array(
			'ID'    => 44,
			'parts' => array(
				array( 'id' => 'mailchimp_optin_1', 'type' => 'mailchimp_optin', 'label' => 'Email me news', 'spmc4wp_list' => 'list2', 'spmc4wp_double_optin' => 0 ),
				array( 'id' => 'email_1', 'type' => 'email', 'label' => 'Email' ),
			),
		);
	}

	public function test_ticked_field_subscribes_with_its_own_settings(): void {
		$integration = new Integration( 'happyforms', array() );
		$integration->boot();
		$this->assertRegisteredHook( $GLOBALS['spmc4wp_hooks'], 'happyforms_submission_success' );
		$this->assertRegisteredHook( $GLOBALS['spmc4wp_hooks'], 'init' );
		$integration->register_field();
		$this->assertSame( array( 98 => OptinField::class ), happyforms_get_part_library()->parts );

		$integration->handle_submission( array( 'mailchimp_optin_1' => 'Yes', 'email_1' => 'ada@example.com' ), $this->form() );

		$this->assertCount( 1, $GLOBALS['spmc4wp_subscriptions'] );
		// The opt-in label contains "email", but its value is not the address.
		$this->assertSame( 'ada@example.com', $GLOBALS['spmc4wp_subscriptions'][0]['email'] );
		$this->assertSame( array( 'list2' ), $GLOBALS['spmc4wp_subscriptions'][0]['lists'] );
		$this->assertSame( 0, $GLOBALS['spmc4wp_subscriptions'][0]['double_optin'] );
		$this->assertSame( 44, $GLOBALS['spmc4wp_subscriptions'][0]['related_id'] );
	}

	public function test_no_subscription_without_consent(): void {
		$integration = new Integration( 'happyforms', array( 'implicit' => 1 ) );
		$form        = $this->form();

		$integration->handle_submission( array( 'mailchimp_optin_1' => '', 'email_1' => 'ada@example.com' ), $form );
		unset( $form['parts'][0] );
		$integration->handle_submission( array( 'mailchimp_optin_1' => 'Yes', 'email_1' => 'ada@example.com' ), $form );

		$this->assertSame( array(), $GLOBALS['spmc4wp_subscriptions'] );
	}

	public function test_field_values(): void {
		$field = new OptinField();
		$part  = array( 'id' => 'm', 'type' => 'mailchimp_optin', 'spmc4wp_precheck' => 1, 'required' => 1 );
		$form  = array( 'ID' => 44 );

		$this->assertSame( '1', $field->sanitize_value( $part, $form, array( '44_m' => '1' ) ) );
		$this->assertSame( '', $field->sanitize_value( $part, $form, array( '44_m' => array( '1' ) ) ) );
		$this->assertSame( '', $field->sanitize_value( $part, $form, array() ) );

		$this->assertInstanceOf( WP_Error::class, $field->validate_value( '', $part ) );
		$this->assertSame( '1', $field->validate_value( '1', $part ) );
		$this->assertSame( '', $field->validate_value( '', array( 'required' => 0 ) ) );

		$this->assertSame( '1', $field->precheck( '', $part ) );
		$this->assertSame( 'x', $field->precheck( 'x', array( 'type' => 'email', 'spmc4wp_precheck' => 1 ) ) );
		$this->assertSame( 'Yes', $field->format_value( '1', $part ) );
		$this->assertSame( '1', $field->format_value( '1', array( 'type' => 'number' ) ) );

		$defaults = $field->get_customize_fields();
		$this->assertSame( 1, $defaults['spmc4wp_double_optin']['default'] );
		$this->assertSame( 0, $defaults['spmc4wp_precheck']['default'] );
	}
}
