<?php
declare(strict_types=1);

abstract class MC4WP_Integration {
	public string $name = '';
	public string $description = '';
	public string $slug = '';
	public array $options = array();
	protected string $checkbox_name = '';

	public function __construct( $slug, array $options ) {
		$this->slug    = $slug;
		$this->options = array_merge( $this->get_default_options(), $options );

		if ( '' === $this->checkbox_name ) {
			$this->checkbox_name = '_mc4wp_subscribe_' . $this->slug;
		}
	}

	protected function get_default_options() {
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

	public function get_checkbox_html(): string {
		$checked = ! empty( $this->options['precheck'] ) ? ' checked="checked"' : '';
		$wrapper = ! empty( $this->options['wrap_p'] ) ? 'p' : 'span';

		return '<input type="hidden" name="' . $this->checkbox_name . '" value="0" />'
			. '<' . $wrapper . ' class="mc4wp-checkbox mc4wp-checkbox-' . $this->slug . '">'
			. '<label><input type="checkbox" name="' . $this->checkbox_name . '" value="1"' . $checked . '>'
			. '<span>' . $this->options['label'] . '</span></label>'
			. '</' . $wrapper . '>';
	}

	public function output_checkbox(): void {
		echo $this->get_checkbox_html();
	}

	protected function subscribe( array $data, $related_object_id = 0 ): bool {
		unset( $data, $related_object_id );

		return true;
	}

	abstract protected function add_hooks();
}

$GLOBALS['spmc4wp_registered_actions'] = array();

function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ): void {
	$GLOBALS['spmc4wp_registered_actions'][] = array(
		'hook'          => $hook,
		'callback'      => $callback,
		'priority'      => $priority,
		'accepted_args' => $accepted_args,
	);
}

function is_email( string $email ): bool {
	return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
}

final class SPMC4WP_FrmField_Stub {
	/** @var array<int, object> */
	public static array $fields = array();

	/**
	 * @param int|string $form_id
	 * @return array<int, object>
	 */
	public static function get_all_for_form( $form_id, $limit = '', $inc_embed = 'exclude', $inc_repeat = 'include' ): array {
		unset( $form_id, $limit, $inc_embed, $inc_repeat );

		return self::$fields;
	}
}

final class SPMC4WP_FrmEntry_Stub {
	public static ?object $entry = null;

	/**
	 * @param int|string $id
	 * @param bool       $meta
	 * @return object|null
	 */
	public static function getOne( $id, $meta = false ) {
		unset( $id, $meta );

		return self::$entry;
	}
}

final class SPMC4WP_FrmEntryMeta_Stub {
	/** @var array<string, mixed> */
	public static array $values = array();

	/**
	 * @param int|object|string $entry
	 * @param int|string        $field_id
	 * @return mixed
	 */
	public static function get_entry_meta_by_field( $entry, $field_id ) {
		unset( $entry );

		return self::$values[ (string) $field_id ] ?? '';
	}
}

require_once dirname( __DIR__ ) . '/app/Integrations/Formidable/SubscriptionDataBuilder.php';
require_once dirname( __DIR__ ) . '/app/Integrations/Formidable/Hooks.php';
require_once dirname( __DIR__ ) . '/app/Integrations/Formidable/Integration.php';

use SPMC4WP\Integrations\Formidable\Integration;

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

final class TestableFormidableIntegration extends Integration {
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
}

$_GET  = array();
$_POST = array();

$integration = new TestableFormidableIntegration( 'formidable', array() );
$integration->boot_hooks_for_test();

assert_registered_hook( $GLOBALS['spmc4wp_registered_actions'], 'frm_before_submit_btn', 'Integration should render its checkbox before the Formidable submit button.' );
assert_registered_hook( $GLOBALS['spmc4wp_registered_actions'], 'frm_after_create_entry', 'Integration should subscribe after Formidable creates an entry.' );
assert_same( 20, find_registered_hook( $GLOBALS['spmc4wp_registered_actions'], 'frm_before_submit_btn' )['priority'], 'Checkbox render hook should run late enough to appear near the submit button.' );
assert_same( 20, find_registered_hook( $GLOBALS['spmc4wp_registered_actions'], 'frm_after_create_entry' )['priority'], 'Submission hook should run after Formidable saves entry data.' );

ob_start();
$integration->render_checkbox( array( 'form' => (object) array( 'id' => 18 ) ) );
$markup = ob_get_clean();

assert_true( false !== strpos( $markup, '_mc4wp_subscribe_formidable' ), 'Rendered Formidable checkbox should use the MC4WP checkbox field name.' );
assert_true( ! $integration->is_installed(), 'Integration should report not installed when Formidable classes are unavailable.' );

class_alias( 'SPMC4WP_FrmField_Stub', 'FrmField' );
class_alias( 'SPMC4WP_FrmEntry_Stub', 'FrmEntry' );
class_alias( 'SPMC4WP_FrmEntryMeta_Stub', 'FrmEntryMeta' );
class_alias( 'SPMC4WP_FrmField_Stub', 'FrmHooksController' );

assert_true( $integration->is_installed(), 'Integration should report installed once Formidable runtime classes are available.' );

\FrmField::$fields = array(
	(object) array(
		'id'        => 10,
		'type'      => 'email',
		'field_key' => 'email_address',
		'name'      => 'Email Address',
	),
	(object) array(
		'id'        => 11,
		'type'      => 'name',
		'field_key' => 'full_name',
		'name'      => 'Full Name',
	),
);

\FrmEntry::$entry = (object) array(
	'id'      => 1234,
	'form_id' => 18,
	'metas'   => array(),
);

\FrmEntryMeta::$values = array(
	'email_address' => 'ada@example.com',
	'full_name'     => array(
		'first' => 'Ada',
		'last'  => 'Lovelace',
	),
);

$_POST = array(
	'_mc4wp_subscribe_formidable' => '1',
);

$integration->handle_submission( 1234, 18, array() );

assert_same( 1, count( $integration->subscriptions ), 'Checked Formidable submissions should subscribe exactly once.' );
assert_same( 'ada@example.com', $integration->subscriptions[0]['data']['EMAIL'], 'Subscription payload should include the resolved email address.' );
assert_same( 1234, $integration->subscriptions[0]['related_object_id'], 'Formidable entry ID should be passed through to MC4WP.' );

$_POST = array(
	'_mc4wp_subscribe_formidable' => '0',
);

$integration->handle_submission( 1234, 18, array() );

assert_same( 1, count( $integration->subscriptions ), 'Unchecked Formidable submissions should not create another subscription.' );

$_POST = array(
	'_mc4wp_subscribe_formidable' => '1',
);

$integration->handle_submission( 1234, 18, array( 'is_child' => true ) );

assert_same( 1, count( $integration->subscriptions ), 'Child Formidable entries should be ignored by default.' );

echo 'FormidableIntegrationTest passed' . PHP_EOL;
