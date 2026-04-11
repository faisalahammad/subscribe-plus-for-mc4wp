<?php
/**
 * Eventin Pro RSVP context resolver.
 *
 * @package SPMC4WP\Integrations\EventinPro
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\EventinPro;

/**
 * Resolves persisted RSVP attendee context from Eventin Pro.
 */
class RsvpContextService {
	/**
	 * Fetch normalized Eventin RSVP context for a parent attendee submission.
	 *
	 * @param int    $event_id Event post ID.
	 * @param string $email    Primary attendee email.
	 * @return array<string, mixed>
	 */
	public function get_by_event_and_email( int $event_id, string $email ): array {
		if ( $event_id <= 0 || '' === $email || ! function_exists( 'get_posts' ) ) {
			return array();
		}

		$rsvps = get_posts(
			array(
				'post_type'      => 'etn_rsvp',
				'post_parent'    => 0,
				'posts_per_page' => 1,
				'orderby'        => 'ID',
				'order'          => 'DESC',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Eventin stores RSVP lookup keys in post meta.
					array(
						'key'   => 'event_id',
						'value' => $event_id,
					),
					array(
						'key'   => 'attendee_email',
						'value' => $email,
					),
				),
			)
		);

		if ( ! is_array( $rsvps ) || array() === $rsvps ) {
			return array();
		}

		$primary = reset( $rsvps );
		if ( ! is_object( $primary ) || empty( $primary->ID ) ) {
			return array();
		}

		$rsvp_id          = (int) $primary->ID;
		$attendee_ids     = array( $rsvp_id );
		$child_attendees  = get_posts(
			array(
				'post_type'      => 'etn_rsvp',
				'post_parent'    => $rsvp_id,
				'posts_per_page' => -1,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);
		$primary_attendee = array(
			'attendee_name'  => function_exists( 'get_the_title' ) ? (string) get_the_title( $rsvp_id ) : '',
			'attendee_email' => function_exists( 'get_post_meta' ) ? trim( (string) get_post_meta( $rsvp_id, 'attendee_email', true ) ) : '',
		);

		foreach ( (array) $child_attendees as $child_attendee ) {
			if ( is_object( $child_attendee ) && ! empty( $child_attendee->ID ) ) {
				$attendee_ids[] = (int) $child_attendee->ID;
			}
		}

		return array(
			'rsvp_id'          => $rsvp_id,
			'event_id'         => $event_id,
			'event_title'      => function_exists( 'get_the_title' ) ? (string) get_the_title( $event_id ) : '',
			'rsvp_status'      => function_exists( 'get_post_meta' ) ? (string) get_post_meta( $rsvp_id, 'etn_rsvp_value', true ) : '',
			'attendee_count'   => function_exists( 'get_post_meta' ) ? (int) get_post_meta( $rsvp_id, 'number_of_attendee', true ) : 0,
			'attendee_ids'     => array_values( array_unique( $attendee_ids ) ),
			'primary_attendee' => $primary_attendee,
		);
	}
}
