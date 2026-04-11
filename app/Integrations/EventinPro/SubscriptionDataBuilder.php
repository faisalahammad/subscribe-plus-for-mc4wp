<?php
/**
 * Eventin Pro subscription payload builder.
 *
 * @package SPMC4WP\Integrations\EventinPro
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\EventinPro;

/**
 * Builds normalized subscriber payloads from Eventin Pro attendees.
 */
final class SubscriptionDataBuilder {
	/**
	 * Build MC4WP merge data from an Eventin context payload.
	 *
	 * @param array<string, mixed> $context Eventin RSVP context.
	 * @return array<string, string>
	 */
	public static function build( array $context ): array {
		$email = trim(
			(string) (
				$context['attendee_email']
				?? $context['customer_email']
				?? $context['email']
				?? ''
			)
		);
		$name  = self::resolve_name( $context, $email );
		$parts = self::split_name( $name );

		return array(
			'EMAIL'     => $email,
			'NAME'      => $name,
			'FNAME'     => $parts['first_name'],
			'LNAME'     => $parts['last_name'],
			'ETNEVENT'  => trim( (string) ( $context['event_title'] ?? '' ) ),
			'ETNSTATUS' => trim( (string) ( $context['rsvp_status'] ?? $context['status'] ?? '' ) ),
			'ETNCOUNT'  => (string) (int) ( $context['attendee_count'] ?? $context['total_ticket'] ?? 0 ),
		);
	}

	/**
	 * Resolve the display name for the attendee.
	 *
	 * @param array<string, mixed> $context Eventin RSVP context.
	 * @param string               $email   Resolved email address.
	 * @return string
	 */
	private static function resolve_name( array $context, string $email ): string {
		$name = trim(
			(string) (
				$context['attendee_name']
				?? $context['customer_name']
				?? $context['name']
				?? ''
			)
		);

		if ( '' !== $name ) {
			return $name;
		}

		$first_name = trim( (string) ( $context['customer_fname'] ?? $context['first_name'] ?? '' ) );
		$last_name  = trim( (string) ( $context['customer_lname'] ?? $context['last_name'] ?? '' ) );
		$name       = trim( $first_name . ' ' . $last_name );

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
