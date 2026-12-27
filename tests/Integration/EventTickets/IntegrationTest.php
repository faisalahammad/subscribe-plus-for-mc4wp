<?php
declare(strict_types=1);

if ( ! class_exists( 'MC4WP_Integration', false ) ) {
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

	public function triggered( $object_id = null ): bool {
		unset( $object_id );
		return ! empty( $this->options['implicit'] ) || $this->checkbox_was_checked();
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

	public function output_checkbox(): void {
		echo $this->get_checkbox_html();
	}

	public function get_label_text(): string {
		return $this->options['label'];
	}

	protected function subscribe( array $data, $related_object_id = 0 ): bool {
		unset( $data, $related_object_id );
		return true;
	}

	abstract protected function add_hooks();
}
}

if ( ! class_exists( 'Tribe__Tickets__RSVP', false ) ) {
	class Tribe__Tickets__RSVP {}
}

$GLOBALS['spmc4wp_registered_actions'] = array();
$GLOBALS['spmc4wp_registered_filters'] = array();
$GLOBALS['spmc4wp_post_meta']          = array();
$GLOBALS['spmc4wp_inline_scripts']     = array();

if ( ! function_exists( 'add_action' ) ) {
	function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ): void {
		$GLOBALS['spmc4wp_registered_actions'][] = compact( 'hook', 'callback', 'priority', 'accepted_args' );
	}
}

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ): void {
		$GLOBALS['spmc4wp_registered_filters'][] = compact( 'hook', 'callback', 'priority', 'accepted_args' );
	}
}

if ( ! function_exists( 'update_post_meta' ) ) {
	function update_post_meta( $post_id, $meta_key, $meta_value ): bool {
		$GLOBALS['spmc4wp_post_meta'][ (int) $post_id ][ $meta_key ] = $meta_value;
		return true;
	}
}

if ( ! function_exists( 'get_post_meta' ) ) {
	function get_post_meta( $post_id, $meta_key, $single = false ) {
		unset( $single );
		return $GLOBALS['spmc4wp_post_meta'][ (int) $post_id ][ $meta_key ] ?? '';
	}
}

if ( ! function_exists( 'is_email' ) ) {
	function is_email( string $email ): bool {
		return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
	}
}

if ( ! function_exists( 'wp_add_inline_script' ) ) {
	function wp_add_inline_script( $handle, $data, $position = 'after' ): bool {
		$GLOBALS['spmc4wp_inline_scripts'][] = compact( 'handle', 'data', 'position' );
		return true;
	}
}

if ( ! function_exists( 'is_user_logged_in' ) ) {
	function is_user_logged_in(): bool {
		return $GLOBALS['spmc4wp_logged_in'] ?? false;
	}
}

if ( ! class_exists( 'WP_Post', false ) ) {
	class WP_Post {
		public int $ID;

		public function __construct( int $ID = 0 ) {
			$this->ID = $ID;
		}
	}
}

if ( ! class_exists( 'FakeRestRequest', false ) ) {
final class FakeRestRequest {
	private string $route;
	private string $method;
	private array $json_params;
	private array $body_params;

	public function __construct( string $route, string $method, array $json_params, array $body_params = array() ) {
		$this->body_params = $body_params;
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

	public function get_body_params(): array {
		return $this->body_params;
	}
}
}

if ( ! class_exists( 'SPMC4WP_Tickets_Commerce_Order_Stub', false ) ) {
	class SPMC4WP_Tickets_Commerce_Order_Stub {
		public static string $purchaser_full_name_meta_key = '_tec_tc_order_purchaser_full_name';
		public static string $purchaser_email_meta_key = '_tec_tc_order_purchaser_email';
	}
}

if ( ! class_exists( 'SPMC4WP_Tickets_Commerce_Module_Stub', false ) ) {
	class SPMC4WP_Tickets_Commerce_Module_Stub {}
}

if ( ! class_exists( 'TEC\\Tickets\\Commerce\\Order', false ) ) {
	class_alias( 'SPMC4WP_Tickets_Commerce_Order_Stub', 'TEC\\Tickets\\Commerce\\Order' );
}

if ( ! class_exists( 'TEC\\Tickets\\Commerce\\Module', false ) ) {
	class_alias( 'SPMC4WP_Tickets_Commerce_Module_Stub', 'TEC\\Tickets\\Commerce\\Module' );
}

require_once dirname( __DIR__, 3 ) . '/app/Integrations/EventTickets/OrderContextService.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/EventTickets/CommerceOrderContextService.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/EventTickets/SubscriptionDataBuilder.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/EventTickets/Integration.php';

use SPMC4WP\Integrations\EventTickets\CommerceOrderContextService;
use SPMC4WP\Integrations\EventTickets\Integration;
use SPMC4WP\Integrations\EventTickets\OrderContextService;
use SPMC4WP\Tests\Support\LegacyTestCase;

final class FakeOrderContextService extends OrderContextService {
	private array $context;

	public function __construct( array $context ) {
		$this->context = $context;
	}

	public function get_by_order_id( string $order_id ): array {
		if ( ( $this->context['order_id'] ?? null ) !== $order_id ) {
			return array();
		}

		return $this->context;
	}
}

final class FakeCommerceOrderContextService extends CommerceOrderContextService {
	private array $context;

	public function __construct( array $context ) {
		$this->context = $context;
	}

	public function get_by_order_id( int $order_id ): array {
		if ( ( $this->context['order_id'] ?? null ) !== $order_id ) {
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
		$this->commerce_service = $commerce_service ?? new FakeCommerceOrderContextService( array() );
		$this->subscribe_result = $subscribe_result;

		parent::__construct( 'event-tickets', $options );
	}

	protected function get_rsvp_order_context_service(): OrderContextService {
		return $this->rsvp_service;
	}

	protected function get_commerce_order_context_service(): CommerceOrderContextService {
		return $this->commerce_service;
	}

	protected function perform_subscribe( array $data, $related_object_id = 0 ): bool {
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

/**
 * @runInSeparateProcess
 * @preserveGlobalState disabled
 */
final class EventTicketsIntegrationTest extends LegacyTestCase {
	public function test_legacy_event_tickets_scenarios(): void {
		$context = array(
			'order_id'         => 'order-123',
			'post_id'          => 55,
			'attendee_ids'     => array( 101, 102 ),
			'attendees'        => array(
				array(
					'attendee_id'  => 101,
					'holder_name'  => 'Ada Lovelace',
					'holder_email' => 'ada@example.com',
				),
				array(
					'attendee_id'  => 102,
					'holder_name'  => 'Grace Hopper',
					'holder_email' => 'ada@example.com',
				),
			),
			'primary_attendee' => array(
				'attendee_id'  => 101,
				'holder_name'  => 'Ada Lovelace',
				'holder_email' => 'ada@example.com',
			),
		);

		$integration = new TestableEventTicketsIntegration(
			new FakeOrderContextService( $context ),
			new FakeCommerceOrderContextService( array() ),
			true,
			array( 'label' => 'Keep me posted about future events' )
		);
		$integration->boot_hooks_for_test();

		foreach (
			array(
				'tribe_tickets_rsvp_before_confirmation_fields',
				'tribe_template_after_include:tickets/v2/rsvp/form/fields/email',
				'tribe_template_after_include:tickets/v2/rsvp/ari/form/fields/email',
				'tribe_template_after_include:tickets/blocks/rsvp/form/email',
				'tribe_template_after_include:tickets/v2/commerce/rsvp/form/fields/email',
				'tribe_template_after_include:tickets/v2/commerce/checkout/purchaser-info/email',
				'tribe_template_after_include:tickets/v2/commerce/checkout/purchaser-info',
				'event_tickets_rsvp_tickets_generated',
				'tec_tickets_commerce_order_status_completed',
				'shutdown',
			) as $hook
		) {
			$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], $hook );
		}

		foreach (
			array(
				'tec_tickets_commerce_order_purchaser_data',
				'tec_tickets_commerce_order_create_args',
				'tec_tickets_commerce_order_upsert_args',
				'rest_request_before_callbacks',
			) as $hook
		) {
			$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_filters'], $hook );
		}

		ob_start();
		$integration->render_checkbox( array() );
		$checkbox_html = (string) ob_get_clean();
		$this->assertStringContainsString( '_mc4wp_subscribe_event-tickets', $checkbox_html );
		$this->assertStringContainsString( 'Keep me posted about future events', $checkbox_html );
		$this->assertTrue( $integration->is_installed() );

		ob_start();
		$integration->render_template_checkbox( '', array(), null );
		$template_checkbox_html = (string) ob_get_clean();
		$this->assertStringContainsString( '_mc4wp_subscribe_event-tickets', $template_checkbox_html );

		ob_start();
		$integration->render_tickets_commerce_checkbox( '', array(), null );
		$commerce_checkbox_html = (string) ob_get_clean();
		$this->assertStringContainsString( '_mc4wp_subscribe_event-tickets', $commerce_checkbox_html );
		$this->assertSame( 'tribe-tickets-commerce-js', $GLOBALS['spmc4wp_inline_scripts'][0]['handle'] );
		$this->assertStringContainsString( '_mc4wp_subscribe_event-tickets', $GLOBALS['spmc4wp_inline_scripts'][0]['data'] );

		$_POST = array( '_mc4wp_subscribe_event-tickets' => '1' );
		$integration->subscribe_from_rsvp_order( 'order-123', 55, 'yes' );
		$this->assertCount( 1, $integration->subscriptions );
		$this->assertSame( 'order-123', $integration->subscriptions[0]['related_object_id'] );
		$this->assertSame( 'ada@example.com', $integration->subscriptions[0]['data']['EMAIL'] );
		$this->assertSame( 'Ada Lovelace', $integration->subscriptions[0]['data']['NAME'] );
		$this->assertSame( 'Ada', $integration->subscriptions[0]['data']['FNAME'] );
		$this->assertSame( 'Lovelace', $integration->subscriptions[0]['data']['LNAME'] );
		$this->assertSame( 1, $GLOBALS['spmc4wp_post_meta'][101][Integration::CONSENT_META_KEY] );
		$this->assertSame( 1, $GLOBALS['spmc4wp_post_meta'][102][Integration::CONSENT_META_KEY] );

		$_POST     = array( '_mc4wp_subscribe_event-tickets' => '0' );
		$unchecked = new TestableEventTicketsIntegration( new FakeOrderContextService( $context ) );
		$unchecked->subscribe_from_rsvp_order( 'order-123', 55, 'yes' );
		$this->assertCount( 0, $unchecked->subscriptions );

		$_POST              = array( '_mc4wp_subscribe_event-tickets' => '1' );
		$missing_attendees  = new TestableEventTicketsIntegration( new FakeOrderContextService( array( 'order_id' => 'order-123' ) ) );
		$missing_attendees->subscribe_from_rsvp_order( 'order-123', 55, 'yes' );
		$this->assertCount( 0, $missing_attendees->subscriptions );

		$invalid_email = new TestableEventTicketsIntegration(
			new FakeOrderContextService(
				array(
					'order_id'         => 'order-123',
					'post_id'          => 55,
					'attendee_ids'     => array( 101 ),
					'attendees'        => array(
						array(
							'attendee_id'  => 101,
							'holder_name'  => 'Ada Lovelace',
							'holder_email' => 'invalid-email',
						),
					),
					'primary_attendee' => array(
						'attendee_id'  => 101,
						'holder_name'  => 'Ada Lovelace',
						'holder_email' => 'invalid-email',
					),
				)
			)
		);
		$invalid_email->subscribe_from_rsvp_order( 'order-123', 55, 'yes' );
		$this->assertCount( 0, $invalid_email->subscriptions );

		$purchaser = $integration->capture_tickets_commerce_purchaser_data(
			array(
				'purchaser_full_name' => 'Grace Hopper',
				'purchaser_email'     => 'grace@example.com',
			),
			array(
				'purchaser' => array(
					'name'                           => 'Grace Hopper',
					'email'                          => 'grace@example.com',
					'_mc4wp_subscribe_event-tickets' => '1',
				),
			)
		);
		$this->assertSame( 'grace@example.com', $purchaser['purchaser_email'] );

		$create_args = $integration->add_tickets_commerce_consent_to_order_args( array( 'meta_input' => array() ) );
		$this->assertSame( 1, $create_args[ Integration::ORDER_CONSENT_META_KEY ] );

		$logged_in_request_integration = new TestableEventTicketsIntegration(
			new FakeOrderContextService( array() ),
			new FakeCommerceOrderContextService( array() )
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
		$logged_in_request_args = $logged_in_request_integration->add_tickets_commerce_consent_to_order_args( array( 'meta_input' => array() ) );
		$this->assertSame( 1, $logged_in_request_args[ Integration::ORDER_CONSENT_META_KEY ] );

		$commerce_context = array(
			'order_id'         => 801,
			'post_id'          => 55,
			'attendee_ids'     => array( 301, 302 ),
			'attendees'        => array(
				array(
					'attendee_id'     => 301,
					'purchaser_name'  => 'Grace Hopper',
					'purchaser_email' => 'grace@example.com',
				),
				array(
					'attendee_id'     => 302,
					'purchaser_name'  => 'Grace Hopper',
					'purchaser_email' => 'grace@example.com',
				),
			),
			'primary_attendee' => array(
				'attendee_id'     => 301,
				'purchaser_name'  => 'Grace Hopper',
				'purchaser_email' => 'grace@example.com',
			),
		);

		$GLOBALS['spmc4wp_post_meta'][801][Integration::ORDER_CONSENT_META_KEY] = 1;
		$commerce_integration = new TestableEventTicketsIntegration(
			new FakeOrderContextService( array() ),
			new FakeCommerceOrderContextService( $commerce_context )
		);
		$commerce_integration->subscribe_from_tickets_commerce_order( null, null, new WP_Post( 801 ) );
		$this->assertCount( 0, $commerce_integration->subscriptions );
		$commerce_integration->process_pending_tickets_commerce_orders();
		$this->assertCount( 1, $commerce_integration->subscriptions );
		$this->assertSame( 801, $commerce_integration->subscriptions[0]['related_object_id'] );
		$this->assertSame( 'grace@example.com', $commerce_integration->subscriptions[0]['data']['EMAIL'] );
		$this->assertSame( 1, $GLOBALS['spmc4wp_post_meta'][301][Integration::CONSENT_META_KEY] );
		$this->assertSame( 1, $GLOBALS['spmc4wp_post_meta'][302][Integration::CONSENT_META_KEY] );

		$commerce_integration->subscribe_from_tickets_commerce_order( null, null, new WP_Post( 801 ) );
		$commerce_integration->process_pending_tickets_commerce_orders();
		$this->assertCount( 1, $commerce_integration->subscriptions );

		$no_consent = new TestableEventTicketsIntegration(
			new FakeOrderContextService( array() ),
			new FakeCommerceOrderContextService( $commerce_context )
		);
		$no_consent->subscribe_from_tickets_commerce_order( null, null, new WP_Post( 802 ) );
		$no_consent->process_pending_tickets_commerce_orders();
		$this->assertCount( 0, $no_consent->subscriptions );
	}

	private function make_integration( array $context = array(), array $options = array() ): TestableEventTicketsIntegration {
		return new TestableEventTicketsIntegration(
			new FakeOrderContextService( array() ),
			new FakeCommerceOrderContextService( $context ),
			true,
			$options
		);
	}

	public function test_commerce_rsvp_consent_survives_the_purchaser_filter(): void {
		$integration = $this->make_integration();
		$integration->capture_tickets_commerce_rest_request(
			null,
			array(),
			new FakeRestRequest( '/tribe/tickets/v1/rsvp/v2/order', 'POST', array(), array( '_mc4wp_subscribe_event-tickets' => '1' ) )
		);
		$integration->capture_tickets_commerce_purchaser_data( array(), array( 'purchaser' => array( 'email' => 'ada@example.com' ) ) );

		$this->assertSame( 1, $integration->add_tickets_commerce_consent_to_order_args( array() )[ Integration::ORDER_CONSENT_META_KEY ] );
	}

	public function test_implicit_commerce_order_subscribes_the_purchaser(): void {
		$context     = array(
			'order_id'         => 900,
			'primary_attendee' => array(
				'holder_name'     => 'Guest Person',
				'holder_email'    => 'guest@example.com',
				'purchaser_name'  => 'Ada Lovelace',
				'purchaser_email' => 'ada@example.com',
			),
		);
		$integration = $this->make_integration( $context, array( 'implicit' => 1 ) );
		$integration->subscribe_from_tickets_commerce_order( null, null, new WP_Post( 900 ) );
		$integration->process_pending_tickets_commerce_orders();

		$this->assertCount( 1, $integration->subscriptions );
		$this->assertSame( 'ada@example.com', $integration->subscriptions[0]['data']['EMAIL'] );
		$this->assertSame( 'Ada', $integration->subscriptions[0]['data']['FNAME'] );
	}

	public function test_the_choice_stored_on_the_order_beats_a_later_implicit_switch(): void {
		$context     = array(
			'order_id'         => 901,
			'primary_attendee' => array( 'purchaser_email' => 'ada@example.com' ),
		);
		$integration = $this->make_integration( $context, array( 'implicit' => 1 ) );

		update_post_meta( 901, Integration::ORDER_CONSENT_META_KEY, 0 );
		$integration->subscribe_from_tickets_commerce_order( null, null, new WP_Post( 901 ) );
		$integration->process_pending_tickets_commerce_orders();
		$this->assertCount( 0, $integration->subscriptions );

		// An order placed in implicit mode stores consent, although no checkbox was shown.
		$integration->capture_tickets_commerce_purchaser_data( array(), array() );
		$this->assertSame( 1, $integration->add_tickets_commerce_consent_to_order_args( array() )[ Integration::ORDER_CONSENT_META_KEY ] );
	}

	public function test_logged_in_buyers_get_one_checkbox(): void {
		$integration = $this->make_integration();
		$template    = new class() {
			public array $items = array( 'ticket' );

			public function get( string $key ) {
				return 'items' === $key ? $this->items : null;
			}
		};
		$render      = static function () use ( $integration, $template ): string {
			ob_start();
			$integration->render_logged_in_checkout_checkbox( '', array(), $template );
			return (string) ob_get_clean();
		};

		$this->assertSame( '', $render() );

		$GLOBALS['spmc4wp_logged_in'] = true;
		$this->assertStringContainsString( 'type="checkbox"', $render() );

		// The purchaser fields already showed the checkbox.
		ob_start();
		$integration->render_tickets_commerce_checkbox();
		ob_end_clean();
		$this->assertSame( '', $render() );

		$template->items = array();
		$this->assertSame( '', $render() );
	}
}
