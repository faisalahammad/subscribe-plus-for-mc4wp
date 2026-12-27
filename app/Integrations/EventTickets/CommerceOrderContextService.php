<?php
/**
 * Event Tickets commerce order context service.
 *
 * @package SPMC4WP\Integrations\EventTickets
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\EventTickets;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves Tickets Commerce order attendee context.
 */
class CommerceOrderContextService {
	/**
	 * Fetch normalized Tickets Commerce attendee context for an order.
	 *
	 * @param int $order_id Tickets Commerce order ID.
	 * @return array<string, mixed>
	 */
	public function get_by_order_id( int $order_id ): array {
		if ( $order_id <= 0 || ! function_exists( 'tribe' ) || ! class_exists( 'TEC\Tickets\Commerce\Module' ) ) {
			return array();
		}

		$provider = tribe( 'TEC\Tickets\Commerce\Module' );
		if ( ! is_object( $provider ) || ! method_exists( $provider, 'get_attendees_by_order_id' ) ) {
			return array();
		}

		$attendees         = (array) $provider->get_attendees_by_order_id( $order_id );
		$purchaser         = $this->get_purchaser_data( $order_id );
		$primary_attendee  = (array) reset( $attendees );
		$primary_attendee  = array_merge( $purchaser, $primary_attendee );
		$normalized_events = array_map( array( self::class, 'normalize_attendee' ), $attendees );

		if ( array() === $normalized_events && array() === $primary_attendee ) {
			return array();
		}

		$post_id      = (int) ( $primary_attendee['event_id'] ?? $primary_attendee['post_id'] ?? 0 );
		$attendee_ids = array();

		foreach ( $normalized_events as $attendee ) {
			$attendee_id = (int) ( $attendee['attendee_id'] ?? 0 );

			if ( $attendee_id > 0 ) {
				$attendee_ids[] = $attendee_id;
			}
		}

		return array(
			'order_id'         => $order_id,
			'post_id'          => $post_id,
			'attendee_ids'     => array_values( array_unique( $attendee_ids ) ),
			'attendees'        => $normalized_events,
			'primary_attendee' => $primary_attendee,
		);
	}

	/**
	 * Load purchaser data saved on the Tickets Commerce order.
	 *
	 * @param int $order_id Tickets Commerce order ID.
	 * @return array<string, string>
	 */
	private function get_purchaser_data( int $order_id ): array {
		if ( ! function_exists( 'get_post_meta' ) || ! class_exists( 'TEC\Tickets\Commerce\Order' ) ) {
			return array();
		}

		$order_class = 'TEC\Tickets\Commerce\Order';
		$name_key    = $order_class::$purchaser_full_name_meta_key ?? '';
		$email_key   = $order_class::$purchaser_email_meta_key ?? '';
		$name        = '' !== $name_key ? trim( (string) get_post_meta( $order_id, $name_key, true ) ) : '';
		$email       = '' !== $email_key ? trim( (string) get_post_meta( $order_id, $email_key, true ) ) : '';

		if ( '' === $name && '' === $email ) {
			return array();
		}

		return array(
			'purchaser_name'  => $name,
			'purchaser_email' => $email,
		);
	}

	/**
	 * Normalize an attendee payload to an array.
	 *
	 * @param mixed $attendee Raw attendee payload.
	 * @return array<string, mixed>
	 */
	private static function normalize_attendee( $attendee ): array {
		return (array) $attendee;
	}
}
