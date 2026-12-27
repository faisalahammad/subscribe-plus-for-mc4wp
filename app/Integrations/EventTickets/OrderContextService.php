<?php
/**
 * Event Tickets RSVP order context service.
 *
 * @package SPMC4WP\Integrations\EventTickets
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\EventTickets;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves RSVP order attendee context for Event Tickets.
 */
class OrderContextService {
	/**
	 * Fetch normalized RSVP attendee context for an order.
	 *
	 * @param string $order_id RSVP order ID.
	 * @return array<string, mixed>
	 */
	public function get_by_order_id( string $order_id ): array {
		if ( '' === $order_id || ! function_exists( 'tribe' ) ) {
			return array();
		}

		$provider = tribe( 'tickets.rsvp' );
		if ( ! is_object( $provider ) || ! method_exists( $provider, 'get_attendees_by_order_id' ) ) {
			return array();
		}

		$attendees = (array) $provider->get_attendees_by_order_id( $order_id );
		if ( array() === $attendees ) {
			return array();
		}

		$primary_attendee = (array) reset( $attendees );
		$post_id          = (int) ( $primary_attendee['event_id'] ?? $primary_attendee['post_id'] ?? 0 );
		$attendee_ids     = array();

		foreach ( $attendees as $attendee ) {
			$attendee    = (array) $attendee;
			$attendee_id = (int) ( $attendee['attendee_id'] ?? 0 );

			if ( $attendee_id > 0 ) {
				$attendee_ids[] = $attendee_id;
			}
		}

		return array(
			'order_id'         => $order_id,
			'post_id'          => $post_id,
			'attendee_ids'     => array_values( array_unique( $attendee_ids ) ),
			'attendees'        => array_map( array( self::class, 'normalize_attendee' ), $attendees ),
			'primary_attendee' => $primary_attendee,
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
