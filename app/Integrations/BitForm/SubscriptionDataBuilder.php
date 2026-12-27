<?php
/**
 * Bit Form subscription payload builder.
 *
 * @package SPMC4WP\Integrations\BitForm
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\BitForm;

defined( 'ABSPATH' ) || exit;

/**
 * Builds normalized subscriber payloads from Bit Form entries.
 */
final class SubscriptionDataBuilder {
	/**
	 * Build a normalised MC4WP payload from a Bit Form submission.
	 *
	 * The $form_instance is the FormManager object passed by the
	 * bitform_after_save_entry_success action. Its getFieldLabel() method
	 * returns a map of field key => ['type' => ..., 'label' => ..., ...].
	 * We use it to locate the email and name fields by field TYPE, not by
	 * positional key, because Bit Form generates opaque keys like "b-1-1".
	 *
	 * @param object               $form_instance  Bit Form FormManager instance.
	 * @param array<string, mixed> $submitted_data Submitted entry values keyed by field key.
	 * @return array<string, string>
	 */
	public static function build( object $form_instance, array $submitted_data ): array {
		$field_labels = self::get_field_labels( $form_instance );

		$email = self::resolve_email( $field_labels, $submitted_data );
		$parts = self::resolve_name_parts( $field_labels, $submitted_data );
		$name  = trim( implode( ' ', array_filter( $parts, 'strlen' ) ) );

		if ( '' === $name ) {
			$name  = self::resolve_name( $field_labels, $submitted_data );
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
	 * Fetch field metadata from the Bit Form FormManager instance.
	 *
	 * Falls back to an empty array when the method is absent (e.g. in tests
	 * using a plain stdClass stub).
	 *
	 * @param object $form_instance Bit Form FormManager instance.
	 * @return array<string, array<string, mixed>>
	 */
	private static function get_field_labels( object $form_instance ): array {
		if ( ! method_exists( $form_instance, 'getFieldLabel' ) ) {
			return array();
		}

		$labels = $form_instance->getFieldLabel();
		if ( ! is_array( $labels ) ) {
			return array();
		}

		// Try to enrich with raw field data (e.g. autocomplete attributes).
		if ( method_exists( $form_instance, 'getFormContent' ) ) {
			$content = $form_instance->getFormContent();
			if ( ! empty( $content->fields ) ) {
				foreach ( $labels as &$meta ) {
					$key = (string) ( $meta['key'] ?? '' );
					if ( '' !== $key && isset( $content->fields->{$key} ) ) {
						$raw_field = $content->fields->{$key};
						if ( isset( $raw_field->ac ) ) {
							$meta['autocomplete'] = (string) $raw_field->ac;
						}
					}
				}
					unset( $meta ); // Break the foreach-by-reference binding.
			}
		}

		return $labels;
	}

	/**
	 * Resolve the primary e-mail address.
	 *
	 * Bit Form's getFieldLabel() returns a numerically-indexed array where each
	 * element is a map containing the field's actual key under 'key', its type
	 * under 'type', and its label under 'name'. The submitted-data array is keyed
	 * by those actual field keys (e.g. 'b-1-1'), NOT by the numeric index.
	 *
	 * Strategy:
	 * 1. Iterate field metadata to find the first field whose type is 'email',
	 *    using $meta['key'] to look up the submitted value.
	 * 2. Fall back to iterating submitted data values looking for a valid address.
	 *
	 * @param array<int|string, array<string, mixed>> $field_labels Numerically-indexed field metadata from getFieldLabel().
	 * @param array<string, mixed>                    $submitted    Submitted entry values keyed by Bit Form field key.
	 * @return string
	 */
	private static function resolve_email( array $field_labels, array $submitted ): string {
		// Primary: use field type metadata to find an email field.
		// $meta['key'] holds the actual Bit Form field key (e.g. 'b-1-1').
		foreach ( $field_labels as $meta ) {
			if ( 'email' !== (string) ( $meta['type'] ?? '' ) ) {
				continue;
			}

			$field_key = (string) ( $meta['key'] ?? '' );
			$value     = '' !== $field_key && isset( $submitted[ $field_key ] ) ? trim( (string) $submitted[ $field_key ] ) : '';
			if ( '' !== $value ) {
				return $value;
			}
		}

		// Fallback: scan submitted values for anything that looks like an email.
		foreach ( $submitted as $value ) {
			if ( is_string( $value ) && is_email( $value ) ) {
				return trim( $value );
			}
		}

		return '';
	}

	/**
	 * Resolve separate first and last name fields by label or autocomplete.
	 *
	 * Bit Form has no first/last name field type, only text fields with a label.
	 *
	 * @param array<int|string, array<string, mixed>> $field_labels Field metadata from getFieldLabel().
	 * @param array<string, mixed>                    $submitted    Submitted entry values keyed by Bit Form field key.
	 * @return array<string, string>
	 */
	private static function resolve_name_parts( array $field_labels, array $submitted ): array {
		$parts = array(
			'first_name' => '',
			'last_name'  => '',
		);

		foreach ( $field_labels as $meta ) {
			$value = $submitted[ (string) ( $meta['key'] ?? '' ) ] ?? '';
			if ( ! is_string( $value ) || '' === trim( $value ) ) {
				continue;
			}

			$label        = strtolower( (string) ( $meta['name'] ?? '' ) );
			$autocomplete = strtolower( (string) ( $meta['autocomplete'] ?? '' ) );

			if ( '' === $parts['first_name'] && ( 'given-name' === $autocomplete || false !== strpos( $label, 'first name' ) ) ) {
				$parts['first_name'] = trim( $value );
			} elseif ( '' === $parts['last_name'] && ( 'family-name' === $autocomplete || false !== strpos( $label, 'last name' ) ) ) {
				$parts['last_name'] = trim( $value );
			}
		}

		return $parts;
	}

	/**
	 * Resolve subscriber display name.
	 *
	 * Bit Form's getFieldLabel() returns a numerically-indexed array where each
	 * element contains 'key' (the actual field key used in submitted data),
	 * 'type', and 'name' (the label). We must use $meta['key'] — NOT the loop
	 * index — when reading from $submitted.
	 *
	 * Strategy (in order):
	 * 1. Find a field whose type is 'name' or 'autocomplete' in field metadata
	 *    and use its submitted value.
	 * 2. Fall back to flat 'first_name' and 'last_name' keys in submitted data.
	 *
	 * @param array<int|string, array<string, mixed>> $field_labels Numerically-indexed field metadata from getFieldLabel().
	 * @param array<string, mixed>                    $submitted    Submitted entry values keyed by Bit Form field key.
	 * @return string
	 */
	private static function resolve_name( array $field_labels, array $submitted ): string {
		// Primary: find a dedicated name or autocomplete field.
		// Bit Form handles 'name' input via a specific type, but users can also
		// use a standard text input with the HTML autocomplete="name" attribute.
		foreach ( $field_labels as $meta ) {
			$type         = (string) ( $meta['type'] ?? '' );
			$autocomplete = strtolower( (string) ( $meta['autocomplete'] ?? '' ) );

			if ( 'name' !== $type && 'name' !== $autocomplete ) {
				continue;
			}

			// $meta['key'] is the actual Bit Form field key (e.g. 'b-1-2').
			$field_key = (string) ( $meta['key'] ?? '' );
			$value     = '' !== $field_key && isset( $submitted[ $field_key ] ) ? trim( (string) $submitted[ $field_key ] ) : '';
			if ( '' !== $value ) {
				return $value;
			}
		}

		// Fallback: flat first_name / last_name keys (common in simpler forms).
		$first = trim( (string) ( $submitted['first_name'] ?? '' ) );
		$last  = trim( (string) ( $submitted['last_name'] ?? '' ) );
		$flat  = trim( $first . ' ' . $last );
		if ( '' !== $flat ) {
			return $flat;
		}

		return '';
	}

	/**
	 * Split a display name into first / last components.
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
