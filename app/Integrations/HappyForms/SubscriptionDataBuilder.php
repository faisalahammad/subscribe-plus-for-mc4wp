<?php
/**
 * HappyForms subscription payload builder.
 *
 * @package SPMC4WP\Integrations\HappyForms
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\HappyForms;

/**
 * Builds MC4WP subscriber payloads from HappyForms submission data.
 */
final class SubscriptionDataBuilder {
	/**
	 * Build normalized MC4WP subscriber data from a HappyForms submission.
	 *
	 * @param array<string, mixed> $form       HappyForms form configuration.
	 * @param array<string, mixed> $submission Validated HappyForms submission values.
	 * @return array<string, string>
	 */
	public static function build( array $form, array $submission ): array {
		$email = self::resolve_email( $form, $submission );
		$parts = self::resolve_name_parts( $form, $submission );
		$name  = trim( implode( ' ', array_filter( $parts, 'strlen' ) ) );

		if ( '' === $name ) {
			$name  = self::resolve_name( $form, $submission, $email );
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
	 * Resolve the primary email field value.
	 *
	 * @param array<string, mixed> $form       HappyForms form configuration.
	 * @param array<string, mixed> $submission Validated HappyForms submission values.
	 * @return string
	 */
	private static function resolve_email( array $form, array $submission ): string {
		foreach ( $form['parts'] ?? array() as $part ) {
			if ( ! is_array( $part ) ) {
				continue;
			}

			$part_id = (string) ( $part['id'] ?? '' );
			if ( '' === $part_id ) {
				continue;
			}

			$value = self::normalize_scalar( $submission[ $part_id ] ?? '' );
			if ( '' === $value ) {
				continue;
			}

			$type  = strtolower( trim( (string) ( $part['type'] ?? '' ) ) );
			$label = strtolower( trim( (string) ( $part['label'] ?? '' ) ) );

			if ( 'email' === $type ) {
				return $value;
			}

			if ( false !== strpos( $part_id, 'email' ) || false !== strpos( $label, 'email' ) ) {
				return $value;
			}
		}

		foreach ( $submission as $value ) {
			$normalized = self::normalize_scalar( $value );
			if ( '' !== $normalized && \is_email( $normalized ) ) {
				return $normalized;
			}
		}

		return '';
	}

	/**
	 * Resolve explicit first and last name fields when present.
	 *
	 * @param array<string, mixed> $form       HappyForms form configuration.
	 * @param array<string, mixed> $submission Validated HappyForms submission values.
	 * @return array<string, string>
	 */
	private static function resolve_name_parts( array $form, array $submission ): array {
		$first_name = '';
		$last_name  = '';

		foreach ( $form['parts'] ?? array() as $part ) {
			if ( ! is_array( $part ) ) {
				continue;
			}

			$part_id = (string) ( $part['id'] ?? '' );
			if ( '' === $part_id ) {
				continue;
			}

			$value = self::normalize_scalar( $submission[ $part_id ] ?? '' );
			if ( '' === $value ) {
				continue;
			}

			$label = strtolower( trim( (string) ( $part['label'] ?? '' ) ) );

			if ( false !== strpos( $part_id, 'first' ) || false !== strpos( $label, 'first name' ) ) {
				$first_name = $value;
				continue;
			}

			if ( false !== strpos( $part_id, 'last' ) || false !== strpos( $label, 'last name' ) ) {
				$last_name = $value;
			}
		}

		return array(
			'first_name' => $first_name,
			'last_name'  => $last_name,
		);
	}

	/**
	 * Resolve a fallback display name from non-email name-like fields.
	 *
	 * @param array<string, mixed> $form       HappyForms form configuration.
	 * @param array<string, mixed> $submission Validated HappyForms submission values.
	 * @param string               $email      Resolved email.
	 * @return string
	 */
	private static function resolve_name( array $form, array $submission, string $email ): string {
		foreach ( $form['parts'] ?? array() as $part ) {
			if ( ! is_array( $part ) ) {
				continue;
			}

			$part_id = (string) ( $part['id'] ?? '' );
			if ( '' === $part_id ) {
				continue;
			}

			$value = self::normalize_scalar( $submission[ $part_id ] ?? '' );
			if ( '' === $value ) {
				continue;
			}

			$type  = strtolower( trim( (string) ( $part['type'] ?? '' ) ) );
			$label = strtolower( trim( (string) ( $part['label'] ?? '' ) ) );

			if ( 'email' === $type || false !== strpos( $part_id, 'email' ) || false !== strpos( $label, 'email' ) ) {
				continue;
			}

			if ( false !== strpos( $part_id, 'name' ) || false !== strpos( $label, 'name' ) ) {
				return $value;
			}
		}

		if ( '' !== $email ) {
			$local_part = strtok( $email, '@' );
			return false === $local_part ? '' : trim( (string) $local_part );
		}

		return '';
	}

	/**
	 * Convert a raw value into a scalar string.
	 *
	 * @param mixed $value Raw submitted value.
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
	 * Split a display name into first/last parts.
	 *
	 * @param string $name Display name.
	 * @return array<string, string>
	 */
	private static function split_name( string $name ): array {
		$name = trim( $name );

		if ( '' === $name ) {
			return array(
				'first_name' => '',
				'last_name'  => '',
			);
		}

		$parts = preg_split( '/\s+/', $name );

		if ( false === $parts || array() === $parts ) {
			return array(
				'first_name' => $name,
				'last_name'  => '',
			);
		}

		$first_name = (string) array_shift( $parts );
		$last_name  = trim( implode( ' ', $parts ) );

		return array(
			'first_name' => $first_name,
			'last_name'  => $last_name,
		);
	}
}
