<?php
declare(strict_types=1);

abstract class MC4WP_Integration {
	public string $name = '';
	public string $description = '';
	public string $slug = '';
	public array $options = array();
	protected string $checkbox_name = '';

	public function __construct($slug, array $options) {
		$this->slug    = $slug;
		$this->options = array_merge($this->get_default_options(), $options);

		if ('' === $this->checkbox_name) {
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
		return array_merge((array) $_GET, (array) $_POST);
	}

	public function checkbox_was_checked(): bool {
		$data = $this->get_data();

		return isset($data[$this->checkbox_name]) && 1 === (int) $data[$this->checkbox_name];
	}

	public function triggered($object_id = null): bool {
		unset($object_id);

		return ! empty($this->options['implicit']) || $this->checkbox_was_checked();
	}

	public function get_checkbox_html(): string {
		$checked = ! empty($this->options['precheck']) ? ' checked="checked"' : '';
		$wrapper = ! empty($this->options['wrap_p']) ? 'p' : 'span';

		return '<input type="hidden" name="' . $this->checkbox_name . '" value="0" />'
			. '<' . $wrapper . ' class="mc4wp-checkbox mc4wp-checkbox-' . $this->slug . '">'
			. '<label><input type="checkbox" name="' . $this->checkbox_name . '" value="1"' . $checked . '>'
			. '<span>' . $this->options['label'] . '</span></label>'
			. '</' . $wrapper . '>';
	}

	public function output_checkbox(): void {
		echo $this->get_checkbox_html();
	}

	protected function subscribe(array $data, $related_object_id = 0): bool {
		unset($data, $related_object_id);

		return true;
	}

	abstract protected function add_hooks();
}

$GLOBALS['spmc4wp_registered_actions'] = array();
$GLOBALS['spmc4wp_registered_filters'] = array();

function add_action($hook, $callback, $priority = 10, $accepted_args = 1): void {
	$GLOBALS['spmc4wp_registered_actions'][] = array(
		'hook'          => $hook,
		'callback'      => $callback,
		'priority'      => $priority,
		'accepted_args' => $accepted_args,
	);
}

function add_filter($hook, $callback, $priority = 10, $accepted_args = 1): void {
	$GLOBALS['spmc4wp_registered_filters'][] = array(
		'hook'          => $hook,
		'callback'      => $callback,
		'priority'      => $priority,
		'accepted_args' => $accepted_args,
	);
}

function is_email(string $email): bool {
	return false !== filter_var($email, FILTER_VALIDATE_EMAIL);
}

final class SPMC4WP_FluentForms_Helper_Stub {
	public static array $conversational_forms = array();

	public static function isConversionForm($form_id): bool {
		return ! empty(self::$conversational_forms[(int) $form_id]);
	}
}

class_alias('SPMC4WP_FluentForms_Helper_Stub', 'FluentForm\\App\\Helpers\\Helper');

require_once dirname(__DIR__) . '/app/Integrations/FluentForms/SubscriptionDataBuilder.php';
require_once dirname(__DIR__) . '/app/Integrations/FluentForms/ConversationalFieldInjector.php';
require_once dirname(__DIR__) . '/app/Integrations/FluentForms/Hooks.php';
require_once dirname(__DIR__) . '/app/Integrations/FluentForms/Integration.php';

use SPMC4WP\Integrations\FluentForms\Integration;

function assert_same($expected, $actual, string $message): void {
	if ($expected !== $actual) {
		fwrite(STDERR, $message . PHP_EOL . 'Expected: ' . var_export($expected, true) . PHP_EOL . 'Actual: ' . var_export($actual, true) . PHP_EOL);
		exit(1);
	}
}

function assert_true($condition, string $message): void {
	if (! $condition) {
		fwrite(STDERR, $message . PHP_EOL);
		exit(1);
	}
}

function assert_registered_hook(array $hooks, string $hook, string $message): void {
	foreach ($hooks as $registered_hook) {
		if (($registered_hook['hook'] ?? '') === $hook) {
			return;
		}
	}

	fwrite(STDERR, $message . PHP_EOL . 'Missing hook: ' . $hook . PHP_EOL);
	exit(1);
}

function find_registered_hook(array $hooks, string $hook): array {
	foreach ($hooks as $registered_hook) {
		if (($registered_hook['hook'] ?? '') === $hook) {
			return $registered_hook;
		}
	}

	fwrite(STDERR, 'Missing hook: ' . $hook . PHP_EOL);
	exit(1);
}

final class TestableFluentFormsIntegration extends Integration {
	public array $subscriptions = array();

	protected function perform_subscribe(array $data, $related_object_id = 0): bool {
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

$integration = new TestableFluentFormsIntegration('fluent-forms', array());
$integration->boot_hooks_for_test();

assert_registered_hook($GLOBALS['spmc4wp_registered_actions'], 'fluentform/render_item_submit_button', 'Integration should hook into the standard submit-button render point.');
assert_registered_hook($GLOBALS['spmc4wp_registered_actions'], 'fluentform/submission_inserted', 'Integration should hook into the Fluent Forms submission event.');
assert_registered_hook($GLOBALS['spmc4wp_registered_filters'], 'fluentform/rendering_form', 'Integration should hook into the conversational-form rendering filter.');
assert_same(5, find_registered_hook($GLOBALS['spmc4wp_registered_actions'], 'fluentform/render_item_submit_button')['priority'], 'Checkbox render hook should run before Fluent Forms renders the submit button.');

ob_start();
$integration->render_standard_checkbox(array(), (object) array('id' => 22));
$standard_markup = ob_get_clean();

assert_true(false !== strpos($standard_markup, '_mc4wp_subscribe_fluent-forms'), 'Standard render should output the MC4WP checkbox markup.');

$form = (object) array(
	'id'     => 22,
	'fields' => array(
		'fields'       => array(
			array(
				'element'    => 'input_email',
				'attributes' => array(
					'name' => 'email',
				),
			),
		),
		'submitButton' => array(
			'element' => 'button',
		),
	),
);

$classic = $integration->inject_conversational_checkbox($form);

assert_same(1, count($classic->fields['fields']), 'Classic forms should not receive a synthetic conversational checkbox.');

SPMC4WP_FluentForms_Helper_Stub::$conversational_forms[23] = true;

$conversational = $integration->inject_conversational_checkbox(
	(object) array(
		'id'     => 23,
		'fields' => array(
			'fields'       => array(
				array(
					'element'    => 'input_email',
					'attributes' => array(
						'name' => 'email',
					),
				),
			),
			'submitButton' => array(
				'element' => 'button',
			),
		),
	)
);
$fields         = $conversational->fields['fields'];
$last_field     = end($fields);

assert_same('input_checkbox', $last_field['element'], 'Conversational injection should append a checkbox field.');
assert_same('_mc4wp_subscribe_fluent-forms', $last_field['attributes']['name'], 'Conversational injection should use the MC4WP checkbox field name.');

$same_form = $integration->inject_conversational_checkbox($conversational);
assert_same(count($fields), count($same_form->fields['fields']), 'Conversational injection should not append duplicate fields.');

$submitted_form = (object) array(
	'id'     => 22,
	'fields' => array(
		'fields' => array(
			array(
				'element'    => 'input_name',
				'attributes' => array(
					'name' => 'names',
				),
				'fields'     => array(
					'first_name' => array(
						'attributes' => array(
							'name' => 'first_name',
						),
						'settings'   => array(
							'visible' => true,
						),
					),
					'last_name'  => array(
						'attributes' => array(
							'name' => 'last_name',
						),
						'settings'   => array(
							'visible' => true,
						),
					),
				),
			),
			array(
				'element'    => 'input_email',
				'attributes' => array(
					'name' => 'email',
				),
			),
		),
	),
);

$integration->handle_submission(
	91,
	array(
		'_mc4wp_subscribe_fluent-forms' => '1',
		'email'                         => 'jane@example.com',
		'names'                         => array(
			'first_name' => 'Jane',
			'last_name'  => 'Doe',
		),
	),
	$submitted_form
);

assert_same(1, count($integration->subscriptions), 'Checked Fluent Forms submissions should trigger a subscription.');
assert_same('jane@example.com', $integration->subscriptions[0]['data']['EMAIL'], 'Submission handler should pass the resolved email to MC4WP.');
assert_same('Jane Doe', $integration->subscriptions[0]['data']['NAME'], 'Submission handler should pass the resolved name to MC4WP.');
assert_same(91, $integration->subscriptions[0]['related_object_id'], 'Submission handler should pass the submission ID as the related object.');

$_POST = array(
	'_mc4wp_subscribe_fluent-forms' => '1',
);

$integration->handle_submission(
	95,
	array(
		'email' => 'classic-request@example.com',
	),
	$submitted_form
);

assert_same(2, count($integration->subscriptions), 'Classic forms should subscribe when the checkbox is only present in the raw request.');
assert_same('classic-request@example.com', $integration->subscriptions[1]['data']['EMAIL'], 'Classic raw-request opt-ins should still use normalized Fluent Forms email data.');

$_POST = array(
	'_mc4wp_subscribe_fluent-forms' => '0',
);

$integration->handle_submission(
	92,
	array(
		'_mc4wp_subscribe_fluent-forms' => '0',
		'email'                         => 'skip@example.com',
	),
	$submitted_form
);

assert_same(2, count($integration->subscriptions), 'Unchecked submissions should be skipped.');

$_POST = array();

$integration->handle_submission(
	93,
	array(
		'_mc4wp_subscribe_fluent-forms' => array('yes'),
		'email'                         => 'conv@example.com',
	),
	$submitted_form
);

assert_same(3, count($integration->subscriptions), 'Conversational checkbox values should also trigger subscriptions.');
assert_same('conv@example.com', $integration->subscriptions[2]['data']['EMAIL'], 'Conversational payload should still resolve the email field.');

$integration->handle_submission(
	94,
	array(
		'_mc4wp_subscribe_fluent-forms' => '1',
		'email'                         => '',
	),
	$submitted_form
);

assert_same(3, count($integration->subscriptions), 'Missing email should skip subscription.');

assert_true(! $integration->is_installed(), 'Integration should report not installed when Fluent Forms is absent.');

echo 'FluentFormsIntegrationTest passed' . PHP_EOL;
