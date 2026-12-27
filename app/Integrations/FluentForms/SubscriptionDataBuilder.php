<?php
/**
 * Fluent Forms subscription payload builder.
 *
 * @package SPMC4WP\Integrations\FluentForms
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\FluentForms;

defined( 'ABSPATH' ) || exit;

/**
 * Builds normalized subscriber payloads from Fluent Forms submissions.
 */
final class SubscriptionDataBuilder {
	/**
	 * Build normalized MC4WP data from a Fluent Forms submission.
	 *
	 * @param object               $form      Fluent Forms form object.
	 * @param array<string, mixed> $form_data Submitted form data.
	 * @return array<string, string>
	 */
	public static function build( object $form, array $form_data ): array {
		$email = self::resolve_email( $form, $form_data );
		$name  = self::resolve_name( $form, $form_data );
		$parts = self::split_name( $name );

		return array(
			'EMAIL' => $email,
			'NAME'  => $name,
			'FNAME' => $parts['first_name'],
			'LNAME' => $parts['last_name'],
		);
	}

	/**
	 * Resolve the primary email field from the form schema.
	 *
	 * @param object               $form      Fluent Forms form object.
	 * @param array<string, mixed> $form_data Submitted form data.
	 * @return string
	 */
	private static function resolve_email( object $form, array $form_data ): string {
		foreach ( self::get_fields( $form ) as $field ) {
			if ( 'input_email' !== (string) ( $field['element'] ?? '' ) ) {
				continue;
			}

			$name = (string) ( $field['attributes']['name'] ?? '' );
			if ( '' !== $name && isset( $form_data[ $name ] ) ) {
				return trim( (string) $form_data[ $name ] );
			}
		}

		foreach ( array( 'email', 'email_address', 'user_email' ) as $fallback_key ) {
			if ( isset( $form_data[ $fallback_key ] ) ) {
				return trim( (string) $form_data[ $fallback_key ] );
			}
		}

		return '';
	}

	/**
	 * Resolve subscriber name information from grouped or flat fields.
	 *
	 * @param object               $form      Fluent Forms form object.
	 * @param array<string, mixed> $form_data Submitted form data.
	 * @return string
	 */
	private static function resolve_name( object $form, array $form_data ): string {
		$parts = self::resolve_name_parts( $form, $form_data );

		return trim( implode( ' ', array_filter( $parts, 'strlen' ) ) );
	}

	/**
	 * Resolve first and last name parts.
	 *
	 * @param object               $form      Fluent Forms form object.
	 * @param array<string, mixed> $form_data Submitted form data.
	 * @return array<string, string>
	 */
	private static function resolve_name_parts( object $form, array $form_data ): array {
		foreach ( self::get_fields( $form ) as $field ) {
			if ( 'input_name' !== (string) ( $field['element'] ?? '' ) ) {
				continue;
			}

			$group_name = (string) ( $field['attributes']['name'] ?? '' );
			$group_data = isset( $form_data[ $group_name ] ) && is_array( $form_data[ $group_name ] ) ? $form_data[ $group_name ] : array();
			$sub_fields = isset( $field['fields'] ) && is_array( $field['fields'] ) ? $field['fields'] : array();

			$first_name = '';
			$last_name  = '';

			foreach ( $sub_fields as $key => $sub_field ) {
				if ( isset( $sub_field['settings']['visible'] ) && ! $sub_field['settings']['visible'] ) {
					continue;
				}

				$sub_name = (string) ( $sub_field['attributes']['name'] ?? $key );
				$value    = '';

				if ( isset( $group_data[ $sub_name ] ) ) {
					$value = trim( (string) $group_data[ $sub_name ] );
				} elseif ( isset( $form_data[ $sub_name ] ) ) {
					$value = trim( (string) $form_data[ $sub_name ] );
				}

				if ( 'first_name' === $sub_name && '' !== $value ) {
					$first_name = $value;
				}

				if ( 'last_name' === $sub_name && '' !== $value ) {
					$last_name = $value;
				}
			}

			if ( '' !== $first_name || '' !== $last_name ) {
				return array(
					'first_name' => $first_name,
					'last_name'  => $last_name,
				);
			}
		}

		return array(
			'first_name' => trim( (string) ( $form_data['first_name'] ?? '' ) ),
			'last_name'  => trim( (string) ( $form_data['last_name'] ?? '' ) ),
		);
	}

	/**
	 * Return the Fluent Forms field definitions, including those inside columns.
	 *
	 * @param object $form Fluent Forms form object.
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_fields( object $form ): array {
		if ( isset( $form->fields['fields'] ) && is_array( $form->fields['fields'] ) ) {
			return self::flatten_fields( $form->fields['fields'] );
		}

		$form_fields = $form->form_fields ?? null;
		if ( is_string( $form_fields ) && '' !== $form_fields ) {
			$decoded = json_decode( $form_fields, true );
			$fields  = $decoded['fields'] ?? array();

			return is_array( $fields ) ? self::flatten_fields( $fields ) : array();
		}

		return array();
	}

	/**
	 * Replace column containers with the fields they hold.
	 *
	 * @param array<int, array<string, mixed>> $fields Field definitions.
	 * @return array<int, array<string, mixed>>
	 */
	private static function flatten_fields( array $fields ): array {
		$flat = array();

		foreach ( $fields as $field ) {
			if ( ! isset( $field['columns'] ) || ! is_array( $field['columns'] ) ) {
				$flat[] = $field;
				continue;
			}

			foreach ( $field['columns'] as $column ) {
				$flat = array_merge( $flat, self::flatten_fields( (array) ( $column['fields'] ?? array() ) ) );
			}
		}

		return $flat;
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
