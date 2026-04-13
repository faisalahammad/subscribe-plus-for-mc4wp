<?php
/**
 * JetFormBuilder subscription payload builder.
 *
 * @package SPMC4WP\Integrations\JetFormBuilder
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\JetFormBuilder;

/**
 * Builds MC4WP subscriber payloads from JetFormBuilder request data.
 */
final class SubscriptionDataBuilder {
	/**
	 * Build normalized MC4WP subscriber data from a parsed request payload.
	 *
	 * @param array<string, mixed> $request Parsed JetFormBuilder request payload.
	 * @return array<string, string>
	 */
	public static function build( array $request ): array {
		$email = self::resolve_email( $request );
		$parts = self::resolve_name_parts( $request );
		$name  = trim( implode( ' ', array_filter( $parts, 'strlen' ) ) );

		if ( '' === $name ) {
			$name  = self::resolve_name( $request, $email );
			$parts = self::split_name( $name );
		}

		return array(
			'EMAIL' => $email,
			'NAME'  => $name,
			'FNAME' => $parts['first_name'],
			'LNAME' => $parts['last_name'],
		);
	}

	/**
	 * Resolve the best email value from the parsed request.
	 *
	 * @param array<string, mixed> $request Parsed request payload.
	 * @return string
	 */
	private static function resolve_email( array $request ): string {
		foreach ( $request as $key => $value ) {
			$key        = strtolower( (string) $key );
			$normalized = self::normalize_scalar( $value );

			if ( '' === $normalized ) {
				continue;
			}

			if ( false !== strpos( $key, 'email' ) && \is_email( $normalized ) ) {
				return $normalized;
			}
		}

		foreach ( $request as $value ) {
			$normalized = self::normalize_scalar( $value );

			if ( '' !== $normalized && \is_email( $normalized ) ) {
				return $normalized;
			}
		}

		return '';
	}

	/**
	 * Resolve explicit first and last names from request keys.
	 *
	 * @param array<string, mixed> $request Parsed request payload.
	 * @return array<string, string>
	 */
	private static function resolve_name_parts( array $request ): array {
		$first_name = '';
		$last_name  = '';

		foreach ( $request as $key => $value ) {
			$key        = strtolower( (string) $key );
			$normalized = self::normalize_scalar( $value );

			if ( '' === $normalized ) {
				continue;
			}

			if (
				false !== strpos( $key, 'first_name' )
				|| false !== strpos( $key, 'firstname' )
				|| false !== strpos( $key, 'first-name' )
				|| false !== strpos( $key, 'fname' )
			) {
				$first_name = $normalized;
				continue;
			}

			if (
				false !== strpos( $key, 'last_name' )
				|| false !== strpos( $key, 'lastname' )
				|| false !== strpos( $key, 'last-name' )
				|| false !== strpos( $key, 'lname' )
				|| false !== strpos( $key, 'surname' )
			) {
				$last_name = $normalized;
			}
		}

		return array(
			'first_name' => $first_name,
			'last_name'  => $last_name,
		);
	}

	/**
	 * Resolve a display name when explicit first/last fields are absent.
	 *
	 * @param array<string, mixed> $request Parsed request payload.
	 * @param string               $email   Resolved email value.
	 * @return string
	 */
	private static function resolve_name( array $request, string $email ): string {
		foreach ( $request as $key => $value ) {
			$key        = strtolower( (string) $key );
			$normalized = self::normalize_scalar( $value );

			if ( '' === $normalized ) {
				continue;
			}

			if ( false !== strpos( $key, 'email' ) ) {
				continue;
			}

			if ( false !== strpos( $key, 'full_name' ) || false !== strpos( $key, 'fullname' ) || false !== strpos( $key, 'name' ) ) {
				return $normalized;
			}
		}

		if ( false !== strpos( $email, '@' ) ) {
			return (string) strstr( $email, '@', true );
		}

		return '';
	}

	/**
	 * Normalize a value into a single scalar string.
	 *
	 * @param mixed $value Raw request value.
	 * @return string
	 */
	private static function normalize_scalar( $value ): string {
		if ( is_array( $value ) ) {
			$parts = array();

			foreach ( $value as $item ) {
				$item = self::normalize_scalar( $item );
				if ( '' !== $item ) {
					$parts[] = $item;
				}
			}

			return trim( implode( ' ', $parts ) );
		}

		if ( is_bool( $value ) ) {
			return $value ? '1' : '';
		}

		if ( is_scalar( $value ) ) {
			return trim( (string) $value );
		}

		return '';
	}

	/**
	 * Split a full name into first and last parts.
	 *
	 * @param string $name Full display name.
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
