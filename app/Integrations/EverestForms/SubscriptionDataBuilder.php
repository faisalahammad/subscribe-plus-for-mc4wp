<?php
/**
 * Everest Forms subscription payload builder.
 *
 * @package SPMC4WP\Integrations\EverestForms
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\EverestForms;

/**
 * Builds normalized subscriber payloads from Everest Forms submissions.
 */
final class SubscriptionDataBuilder {
	/**
	 * Build normalized MC4WP subscriber data from Everest fields.
	 *
	 * @param array<int|string, array<string, mixed>> $form_fields Normalized Everest form fields.
	 * @param array<string, mixed>                    $form_data   Everest form data.
	 * @return array<string, string>
	 */
	public static function build( array $form_fields, array $form_data ): array {
		unset( $form_data );

		$email = self::resolve_email( $form_fields );
		$parts = self::resolve_name_parts( $form_fields );
		$name  = trim( implode( ' ', array_filter( $parts, 'strlen' ) ) );

		if ( '' === $name ) {
			$name  = self::resolve_name( $form_fields, $email );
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
	 * Resolve the primary email value from the normalized field payload.
	 *
	 * @param array<int|string, array<string, mixed>> $form_fields Normalized Everest form fields.
	 * @return string
	 */
	private static function resolve_email( array $form_fields ): string {
		foreach ( $form_fields as $field ) {
			if ( 'email' !== (string) ( $field['type'] ?? '' ) ) {
				continue;
			}

			$value = trim( (string) ( $field['value'] ?? '' ) );
			if ( '' !== $value ) {
				return $value;
			}
		}

		foreach ( $form_fields as $field ) {
			$value = trim( (string) ( $field['value'] ?? '' ) );
			if ( '' !== $value && is_email( $value ) ) {
				return $value;
			}
		}

		return '';
	}

	/**
	 * Resolve explicit first and last name fields when they exist.
	 *
	 * @param array<int|string, array<string, mixed>> $form_fields Normalized Everest form fields.
	 * @return array<string, string>
	 */
	private static function resolve_name_parts( array $form_fields ): array {
		$first_name = '';
		$last_name  = '';

		foreach ( $form_fields as $field ) {
			$type     = (string) ( $field['type'] ?? '' );
			$meta_key = strtolower( trim( (string) ( $field['meta_key'] ?? '' ) ) );
			$value    = trim( (string) ( $field['value'] ?? '' ) );

			if ( '' === $value ) {
				continue;
			}

			if ( in_array( $type, array( 'first-name', 'name' ), true ) || in_array( $meta_key, array( 'first_name', 'fname', 'given_name' ), true ) ) {
				$first_name = $value;
				continue;
			}

			if ( 'last-name' === $type || in_array( $meta_key, array( 'last_name', 'lname', 'family_name', 'surname' ), true ) ) {
				$last_name = $value;
			}
		}

		return array(
			'first_name' => $first_name,
			'last_name'  => $last_name,
		);
	}

	/**
	 * Resolve a display name from text-like fields when explicit name parts are absent.
	 *
	 * @param array<int|string, array<string, mixed>> $form_fields Normalized Everest form fields.
	 * @param string                                  $email       Resolved email address.
	 * @return string
	 */
	private static function resolve_name( array $form_fields, string $email ): string {
		foreach ( $form_fields as $field ) {
			$type     = (string) ( $field['type'] ?? '' );
			$meta_key = strtolower( trim( (string) ( $field['meta_key'] ?? '' ) ) );
			$name     = strtolower( trim( (string) ( $field['name'] ?? '' ) ) );
			$value    = trim( (string) ( $field['value'] ?? '' ) );

			if ( '' === $value ) {
				continue;
			}

			if ( in_array( $type, array( 'text', 'name' ), true ) ) {
				if ( in_array( $meta_key, array( 'email', 'email_address', 'user_email' ), true ) ) {
					continue;
				}

				if ( false !== strpos( $meta_key, 'name' ) || false !== strpos( $name, 'name' ) ) {
					return $value;
				}
			}
		}

		if ( false !== strpos( $email, '@' ) ) {
			return (string) strstr( $email, '@', true );
		}

		return '';
	}

	/**
	 * Split a display name into first and last name segments.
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
