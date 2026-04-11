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

function add_action($hook, $callback, $priority = 10, $accepted_args = 1): void {
	$GLOBALS['spmc4wp_registered_actions'][] = array(
		'hook'          => $hook,
		'callback'      => $callback,
		'priority'      => $priority,
		'accepted_args' => $accepted_args,
	);
}

function is_email(string $email): bool {
	return false !== filter_var($email, FILTER_VALIDATE_EMAIL);
}

require_once dirname(__DIR__) . '/app/Integrations/EverestForms/SubscriptionDataBuilder.php';
require_once dirname(__DIR__) . '/app/Integrations/EverestForms/Hooks.php';
require_once dirname(__DIR__) . '/app/Integrations/EverestForms/Integration.php';

use SPMC4WP\Integrations\EverestForms\Integration;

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

final class TestableEverestFormsIntegration extends Integration {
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

$integration = new TestableEverestFormsIntegration('everest-forms', array());
$integration->boot_hooks_for_test();

assert_registered_hook($GLOBALS['spmc4wp_registered_actions'], 'everest_forms_display_submit_before', 'Integration should render the checkbox before the Everest submit button.');
assert_registered_hook($GLOBALS['spmc4wp_registered_actions'], 'everest_forms_process_complete', 'Integration should subscribe from the Everest process-complete hook.');
assert_same(20, find_registered_hook($GLOBALS['spmc4wp_registered_actions'], 'everest_forms_display_submit_before')['priority'], 'Checkbox render hook should run after Everest outputs hidden submit metadata.');
assert_same(20, find_registered_hook($GLOBALS['spmc4wp_registered_actions'], 'everest_forms_process_complete')['priority'], 'Process complete hook should run after Everest has saved the entry.');

ob_start();
$integration->render_checkbox(array('id' => 55));
$markup = ob_get_clean();

assert_true(false !== strpos($markup, '_mc4wp_subscribe_everest-forms'), 'Rendered Everest checkbox should use the MC4WP checkbox field name.');

assert_true(! $integration->is_installed(), 'Integration should report not installed when Everest Forms is unavailable.');

define('EVF_VERSION', '3.4.4');

assert_true($integration->is_installed(), 'Integration should report installed when EVF_VERSION is defined.');

$_POST = array(
	'_mc4wp_subscribe_everest-forms' => '1',
);

$integration->handle_submission(
	array(
		3 => array(
			'type'     => 'email',
			'meta_key' => 'email',
			'name'     => 'Email',
			'value'    => 'ada@example.com',
		),
		4 => array(
			'type'     => 'text',
			'meta_key' => 'full_name',
			'name'     => 'Full Name',
			'value'    => 'Ada Lovelace',
		),
	),
	array(
		'id' => 91,
	),
	array(
		'id' => 91,
	),
	1234
);

assert_same(1, count($integration->subscriptions), 'Checked Everest submissions should subscribe exactly once.');
assert_same('ada@example.com', $integration->subscriptions[0]['data']['EMAIL'], 'Subscription payload should include the resolved email address.');
assert_same(1234, $integration->subscriptions[0]['related_object_id'], 'Everest entry ID should be passed as the related object ID.');

$_POST = array(
	'_mc4wp_subscribe_everest-forms' => '0',
);

$integration->handle_submission(
	array(
		3 => array(
			'type'     => 'email',
			'meta_key' => 'email',
			'name'     => 'Email',
			'value'    => 'grace@example.com',
		),
	),
	array(
		'id' => 92,
	),
	array(
		'id' => 92,
	),
	999
);

assert_same(1, count($integration->subscriptions), 'Unchecked Everest submissions should not create a second subscription.');

echo 'EverestFormsIntegrationTest passed' . PHP_EOL;
