<?php
/**
 * Integration registry.
 *
 * @package SPMC4WP\Services
 */

declare(strict_types=1);

namespace SPMC4WP\Services;

final class IntegrationRegistry {
	/**
	 * Return integration definitions for the admin UI.
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function all(): array {
		return array(
			'wishlist-member-x' => array(
				'label'       => __( 'WishList Member X', 'subscribe-plus-for-mc4wp' ),
				'description' => __( 'Connect member lifecycle changes to Mailchimp subscription updates.', 'subscribe-plus-for-mc4wp' ),
			),
			'the-events-calendar' => array(
				'label'       => __( 'The Events Calendar', 'subscribe-plus-for-mc4wp' ),
				'description' => __( 'Sync attendee and event actions from The Events Calendar workflows.', 'subscribe-plus-for-mc4wp' ),
			),
			'events-calendar-pro' => array(
				'label'       => __( 'Events Calendar Pro', 'subscribe-plus-for-mc4wp' ),
				'description' => __( 'Extend event-based subscription behavior for Events Calendar Pro features.', 'subscribe-plus-for-mc4wp' ),
			),
			'event-tickets-plus' => array(
				'label'       => __( 'Event Tickets Plus', 'subscribe-plus-for-mc4wp' ),
				'description' => __( 'Enable ticket purchaser sync and attendee list targeting.', 'subscribe-plus-for-mc4wp' ),
			),
			'eventin-pro' => array(
				'label'       => __( 'Eventin Pro', 'subscribe-plus-for-mc4wp' ),
				'description' => __( 'Map Eventin Pro registrations and attendee data into Mailchimp flows.', 'subscribe-plus-for-mc4wp' ),
			),
		);
	}

	/**
	 * Return the default integration state map.
	 *
	 * @return array<string, bool>
	 */
	public static function defaults(): array {
		$defaults = array();

		foreach ( array_keys( self::all() ) as $slug ) {
			$defaults[ $slug ] = false;
		}

		return $defaults;
	}
}
