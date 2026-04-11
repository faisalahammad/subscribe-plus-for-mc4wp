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
}

if ( ! class_exists( 'Wpeventin_Pro', false ) ) {
	class Wpeventin_Pro {}
}

$GLOBALS['spmc4wp_registered_actions'] = array();
$GLOBALS['spmc4wp_registered_filters'] = array();
$GLOBALS['spmc4wp_post_meta']          = array();
$GLOBALS['spmc4wp_inline_scripts']     = array();
$GLOBALS['spmc4wp_post_titles']        = array(
	55  => 'AI Summit',
	56  => 'Launch Day',
	901 => 'Event Order',
);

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

if ( ! function_exists( 'get_the_title' ) ) {
	function get_the_title( $post_id = 0 ): string {
		return (string) ( $GLOBALS['spmc4wp_post_titles'][ (int) $post_id ] ?? '' );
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

if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $value ) {
		return json_encode( $value );
	}
}

if ( ! function_exists( 'did_action' ) ) {
	function did_action( $hook ): int {
		return 'eventin-pro/after_load' === $hook ? 0 : 0;
	}
}

if ( ! function_exists( 'is_admin' ) ) {
	function is_admin(): bool {
		return false;
	}
}

if ( ! function_exists( 'is_singular' ) ) {
	function is_singular( $post_type = '' ): bool {
		return 'etn' === $post_type;
	}
}

if ( ! function_exists( 'get_post_type' ) ) {
	function get_post_type( $post = null ): string {
		unset( $post );
		return 'etn';
	}
}

if ( ! function_exists( 'is_user_logged_in' ) ) {
	function is_user_logged_in(): bool {
		return false;
	}
}

if ( ! class_exists( 'FakeRestRequest', false ) ) {
final class FakeRestRequest {
	private string $route;
	private string $method;
	private array $params;

	public function __construct( string $route, string $method, array $params ) {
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
}

if ( ! class_exists( 'FakeErrorResponse', false ) ) {
	final class FakeErrorResponse {}
}

require_once dirname( __DIR__, 3 ) . '/app/Integrations/EventinPro/RsvpContextService.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/EventinPro/SubscriptionDataBuilder.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/EventinPro/Integration.php';

use SPMC4WP\Integrations\EventinPro\Integration;
use SPMC4WP\Integrations\EventinPro\RsvpContextService;
use SPMC4WP\Tests\Support\LegacyTestCase;

final class FakeRsvpContextService extends RsvpContextService {
	private array $contexts;

	public function __construct( array $contexts ) {
		$this->contexts = $contexts;
	}

	public function get_by_event_and_email( int $event_id, string $email ): array {
		return $this->contexts[ $event_id . '|' . $email ] ?? array();
	}
}

final class TestableEventinProIntegration extends Integration {
	public array $subscriptions = array();
	private RsvpContextService $service;
	private bool $subscribe_result;

	public function __construct( RsvpContextService $service, bool $subscribe_result = true, array $options = array() ) {
		$this->service          = $service;
		$this->subscribe_result = $subscribe_result;

		parent::__construct( 'eventin-pro', $options );
	}

	protected function get_rsvp_context_service(): RsvpContextService {
		return $this->service;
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
final class EventinProIntegrationTest extends LegacyTestCase {
	public function test_legacy_eventin_pro_scenarios(): void {
		$GLOBALS['spmc4wp_registered_actions'] = array();
		$GLOBALS['spmc4wp_registered_filters'] = array();
		$GLOBALS['spmc4wp_post_meta']          = array();
		$GLOBALS['spmc4wp_inline_scripts']     = array();
		$GLOBALS['spmc4wp_post_titles']        = array(
			55  => 'AI Summit',
			56  => 'Launch Day',
			901 => 'Event Order',
		);

		$context = array(
			'55|ada@example.com' => array(
				'rsvp_id'          => 701,
				'event_id'         => 55,
				'event_title'      => 'AI Summit',
				'rsvp_status'      => 'going',
				'attendee_count'   => 2,
				'attendee_ids'     => array( 701, 702 ),
				'primary_attendee' => array(
					'attendee_name'  => 'Ada Lovelace',
					'attendee_email' => 'ada@example.com',
				),
			),
		);

		$integration = new TestableEventinProIntegration(
			new FakeRsvpContextService( $context ),
			true,
			array( 'label' => 'Email me about future Eventin events' )
		);
		$integration->boot_hooks_for_test();

		foreach (
			array(
				'etn_after_single_event_details_rsvp_form',
				'etn_after_single_event_meta',
				'wp_ajax_etn_rsvp_insert',
				'wp_ajax_nopriv_etn_rsvp_insert',
				'eventin_order_completed',
				'shutdown',
			) as $hook
		) {
			$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], $hook );
		}

		$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_filters'], 'rest_request_before_callbacks' );
		$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_filters'], 'rest_request_after_callbacks' );

		ob_start();
		$integration->render_checkbox( 55 );
		$checkbox_html = (string) ob_get_clean();
		$this->assertStringContainsString( '_mc4wp_subscribe_eventin-pro', $checkbox_html );
		$this->assertStringContainsString( 'Email me about future Eventin events', $checkbox_html );
		$this->assertSame( 'etn-module-rsvp', $GLOBALS['spmc4wp_inline_scripts'][0]['handle'] );
		$this->assertStringContainsString( '_mc4wp_subscribe_eventin-pro', $GLOBALS['spmc4wp_inline_scripts'][0]['data'] );
		$this->assertStringContainsString( 'eventin-rsvp-form-container', $GLOBALS['spmc4wp_inline_scripts'][0]['data'] );
		$this->assertStringContainsString( 'apiFetch.use(function(options, next)', $GLOBALS['spmc4wp_inline_scripts'][0]['data'] );
		$this->assertStringContainsString( 'eventin/v2/rsvp-registration', $GLOBALS['spmc4wp_inline_scripts'][0]['data'] );
		$this->assertStringNotContainsString( 'window.wp.apiFetch =', $GLOBALS['spmc4wp_inline_scripts'][0]['data'] );
		$this->assertTrue( $integration->is_installed() );

		ob_start();
		$integration->render_order_checkbox( 55 );
		$order_checkbox_html = (string) ob_get_clean();
		$this->assertStringContainsString( 'spmc4wp-eventin-pro-order-optin', $order_checkbox_html );
		$this->assertSame( 'etn-public-pro', $GLOBALS['spmc4wp_inline_scripts'][1]['handle'] );
		foreach ( array( 'booking', "path.indexOf('order') !== -1", "path.indexOf('booking') !== -1", "path.indexOf('checkout') !== -1", "path.indexOf('purchase') !== -1" ) as $fragment ) {
			$this->assertStringContainsString( $fragment, $GLOBALS['spmc4wp_inline_scripts'][1]['data'] );
		}
		$this->assertStringContainsString( 'apiFetch.use(function(options, next)', $GLOBALS['spmc4wp_inline_scripts'][1]['data'] );
		$this->assertStringNotContainsString( 'window.wp.apiFetch =', $GLOBALS['spmc4wp_inline_scripts'][1]['data'] );

		$integration->capture_rest_request(
			null,
			array(),
			new FakeRestRequest(
				'/eventin/v2/rsvp-registration',
				'POST',
				array(
					'event_id'                       => 55,
					'etn_rsvp_value'                 => 'going',
					'_mc4wp_subscribe_eventin-pro'   => '1',
					'parent_attendee'                => array(
						'attendee_name'  => 'Ada Lovelace',
						'attendee_email' => 'ada@example.com',
					),
				)
			)
		);
		$integration->finalize_rest_request( array( 'success' => true ), array(), new FakeRestRequest( '/eventin/v2/rsvp-registration', 'POST', array() ) );
		$integration->process_pending_subscriptions();
		$this->assertCount( 1, $integration->subscriptions );
		$this->assertSame( 701, $integration->subscriptions[0]['related_object_id'] );
		$this->assertSame( 'ada@example.com', $integration->subscriptions[0]['data']['EMAIL'] );
		$this->assertSame( 'AI Summit', $integration->subscriptions[0]['data']['ETNEVENT'] );
		$this->assertSame( 1, $GLOBALS['spmc4wp_post_meta'][701][Integration::CONSENT_META_KEY] );
		$this->assertSame( 1, $GLOBALS['spmc4wp_post_meta'][702][Integration::CONSENT_META_KEY] );
		$this->assertSame( 1, $GLOBALS['spmc4wp_post_meta'][701][Integration::SUBSCRIBED_META_KEY] );

		$rest_error = new TestableEventinProIntegration( new FakeRsvpContextService( $context ) );
		$rest_error->capture_rest_request(
			null,
			array(),
			new FakeRestRequest(
				'/eventin/v2/rsvp-registration',
				'POST',
				array(
					'event_id'                       => 55,
					'_mc4wp_subscribe_eventin-pro'   => '1',
					'parent_attendee'                => array(
						'attendee_name'  => 'Ada Lovelace',
						'attendee_email' => 'ada@example.com',
					),
				)
			)
		);
		$rest_error->finalize_rest_request( new FakeErrorResponse(), array(), new FakeRestRequest( '/eventin/v2/rsvp-registration', 'POST', array() ) );
		$rest_error->process_pending_subscriptions();
		$this->assertCount( 0, $rest_error->subscriptions );

		$_POST = array(
			'fields' => wp_json_encode(
				array(
					'event_id'                     => 56,
					'etn_rsvp_value'               => 'going',
					'_mc4wp_subscribe_eventin-pro' => '1',
					'attendee_name'                => array( 'Grace Hopper' ),
					'attendee_email'               => array( 'grace@example.com' ),
				)
			),
		);
		$ajax_integration = new TestableEventinProIntegration(
			new FakeRsvpContextService(
				array(
					'56|grace@example.com' => array(
						'rsvp_id'          => 801,
						'event_id'         => 56,
						'event_title'      => 'Launch Day',
						'rsvp_status'      => 'going',
						'attendee_count'   => 1,
						'attendee_ids'     => array( 801 ),
						'primary_attendee' => array(
							'attendee_name'  => 'Grace Hopper',
							'attendee_email' => 'grace@example.com',
						),
					),
				)
			)
		);
		$ajax_integration->capture_ajax_request();
		$ajax_integration->process_pending_subscriptions();
		$this->assertCount( 1, $ajax_integration->subscriptions );

		$order_integration = new TestableEventinProIntegration( new FakeRsvpContextService( $context ) );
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
				'id'               => 901,
				'event_id'         => 55,
				'customer_email'   => 'linus@example.com',
				'customer_fname'   => 'Linus',
				'customer_lname'   => 'Torvalds',
				'status'           => 'completed',
				'get_total_ticket' => 2,
			)
		);
		$this->assertCount( 1, $order_integration->subscriptions );
		$this->assertSame( 'linus@example.com', $order_integration->subscriptions[0]['data']['EMAIL'] );
		$this->assertSame( 'AI Summit', $order_integration->subscriptions[0]['data']['ETNEVENT'] );
		$this->assertSame( 1, $GLOBALS['spmc4wp_post_meta'][901][Integration::ORDER_CONSENT_META_KEY] );
		$this->assertSame( 1, $GLOBALS['spmc4wp_post_meta'][901][Integration::ORDER_SUBSCRIBED_META_KEY] );
	}
}
