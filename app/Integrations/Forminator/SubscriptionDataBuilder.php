<?php
/**
 * Forminator subscription payload builder.
 *
 * @package SPMC4WP\Integrations\Forminator
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\Forminator;

/**
 * Builds MC4WP subscriber payloads from Forminator submission data.
 */
final class SubscriptionDataBuilder {
	/**
	 * Build normalized MC4WP subscriber data from Forminator form metadata.
	 *
	 * @param object                   $form             Forminator form model.
	 * @param array<int|string, mixed> $field_data_array Normalized Forminator field data.
	 * @return array<string, string>
	 */
	public static function build( object $form, array $field_data_array ): array {
		$field_map = self::normalize_field_data( $field_data_array );
		$meta_map  = self::get_form_field_map( $form );
		$email     = self::resolve_email( $meta_map, $field_map );
		$parts     = self::resolve_name_parts( $meta_map, $field_map );
		$name      = trim( implode( ' ', array_filter( $parts, 'strlen' ) ) );

		if ( '' === $name ) {
			$name  = self::resolve_name( $meta_map, $field_map, $email );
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
	 * Normalize Forminator field data into a name => value map.
	 *
	 * @param array<int|string, mixed> $field_data_array Raw field data.
	 * @return array<string, mixed>
	 */
	private static function normalize_field_data( array $field_data_array ): array {
		$normalized = array();

		foreach ( $field_data_array as $key => $field ) {
			if ( is_array( $field ) && isset( $field['name'] ) ) {
				$name = (string) $field['name'];
				if ( '' === $name ) {
					continue;
				}

				$normalized[ $name ] = $field['value'] ?? '';
				continue;
			}

			if ( is_string( $key ) ) {
				$normalized[ $key ] = $field;
			}
		}

		return $normalized;
	}

	/**
	 * Extract form field metadata keyed by element ID.
	 *
	 * @param object $form Forminator form model.
	 * @return array<string, array<string, string>>
	 */
	private static function get_form_field_map( object $form ): array {
		$fields = array();

		if ( method_exists( $form, 'get_fields' ) ) {
			$fields = $form->get_fields();
		} elseif ( method_exists( $form, 'get_real_fields' ) ) {
			$fields = $form->get_real_fields();
		} elseif ( method_exists( $form, 'getFieldLabel' ) ) {
			$fields = $form->getFieldLabel();
		}

		$mapped = array();

		foreach ( $fields as $field ) {
			$data = self::format_field_metadata( $field );
			if ( '' === $data['element_id'] ) {
				continue;
			}

			$mapped[ $data['element_id'] ] = $data;
		}

		return $mapped;
	}

	/**
	 * Normalize a field object/array into metadata.
	 *
	 * @param mixed $field Forminator field metadata.
	 * @return array<string, string>
	 */
	private static function format_field_metadata( $field ): array {
		if ( is_object( $field ) && method_exists( $field, 'to_formatted_array' ) ) {
			$field = $field->to_formatted_array();
		}

		if ( is_object( $field ) ) {
			$field = (array) $field;
		}

		if ( ! is_array( $field ) ) {
			return array(
				'element_id' => '',
				'type'       => '',
				'label'      => '',
			);
		}

		return array(
			'element_id' => trim( (string) ( $field['element_id'] ?? $field['key'] ?? '' ) ),
			'type'       => strtolower( trim( (string) ( $field['type'] ?? '' ) ) ),
			'label'      => trim( (string) ( $field['field_label'] ?? $field['label'] ?? $field['name'] ?? '' ) ),
		);
	}

	/**
	 * Resolve the primary email value from field metadata and saved values.
	 *
	 * @param array<string, array<string, string>> $meta_map  Field metadata.
	 * @param array<string, mixed>                 $field_map Saved field values.
	 * @return string
	 */
	private static function resolve_email( array $meta_map, array $field_map ): string {
		foreach ( $meta_map as $element_id => $field ) {
			$value = self::normalize_scalar( $field_map[ $element_id ] ?? '' );
			if ( '' === $value ) {
				continue;
			}

			if ( 'email' === $field['type'] ) {
				return $value;
			}

			$label = strtolower( $field['label'] );
			if ( false !== strpos( $element_id, 'email-' ) || false !== strpos( $label, 'email' ) ) {
				return $value;
			}
		}

		foreach ( $field_map as $value ) {
			$normalized = self::normalize_scalar( $value );
			if ( '' !== $normalized && \is_email( $normalized ) ) {
				return $normalized;
			}
		}

		return '';
	}

	/**
	 * Resolve explicit first and last name values when present.
	 *
	 * @param array<string, array<string, string>> $meta_map  Field metadata.
	 * @param array<string, mixed>                 $field_map Saved field values.
	 * @return array<string, string>
	 */
	private static function resolve_name_parts( array $meta_map, array $field_map ): array {
		$first_name = '';
		$last_name  = '';

		foreach ( $meta_map as $element_id => $field ) {
			$value = $field_map[ $element_id ] ?? '';

			if ( 'name' === $field['type'] && is_array( $value ) ) {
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

			$label = strtolower( $field['label'] );

			if ( false !== strpos( $element_id, 'first-name' ) || false !== strpos( $element_id, 'fname' ) || false !== strpos( $label, 'first name' ) ) {
				$first_name = $scalar;
				continue;
			}

			if ( false !== strpos( $element_id, 'last-name' ) || false !== strpos( $element_id, 'lname' ) || false !== strpos( $label, 'last name' ) ) {
				$last_name = $scalar;
			}
		}

		$first_name = '' !== $first_name ? $first_name : self::normalize_scalar( $field_map['first_name'] ?? '' );
		$last_name  = '' !== $last_name ? $last_name : self::normalize_scalar( $field_map['last_name'] ?? '' );

		return array(
			'first_name' => $first_name,
			'last_name'  => $last_name,
		);
	}

	/**
	 * Resolve a display name from name-like fields when explicit parts are absent.
	 *
	 * @param array<string, array<string, string>> $meta_map  Field metadata.
	 * @param array<string, mixed>                 $field_map Saved field values.
	 * @param string                               $email     Resolved email.
	 * @return string
	 */
	private static function resolve_name( array $meta_map, array $field_map, string $email ): string {
		foreach ( $meta_map as $element_id => $field ) {
			$value = $field_map[ $element_id ] ?? '';

			if ( 'name' === $field['type'] ) {
				$scalar = self::normalize_scalar( $value );
				if ( '' !== $scalar ) {
					return $scalar;
				}
			}

			$scalar = self::normalize_scalar( $value );
			if ( '' === $scalar ) {
				continue;
			}

			$label = strtolower( $field['label'] );
			if ( 'email' === $field['type'] || false !== strpos( $label, 'email' ) || false !== strpos( $element_id, 'email-' ) ) {
				continue;
			}

			if ( false !== strpos( $element_id, 'name-' ) || false !== strpos( $label, 'name' ) ) {
				return $scalar;
			}
		}

		$fallback = trim(
			implode(
				' ',
				array_filter(
					array(
						self::normalize_scalar( $field_map['first_name'] ?? '' ),
						self::normalize_scalar( $field_map['last_name'] ?? '' ),
					),
					'strlen'
				)
			)
		);

		if ( '' !== $fallback ) {
			return $fallback;
		}

		if ( false !== strpos( $email, '@' ) ) {
			return (string) strstr( $email, '@', true );
		}

		return '';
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
						if ( is_scalar( $item ) ) {
							return trim( (string) $item );
						}

						return '';
					},
					$value
				),
				'strlen'
			);

			return trim( implode( ' ', $value ) );
		}

		if ( ! is_scalar( $value ) ) {
			return '';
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
		$name = trim( $name );
		if ( '' === $name ) {
			return array(
				'first_name' => '',
				'last_name'  => '',
			);
		}

		$parts      = preg_split( '/\s+/', $name );
		$first_name = (string) array_shift( $parts );
		$last_name  = trim( implode( ' ', $parts ) );

		return array(
			'first_name' => $first_name,
			'last_name'  => $last_name,
		);
	}
}
