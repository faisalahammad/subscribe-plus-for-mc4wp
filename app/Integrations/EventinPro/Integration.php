<?php
/**
 * Eventin Pro MC4WP integration.
 *
 * @package SPMC4WP\Integrations\EventinPro
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\EventinPro;

/**
 * Handles Eventin Pro RSVP and order subscriptions.
 */
class Integration extends \MC4WP_Integration {
	/**
	 * RSVP attendee consent meta key.
	 */
	public const CONSENT_META_KEY = '_spmc4wp_eventin_pro_optin';

	/**
	 * RSVP subscription marker meta key.
	 */
	public const SUBSCRIBED_META_KEY = '_spmc4wp_eventin_pro_subscribed';

	/**
	 * Eventin order consent meta key.
	 */
	public const ORDER_CONSENT_META_KEY = '_spmc4wp_eventin_pro_order_optin';

	/**
	 * Eventin order subscription marker meta key.
	 */
	public const ORDER_SUBSCRIBED_META_KEY = '_spmc4wp_eventin_pro_order_subscribed';

	/**
	 * Cached RSVP context service.
	 *
	 * @var RsvpContextService|null
	 */
	private ?RsvpContextService $rsvp_context_service = null;

	/**
	 * Pending REST request payloads keyed by request object ID.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $pending_rest_requests = array();

	/**
	 * Pending RSVP submissions queued for shutdown processing.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $pending_subscriptions = array();

	/**
	 * Whether the inline RSVP patch script has been injected.
	 *
	 * @var bool
	 */
	private bool $script_added = false;

	/**
	 * Whether the inline booking patch script has been injected.
	 *
	 * @var bool
	 */
	private bool $booking_script_added = false;

	/**
	 * Whether the current Eventin order request opted in.
	 *
	 * @var bool|null
	 */
	private ?bool $pending_order_optin = null;

	/**
	 * Constructor.
	 *
	 * @param string $slug    Integration slug.
	 * @param array  $options MC4WP integration options.
	 */
	public function __construct( $slug, array $options ) {
		parent::__construct( $slug, $options );

		$this->name        = 'Eventin Pro';
		$this->description = 'Subscribes Eventin RSVP attendees when they opt in during submission.';
	}

	/**
	 * Register Eventin Pro hooks.
	 *
	 * @return void
	 */
	protected function add_hooks() {
		add_action( 'etn_after_single_event_details_rsvp_form', array( $this, 'render_checkbox' ), 20, 1 );
		add_action( 'etn_after_single_event_meta', array( $this, 'render_order_checkbox' ), 20, 1 );
		add_action( 'eventin_order_completed', array( $this, 'subscribe_from_eventin_order' ), 20, 1 );
		add_action( 'woocommerce_after_checkout_billing_form', array( $this, 'render_woocommerce_checkbox' ), 20, 1 );
		add_action( 'woocommerce_checkout_update_order_meta', array( $this, 'capture_woocommerce_order_meta' ), 20, 1 );
		add_action( 'woocommerce_thankyou', array( $this, 'subscribe_from_woocommerce_order' ), 20, 1 );
		add_action( 'wp_ajax_etn_rsvp_insert', array( $this, 'capture_ajax_request' ), 5, 0 );
		add_action( 'wp_ajax_nopriv_etn_rsvp_insert', array( $this, 'capture_ajax_request' ), 5, 0 );
		add_action( 'shutdown', array( $this, 'process_pending_subscriptions' ), 20, 0 );

		add_filter( 'rest_request_before_callbacks', array( $this, 'capture_rest_request' ), 20, 3 );
		add_filter( 'rest_request_after_callbacks', array( $this, 'finalize_rest_request' ), 20, 3 );
	}

	/**
	 * Render the MC4WP checkbox near the Eventin RSVP app root.
	 *
	 * @param int|string|null $event_id Event post ID.
	 * @return void
	 */
	public function render_checkbox( $event_id = null ): void {
		unset( $event_id );

		echo '<div class="spmc4wp-eventin-pro-optin" data-context="rsvp" style="display:none;">';
		echo $this->get_checkbox_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div>';

		$this->inject_rsvp_script();
	}

	/**
	 * Render the MC4WP checkbox template for Eventin ticket purchase flows.
	 *
	 * @param int|string|null $event_id Event post ID.
	 * @return void
	 */
	public function render_order_checkbox( $event_id = null ): void {
		unset( $event_id );

		echo '<div class="spmc4wp-eventin-pro-order-optin" data-context="order" style="display:none;">';
		echo $this->get_checkbox_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div>';

		$this->inject_booking_script();
	}

	/**
	 * Render the MC4WP checkbox on the WooCommerce billing form when Eventin uses Woo checkout.
	 *
	 * @param mixed $checkout WooCommerce checkout object.
	 * @return void
	 */
	public function render_woocommerce_checkbox( $checkout = null ): void {
		unset( $checkout );

		echo '<div class="spmc4wp-eventin-pro-order-optin" data-context="order">';
		echo $this->get_checkbox_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div>';
	}

	/**
	 * Capture the opt-in state from Eventin REST submissions.
	 *
	 * @param mixed $response Current REST pre-callback response.
	 * @param mixed $handler  REST route handler.
	 * @param mixed $request  REST request object.
	 * @return mixed
	 */
	public function capture_rest_request( $response, $handler, $request ) {
		unset( $handler );

		if ( ! is_object( $request ) || ! method_exists( $request, 'get_route' ) ) {
			return $response;
		}

		$route        = (string) $request->get_route();
		$request_data = method_exists( $request, 'get_json_params' ) ? (array) $request->get_json_params() : array();

		if ( $this->is_eventin_rsvp_request( $request ) ) {
			$submission = $this->build_pending_submission( $request_data );

			if ( array() !== $submission ) {
				$this->pending_rest_requests[ $this->get_request_key( $request ) ] = $submission;
			}

			return $response;
		}

		if ( $this->is_eventin_order_request( $route ) ) {
			$this->pending_order_optin = $this->extract_optin_from_data( $request_data );
		}

		return $response;
	}

	/**
	 * Queue successful Eventin REST submissions for shutdown processing.
	 *
	 * @param mixed $response Current REST post-callback response.
	 * @param mixed $handler  REST route handler.
	 * @param mixed $request  REST request object.
	 * @return mixed
	 */
	public function finalize_rest_request( $response, $handler, $request ) {
		unset( $handler );

		if ( ! $this->is_eventin_rsvp_request( $request ) ) {
			return $response;
		}

		$request_key = $this->get_request_key( $request );
		if ( empty( $this->pending_rest_requests[ $request_key ] ) ) {
			return $response;
		}

		if ( $this->is_successful_response( $response ) ) {
			$this->pending_subscriptions[] = $this->pending_rest_requests[ $request_key ];
		}

		unset( $this->pending_rest_requests[ $request_key ] );

		return $response;
	}

	/**
	 * Capture the opt-in state from the legacy Eventin AJAX RSVP request.
	 *
	 * @return void
	 */
	public function capture_ajax_request(): void {
		$raw_fields = $this->get_posted_ajax_fields();
		if ( ! is_string( $raw_fields ) || '' === $raw_fields ) {
			return;
		}

		$decoded = json_decode( html_entity_decode( $raw_fields ), true );
		if ( ! is_array( $decoded ) ) {
			return;
		}

		$request_data = $this->build_pending_submission( $decoded );
		if ( array() === $request_data ) {
			return;
		}

		$this->pending_subscriptions[] = $request_data;
	}

	/**
	 * Process any queued RSVP subscriptions after Eventin has persisted the attendee data.
	 *
	 * @return void
	 */
	public function process_pending_subscriptions(): void {
		if ( array() === $this->pending_subscriptions ) {
			return;
		}

		$pending                     = $this->pending_subscriptions;
		$this->pending_subscriptions = array();

		foreach ( $pending as $submission ) {
			$this->process_pending_submission( $submission );
		}
	}

	/**
	 * Subscribe an Eventin order when it completes and the opt-in was captured.
	 *
	 * @param mixed $order Eventin order object.
	 * @return void
	 */
	public function subscribe_from_eventin_order( $order ): void {
		if ( ! is_object( $order ) ) {
			return;
		}

		$order_id = isset( $order->id ) ? (int) $order->id : 0;
		if ( $order_id <= 0 ) {
			return;
		}

		if ( null !== $this->pending_order_optin ) {
			update_post_meta( $order_id, self::ORDER_CONSENT_META_KEY, $this->pending_order_optin ? 1 : 0 );
		}

		$this->pending_order_optin = null;

		if ( ! $this->eventin_order_opted_in( $order_id ) || $this->eventin_order_already_subscribed( $order_id ) ) {
			return;
		}

		$payload = SubscriptionDataBuilder::build(
			array(
				'customer_email' => $order->customer_email ?? '',
				'customer_fname' => $order->customer_fname ?? '',
				'customer_lname' => $order->customer_lname ?? '',
				'event_title'    => $this->get_related_event_title( isset( $order->event_id ) ? (int) $order->event_id : 0 ),
				'status'         => $order->status ?? '',
				'total_ticket'   => $order->total_ticket ?? 0,
			)
		);

		if ( ! is_email( $payload['EMAIL'] ) ) {
			return;
		}

		if ( ! $this->perform_subscribe( $payload, $order_id ) ) {
			return;
		}

		update_post_meta( $order_id, self::ORDER_SUBSCRIBED_META_KEY, 1 );
	}

	/**
	 * Persist WooCommerce checkout consent on the created order.
	 *
	 * @param int|string $order_id WooCommerce order ID.
	 * @return void
	 */
	public function capture_woocommerce_order_meta( $order_id ): void {
		$order_id = (int) $order_id;

		if ( $order_id <= 0 ) {
			return;
		}

		update_post_meta( $order_id, self::ORDER_CONSENT_META_KEY, $this->checkbox_was_checked() ? 1 : 0 );
	}

	/**
	 * Subscribe WooCommerce event purchasers after checkout when they opted in.
	 *
	 * @param int|string $order_id WooCommerce order ID.
	 * @return void
	 */
	public function subscribe_from_woocommerce_order( $order_id ): void {
		if ( ! function_exists( 'wc_get_order' ) ) {
			return;
		}

		$order_id = (int) $order_id;
		if ( $order_id <= 0 || ! $this->eventin_order_opted_in( $order_id ) || $this->eventin_order_already_subscribed( $order_id ) ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! is_object( $order ) ) {
			return;
		}

		$payload = SubscriptionDataBuilder::build(
			array(
				'customer_email' => method_exists( $order, 'get_billing_email' ) ? (string) $order->get_billing_email() : '',
				'customer_fname' => method_exists( $order, 'get_billing_first_name' ) ? (string) $order->get_billing_first_name() : '',
				'customer_lname' => method_exists( $order, 'get_billing_last_name' ) ? (string) $order->get_billing_last_name() : '',
				'event_title'    => $this->get_woocommerce_event_title( $order ),
				'status'         => method_exists( $order, 'get_status' ) ? (string) $order->get_status() : '',
				'total_ticket'   => method_exists( $order, 'get_item_count' ) ? (int) $order->get_item_count() : 0,
			)
		);

		if ( ! is_email( $payload['EMAIL'] ) ) {
			return;
		}

		if ( ! $this->perform_subscribe( $payload, $order_id ) ) {
			return;
		}

		update_post_meta( $order_id, self::ORDER_SUBSCRIBED_META_KEY, 1 );
	}

	/**
	 * Check whether Eventin Pro is installed.
	 *
	 * @return bool
	 */
	public function is_installed() {
		if ( class_exists( 'Wpeventin_Pro' ) || function_exists( 'wpeventin_pro' ) ) {
			return true;
		}

		if ( function_exists( 'did_action' ) && did_action( 'eventin-pro/after_load' ) ) {
			return true;
		}

		return class_exists( 'Wpeventin' ) || function_exists( 'wpeventin' );
	}

	/**
	 * Execute the MC4WP subscribe request.
	 *
	 * @param array<string, mixed> $data              Subscription payload.
	 * @param int|string           $related_object_id Related RSVP post ID.
	 * @return bool
	 */
	protected function perform_subscribe( array $data, $related_object_id = 0 ): bool {
		return parent::subscribe( $data, $related_object_id );
	}

	/**
	 * Get the RSVP context service.
	 *
	 * @return RsvpContextService
	 */
	protected function get_rsvp_context_service(): RsvpContextService {
		if ( null === $this->rsvp_context_service ) {
			$this->rsvp_context_service = new RsvpContextService();
		}

		return $this->rsvp_context_service;
	}

	/**
	 * Process a single queued RSVP submission.
	 *
	 * @param array<string, mixed> $submission Pending request data.
	 * @return void
	 */
	private function process_pending_submission( array $submission ): void {
		$event_id = (int) ( $submission['event_id'] ?? 0 );
		$email    = trim( (string) ( $submission['attendee_email'] ?? '' ) );

		if ( $event_id <= 0 || '' === $email ) {
			return;
		}

		$context = $this->get_rsvp_context_service()->get_by_event_and_email( $event_id, $email );
		if ( array() === $context || empty( $context['primary_attendee'] ) || empty( $context['rsvp_id'] ) ) {
			return;
		}

		$rsvp_id = (int) $context['rsvp_id'];
		if ( $rsvp_id <= 0 || $this->rsvp_already_subscribed( $rsvp_id ) ) {
			return;
		}

		$payload_context = array_merge(
			(array) $context['primary_attendee'],
			array(
				'event_title'    => $context['event_title'] ?? '',
				'rsvp_status'    => $context['rsvp_status'] ?? ( $submission['rsvp_status'] ?? '' ),
				'attendee_count' => $context['attendee_count'] ?? 0,
			)
		);

		$payload = SubscriptionDataBuilder::build( $payload_context );
		if ( ! is_email( $payload['EMAIL'] ) ) {
			return;
		}

		if ( ! $this->perform_subscribe( $payload, $rsvp_id ) ) {
			return;
		}

		$this->persist_consent( (array) ( $context['attendee_ids'] ?? array() ) );
		update_post_meta( $rsvp_id, self::SUBSCRIBED_META_KEY, 1 );
	}

	/**
	 * Persist opt-in consent on all attendees created for the RSVP.
	 *
	 * @param array<int, mixed> $attendee_ids Attendee post IDs.
	 * @return void
	 */
	private function persist_consent( array $attendee_ids ): void {
		foreach ( $attendee_ids as $attendee_id ) {
			$attendee_id = (int) $attendee_id;

			if ( $attendee_id > 0 ) {
				update_post_meta( $attendee_id, self::CONSENT_META_KEY, 1 );
			}
		}
	}

	/**
	 * Determine whether the RSVP has already been subscribed.
	 *
	 * @param int $rsvp_id Parent RSVP post ID.
	 * @return bool
	 */
	private function rsvp_already_subscribed( int $rsvp_id ): bool {
		if ( ! function_exists( 'get_post_meta' ) ) {
			return false;
		}

		return 1 === (int) get_post_meta( $rsvp_id, self::SUBSCRIBED_META_KEY, true );
	}

	/**
	 * Normalize a pending submission payload from REST or AJAX data.
	 *
	 * @param array<string, mixed> $data Raw request data.
	 * @return array<string, mixed>
	 */
	private function build_pending_submission( array $data ): array {
		$field_name = $this->get_checkbox_field_name();
		if ( 1 !== (int) ( $data[ $field_name ] ?? 0 ) ) {
			return array();
		}

		$parent_attendee = isset( $data['parent_attendee'] ) && is_array( $data['parent_attendee'] )
			? $data['parent_attendee']
			: array();

		$email = trim(
			(string) (
				$parent_attendee['attendee_email']
				?? ( $data['attendee_email'][0] ?? $data['attendee_email'] ?? '' )
			)
		);

		$name = trim(
			(string) (
				$parent_attendee['attendee_name']
				?? ( $data['attendee_name'][0] ?? $data['attendee_name'] ?? '' )
			)
		);

		$event_id = (int) ( $data['event_id'] ?? 0 );
		if ( $event_id <= 0 || '' === $email ) {
			return array();
		}

		return array(
			'event_id'       => $event_id,
			'attendee_email' => $email,
			'attendee_name'  => $name,
			'rsvp_status'    => (string) ( $data['etn_rsvp_value'] ?? '' ),
		);
	}

	/**
	 * Check whether the request is the Eventin RSVP REST create route.
	 *
	 * @param mixed $request REST request object.
	 * @return bool
	 */
	private function is_eventin_rsvp_request( $request ): bool {
		if ( ! is_object( $request ) || ! method_exists( $request, 'get_route' ) ) {
			return false;
		}

		$route = (string) $request->get_route();
		if ( '/eventin/v2/rsvp-registration' !== $route ) {
			return false;
		}

		if ( method_exists( $request, 'get_method' ) ) {
			return 'POST' === strtoupper( (string) $request->get_method() );
		}

		return true;
	}

	/**
	 * Determine whether the REST response represents a successful RSVP submission.
	 *
	 * @param mixed $response REST response or error.
	 * @return bool
	 */
	private function is_successful_response( $response ): bool {
		if ( function_exists( 'is_wp_error' ) && is_wp_error( $response ) ) {
			return false;
		}

		if ( is_array( $response ) ) {
			return ! array_key_exists( 'success', $response ) || ! empty( $response['success'] );
		}

		if ( is_object( $response ) ) {
			if ( method_exists( $response, 'is_error' ) ) {
				return ! (bool) $response->is_error();
			}

			if ( method_exists( $response, 'get_status' ) ) {
				return (int) $response->get_status() < 400;
			}
		}

		return false;
	}

	/**
	 * Inject a small RSVP patch so Eventin includes the MC4WP field in REST requests and legacy forms.
	 *
	 * @return void
	 */
	private function inject_rsvp_script(): void {
		if ( $this->script_added || ! function_exists( 'wp_add_inline_script' ) ) {
			return;
		}

		$field_name = $this->encode_json_string( $this->get_checkbox_field_name() );

		if ( false === $field_name ) {
			return;
		}

		$script = <<<JS
(function() {
	var fieldName = {$field_name};
	var containerSelector = '.spmc4wp-eventin-pro-optin';

	var placeCheckbox = function(container, target) {
		if (!container || !target || target.contains(container)) {
			return;
		}

		container.style.display = '';
		target.parentNode.insertBefore(container, target);
	};

	var moveCheckbox = function() {
		var container = document.querySelector(containerSelector);
		var actionBar = document.querySelector('.eventin-rsvp-form-container .ant-space');
		var legacyForm = document.querySelector('.rsvp_submit');

		if (container && actionBar && actionBar.parentNode) {
			placeCheckbox(container, actionBar);
			return;
		}

		if (container && legacyForm && !legacyForm.contains(container)) {
			container.style.display = '';
			legacyForm.appendChild(container);
		}
	};

	var registerApiFetchMiddleware = function() {
		var apiFetch = window.wp && window.wp.apiFetch;
		var middlewareKey = '__spmc4wpEventinMiddlewareRegistered';

		if (
			typeof apiFetch !== 'function'
			|| typeof apiFetch.use !== 'function'
			|| apiFetch[middlewareKey]
		) {
			return;
		}

		apiFetch.use(function(options, next) {
			if (
				options
				&& typeof options.path === 'string'
				&& options.path.indexOf('eventin/v2/rsvp-registration') !== -1
			) {
				var checked = document.querySelector('input[name="' + fieldName + '"]:checked');
				var field = document.querySelector('input[name="' + fieldName + '"]');
				var value = checked ? checked.value : (field ? field.value : '0');

				if (!options.data || typeof options.data !== 'object') {
					options.data = {};
				}

				options.data[fieldName] = value;
			}

			return next(options);
		});
		apiFetch[middlewareKey] = true;
	};

	var boot = function() {
		moveCheckbox();
		registerApiFetchMiddleware();

		if (typeof MutationObserver === 'function' && document.body) {
			var observer = new MutationObserver(moveCheckbox);
			observer.observe(document.body, { childList: true, subtree: true });
		}
	};

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
JS;

		wp_add_inline_script( 'etn-module-rsvp', $script, 'after' );
		$this->script_added = true;
	}

	/**
	 * Inject a ticket purchase patch so Eventin booking flows receive the MC4WP value.
	 *
	 * @return void
	 */
	private function inject_booking_script(): void {
		if ( $this->booking_script_added || ! function_exists( 'wp_add_inline_script' ) ) {
			return;
		}

		$field_name = $this->encode_json_string( $this->get_checkbox_field_name() );

		if ( false === $field_name ) {
			return;
		}

		$script = <<<JS
(function() {
	var fieldName = {$field_name};
	var containerSelector = '.spmc4wp-eventin-pro-order-optin';

	var getCheckboxValue = function() {
		var container = document.querySelector(containerSelector);
		if (!container) {
			return '0';
		}

		var checked = container.querySelector('input[type="checkbox"][name="' + fieldName + '"]:checked');
		var field = container.querySelector('input[name="' + fieldName + '"]');

		return checked ? checked.value : (field ? field.value : '0');
	};

	var findBookingTarget = function() {
		var selectors = [
			'.etn-booking-page .ant-btn-primary',
			'.etn-booking-page button[type="submit"]',
			'.eventin-booking-page .ant-btn-primary',
			'.eventin-booking-page button[type="submit"]',
			'button[type="submit"]'
		];

		for (var i = 0; i < selectors.length; i++) {
			var target = document.querySelector(selectors[i]);
			if (target && target.closest('.eventin-rsvp-form-container') === null) {
				return target;
			}
		}

		return null;
	};

	var moveCheckbox = function() {
		var container = document.querySelector(containerSelector);
		var target = findBookingTarget();

		if (!container || !target || !target.parentNode || target.parentNode.contains(container)) {
			return;
		}

		container.style.display = '';
		target.parentNode.insertBefore(container, target);
	};

	var registerApiFetchMiddleware = function() {
		var apiFetch = window.wp && window.wp.apiFetch;
		var middlewareKey = '__spmc4wpEventinOrderMiddlewareRegistered';

		if (
			typeof apiFetch !== 'function'
			|| typeof apiFetch.use !== 'function'
			|| apiFetch[middlewareKey]
		) {
			return;
		}

		apiFetch.use(function(options, next) {
			var path = options && typeof options.path === 'string' ? options.path.toLowerCase() : '';

			if (
				path.indexOf('eventin') !== -1 &&
				(
					path.indexOf('order') !== -1 ||
					path.indexOf('booking') !== -1 ||
					path.indexOf('checkout') !== -1 ||
					path.indexOf('purchase') !== -1
				)
			) {
				if (!options.data || typeof options.data !== 'object') {
					options.data = {};
				}

				options.data[fieldName] = getCheckboxValue();
			}

			return next(options);
		});
		apiFetch[middlewareKey] = true;
	};

	var boot = function() {
		moveCheckbox();
		registerApiFetchMiddleware();

		if (typeof MutationObserver === 'function' && document.body) {
			var observer = new MutationObserver(moveCheckbox);
			observer.observe(document.body, { childList: true, subtree: true });
		}
	};

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
JS;

		wp_add_inline_script( 'etn-public-pro', $script, 'after' );
		$this->booking_script_added = true;
	}

	/**
	 * Get the MC4WP checkbox field name used by this integration.
	 *
	 * @return string
	 */
	private function get_checkbox_field_name(): string {
		return ! empty( $this->checkbox_name ) ? $this->checkbox_name : '_mc4wp_subscribe_' . $this->slug;
	}

	/**
	 * Determine whether the current REST route is an Eventin order or booking request.
	 *
	 * @param string $route REST route.
	 * @return bool
	 */
	private function is_eventin_order_request( string $route ): bool {
		$route = strtolower( $route );

		if ( false === strpos( $route, 'eventin' ) ) {
			return false;
		}

		return false !== strpos( $route, 'order' )
			|| false !== strpos( $route, 'booking' )
			|| false !== strpos( $route, 'checkout' )
			|| false !== strpos( $route, 'purchase' );
	}


	/**
	 * Extract the opt-in value from a request payload.
	 *
	 * @param array<string, mixed> $data Request payload.
	 * @return bool|null
	 */
	private function extract_optin_from_data( array $data ): ?bool {
		$field_name = $this->get_checkbox_field_name();

		if ( ! array_key_exists( $field_name, $data ) ) {
			return null;
		}

		return 1 === (int) $data[ $field_name ];
	}

	/**
	 * Determine whether the order opted in.
	 *
	 * @param int $order_id Order post ID.
	 * @return bool
	 */
	private function eventin_order_opted_in( int $order_id ): bool {
		return 1 === (int) get_post_meta( $order_id, self::ORDER_CONSENT_META_KEY, true );
	}

	/**
	 * Determine whether the order was already subscribed.
	 *
	 * @param int $order_id Order post ID.
	 * @return bool
	 */
	private function eventin_order_already_subscribed( int $order_id ): bool {
		return 1 === (int) get_post_meta( $order_id, self::ORDER_SUBSCRIBED_META_KEY, true );
	}

	/**
	 * Resolve the related Eventin event title.
	 *
	 * @param int $event_id Event post ID.
	 * @return string
	 */
	private function get_related_event_title( int $event_id ): string {
		if ( $event_id <= 0 || ! function_exists( 'get_the_title' ) ) {
			return '';
		}

		return (string) get_the_title( $event_id );
	}

	/**
	 * Resolve the related Eventin event title from a WooCommerce order.
	 *
	 * @param object $order WooCommerce order object.
	 * @return string
	 */
	private function get_woocommerce_event_title( object $order ): string {
		if ( ! method_exists( $order, 'get_items' ) ) {
			return '';
		}

		foreach ( (array) $order->get_items() as $item ) {
			if ( is_object( $item ) && method_exists( $item, 'get_meta' ) ) {
				$event_id = (int) $item->get_meta( 'event_id', true );

				if ( $event_id > 0 ) {
					return $this->get_related_event_title( $event_id );
				}
			}
		}

		return '';
	}

	/**
	 * Resolve a stable key for a REST request object.
	 *
	 * @param object $request REST request object.
	 * @return int
	 */
	private function get_request_key( object $request ): int {
		if ( function_exists( 'spl_object_id' ) ) {
			return spl_object_id( $request );
		}

		return (int) sprintf( '%u', crc32( spl_object_hash( $request ) ) );
	}

	/**
	 * Read the legacy Eventin AJAX fields payload from the current request.
	 *
	 * @return string|null
	 */
	private function get_posted_ajax_fields(): ?string {
		$value = filter_input( INPUT_POST, 'fields', FILTER_UNSAFE_RAW );
		if ( is_string( $value ) && '' !== $value ) {
			return $this->unslash_string( $value );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Eventin validates the request before invoking the AJAX action we observe.
		if ( isset( $_POST['fields'] ) && is_string( $_POST['fields'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing -- Eventin validates the request before invoking the AJAX action we observe.
			return $this->unslash_string( $_POST['fields'] );
		}

		return null;
	}

	/**
	 * Remove request slashes while remaining test-friendly outside WordPress.
	 *
	 * @param string $value Raw request value.
	 * @return string
	 */
	private function unslash_string( string $value ): string {
		if ( function_exists( 'wp_unslash' ) ) {
			return (string) wp_unslash( $value );
		}

		return stripslashes( $value );
	}

	/**
	 * Encode a PHP string for safe inline JavaScript usage.
	 *
	 * @param string $value Raw string value.
	 * @return string|false
	 */
	private function encode_json_string( string $value ) {
		if ( function_exists( 'wp_json_encode' ) ) {
			return wp_json_encode( $value );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- WordPress may be unavailable in isolated tests.
		return json_encode( $value );
	}
}
