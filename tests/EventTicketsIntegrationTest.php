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

class Tribe__Tickets__RSVP {}

$GLOBALS['spmc4wp_registered_actions'] = array();
$GLOBALS['spmc4wp_registered_filters'] = array();
$GLOBALS['spmc4wp_post_meta']          = array();
$GLOBALS['spmc4wp_inline_scripts']     = array();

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

class WP_Post {
	public int $ID;

	public function __construct(int $ID = 0) {
		$this->ID = $ID;
	}
}

final class FakeRestRequest {
	private string $route;
	private string $method;
	private array $json_params;

	public function __construct(string $route, string $method, array $json_params) {
		$this->route       = $route;
		$this->method      = $method;
		$this->json_params = $json_params;
	}

	public function get_route(): string {
		return $this->route;
	}

	public function get_method(): string {
		return $this->method;
	}

	public function get_json_params(): array {
		return $this->json_params;
	}
}

class SPMC4WP_Tickets_Commerce_Order_Stub {
	public static string $purchaser_full_name_meta_key = '_tec_tc_order_purchaser_full_name';
	public static string $purchaser_email_meta_key     = '_tec_tc_order_purchaser_email';
}

class SPMC4WP_Tickets_Commerce_Module_Stub {
}

class_alias('SPMC4WP_Tickets_Commerce_Order_Stub', 'TEC\\Tickets\\Commerce\\Order');
class_alias('SPMC4WP_Tickets_Commerce_Module_Stub', 'TEC\\Tickets\\Commerce\\Module');

require_once dirname(__DIR__) . '/app/Integrations/EventTickets/OrderContextService.php';
require_once dirname(__DIR__) . '/app/Integrations/EventTickets/CommerceOrderContextService.php';
require_once dirname(__DIR__) . '/app/Integrations/EventTickets/SubscriptionDataBuilder.php';
require_once dirname(__DIR__) . '/app/Integrations/EventTickets/Integration.php';

use SPMC4WP\Integrations\EventTickets\CommerceOrderContextService;
use SPMC4WP\Integrations\EventTickets\Integration;
use SPMC4WP\Integrations\EventTickets\OrderContextService;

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

final class FakeOrderContextService extends OrderContextService {
	private array $context;

	public function __construct(array $context) {
		$this->context = $context;
	}

	public function get_by_order_id(string $order_id): array {
		if (($this->context['order_id'] ?? null) !== $order_id) {
			return array();
		}

		return $this->context;
	}
}

final class FakeCommerceOrderContextService extends CommerceOrderContextService {
	private array $context;

	public function __construct(array $context) {
		$this->context = $context;
	}

	public function get_by_order_id(int $order_id): array {
		if (($this->context['order_id'] ?? null) !== $order_id) {
			return array();
		}

		return $this->context;
	}
}

final class TestableEventTicketsIntegration extends Integration {
	public array $subscriptions = array();
	private OrderContextService $rsvp_service;
	private CommerceOrderContextService $commerce_service;
	private bool $subscribe_result;

	public function __construct(
		OrderContextService $rsvp_service,
		?CommerceOrderContextService $commerce_service = null,
		bool $subscribe_result = true,
		array $options = array()
	) {
		$this->rsvp_service     = $rsvp_service;
		$this->commerce_service = $commerce_service ?? new FakeCommerceOrderContextService(array());
		$this->subscribe_result = $subscribe_result;

		parent::__construct('event-tickets', $options);
	}

	protected function get_rsvp_order_context_service(): OrderContextService {
		return $this->rsvp_service;
	}

	protected function get_commerce_order_context_service(): CommerceOrderContextService {
		return $this->commerce_service;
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
	'order_id'         => 'order-123',
	'post_id'          => 55,
	'attendee_ids'     => array(101, 102),
	'attendees'        => array(
		array(
			'attendee_id'   => 101,
			'holder_name'   => 'Ada Lovelace',
			'holder_email'  => 'ada@example.com',
		),
		array(
			'attendee_id'   => 102,
			'holder_name'   => 'Grace Hopper',
			'holder_email'  => 'ada@example.com',
		),
	),
	'primary_attendee' => array(
		'attendee_id'   => 101,
		'holder_name'   => 'Ada Lovelace',
		'holder_email'  => 'ada@example.com',
	),
);

$integration = new TestableEventTicketsIntegration(
	new FakeOrderContextService($context),
	new FakeCommerceOrderContextService(array()),
	true,
	array('label' => 'Keep me posted about future events')
);

$integration->boot_hooks_for_test();

assert_registered_hook($GLOBALS['spmc4wp_registered_actions'], 'tribe_tickets_rsvp_before_confirmation_fields', 'Integration should hook the classic RSVP confirmation render action.');
assert_registered_hook($GLOBALS['spmc4wp_registered_actions'], 'tribe_template_after_include:tickets/v2/rsvp/form/fields/email', 'Integration should hook the v2 RSVP email template.');
assert_registered_hook($GLOBALS['spmc4wp_registered_actions'], 'tribe_template_after_include:tickets/v2/rsvp/ari/form/fields/email', 'Integration should hook the v2 RSVP attendee registration email template.');
assert_registered_hook($GLOBALS['spmc4wp_registered_actions'], 'tribe_template_after_include:tickets/blocks/rsvp/form/email', 'Integration should hook the blocks RSVP email template.');
assert_registered_hook($GLOBALS['spmc4wp_registered_actions'], 'tribe_template_after_include:tickets/v2/commerce/checkout/purchaser-info/email', 'Integration should hook the Tickets Commerce purchaser email template.');
assert_registered_hook($GLOBALS['spmc4wp_registered_actions'], 'event_tickets_rsvp_tickets_generated', 'Integration should hook the RSVP order completion action.');
assert_registered_hook($GLOBALS['spmc4wp_registered_actions'], 'tec_tickets_commerce_order_status_completed', 'Integration should hook the Tickets Commerce completed order action.');
assert_registered_hook($GLOBALS['spmc4wp_registered_actions'], 'shutdown', 'Integration should defer Tickets Commerce processing until shutdown.');
assert_registered_hook($GLOBALS['spmc4wp_registered_filters'], 'tec_tickets_commerce_order_purchaser_data', 'Integration should capture Tickets Commerce purchaser data.');
assert_registered_hook($GLOBALS['spmc4wp_registered_filters'], 'tec_tickets_commerce_order_create_args', 'Integration should persist Tickets Commerce opt-in on order creation.');
assert_registered_hook($GLOBALS['spmc4wp_registered_filters'], 'tec_tickets_commerce_order_upsert_args', 'Integration should persist Tickets Commerce opt-in on order updates.');
assert_registered_hook($GLOBALS['spmc4wp_registered_filters'], 'rest_request_before_callbacks', 'Integration should capture Tickets Commerce opt-in from REST order requests.');

ob_start();
$integration->render_checkbox(array());
$checkbox_html = ob_get_clean();

assert_true(false !== strpos($checkbox_html, '_mc4wp_subscribe_event-tickets'), 'Rendered checkbox should use the event-tickets MC4WP field name.');
assert_true(false !== strpos($checkbox_html, 'Keep me posted about future events'), 'Rendered checkbox should use the configured MC4WP label.');
assert_true($integration->is_installed(), 'Integration should detect Event Tickets RSVP without requiring The Events Calendar.');

ob_start();
$integration->render_template_checkbox('', array(), null);
$template_checkbox_html = ob_get_clean();

assert_true(false !== strpos($template_checkbox_html, '_mc4wp_subscribe_event-tickets'), 'Template-based RSVP render hooks should output the Event Tickets checkbox.');

ob_start();
$integration->render_tickets_commerce_checkbox('', array(), null);
$commerce_checkbox_html = ob_get_clean();

assert_true(false !== strpos($commerce_checkbox_html, '_mc4wp_subscribe_event-tickets'), 'Tickets Commerce should output the Event Tickets checkbox.');
assert_same('tribe-tickets-commerce-js', $GLOBALS['spmc4wp_inline_scripts'][0]['handle'], 'Tickets Commerce should patch the base checkout script.');
assert_true(false !== strpos($GLOBALS['spmc4wp_inline_scripts'][0]['data'], '_mc4wp_subscribe_event-tickets'), 'Tickets Commerce inline script should carry the MC4WP checkbox field.');

$_POST = array(
	'_mc4wp_subscribe_event-tickets' => '1',
);

$integration->subscribe_from_rsvp_order('order-123', 55, 'yes');

assert_same(1, count($integration->subscriptions), 'Integration should subscribe exactly once for an RSVP order, even with multiple attendees.');
assert_same('order-123', $integration->subscriptions[0]['related_object_id'], 'Integration should use the RSVP order ID as the related object ID.');
assert_same('ada@example.com', $integration->subscriptions[0]['data']['EMAIL'], 'Integration should subscribe the primary attendee email.');
assert_same('Ada Lovelace', $integration->subscriptions[0]['data']['NAME'], 'Integration should subscribe the primary attendee name.');
assert_same('Ada', $integration->subscriptions[0]['data']['FNAME'], 'Integration should map the primary attendee first name.');
assert_same('Lovelace', $integration->subscriptions[0]['data']['LNAME'], 'Integration should map the primary attendee last name.');
assert_same(1, $GLOBALS['spmc4wp_post_meta'][101][Integration::CONSENT_META_KEY], 'Integration should persist consent on the first attendee.');
assert_same(1, $GLOBALS['spmc4wp_post_meta'][102][Integration::CONSENT_META_KEY], 'Integration should persist consent on every attendee in the RSVP order.');

$_POST = array(
	'_mc4wp_subscribe_event-tickets' => '0',
);
$unchecked = new TestableEventTicketsIntegration(new FakeOrderContextService($context));
$unchecked->subscribe_from_rsvp_order('order-123', 55, 'yes');
assert_same(0, count($unchecked->subscriptions), 'Integration should not subscribe when the MC4WP checkbox is unchecked.');

$_POST = array(
	'_mc4wp_subscribe_event-tickets' => '1',
);
$missing_attendees = new TestableEventTicketsIntegration(new FakeOrderContextService(array('order_id' => 'order-123')));
$missing_attendees->subscribe_from_rsvp_order('order-123', 55, 'yes');
assert_same(0, count($missing_attendees->subscriptions), 'Integration should not subscribe when no RSVP attendees were created for the order.');

$invalid_email = new TestableEventTicketsIntegration(
	new FakeOrderContextService(
		array(
			'order_id'         => 'order-123',
			'post_id'          => 55,
			'attendee_ids'     => array(101),
			'attendees'        => array(
				array(
					'attendee_id'   => 101,
					'holder_name'   => 'Ada Lovelace',
					'holder_email'  => 'invalid-email',
				),
			),
			'primary_attendee' => array(
				'attendee_id'   => 101,
				'holder_name'   => 'Ada Lovelace',
				'holder_email'  => 'invalid-email',
			),
		)
	)
);
$invalid_email->subscribe_from_rsvp_order('order-123', 55, 'yes');
assert_same(0, count($invalid_email->subscriptions), 'Integration should not subscribe when the primary attendee email is invalid.');

$purchaser = $integration->capture_tickets_commerce_purchaser_data(
	array(
		'purchaser_full_name' => 'Grace Hopper',
		'purchaser_email'     => 'grace@example.com',
	),
	array(
		'purchaser' => array(
			'name'                            => 'Grace Hopper',
			'email'                           => 'grace@example.com',
			'_mc4wp_subscribe_event-tickets' => '1',
		),
	)
);

assert_same('grace@example.com', $purchaser['purchaser_email'], 'Tickets Commerce purchaser capture should preserve purchaser email.');

$create_args = $integration->add_tickets_commerce_consent_to_order_args(array('meta_input' => array()));
assert_same(1, $create_args[Integration::ORDER_CONSENT_META_KEY], 'Tickets Commerce order args should store opt-in on the top-level repository args.');

$logged_in_request_integration = new TestableEventTicketsIntegration(
	new FakeOrderContextService(array()),
	new FakeCommerceOrderContextService(array())
);
$logged_in_request_integration->capture_tickets_commerce_rest_request(
	null,
	array(),
	new FakeRestRequest(
		'/tribe/tickets/v1/commerce/stripe/order',
		'POST',
		array(
			'purchaser' => array(
				'_mc4wp_subscribe_event-tickets' => '1',
			),
		)
	)
);
$logged_in_request_args = $logged_in_request_integration->add_tickets_commerce_consent_to_order_args(array('meta_input' => array()));
assert_same(1, $logged_in_request_args[Integration::ORDER_CONSENT_META_KEY], 'Tickets Commerce should preserve opt-in from REST order requests even when purchaser filters are skipped.');

$commerce_context = array(
	'order_id'         => 801,
	'post_id'          => 55,
	'attendee_ids'     => array(301, 302),
	'attendees'        => array(
		array(
			'attendee_id'      => 301,
			'purchaser_name'   => 'Grace Hopper',
			'purchaser_email'  => 'grace@example.com',
		),
		array(
			'attendee_id'      => 302,
			'purchaser_name'   => 'Grace Hopper',
			'purchaser_email'  => 'grace@example.com',
		),
	),
	'primary_attendee' => array(
		'attendee_id'      => 301,
		'purchaser_name'   => 'Grace Hopper',
		'purchaser_email'  => 'grace@example.com',
	),
);

$GLOBALS['spmc4wp_post_meta'][801][Integration::ORDER_CONSENT_META_KEY] = 1;
$commerce_integration = new TestableEventTicketsIntegration(
	new FakeOrderContextService(array()),
	new FakeCommerceOrderContextService($commerce_context)
);
$commerce_integration->subscribe_from_tickets_commerce_order(null, null, new WP_Post(801));
assert_same(0, count($commerce_integration->subscriptions), 'Tickets Commerce should wait until deferred processing before subscribing.');
$commerce_integration->process_pending_tickets_commerce_orders();

assert_same(1, count($commerce_integration->subscriptions), 'Tickets Commerce should subscribe once after deferred processing runs.');
assert_same(801, $commerce_integration->subscriptions[0]['related_object_id'], 'Tickets Commerce should use the order ID as the related object ID.');
assert_same('grace@example.com', $commerce_integration->subscriptions[0]['data']['EMAIL'], 'Tickets Commerce should subscribe the purchaser email.');
assert_same(1, $GLOBALS['spmc4wp_post_meta'][301][Integration::CONSENT_META_KEY], 'Tickets Commerce should persist consent on the first generated attendee.');
assert_same(1, $GLOBALS['spmc4wp_post_meta'][302][Integration::CONSENT_META_KEY], 'Tickets Commerce should persist consent on every attendee generated for the order.');

$commerce_integration->subscribe_from_tickets_commerce_order(null, null, new WP_Post(801));
$commerce_integration->process_pending_tickets_commerce_orders();
assert_same(1, count($commerce_integration->subscriptions), 'Tickets Commerce should not subscribe the same order twice after it has been marked as processed.');

$no_consent = new TestableEventTicketsIntegration(
	new FakeOrderContextService(array()),
	new FakeCommerceOrderContextService($commerce_context)
);
$no_consent->subscribe_from_tickets_commerce_order(null, null, new WP_Post(802));
$no_consent->process_pending_tickets_commerce_orders();
assert_same(0, count($no_consent->subscriptions), 'Tickets Commerce should not subscribe orders that never opted in.');

echo 'EventTicketsIntegrationTest passed' . PHP_EOL;
