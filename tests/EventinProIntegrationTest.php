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

class Wpeventin_Pro {}

$GLOBALS['spmc4wp_registered_actions'] = array();
$GLOBALS['spmc4wp_registered_filters'] = array();
$GLOBALS['spmc4wp_post_meta']          = array();
$GLOBALS['spmc4wp_inline_scripts']     = array();
$GLOBALS['spmc4wp_post_titles']        = array(
	55  => 'AI Summit',
	56  => 'Launch Day',
	901 => 'Event Order',
);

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

function update_post_meta($post_id, $meta_key, $meta_value): bool {
	$GLOBALS['spmc4wp_post_meta'][(int) $post_id][$meta_key] = $meta_value;

	return true;
}

function get_post_meta($post_id, $meta_key, $single = false) {
	unset($single);

	return $GLOBALS['spmc4wp_post_meta'][(int) $post_id][$meta_key] ?? '';
}

function get_the_title($post_id = 0): string {
	return (string) ($GLOBALS['spmc4wp_post_titles'][(int) $post_id] ?? '');
}

function is_email(string $email): bool {
	return false !== filter_var($email, FILTER_VALIDATE_EMAIL);
}

function wp_add_inline_script($handle, $data, $position = 'after'): bool {
	$GLOBALS['spmc4wp_inline_scripts'][] = array(
		'handle'   => $handle,
		'data'     => $data,
		'position' => $position,
	);

	return true;
}

function wp_json_encode($value) {
	return json_encode($value);
}

function did_action($hook): int {
	return 'eventin-pro/after_load' === $hook ? 0 : 0;
}

function is_admin(): bool {
	return false;
}

function is_singular($post_type = ''): bool {
	return 'etn' === $post_type;
}

function get_post_type($post = null): string {
	unset($post);

	return 'etn';
}

function is_user_logged_in(): bool {
	return false;
}

class FakeRestRequest {
	private string $route;
	private string $method;
	private array $params;

	public function __construct(string $route, string $method, array $params) {
		$this->route  = $route;
		$this->method = $method;
		$this->params = $params;
	}

	public function get_route(): string {
		return $this->route;
	}

	public function get_method(): string {
		return $this->method;
	}

	public function get_json_params(): array {
		return $this->params;
	}
}

class FakeErrorResponse {
}

require_once dirname(__DIR__) . '/app/Integrations/EventinPro/RsvpContextService.php';
require_once dirname(__DIR__) . '/app/Integrations/EventinPro/SubscriptionDataBuilder.php';
require_once dirname(__DIR__) . '/app/Integrations/EventinPro/Integration.php';

use SPMC4WP\Integrations\EventinPro\Integration;
use SPMC4WP\Integrations\EventinPro\RsvpContextService;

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

final class FakeRsvpContextService extends RsvpContextService {
	private array $contexts;

	public function __construct(array $contexts) {
		$this->contexts = $contexts;
	}

	public function get_by_event_and_email(int $event_id, string $email): array {
		$key = $event_id . '|' . $email;

		return $this->contexts[$key] ?? array();
	}
}

final class TestableEventinProIntegration extends Integration {
	public array $subscriptions = array();
	private RsvpContextService $service;
	private bool $subscribe_result;

	public function __construct(RsvpContextService $service, bool $subscribe_result = true, array $options = array()) {
		$this->service          = $service;
		$this->subscribe_result = $subscribe_result;

		parent::__construct('eventin-pro', $options);
	}

	protected function get_rsvp_context_service(): RsvpContextService {
		return $this->service;
	}

	protected function perform_subscribe(array $data, $related_object_id = 0): bool {
		$this->subscriptions[] = array(
			'data'              => $data,
			'related_object_id' => $related_object_id,
		);

		return $this->subscribe_result;
	}

	public function boot_hooks_for_test(): void {
		$this->add_hooks();
	}
}

$_GET  = array();
$_POST = array();

$context = array(
	55 . '|ada@example.com' => array(
		'rsvp_id'           => 701,
		'event_id'          => 55,
		'event_title'       => 'AI Summit',
		'rsvp_status'       => 'going',
		'attendee_count'    => 2,
		'attendee_ids'      => array(701, 702),
		'primary_attendee'  => array(
			'attendee_name'  => 'Ada Lovelace',
			'attendee_email' => 'ada@example.com',
		),
	),
);

$integration = new TestableEventinProIntegration(
	new FakeRsvpContextService($context),
	true,
	array('label' => 'Email me about future Eventin events')
);

$integration->boot_hooks_for_test();

assert_registered_hook($GLOBALS['spmc4wp_registered_actions'], 'etn_after_single_event_details_rsvp_form', 'Integration should hook the Eventin RSVP render action.');
assert_registered_hook($GLOBALS['spmc4wp_registered_actions'], 'etn_after_single_event_meta', 'Integration should hook the Eventin ticket purchase area.');
assert_registered_hook($GLOBALS['spmc4wp_registered_actions'], 'wp_ajax_etn_rsvp_insert', 'Integration should capture the legacy Eventin AJAX request.');
assert_registered_hook($GLOBALS['spmc4wp_registered_actions'], 'wp_ajax_nopriv_etn_rsvp_insert', 'Integration should capture the legacy guest Eventin AJAX request.');
assert_registered_hook($GLOBALS['spmc4wp_registered_actions'], 'eventin_order_completed', 'Integration should subscribe completed Eventin ticket orders.');
assert_registered_hook($GLOBALS['spmc4wp_registered_actions'], 'shutdown', 'Integration should defer Eventin subscription processing until shutdown.');
assert_registered_hook($GLOBALS['spmc4wp_registered_filters'], 'rest_request_before_callbacks', 'Integration should capture Eventin RSVP REST requests.');
assert_registered_hook($GLOBALS['spmc4wp_registered_filters'], 'rest_request_after_callbacks', 'Integration should finalize Eventin RSVP REST processing after callbacks.');

ob_start();
$integration->render_checkbox(55);
$checkbox_html = ob_get_clean();

assert_true(false !== strpos($checkbox_html, '_mc4wp_subscribe_eventin-pro'), 'Rendered checkbox should use the eventin-pro MC4WP field name.');
assert_true(false !== strpos($checkbox_html, 'Email me about future Eventin events'), 'Rendered checkbox should use the configured MC4WP label.');
assert_same('etn-module-rsvp', $GLOBALS['spmc4wp_inline_scripts'][0]['handle'], 'Eventin should patch the React RSVP bundle.');
assert_true(false !== strpos($GLOBALS['spmc4wp_inline_scripts'][0]['data'], '_mc4wp_subscribe_eventin-pro'), 'Eventin inline script should reference the MC4WP checkbox field.');
assert_true(false !== strpos($GLOBALS['spmc4wp_inline_scripts'][0]['data'], 'eventin-rsvp-form-container'), 'Eventin RSVP inline script should target the React attendee form.');
assert_true(false !== strpos($GLOBALS['spmc4wp_inline_scripts'][0]['data'], 'apiFetch.use(function(options, next)'), 'Eventin RSVP inline script should register apiFetch middleware.');
assert_true(false !== strpos($GLOBALS['spmc4wp_inline_scripts'][0]['data'], 'eventin/v2/rsvp-registration'), 'Eventin RSVP inline script should only target the RSVP create route.');
assert_true(false === strpos($GLOBALS['spmc4wp_inline_scripts'][0]['data'], 'window.wp.apiFetch ='), 'Eventin RSVP inline script should not replace the global apiFetch function.');
assert_true($integration->is_installed(), 'Integration should detect Eventin Pro when the plugin class is present.');

ob_start();
$integration->render_order_checkbox(55);
$order_checkbox_html = ob_get_clean();

assert_true(false !== strpos($order_checkbox_html, 'spmc4wp-eventin-pro-order-optin'), 'Ticket purchase checkbox should render a dedicated order opt-in container.');
assert_same('etn-public-pro', $GLOBALS['spmc4wp_inline_scripts'][1]['handle'], 'Eventin ticket purchase support should patch the public Eventin frontend bundle.');
assert_true(false !== strpos($GLOBALS['spmc4wp_inline_scripts'][1]['data'], 'booking'), 'Eventin ticket purchase inline script should target booking flows.');
assert_true(false !== strpos($GLOBALS['spmc4wp_inline_scripts'][1]['data'], 'apiFetch.use(function(options, next)'), 'Eventin ticket purchase inline script should register apiFetch middleware.');
assert_true(false !== strpos($GLOBALS['spmc4wp_inline_scripts'][1]['data'], "path.indexOf('order') !== -1"), 'Eventin ticket purchase inline script should target order routes.');
assert_true(false !== strpos($GLOBALS['spmc4wp_inline_scripts'][1]['data'], "path.indexOf('booking') !== -1"), 'Eventin ticket purchase inline script should target booking routes.');
assert_true(false !== strpos($GLOBALS['spmc4wp_inline_scripts'][1]['data'], "path.indexOf('checkout') !== -1"), 'Eventin ticket purchase inline script should target checkout routes.');
assert_true(false !== strpos($GLOBALS['spmc4wp_inline_scripts'][1]['data'], "path.indexOf('purchase') !== -1"), 'Eventin ticket purchase inline script should target purchase routes.');
assert_true(false === strpos($GLOBALS['spmc4wp_inline_scripts'][1]['data'], 'window.wp.apiFetch ='), 'Eventin ticket purchase inline script should not replace the global apiFetch function.');

$integration->capture_rest_request(
	null,
	array(),
	new FakeRestRequest(
		'/eventin/v2/rsvp-registration',
		'POST',
		array(
			'event_id'          => 55,
			'etn_rsvp_value'    => 'going',
			'_mc4wp_subscribe_eventin-pro' => '1',
			'parent_attendee'   => array(
				'attendee_name'  => 'Ada Lovelace',
				'attendee_email' => 'ada@example.com',
			),
		)
	)
);
$integration->finalize_rest_request(
	array('success' => true),
	array(),
	new FakeRestRequest('/eventin/v2/rsvp-registration', 'POST', array())
);
$integration->process_pending_subscriptions();

assert_same(1, count($integration->subscriptions), 'Integration should subscribe exactly once for a successful REST RSVP request.');
assert_same(701, $integration->subscriptions[0]['related_object_id'], 'Integration should use the RSVP post ID as the related object ID.');
assert_same('ada@example.com', $integration->subscriptions[0]['data']['EMAIL'], 'Integration should subscribe the primary attendee email.');
assert_same('AI Summit', $integration->subscriptions[0]['data']['ETNEVENT'], 'Integration should map the Eventin event title into the payload.');
assert_same(1, $GLOBALS['spmc4wp_post_meta'][701][Integration::CONSENT_META_KEY], 'Integration should persist consent on the parent RSVP.');
assert_same(1, $GLOBALS['spmc4wp_post_meta'][702][Integration::CONSENT_META_KEY], 'Integration should persist consent on child attendees.');
assert_same(1, $GLOBALS['spmc4wp_post_meta'][701][Integration::SUBSCRIBED_META_KEY], 'Integration should mark the RSVP as processed after subscribing.');

$rest_error = new TestableEventinProIntegration(new FakeRsvpContextService($context));
$rest_error->capture_rest_request(
	null,
	array(),
	new FakeRestRequest(
		'/eventin/v2/rsvp-registration',
		'POST',
		array(
			'event_id'          => 55,
			'_mc4wp_subscribe_eventin-pro' => '1',
			'parent_attendee'   => array(
				'attendee_name'  => 'Ada Lovelace',
				'attendee_email' => 'ada@example.com',
			),
		)
	)
);
$rest_error->finalize_rest_request(new FakeErrorResponse(), array(), new FakeRestRequest('/eventin/v2/rsvp-registration', 'POST', array()));
$rest_error->process_pending_subscriptions();
assert_same(0, count($rest_error->subscriptions), 'Integration should not subscribe failed REST RSVP requests.');

$_POST = array(
	'fields' => wp_json_encode(
		array(
			'event_id'                       => 56,
			'etn_rsvp_value'                 => 'going',
			'_mc4wp_subscribe_eventin-pro'   => '1',
			'attendee_name'                  => array('Grace Hopper'),
			'attendee_email'                 => array('grace@example.com'),
		)
	),
);
$ajax_integration = new TestableEventinProIntegration(
	new FakeRsvpContextService(
		array(
			56 . '|grace@example.com' => array(
				'rsvp_id'           => 801,
				'event_id'          => 56,
				'event_title'       => 'Launch Day',
				'rsvp_status'       => 'going',
				'attendee_count'    => 1,
				'attendee_ids'      => array(801),
				'primary_attendee'  => array(
					'attendee_name'  => 'Grace Hopper',
					'attendee_email' => 'grace@example.com',
				),
			),
		)
	)
);
$ajax_integration->capture_ajax_request();
$ajax_integration->process_pending_subscriptions();
assert_same(1, count($ajax_integration->subscriptions), 'Integration should subscribe legacy AJAX RSVP submissions when the checkbox was checked.');

$order_integration = new TestableEventinProIntegration(new FakeRsvpContextService($context));
$order_integration->capture_rest_request(
	null,
	array(),
	new FakeRestRequest(
		'/eventin/v2/bookings',
		'POST',
		array(
			'_mc4wp_subscribe_eventin-pro' => '1',
		)
	)
);
$order_integration->subscribe_from_eventin_order(
	(object) array(
		'id'             => 901,
		'event_id'       => 55,
		'customer_email' => 'linus@example.com',
		'customer_fname' => 'Linus',
		'customer_lname' => 'Torvalds',
		'status'         => 'completed',
		'get_total_ticket' => 2,
	)
);

assert_same(1, count($order_integration->subscriptions), 'Integration should subscribe completed Eventin ticket orders when the opt-in was captured.');
assert_same('linus@example.com', $order_integration->subscriptions[0]['data']['EMAIL'], 'Completed Eventin orders should map the purchaser email.');
assert_same('AI Summit', $order_integration->subscriptions[0]['data']['ETNEVENT'], 'Completed Eventin orders should include the related event title.');
assert_same(1, $GLOBALS['spmc4wp_post_meta'][901][Integration::ORDER_CONSENT_META_KEY], 'Completed Eventin orders should persist consent on the order.');
assert_same(1, $GLOBALS['spmc4wp_post_meta'][901][Integration::ORDER_SUBSCRIBED_META_KEY], 'Completed Eventin orders should be marked as subscribed.');

echo 'EventinProIntegrationTest passed' . PHP_EOL;
