<?php
/**
 * Formidable subscription payload builder.
 *
 * @package SPMC4WP\Integrations\Formidable
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\Formidable;

/**
 * Builds MC4WP subscriber payloads from saved Formidable entries.
 */
final class SubscriptionDataBuilder {
	/**
	 * Build normalized MC4WP subscriber data from a saved Formidable entry.
	 *
	 * @param array<int, object> $fields Formidable fields for the submitted form.
	 * @param object             $entry  Saved Formidable entry object.
	 * @return array<string, string>
	 */
	public static function build( array $fields, object $entry ): array {
		$email = self::resolve_email( $fields, $entry );
		$parts = self::resolve_name_parts( $fields, $entry );
		$name  = trim( implode( ' ', array_filter( $parts, 'strlen' ) ) );

		if ( '' === $name ) {
			$name  = self::resolve_name( $fields, $entry, $email );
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
	 * Resolve the primary email value from the submitted form fields.
	 *
	 * @param array<int, object> $fields Formidable fields.
	 * @param object             $entry  Saved Formidable entry object.
	 * @return string
	 */
	private static function resolve_email( array $fields, object $entry ): string {
		foreach ( $fields as $field ) {
			if ( 'email' !== (string) ( $field->type ?? '' ) ) {
				continue;
			}

			$value = self::normalize_scalar( self::get_field_value( $field, $entry ) );
			if ( '' !== $value ) {
				return $value;
			}
		}

		foreach ( $fields as $field ) {
			$value = self::normalize_scalar( self::get_field_value( $field, $entry ) );
			if ( '' !== $value && \is_email( $value ) ) {
				return $value;
			}
		}

		return '';
	}

	/**
	 * Resolve explicit first and last name values when present.
	 *
	 * @param array<int, object> $fields Formidable fields.
	 * @param object             $entry  Saved Formidable entry object.
	 * @return array<string, string>
	 */
	private static function resolve_name_parts( array $fields, object $entry ): array {
		$first_name = '';
		$last_name  = '';

		foreach ( $fields as $field ) {
			$type      = strtolower( trim( (string) ( $field->type ?? '' ) ) );
			$field_key = strtolower( trim( (string) ( $field->field_key ?? '' ) ) );
			$label     = strtolower( trim( (string) ( $field->name ?? '' ) ) );
			$value     = self::get_field_value( $field, $entry );

			if ( 'name' === $type && is_array( $value ) ) {
				$first_name = self::normalize_scalar( $value['first_name'] ?? $value['first'] ?? $value['given'] ?? '' );
				$last_name  = self::normalize_scalar( $value['last_name'] ?? $value['last'] ?? $value['family'] ?? '' );

				if ( '' !== $first_name || '' !== $last_name ) {
					return array(
						'first_name' => $first_name,
						'last_name'  => $last_name,
					);
				}
			}

			$scalar = self::normalize_scalar( $value );
			if ( '' === $scalar ) {
				continue;
			}

			if ( in_array( $field_key, array( 'first_name', 'fname', 'given_name' ), true ) || false !== strpos( $label, 'first name' ) ) {
				$first_name = $scalar;
				continue;
			}

			if ( in_array( $field_key, array( 'last_name', 'lname', 'family_name', 'surname' ), true ) || false !== strpos( $label, 'last name' ) ) {
				$last_name = $scalar;
			}
		}

		return array(
			'first_name' => $first_name,
			'last_name'  => $last_name,
		);
	}

	/**
	 * Resolve a display name from name-like fields when explicit name parts are absent.
	 *
	 * @param array<int, object> $fields Formidable fields.
	 * @param object             $entry  Saved Formidable entry object.
	 * @param string             $email  Resolved email value.
	 * @return string
	 */
	private static function resolve_name( array $fields, object $entry, string $email ): string {
		foreach ( $fields as $field ) {
			$type      = strtolower( trim( (string) ( $field->type ?? '' ) ) );
			$field_key = strtolower( trim( (string) ( $field->field_key ?? '' ) ) );
			$label     = strtolower( trim( (string) ( $field->name ?? '' ) ) );
			$value     = self::get_field_value( $field, $entry );

			if ( 'name' === $type && is_array( $value ) ) {
				$name = trim(
					implode(
						' ',
						array_filter(
							array(
								self::normalize_scalar( $value['first_name'] ?? $value['first'] ?? '' ),
								self::normalize_scalar( $value['last_name'] ?? $value['last'] ?? '' ),
							),
							'strlen'
						)
					)
				);

				if ( '' !== $name ) {
					return $name;
				}
			}

			$scalar = self::normalize_scalar( $value );
			if ( '' === $scalar ) {
				continue;
			}

			if ( 'email' === $type || false !== strpos( $field_key, 'email' ) || false !== strpos( $label, 'email' ) ) {
				continue;
			}

			if ( false !== strpos( $field_key, 'name' ) || false !== strpos( $label, 'name' ) ) {
				return $scalar;
			}
		}

		if ( false !== strpos( $email, '@' ) ) {
			return (string) strstr( $email, '@', true );
		}

		return '';
	}

	/**
	 * Get a field value from the saved Formidable entry.
	 *
	 * @param object $field Formidable field object.
	 * @param object $entry Saved Formidable entry object.
	 * @return mixed
	 */
	private static function get_field_value( object $field, object $entry ) {
		$field_key = (string) ( $field->field_key ?? '' );
		$field_id  = $field->id ?? 0;

		if ( '' !== $field_key ) {
			return \FrmEntryMeta::get_entry_meta_by_field( $entry, $field_key );
		}

		return \FrmEntryMeta::get_entry_meta_by_field( $entry, $field_id );
	}

	/**
	 * Normalize a mixed value into a single string when possible.
	 *
	 * @param mixed $value Field value.
	 * @return string
	 */
	private static function normalize_scalar( $value ): string {
		if ( is_array( $value ) ) {
			$value = array_filter(
				array_map(
					static function ( $item ): string {
						return trim( (string) $item );
					},
					$value
				),
				'strlen'
			);

			return trim( implode( ' ', $value ) );
		}

		return trim( (string) $value );
	}

	/**
	 * Split a display name into first and last names.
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
