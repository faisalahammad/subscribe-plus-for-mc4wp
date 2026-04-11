<?php
/**
 * Event Tickets RSVP subscription payload builder.
 *
 * @package SPMC4WP\Integrations\EventTickets
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\EventTickets;

/**
 * Builds normalized subscriber payloads from Event Tickets attendees.
 */
final class SubscriptionDataBuilder {
	/**
	 * Build MC4WP merge data from an RSVP attendee payload.
	 *
	 * @param array<string, mixed> $attendee RSVP attendee payload.
	 * @return array<string, string>
	 */
	public static function build( array $attendee ): array {
		$email = trim( (string) ( $attendee['holder_email'] ?? $attendee['purchaser_email'] ?? '' ) );
		$name  = self::resolve_name( $attendee, $email );
		$parts = self::split_name( $name );

		return array(
			'EMAIL' => $email,
			'NAME'  => $name,
			'FNAME' => $parts['first_name'],
			'LNAME' => $parts['last_name'],
		);
	}

	/**
	 * Resolve the display name for the attendee.
	 *
	 * @param array<string, mixed> $attendee RSVP attendee payload.
	 * @param string               $email    Resolved email address.
	 * @return string
	 */
	private static function resolve_name( array $attendee, string $email ): string {
		$name = trim( (string) ( $attendee['holder_name'] ?? $attendee['purchaser_name'] ?? '' ) );

		if ( '' !== $name ) {
			return $name;
		}

		if ( false !== strpos( $email, '@' ) ) {
			return (string) strstr( $email, '@', true );
		}

		return $email;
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
