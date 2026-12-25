<?php
declare(strict_types=1);

if ( ! class_exists( 'MC4WP_Integration', false ) ) {
abstract class MC4WP_Integration {
	public string $name        = '';
	public string $description = '';
	public string $slug        = '';
	public array $options      = array();
	protected string $checkbox_name = '';

	public function __construct( $slug, array $options ) {
		$this->slug    = $slug;
		$this->options = array_merge( $this->get_default_options(), $options );

		if ( '' === $this->checkbox_name ) {
			$this->checkbox_name = '_mc4wp_subscribe_' . $this->slug;
		}
	}

	protected function get_default_options(): array {
		return array(
			'implicit' => 0,
			'label'    => 'Sign me up for the newsletter!',
			'precheck' => 0,
			'wrap_p'   => 1,
		);
	}

	public function get_data(): array {
		return array_merge( (array) $_GET, (array) $_POST );
	}

	public function checkbox_was_checked(): bool {
		$data = $this->get_data();
		return isset( $data[ $this->checkbox_name ] ) && in_array( (string) $data[ $this->checkbox_name ], array( '1', 'on', 'true', 'yes' ), true );
	}

	public function get_checkbox_html(): string {
		if ( ! empty( $this->options['implicit'] ) ) {
			return '';
		}

		$checked = ! empty( $this->options['precheck'] ) ? ' checked="checked"' : '';
		$wrapper = ! empty( $this->options['wrap_p'] ) ? 'p' : 'span';

		return '<input type="hidden" name="' . $this->checkbox_name . '" value="0" />'
			. '<' . $wrapper . ' class="mc4wp-checkbox mc4wp-checkbox-' . $this->slug . '">'
			. '<label><input type="checkbox" name="' . $this->checkbox_name . '" value="1"' . $checked . '>'
			. '<span>' . $this->options['label'] . '</span></label>'
			. '</' . $wrapper . '>';
	}

	public function triggered( $object_id = null ): bool {
		unset( $object_id );
		return ! empty( $this->options['implicit'] ) || $this->checkbox_was_checked();
	}

	public function get_label_text(): string {
		return $this->options['label'];
	}

	protected function subscribe( array $data, $related_object_id = 0 ): bool {
		unset( $data, $related_object_id );
		return true;
	}

	public function output_checkbox(): void {
		echo $this->get_checkbox_html();
	}

	abstract protected function add_hooks();
}
}

$GLOBALS['spmc4wp_registered_actions'] = array();
$GLOBALS['spmc4wp_registered_filters'] = array();

if ( ! function_exists( 'add_action' ) ) {
	function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ): void {
		$GLOBALS['spmc4wp_registered_actions'][] = array(
			'hook'          => $hook,
			'callback'      => $callback,
			'priority'      => $priority,
			'accepted_args' => $accepted_args,
		);
	}
}

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ): void {
		$GLOBALS['spmc4wp_registered_filters'][] = array(
			'hook'          => $hook,
			'callback'      => $callback,
			'priority'      => $priority,
			'accepted_args' => $accepted_args,
		);
	}
}

if ( ! function_exists( 'is_email' ) ) {
	function is_email( string $email ): bool {
		return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
	}
}

if ( ! function_exists( 'sanitize_html_class' ) ) {
	function sanitize_html_class( string $class ): string {
		return (string) preg_replace( '/[^A-Za-z0-9_-]/', '', $class );
	}
}

require_once dirname( __DIR__, 3 ) . '/app/Integrations/BitForm/SubscriptionDataBuilder.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/BitForm/Hooks.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/BitForm/Integration.php';

use SPMC4WP\Integrations\BitForm\Integration;
use SPMC4WP\Tests\Support\LegacyTestCase;

final class TestableBitFormIntegration extends Integration {
	public array $subscriptions = array();
	public bool $submitted = true;

	protected function is_submitted_entry( $form_id, int $entry_id ): bool {
		unset( $form_id, $entry_id );
		return $this->submitted;
	}

	protected function perform_subscribe( array $data, $related_object_id = 0 ): bool {
		$this->subscriptions[] = array(
			'data'              => $data,
			'related_object_id' => $related_object_id,
		);
		return true;
	}

	public function boot_hooks_for_test(): void {
		$this->add_hooks();
	}

	public function inject_checkbox_for_test( object $fields, $form_id = 1 ): object {
		return $this->inject_checkbox_into_fields( $fields, $form_id );
	}
}

function make_bitform_form_instance( array $field_label_map ): object {
	return new class( $field_label_map ) {
		private array $map;

		public function __construct( array $map ) {
			$this->map = $map;
		}

		public function getFieldLabel(): array {
			return $this->map;
		}

		public function getFormContent(): object {
			$content         = new stdClass();
			$content->fields = new stdClass();
			foreach ( $this->map as $field ) {
				$key = $field['key'] ?? '';
				if ( '' === $key ) {
					continue;
				}

				$raw      = new stdClass();
				$raw->typ = $field['type'] ?? '';
				if ( isset( $field['autocomplete'] ) ) {
					$raw->ac = $field['autocomplete'];
				}

				$content->fields->{$key} = $raw;
			}

			return $content;
		}
	};
}

/**
 * @runInSeparateProcess
 * @preserveGlobalState disabled
 */
final class BitFormIntegrationTest extends LegacyTestCase {
	public function test_legacy_bit_form_scenarios(): void {
		$integration = new TestableBitFormIntegration( 'bit-form', array() );
		$integration->boot_hooks_for_test();

		$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'bitform_after_save_entry_success', 'Integration should hook into bitform_after_save_entry_success.' );
		$this->assertSame( 20, $this->findRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'bitform_after_save_entry_success' )['priority'] );
		$this->assertSame( 4, $this->findRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'bitform_after_save_entry_success' )['accepted_args'] );
		$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_filters'], 'bitform_filter_after_workflow_onload_fields', 'Integration should register bitform_filter_after_workflow_onload_fields filter.' );

		$render_hooks = array_values(
			array_filter(
				$GLOBALS['spmc4wp_registered_filters'],
				static function ( array $hook ): bool {
					return 'bitform_filter_after_workflow_onload_fields' === ( $hook['hook'] ?? '' );
				}
			)
		);
		$this->assertCount( 2, $render_hooks );
		$this->assertSame( 5, $render_hooks[0]['priority'] );
		$this->assertSame( 10, $render_hooks[1]['priority'] );
		$this->assertSame( 2, $render_hooks[1]['accepted_args'] );

		$this->assertFalse( $integration->is_installed() );
		define( 'BITFORMS_VERSION', '3.0.1' );
		$this->assertTrue( $integration->is_installed() );

		$form = make_bitform_form_instance(
			array(
				0 => array( 'type' => 'email', 'name' => 'Email', 'key' => 'b-1-1' ),
				1 => array( 'type' => 'name', 'name' => 'Name', 'key' => 'b-1-2' ),
			)
		);

		$_POST = array( '_mc4wp_subscribe_bit-form' => '1' );
		$integration->handle_submission(
			$form,
			array(
				'b-1-1' => 'alice@example.com',
				'b-1-2' => 'Alice Smith',
			),
			5,
			101
		);

		$this->assertCount( 1, $integration->subscriptions );
		$this->assertSame( 'alice@example.com', $integration->subscriptions[0]['data']['EMAIL'] );
		$this->assertSame( 'Alice Smith', $integration->subscriptions[0]['data']['NAME'] );
		$this->assertSame( 'Alice', $integration->subscriptions[0]['data']['FNAME'] );
		$this->assertSame( 'Smith', $integration->subscriptions[0]['data']['LNAME'] );
		$this->assertSame( 101, $integration->subscriptions[0]['related_object_id'] );

		$_POST = array( '_mc4wp_subscribe_bit-form' => '0' );
		$integration->handle_submission( $form, array( 'b-1-1' => 'skip@example.com' ), 5, 102 );
		$this->assertCount( 1, $integration->subscriptions );

		$_POST = array( '_mc4wp_subscribe_bit-form' => '1' );
		$integration->handle_submission( $form, array( 'b-1-1' => '' ), 5, 103 );
		$this->assertCount( 1, $integration->subscriptions );

		$_POST = array();
		$integration->handle_submission( $form, array( 'b-1-1' => 'nooptin@example.com' ), 5, 104 );
		$this->assertCount( 1, $integration->subscriptions );

		$submit_field         = new stdClass();
		$submit_field->typ    = 'button';
		$submit_field->btnTyp = 'submit';
		$submit_field->txt    = 'Submit';

		$email_field       = new stdClass();
		$email_field->typ  = 'email';
		$email_field->lbl  = 'Email';

		$fields_obj               = new stdClass();
		$fields_obj->{'b-1-1'}    = $email_field;
		$fields_obj->{'b-1-btn'}  = $submit_field;

		$modified                            = $integration->inject_checkbox_for_test( $fields_obj );

		$this->assertObjectHasProperty( 'helperTxt', $modified->{'b-1-btn'} );
		$helper_text = $modified->{'b-1-btn'}->helperTxt;

		// The helper text pass has no inputs in its allow list, so the placeholder has to stay.
		$this->assertSame( $helper_text, $integration->replace_checkbox_placeholder( $helper_text, 'post' ) );
		$this->assertSame( $helper_text, $integration->replace_checkbox_placeholder( $helper_text, array( 'span' => array() ) ) );
		$this->assertStringContainsString(
			'<input type="checkbox" name="_mc4wp_subscribe_bit-form"',
			$integration->replace_checkbox_placeholder( '<form>' . $helper_text . '</form>', array( 'input' => array() ) )
		);
		$this->assertStringNotContainsString( '<style>', $modified->{'b-1-btn'}->helperTxt );
		$this->assertObjectNotHasProperty( 'helperTxt', $modified->{'b-1-1'} );

		$btn_with_helper            = new stdClass();
		$btn_with_helper->typ       = 'button';
		$btn_with_helper->btnTyp    = 'submit';
		$btn_with_helper->txt       = 'Go';
		$btn_with_helper->helperTxt = 'Existing helper text';

		$fields2              = new stdClass();
		$fields2->{'b-2-btn'} = $btn_with_helper;

		$modified2                           = $integration->inject_checkbox_for_test( $fields2 );
		$this->assertStringContainsString( 'Existing helper text', $modified2->{'b-2-btn'}->helperTxt );
		$this->assertStringContainsString( 'spmc4wp-bitform-placeholder', $modified2->{'b-2-btn'}->helperTxt );

		$reset_btn         = new stdClass();
		$reset_btn->typ    = 'button';
		$reset_btn->btnTyp = 'reset';
		$reset_btn->txt    = 'Reset';

		$fields3                = new stdClass();
		$fields3->{'b-3-reset'} = $reset_btn;
		$modified3              = $integration->inject_checkbox_for_test( $fields3 );
		$this->assertObjectNotHasProperty( 'helperTxt', $modified3->{'b-3-reset'} );

		$integration->subscriptions = array();
		foreach ( array( 'on', 'true', 'yes' ) as $index => $value ) {
			$_POST = array( '_mc4wp_subscribe_bit-form' => $value );
			$integration->handle_submission( $form, array( 'b-1-1' => $value . '@example.com' ), 5, 105 + $index );
		}
		$this->assertCount( 3, $integration->subscriptions );

		$integration->subscriptions = array();
		$_POST                     = array( '_mc4wp_subscribe_bit-form' => '1' );
		$form_numeric              = make_bitform_form_instance(
			array(
				0 => array( 'type' => 'text', 'name' => 'Username', 'key' => 'b-2-0' ),
				1 => array( 'type' => 'email', 'name' => 'Email', 'key' => 'b-2-1' ),
				2 => array( 'type' => 'name', 'name' => 'Name', 'key' => 'b-2-2' ),
			)
		);
		$integration->handle_submission(
			$form_numeric,
			array(
				'b-2-0' => 'jdoe',
				'b-2-1' => 'john@example.com',
				'b-2-2' => 'John Doe',
			),
			7,
			201
		);
		$this->assertCount( 1, $integration->subscriptions );
		$this->assertSame( 'john@example.com', $integration->subscriptions[0]['data']['EMAIL'] );
		$this->assertSame( 'John Doe', $integration->subscriptions[0]['data']['NAME'] );
		$this->assertSame( 'John', $integration->subscriptions[0]['data']['FNAME'] );
		$this->assertSame( 'Doe', $integration->subscriptions[0]['data']['LNAME'] );

		$integration->subscriptions = array();
		$form_autocomplete          = make_bitform_form_instance(
			array(
				0 => array( 'type' => 'email', 'name' => 'Email', 'key' => 'b-3-1' ),
				1 => array( 'type' => 'text', 'name' => 'Name', 'key' => 'b-3-2', 'autocomplete' => 'name' ),
			)
		);
		$integration->handle_submission(
			$form_autocomplete,
			array(
				'b-3-1' => 'jane@example.com',
				'b-3-2' => 'Jane Doe',
			),
			9,
			301
		);
		$this->assertCount( 1, $integration->subscriptions );
		$this->assertSame( 'Jane Doe', $integration->subscriptions[0]['data']['NAME'] );
		$this->assertSame( 'Jane', $integration->subscriptions[0]['data']['FNAME'] );
		$this->assertSame( 'Doe', $integration->subscriptions[0]['data']['LNAME'] );

		$integration->subscriptions = array();
		$form_email_only            = make_bitform_form_instance(
			array(
				0 => array( 'type' => 'email', 'name' => 'Email', 'key' => 'b-4-1' ),
			)
		);
		$integration->handle_submission(
			$form_email_only,
			array( 'b-4-1' => 'noname@example.com' ),
			11,
			401
		);
		$this->assertCount( 1, $integration->subscriptions );
		$this->assertSame( 'noname@example.com', $integration->subscriptions[0]['data']['EMAIL'] );
		$this->assertSame( '', $integration->subscriptions[0]['data']['FNAME'] );
	}

	public function test_drafts_subscribe_only_once_completed(): void {
		$integration = new TestableBitFormIntegration( 'bit-form', array() );
		$form        = make_bitform_form_instance(
			array(
				array( 'type' => 'email', 'name' => 'Email', 'key' => 'b-1-1' ),
				array( 'type' => 'text', 'name' => 'First Name', 'key' => 'b-1-2' ),
				array( 'type' => 'text', 'name' => 'Last Name', 'key' => 'b-1-3' ),
			)
		);
		$data        = array(
			'b-1-1' => 'ada@example.com',
			'b-1-2' => 'Ada',
			'b-1-3' => 'Lovelace',
		);
		$_POST       = array( '_mc4wp_subscribe_bit-form' => '1' );

		$integration->submitted = false;
		$integration->handle_submission( $form, $data, 5, 7 );
		$integration->remember_draft( $form, $data, 5, 7 );
		$this->assertCount( 0, $integration->subscriptions );

		$integration->submitted = true;
		$integration->handle_completed_draft( $form, array(), 5, 7 );
		$this->assertCount( 1, $integration->subscriptions );
		$this->assertSame( 'Ada', $integration->subscriptions[0]['data']['FNAME'] );
		$this->assertSame( 'Lovelace', $integration->subscriptions[0]['data']['LNAME'] );

		// Editing the entry later is not a new submission.
		$integration->remember_draft( $form, $data, 5, 7 );
		$integration->handle_completed_draft( $form, array(), 5, 7 );
		$this->assertCount( 1, $integration->subscriptions );
	}
}
