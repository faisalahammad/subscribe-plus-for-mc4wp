<?php
/**
 * Event Tickets MC4WP integration.
 *
 * @package SPMC4WP\Integrations\EventTickets
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\EventTickets;

defined( 'ABSPATH' ) || exit;

/**
 * Handles Event Tickets RSVP and Tickets Commerce subscriptions.
 */
class Integration extends \MC4WP_Integration {
	/**
	 * RSVP attendee consent meta key.
	 */
	public const CONSENT_META_KEY = '_spmc4wp_event_tickets_optin';

	/**
	 * Tickets Commerce order consent meta key.
	 */
	public const ORDER_CONSENT_META_KEY = '_spmc4wp_event_tickets_order_optin';

	/**
	 * Tickets Commerce order subscription marker meta key.
	 */
	private const ORDER_SUBSCRIBED_META_KEY = '_spmc4wp_event_tickets_order_subscribed';

	/**
	 * Cached RSVP order context service.
	 *
	 * @var OrderContextService|null
	 */
	private ?OrderContextService $rsvp_order_context_service = null;

	/**
	 * Cached Tickets Commerce order context service.
	 *
	 * @var CommerceOrderContextService|null
	 */
	private ?CommerceOrderContextService $commerce_order_context_service = null;

	/**
	 * Whether the current Tickets Commerce request opted in.
	 *
	 * @var bool|null
	 */
	private ?bool $pending_tickets_commerce_optin = null;

	/**
	 * Whether the Tickets Commerce checkout patch was already injected.
	 *
	 * @var bool
	 */
	private bool $tickets_commerce_script_added = false;

	/**
	 * Whether the checkbox was already rendered on the current checkout.
	 *
	 * @var bool
	 */
	private bool $tickets_commerce_checkbox_rendered = false;

	/**
	 * Tickets Commerce orders queued for end-of-request processing.
	 *
	 * @var array<int, int>
	 */
	private array $pending_tickets_commerce_order_ids = array();

	/**
	 * Constructor.
	 *
	 * @param string $slug    Integration slug.
	 * @param array  $options MC4WP integration options.
	 */
	public function __construct( $slug, array $options ) {
		parent::__construct( $slug, $options );

		$this->name        = 'Event Tickets';
		$this->description = __( 'Subscribes RSVP attendees and ticket purchasers from Event Tickets forms and checkout.', 'subscribe-plus-for-mc4wp' );
	}

	/**
	 * Register Event Tickets RSVP and Tickets Commerce hooks.
	 *
	 * @return void
	 */
	protected function add_hooks() {
		add_action( 'tribe_tickets_rsvp_before_confirmation_fields', array( $this, 'render_checkbox' ), 20, 1 );
		add_action( 'tribe_template_after_include:tickets/v2/rsvp/form/fields/email', array( $this, 'render_template_checkbox' ), 20, 3 );
		add_action( 'tribe_template_after_include:tickets/v2/rsvp/ari/form/fields/email', array( $this, 'render_template_checkbox' ), 20, 3 );
		add_action( 'tribe_template_after_include:tickets/blocks/rsvp/form/email', array( $this, 'render_template_checkbox' ), 20, 3 );
		add_action( 'tribe_template_after_include:tickets/v2/commerce/rsvp/form/fields/email', array( $this, 'render_template_checkbox' ), 20, 3 );
		add_action( 'tribe_template_after_include:tickets/v2/commerce/checkout/purchaser-info/email', array( $this, 'render_tickets_commerce_checkbox' ), 20, 3 );
		add_action( 'tribe_template_after_include:tickets/v2/commerce/checkout/purchaser-info', array( $this, 'render_logged_in_checkout_checkbox' ), 20, 3 );
		add_action( 'event_tickets_rsvp_tickets_generated', array( $this, 'subscribe_from_rsvp_order' ), 20, 3 );
		add_action( 'tec_tickets_commerce_order_status_completed', array( $this, 'subscribe_from_tickets_commerce_order' ), 20, 3 );
		add_action( 'shutdown', array( $this, 'process_pending_tickets_commerce_orders' ), 20, 0 );

		add_filter( 'tec_tickets_commerce_order_purchaser_data', array( $this, 'capture_tickets_commerce_purchaser_data' ), 20, 2 );
		add_filter( 'tec_tickets_commerce_order_create_args', array( $this, 'add_tickets_commerce_consent_to_order_args' ), 20, 2 );
		add_filter( 'tec_tickets_commerce_order_upsert_args', array( $this, 'add_tickets_commerce_consent_to_order_args' ), 20, 2 );
		add_filter( 'rest_request_before_callbacks', array( $this, 'capture_tickets_commerce_rest_request' ), 20, 3 );
	}

	/**
	 * Render the MC4WP checkbox on the classic RSVP form.
	 *
	 * @param array<int, mixed> $tickets RSVP ticket rows.
	 * @return void
	 */
	public function render_checkbox( array $tickets = array() ): void {
		unset( $tickets );

		$this->output_checkbox();
	}

	/**
	 * Render the MC4WP checkbox on template-based RSVP forms.
	 *
	 * @param string $file     Template file path.
	 * @param array  $name     Template name.
	 * @param mixed  $template Template instance.
	 * @return void
	 */
	public function render_template_checkbox( string $file = '', array $name = array(), $template = null ): void {
		unset( $file, $name, $template );

		$this->output_checkbox();
	}

	/**
	 * Render the MC4WP checkbox on Tickets Commerce checkout and patch the purchaser payload.
	 *
	 * @param string $file     Template file path.
	 * @param array  $name     Template name.
	 * @param mixed  $template Template instance.
	 * @return void
	 */
	public function render_tickets_commerce_checkbox( string $file = '', array $name = array(), $template = null ): void {
		unset( $file, $name, $template );

		$this->output_checkbox();
		$this->inject_tickets_commerce_script();
		$this->tickets_commerce_checkbox_rendered = true;
	}

	/**
	 * Render the checkbox for logged-in buyers, who get no purchaser fields.
	 *
	 * @param string $file     Template file path.
	 * @param array  $name     Template name.
	 * @param mixed  $template Template instance.
	 * @return void
	 */
	public function render_logged_in_checkout_checkbox( string $file = '', array $name = array(), $template = null ): void {
		$already_rendered = $this->tickets_commerce_checkbox_rendered;

		// Reset, so a second checkout on the same page gets its own checkbox.
		$this->tickets_commerce_checkbox_rendered = false;

		if ( $already_rendered || ! is_user_logged_in() || ! is_object( $template ) || ! method_exists( $template, 'get' ) || empty( $template->get( 'items' ) ) ) {
			return;
		}

		$this->render_tickets_commerce_checkbox( $file, $name, $template );
		$this->tickets_commerce_checkbox_rendered = false;
	}

	/**
	 * Subscribe the RSVP order's primary attendee when they opted in.
	 *
	 * @param int|string $order_id               RSVP order ID.
	 * @param int|string $post_id                Event post ID.
	 * @param string     $attendee_order_status  RSVP status.
	 * @return void
	 */
	public function subscribe_from_rsvp_order( $order_id, $post_id = 0, string $attendee_order_status = '' ): void {
		unset( $post_id, $attendee_order_status );

		if ( ! $this->triggered() ) {
			return;
		}

		$context = $this->get_rsvp_order_context_service()->get_by_order_id( (string) $order_id );
		if ( array() === $context || empty( $context['attendees'] ) || empty( $context['primary_attendee'] ) ) {
			return;
		}

		$payload = SubscriptionDataBuilder::build( (array) $context['primary_attendee'] );
		if ( ! is_email( $payload['EMAIL'] ) ) {
			return;
		}

		$result = $this->perform_subscribe( $payload, $order_id );
		if ( ! $result ) {
			return;
		}

		$this->persist_consent( (array) ( $context['attendee_ids'] ?? array() ) );
	}

	/**
	 * Subscribe a Tickets Commerce order when it transitions to completed.
	 *
	 * @param mixed $new_status New Tickets Commerce status object.
	 * @param mixed $old_status Previous Tickets Commerce status object.
	 * @param mixed $post       Tickets Commerce order post.
	 * @return void
	 */
	public function subscribe_from_tickets_commerce_order( $new_status, $old_status = null, $post = null ): void {
		unset( $new_status, $old_status );

		$order_id = 0;
		if ( is_object( $post ) && isset( $post->ID ) ) {
			$order_id = (int) $post->ID;
		}

		if ( $order_id <= 0 || ! $this->tickets_commerce_order_opted_in( $order_id ) || $this->tickets_commerce_order_already_subscribed( $order_id ) ) {
			return;
		}

		$this->pending_tickets_commerce_order_ids[ $order_id ] = $order_id;
	}

	/**
	 * Process any queued Tickets Commerce orders after checkout flag actions have finished.
	 *
	 * Event Tickets completes attendee generation later in the same request than the initial
	 * `completed` status hook, so we defer Mailchimp subscription work until shutdown.
	 *
	 * @return void
	 */
	public function process_pending_tickets_commerce_orders(): void {
		if ( array() === $this->pending_tickets_commerce_order_ids ) {
			return;
		}

		$order_ids                                = array_values( array_unique( $this->pending_tickets_commerce_order_ids ) );
		$this->pending_tickets_commerce_order_ids = array();

		foreach ( $order_ids as $order_id ) {
			$this->process_tickets_commerce_order( (int) $order_id );
		}
	}

	/**
	 * Check whether Event Tickets RSVP or Tickets Commerce is available.
	 *
	 * @return bool
	 */
	public function is_installed() {
		return class_exists( 'Tribe__Tickets__RSVP' ) || class_exists( '\TEC\Tickets\Commerce\Order' );
	}

	/**
	 * Capture Tickets Commerce purchaser data and remember whether the checkbox was checked.
	 *
	 * @param array<string, mixed> $purchaser Normalized purchaser payload.
	 * @param array<string, mixed> $data      Raw checkout request data.
	 * @return array<string, mixed>
	 */
	public function capture_tickets_commerce_purchaser_data( array $purchaser, array $data ): array {
		// RSVP orders pass on only the name and email, so keep what the REST request already told us.
		if ( null === $this->pending_tickets_commerce_optin ) {
			$this->pending_tickets_commerce_optin = $this->extract_tickets_commerce_optin( $data );
		}

		return $purchaser;
	}

	/**
	 * Add Tickets Commerce consent metadata to order create/update args.
	 *
	 * @param array<string, mixed> $args    Tickets Commerce order args.
	 * @param mixed                $gateway Tickets Commerce gateway instance.
	 * @return array<string, mixed>
	 */
	public function add_tickets_commerce_consent_to_order_args( array $args, $gateway = null ): array {
		unset( $gateway );

		if ( null === $this->pending_tickets_commerce_optin ) {
			return $args;
		}

		$args[ self::ORDER_CONSENT_META_KEY ] = $this->pending_tickets_commerce_optin ? 1 : 0;

		return $args;
	}

	/**
	 * Capture Tickets Commerce opt-in values from REST create-order requests.
	 *
	 * Logged-in purchasers can bypass the standard purchaser-data filter, so this keeps
	 * the opt-in available for later order meta persistence.
	 *
	 * @param mixed $response Current REST pre-callback response.
	 * @param mixed $handler  REST route handler.
	 * @param mixed $request  REST request object.
	 * @return mixed
	 */
	public function capture_tickets_commerce_rest_request( $response, $handler, $request ) {
		unset( $handler );

		if ( ! is_object( $request ) || ! method_exists( $request, 'get_route' ) || ! method_exists( $request, 'get_json_params' ) ) {
			return $response;
		}

		$route = (string) $request->get_route();
		if ( ! preg_match( '#/(?:commerce/[^/]+|rsvp/v2)/order$#', $route ) ) {
			return $response;
		}

		if ( method_exists( $request, 'get_method' ) && 'POST' !== strtoupper( (string) $request->get_method() ) ) {
			return $response;
		}

		$data = (array) $request->get_json_params();

		// The RSVP form posts form fields instead of JSON.
		if ( array() === $data && method_exists( $request, 'get_body_params' ) ) {
			$data = (array) $request->get_body_params();
		}

		$this->pending_tickets_commerce_optin = $this->extract_tickets_commerce_optin( $data );

		return $response;
	}

	/**
	 * Execute the MC4WP subscribe request.
	 *
	 * @param array<string, mixed> $data              Subscription payload.
	 * @param int|string           $related_object_id Related RSVP order ID.
	 * @return bool
	 */
	protected function perform_subscribe( array $data, $related_object_id = 0 ): bool {
		return parent::subscribe( $data, $related_object_id );
	}

	/**
	 * Get the RSVP order context service.
	 *
	 * @return OrderContextService
	 */
	protected function get_rsvp_order_context_service(): OrderContextService {
		if ( null === $this->rsvp_order_context_service ) {
			$this->rsvp_order_context_service = new OrderContextService();
		}

		return $this->rsvp_order_context_service;
	}

	/**
	 * Get the Tickets Commerce order context service.
	 *
	 * @return CommerceOrderContextService
	 */
	protected function get_commerce_order_context_service(): CommerceOrderContextService {
		if ( null === $this->commerce_order_context_service ) {
			$this->commerce_order_context_service = new CommerceOrderContextService();
		}

		return $this->commerce_order_context_service;
	}

	/**
	 * Persist opt-in consent on all attendees created for the RSVP order.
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
	 * Determine whether a Tickets Commerce order opted into Mailchimp.
	 *
	 * @param int $order_id Tickets Commerce order ID.
	 * @return bool
	 */
	private function tickets_commerce_order_opted_in( int $order_id ): bool {
		$consent = function_exists( 'get_post_meta' ) ? (string) get_post_meta( $order_id, self::ORDER_CONSENT_META_KEY, true ) : '';

		// The choice stored at checkout wins, so a later switch to implicit mode does not subscribe older orders.
		return '' === $consent ? ! empty( $this->options['implicit'] ) : '1' === $consent;
	}

	/**
	 * Determine whether a Tickets Commerce order has already been subscribed.
	 *
	 * @param int $order_id Tickets Commerce order ID.
	 * @return bool
	 */
	private function tickets_commerce_order_already_subscribed( int $order_id ): bool {
		if ( ! function_exists( 'get_post_meta' ) ) {
			return false;
		}

		return 1 === (int) get_post_meta( $order_id, self::ORDER_SUBSCRIBED_META_KEY, true );
	}

	/**
	 * Extract the Tickets Commerce opt-in value from the checkout request.
	 *
	 * @param array<string, mixed> $data Raw checkout request data.
	 * @return bool
	 */
	private function extract_tickets_commerce_optin( array $data ): bool {
		if ( ! empty( $this->options['implicit'] ) ) {
			return true;
		}

		$field_name = $this->get_checkbox_field_name();
		$value      = $data['purchaser'][ $field_name ] ?? $data[ $field_name ] ?? 0;

		return 1 === (int) $value;
	}

	/**
	 * Inject a small checkout patch so Tickets Commerce includes the MC4WP field in purchaser payloads.
	 *
	 * @return void
	 */
	private function inject_tickets_commerce_script(): void {
		if ( $this->tickets_commerce_script_added || ! function_exists( 'wp_add_inline_script' ) ) {
			return;
		}

		$field_name = $this->encode_json_string( $this->get_checkbox_field_name() );

		if ( false === $field_name ) {
			return;
		}

		$script = <<<'JS'
(function($) {
	var fieldName = __FIELD_NAME__;
	var readOptIn = function(form) {
		// Logged-in buyers have no purchaser form, so look in the whole page.
		var scope = form && form.length && form.find('[name="' + fieldName + '"]').length ? form : $(document);

		return scope.find('[name="' + fieldName + '"]:checked').length ? '1' : '0';
	};
	var patchPurchaserData = function() {
		var commerce = window.tribe && window.tribe.tickets && window.tribe.tickets.commerce;

		if (!commerce || typeof commerce.getPurchaserData !== 'function' || commerce.getPurchaserData.__spmc4wpEventTicketsPatched) {
			return;
		}

		var original = commerce.getPurchaserData;
		commerce.getPurchaserData = function(form) {
			var data = original.call(this, form) || {};
			data[fieldName] = readOptIn(form);

			return data;
		};
		commerce.getPurchaserData.__spmc4wpEventTicketsPatched = true;
	};
	// Square builds its own purchaser data and also sends that to Square, so add the field to the order request only.
	var patchSquare = function() {
		var gateway = window.tribe && window.tribe.tickets && window.tribe.tickets.commerce && window.tribe.tickets.commerce.gateway;
		var checkout = gateway && gateway.square && gateway.square.checkout;

		if (!checkout || typeof checkout.getRequestArgs !== 'function') {
			return;
		}

		var original = checkout.getRequestArgs;
		checkout.getRequestArgs = function(data, headers) {
			if (data && data.purchaser) {
				data[fieldName] = readOptIn();
			}

			return original.call(this, data, headers);
		};
	};

	patchPurchaserData();
	$(patchSquare);
})(jQuery);
JS;

		$script = str_replace( '__FIELD_NAME__', $field_name, $script );

		wp_add_inline_script( 'tribe-tickets-commerce-js', $script, 'after' );
		$this->tickets_commerce_script_added = true;
	}

	/**
	 * Subscribe a completed Tickets Commerce order once attendees exist.
	 *
	 * @param int $order_id Tickets Commerce order ID.
	 * @return void
	 */
	private function process_tickets_commerce_order( int $order_id ): void {
		if (
			$order_id <= 0
			|| ! $this->tickets_commerce_order_opted_in( $order_id )
			|| $this->tickets_commerce_order_already_subscribed( $order_id )
		) {
			return;
		}

		$context = $this->get_commerce_order_context_service()->get_by_order_id( $order_id );
		if ( array() === $context || empty( $context['primary_attendee'] ) ) {
			return;
		}

		$payload = SubscriptionDataBuilder::build( (array) $context['primary_attendee'] );
		if ( ! is_email( $payload['EMAIL'] ) ) {
			return;
		}

		$result = $this->perform_subscribe( $payload, $order_id );
		if ( ! $result ) {
			return;
		}

		update_post_meta( $order_id, self::ORDER_SUBSCRIBED_META_KEY, 1 );
		$this->persist_consent( (array) ( $context['attendee_ids'] ?? array() ) );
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
