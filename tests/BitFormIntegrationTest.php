<?php
declare(strict_types=1);

/**
 * Bit Form Integration test.
 *
 * Runs without a WordPress environment.
 */

abstract class MC4WP_Integration {
	public string $name        = '';
	public string $description = '';
	public string $slug        = '';
	public array  $options     = array();
	protected string $checkbox_name = '';

	/** Track output_checkbox calls in tests. */
	public int $output_checkbox_calls = 0;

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
		return isset( $data[ $this->checkbox_name ] ) && 1 === (int) $data[ $this->checkbox_name ];
	}

	public function triggered( $object_id = null ): bool {
		unset( $object_id );
		return ! empty( $this->options['implicit'] ) || $this->checkbox_was_checked();
	}

	protected function subscribe( array $data, $related_object_id = 0 ): bool {
		unset( $data, $related_object_id );
		return true;
	}

	/**
	 * Stub: echo a deterministic checkbox sentinel so tests can detect injection.
	 *
	 * @return void
	 */
	public function output_checkbox(): void {
		++$this->output_checkbox_calls;
		echo '<div class="mc4wp-checkbox-stub">__MC4WP_CHECKBOX__</div>';
	}

	abstract protected function add_hooks();
}

$GLOBALS['spmc4wp_registered_actions'] = array();
$GLOBALS['spmc4wp_registered_filters'] = array();

function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ): void {
	$GLOBALS['spmc4wp_registered_actions'][] = array(
		'hook'          => $hook,
		'callback'      => $callback,
		'priority'      => $priority,
		'accepted_args' => $accepted_args,
	);
}

function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ): void {
	$GLOBALS['spmc4wp_registered_filters'][] = array(
		'hook'          => $hook,
		'callback'      => $callback,
		'priority'      => $priority,
		'accepted_args' => $accepted_args,
	);
}

function is_email( string $email ): bool {
	return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
}

function sanitize_html_class( string $class ): string {
	return preg_replace( '/[^A-Za-z0-9_-]/', '', $class );
}

require_once dirname( __DIR__ ) . '/app/Integrations/BitForm/SubscriptionDataBuilder.php';
require_once dirname( __DIR__ ) . '/app/Integrations/BitForm/Hooks.php';
require_once dirname( __DIR__ ) . '/app/Integrations/BitForm/Integration.php';

use SPMC4WP\Integrations\BitForm\Integration;

function assert_same( $expected, $actual, string $message ): void {
	if ( $expected !== $actual ) {
		fwrite( STDERR, $message . PHP_EOL . 'Expected: ' . var_export( $expected, true ) . PHP_EOL . 'Actual: ' . var_export( $actual, true ) . PHP_EOL );
		exit( 1 );
	}
}

function assert_true( $condition, string $message ): void {
	if ( ! $condition ) {
		fwrite( STDERR, $message . PHP_EOL );
		exit( 1 );
	}
}

function assert_registered_hook( array $hooks, string $hook, string $message ): void {
	foreach ( $hooks as $registered_hook ) {
		if ( ( $registered_hook['hook'] ?? '' ) === $hook ) {
			return;
		}
	}
	fwrite( STDERR, $message . PHP_EOL . 'Missing hook: ' . $hook . PHP_EOL );
	exit( 1 );
}

function find_registered_hook( array $hooks, string $hook ): array {
	foreach ( $hooks as $registered_hook ) {
		if ( ( $registered_hook['hook'] ?? '' ) === $hook ) {
			return $registered_hook;
		}
	}
	fwrite( STDERR, 'Missing hook: ' . $hook . PHP_EOL );
	exit( 1 );
}

// ── Testable subclass overrides perform_subscribe ────────────────────────────
final class TestableBitFormIntegration extends Integration {
	public array $subscriptions = array();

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

	/** Expose inject_checkbox_into_fields for direct unit testing. */
	public function inject_checkbox_for_test( object $fields, $form_id = 1 ): object {
		return $this->inject_checkbox_into_fields( $fields, $form_id );
	}
}

// ── Helper: minimal FormManager stub ─────────────────────────────────────────
function make_form_instance( array $field_label_map ): object {
	return new class( $field_label_map ) {
		private array $map;

		public function __construct( array $map ) {
			$this->map = $map;
		}

		public function getFieldLabel(): array {
			return $this->map;
		}

		public function getFormContent(): object {
			$content = new stdClass();
			$content->fields = new stdClass();
			foreach ( $this->map as $field ) {
				$key = $field['key'] ?? '';
				if ( ! empty( $key ) ) {
					$raw = new stdClass();
					$raw->typ = $field['type'] ?? '';
					// In test setup we might pass 'autocomplete' directly in map for convenience
					if ( isset( $field['autocomplete'] ) ) {
						$raw->ac = $field['autocomplete'];
					}
					$content->fields->{$key} = $raw;
				}
			}
			return $content;
		}
	};
}

$_GET  = array();
$_POST = array();

$integration = new TestableBitFormIntegration( 'bit-form', array() );
$integration->boot_hooks_for_test();

// ── 1. Hook registration – submission action ──────────────────────────────────
assert_registered_hook(
	$GLOBALS['spmc4wp_registered_actions'],
	'bitform_after_save_entry_success',
	'Integration should hook into bitform_after_save_entry_success.'
);

$hook_entry = find_registered_hook( $GLOBALS['spmc4wp_registered_actions'], 'bitform_after_save_entry_success' );
assert_same( 20, $hook_entry['priority'], 'Hook should run at priority 20.' );
assert_same( 4, $hook_entry['accepted_args'], 'Hook callback should accept 4 arguments.' );

// ── 2. Hook registration – rendering filter ───────────────────────────────────
assert_registered_hook(
	$GLOBALS['spmc4wp_registered_filters'],
	'bitform_filter_after_workflow_onload_fields',
	'Integration should register bitform_filter_after_workflow_onload_fields filter.'
);

// Two filters should be registered: style enqueue (priority 5) and checkbox injection (priority 10).
$render_hooks = array_filter(
	$GLOBALS['spmc4wp_registered_filters'],
	static function ( $h ) {
		return 'bitform_filter_after_workflow_onload_fields' === ( $h['hook'] ?? '' );
	}
);
assert_same( 2, count( $render_hooks ), 'Two render filters should be registered (style enqueue + checkbox injection).' );

$style_hook = find_registered_hook( $GLOBALS['spmc4wp_registered_filters'], 'bitform_filter_after_workflow_onload_fields' );
assert_same( 5, $style_hook['priority'], 'Style enqueue filter should run at priority 5.' );

// Find the injection filter (priority 10).
$injection_hooks = array_values( array_filter(
	$GLOBALS['spmc4wp_registered_filters'],
	static function ( $h ) {
		return 'bitform_filter_after_workflow_onload_fields' === ( $h['hook'] ?? '' ) && 10 === $h['priority'];
	}
) );
assert_same( 1, count( $injection_hooks ), 'Checkbox injection filter should exist at priority 10.' );
assert_same( 2, $injection_hooks[0]['accepted_args'], 'Injection filter callback should accept 2 arguments.' );

// ── 2. is_installed() returns false without the constant ─────────────────────
assert_true( ! $integration->is_installed(), 'Integration should report not installed when BITFORMS_VERSION is absent.' );

// ── 3. is_installed() returns true with the constant ─────────────────────────
define( 'BITFORMS_VERSION', '3.0.1' );
assert_true( $integration->is_installed(), 'Integration should report installed when BITFORMS_VERSION is defined.' );

// ── 4. Successful opt-in subscription ────────────────────────────────────────
$_POST = array( '_mc4wp_subscribe_bit-form' => '1' );

// Bit Form's real getFieldLabel() output: numerically-indexed, each element
// has 'key' (the field key used in submitted data), 'type', and 'name'.
$form = make_form_instance(
	array(
		0 => array( 'type' => 'email', 'name' => 'Email', 'key' => 'b-1-1' ),
		1 => array( 'type' => 'name',  'name' => 'Name',  'key' => 'b-1-2' ),
	)
);

$integration->handle_submission(
	$form,
	array(
		'b-1-1' => 'alice@example.com',
		'b-1-2' => 'Alice Smith',
	),
	5,
	101
);

assert_same( 1, count( $integration->subscriptions ), 'Checked submission should trigger subscription.' );
assert_same( 'alice@example.com', $integration->subscriptions[0]['data']['EMAIL'], 'Should pass resolved email to MC4WP.' );
assert_same( 'Alice Smith', $integration->subscriptions[0]['data']['NAME'], 'Should pass resolved name to MC4WP.' );
assert_same( 'Alice', $integration->subscriptions[0]['data']['FNAME'], 'Should split first name correctly.' );
assert_same( 'Smith', $integration->subscriptions[0]['data']['LNAME'], 'Should split last name correctly.' );
assert_same( 101, $integration->subscriptions[0]['related_object_id'], 'Should pass entry_id as related_object_id.' );

// ── 5. Unchecked submission is skipped ────────────────────────────────────────
$_POST = array( '_mc4wp_subscribe_bit-form' => '0' );

$integration->handle_submission(
	$form,
	array( 'b-1-1' => 'skip@example.com' ),
	5,
	102
);

assert_same( 1, count( $integration->subscriptions ), 'Unchecked submission must not trigger subscription.' );

// ── 6. Missing email skips subscription ──────────────────────────────────────
$_POST = array( '_mc4wp_subscribe_bit-form' => '1' );

$integration->handle_submission(
	$form,
	array( 'b-1-1' => '' ),
	5,
	103
);

assert_same( 1, count( $integration->subscriptions ), 'Submission without a valid email must be skipped.' );

// ── 7. No checkbox in $_POST skips subscription ───────────────────────────────
$_POST = array();

$integration->handle_submission(
	$form,
	array( 'b-1-1' => 'nooptin@example.com' ),
	5,
	104
);

assert_same( 1, count( $integration->subscriptions ), 'Submission without opt-in checkbox must not trigger subscription.' );

// ── 8. Checkbox injection: injected into submit button's subtitle ────────────
$submit_field        = new stdClass();
$submit_field->typ    = 'button';
$submit_field->btnTyp = 'submit';
$submit_field->txt    = 'Submit';

$email_field      = new stdClass();
$email_field->typ  = 'email';
$email_field->lbl  = 'Email';

$fields_obj = new stdClass();
$fields_obj->{'b-1-1'} = $email_field;
$fields_obj->{'b-1-btn'} = $submit_field;

$integration->output_checkbox_calls = 0;
$modified = $integration->inject_checkbox_for_test( $fields_obj );

assert_same( 1, $integration->output_checkbox_calls, 'output_checkbox should be called once during injection.' );
assert_true(
	isset( $modified->{'b-1-btn'}->helperTxt ),
	'Submit button should have helperTxt set after injection.'
);
assert_true(
	false !== strpos( $modified->{'b-1-btn'}->helperTxt, '__MC4WP_CHECKBOX__' ),
	'helperTxt should contain the MC4WP checkbox HTML sentinel.'
);
assert_true(
	false !== strpos( $modified->{'b-1-btn'}->helperTxt, '__MC4WP_CHECKBOX__' ),
	'helperTxt should contain the MC4WP checkbox HTML sentinel.'
);
assert_true(
	false === strpos( $modified->{'b-1-btn'}->helperTxt, '<style>' ),
	'helperTxt must NOT contain inline style tags (CSS is in a separate file).'
);
assert_true(
	! isset( $modified->{'b-1-1'}->helperTxt ),
	'Email field should not have helperTxt set (only the submit button is targeted).'
);

// ── 9. Checkbox injection: existing helperTxt is preserved ────────────────────
$btn_with_helper          = new stdClass();
$btn_with_helper->typ      = 'button';
$btn_with_helper->btnTyp   = 'submit';
$btn_with_helper->txt      = 'Go';
$btn_with_helper->helperTxt = 'Existing helper text';

$fields2 = new stdClass();
$fields2->{'b-2-btn'} = $btn_with_helper;

$integration->output_checkbox_calls = 0;
$modified2 = $integration->inject_checkbox_for_test( $fields2 );

assert_true(
	false !== strpos( $modified2->{'b-2-btn'}->helperTxt, 'Existing helper text' ),
	'Pre-existing helperTxt should be preserved after injection.'
);
assert_true(
	false !== strpos( $modified2->{'b-2-btn'}->helperTxt, '__MC4WP_CHECKBOX__' ),
	'MC4WP checkbox should be appended after pre-existing helperTxt.'
);

// ── 10. Checkbox injection: non-submit button field untouched ────────────────
$reset_btn         = new stdClass();
$reset_btn->typ     = 'button';
$reset_btn->btnTyp  = 'reset';
$reset_btn->txt     = 'Reset';

$fields3 = new stdClass();
$fields3->{'b-3-reset'} = $reset_btn;

$integration->output_checkbox_calls = 0;
$modified3 = $integration->inject_checkbox_for_test( $fields3 );

// output_checkbox IS called (ob_start + output_checkbox), but no field matched.
assert_true(
	! isset( $modified3->{'b-3-reset'}->helperTxt ),
	'Reset button should not have helperTxt injected.'
);

// ── 11. Custom Checked Values in $_POST ───────────────────────────────────────
$integration->subscriptions = array(); // reset subscriptions tracker

$_POST = array( '_mc4wp_subscribe_bit-form' => 'on' );
$integration->handle_submission( $form, array( 'b-1-1' => 'on@example.com' ), 5, 105 );
assert_same( 1, count( $integration->subscriptions ), 'Value "on" should trigger subscription.' );

$_POST = array( '_mc4wp_subscribe_bit-form' => 'true' );
$integration->handle_submission( $form, array( 'b-1-1' => 'true@example.com' ), 5, 106 );
assert_same( 2, count( $integration->subscriptions ), 'Value "true" should trigger subscription.' );

$_POST = array( '_mc4wp_subscribe_bit-form' => 'yes' );
$integration->handle_submission( $form, array( 'b-1-1' => 'yes@example.com' ), 5, 107 );
assert_same( 3, count( $integration->subscriptions ), 'Value "yes" should trigger subscription.' );

// ── 12. Numeric-indexed metadata: primary path resolves email and name ─────────
// Reproduces the actual structure from Bit Form's getFieldLabel() and verifies
// that the primary path works (not just the fallback scan).
$integration->subscriptions = array();
$_POST = array( '_mc4wp_subscribe_bit-form' => '1' );

$form_numeric = make_form_instance(
	array(
		0 => array( 'type' => 'text',  'name' => 'Username', 'key' => 'b-2-0' ), // red herring
		1 => array( 'type' => 'email', 'name' => 'Email',    'key' => 'b-2-1' ),
		2 => array( 'type' => 'name',  'name' => 'Name',     'key' => 'b-2-2' ),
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

assert_same( 1, count( $integration->subscriptions ), 'Numeric-indexed metadata should trigger subscription.' );
assert_same( 'john@example.com', $integration->subscriptions[0]['data']['EMAIL'], 'Numeric index: should resolve email via primary path.' );
assert_same( 'John Doe', $integration->subscriptions[0]['data']['NAME'], 'Numeric index: should resolve name via primary path.' );
assert_same( 'John', $integration->subscriptions[0]['data']['FNAME'], 'Numeric index: FNAME should be first word of name.' );
assert_same( 'Doe', $integration->subscriptions[0]['data']['LNAME'], 'Numeric index: LNAME should be second word of name.' );

// ── 13. 'autocomplete' field type is used for name resolution ─────────────────
// Bit Form's autocomplete field renders an <input autocomplete="name"> and its
// type is reported as 'autocomplete' by getFieldLabel().
$integration->subscriptions = array();
$_POST = array( '_mc4wp_subscribe_bit-form' => '1' );

$form_autocomplete = make_form_instance(
	array(
		0 => array( 'type' => 'email', 'name' => 'Email', 'key' => 'b-3-1' ),
		1 => array( 'type' => 'text',  'name' => 'Name',  'key' => 'b-3-2', 'autocomplete' => 'name' ),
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

assert_same( 1, count( $integration->subscriptions ), 'Autocomplete type: should trigger subscription.' );
assert_same( 'jane@example.com', $integration->subscriptions[0]['data']['EMAIL'], 'Autocomplete type: should resolve email.' );
assert_same( 'Jane Doe', $integration->subscriptions[0]['data']['NAME'], 'Autocomplete type: should use autocomplete field for name.' );
assert_same( 'Jane', $integration->subscriptions[0]['data']['FNAME'], 'Autocomplete type: FNAME should be first word.' );
assert_same( 'Doe', $integration->subscriptions[0]['data']['LNAME'], 'Autocomplete type: LNAME should be second word.' );

// ── 14. Without any name field, email local-part is NOT used when name is empty ─
// When a form has no name field, name should be empty string (not email local-part)
// unless falling through all strategies.
$integration->subscriptions = array();
$_POST = array( '_mc4wp_subscribe_bit-form' => '1' );

$form_email_only = make_form_instance(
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

assert_same( 1, count( $integration->subscriptions ), 'Email-only form: should trigger subscription.' );
assert_same( 'noname@example.com', $integration->subscriptions[0]['data']['EMAIL'], 'Email-only: EMAIL should be correct.' );
// Last resort fallback: name from email local-part is still expected when no name field exists.
assert_same( 'noname', $integration->subscriptions[0]['data']['FNAME'], 'Email-only: FNAME should fall back to email local-part.' );

echo 'BitFormIntegrationTest passed' . PHP_EOL;
