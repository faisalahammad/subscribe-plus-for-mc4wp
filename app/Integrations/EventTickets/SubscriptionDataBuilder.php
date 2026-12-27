<?php
/**
 * Event Tickets RSVP subscription payload builder.
 *
 * @package SPMC4WP\Integrations\EventTickets
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\EventTickets;

defined( 'ABSPATH' ) || exit;

/**
 * Builds normalized subscriber payloads from Event Tickets attendees.
 */
final class SubscriptionDataBuilder {
	/**
	 * Build MC4WP merge data from an attendee payload.
	 *
	 * The purchaser is the person who saw the checkbox, so their details win over
	 * those of the ticket holder.
	 *
	 * @param array<string, mixed> $attendee RSVP attendee payload.
	 * @return array<string, string>
	 */
	public static function build( array $attendee ): array {
		$email = self::first_filled( $attendee, 'purchaser_email', 'holder_email' );
		$name  = self::first_filled( $attendee, 'purchaser_name', 'holder_name' );
		$parts = self::split_name( $name );

		return array(
			'EMAIL' => $email,
			'NAME'  => $name,
			'FNAME' => $parts['first_name'],
			'LNAME' => $parts['last_name'],
		);
	}

	/**
	 * Return the first non-empty value of two attendee keys.
	 *
	 * @param array<string, mixed> $attendee Attendee payload.
	 * @param string               $key      Preferred key.
	 * @param string               $fallback Key to use when the preferred one is empty.
	 * @return string
	 */
	private static function first_filled( array $attendee, string $key, string $fallback ): string {
		$value = trim( (string) ( $attendee[ $key ] ?? '' ) );

		return '' !== $value ? $value : trim( (string) ( $attendee[ $fallback ] ?? '' ) );
	}

	/**
	 * Split a full name into first and last name parts.
	 *
	 * @param string $name Display name.
	 * @return array<string, string>
	 */
	private static function split_name( string $name ): array {
		$name = trim( preg_replace( '/\s+/', ' ', $name ) ?? '' );

		if ( '' === $name ) {
			return array(
				'first_name' => '',
				'last_name'  => '',
			);
		}

		$parts = explode( ' ', $name, 2 );

		return array(
			'first_name' => $parts[0],
			'last_name'  => $parts[1] ?? '',
		);
	}
}
