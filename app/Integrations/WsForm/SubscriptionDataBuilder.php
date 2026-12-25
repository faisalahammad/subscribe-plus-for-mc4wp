<?php
/**
 * WS Form subscription payload builder.
 *
 * @package SPMC4WP\Integrations\WsForm
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\WsForm;

/**
 * Builds MC4WP subscriber payloads from WS Form submissions.
 */
final class SubscriptionDataBuilder {
	/**
	 * Build normalized MC4WP subscriber data from a WS Form submit object.
	 *
	 * @param object               $submit WS Form submit object.
	 * @param array<string, mixed> $config Optional action config.
	 * @return array<string, string>
	 */
	public static function build( object $submit, array $config = array() ): array {
		$mapped = self::resolve_mapped_fields( $submit, $config['field_mapping_rows'] ?? array() );

		$email = self::normalize_scalar( self::get_submit_field_value( $submit, (int) ( $config['email_field_id'] ?? 0 ) ) );
		if ( '' === $email ) {
			$email = self::normalize_scalar( $mapped['EMAIL'] ?? '' );
		}
		if ( '' === $email ) {
			$email = self::normalize_scalar( self::find_field_value( $submit, 'email' ) );
		}

		$first = self::normalize_scalar( $mapped['FNAME'] ?? self::find_field_value( $submit, 'first_name' ) );
		$last  = self::normalize_scalar( $mapped['LNAME'] ?? self::find_field_value( $submit, 'last_name' ) );
		$name  = self::normalize_scalar( $mapped['NAME'] ?? '' );

		if ( '' === $name ) {
			$name = trim( implode( ' ', array_filter( array( $first, $last ), 'strlen' ) ) );
		}

		if ( '' === $name ) {
			$name = self::resolve_full_name( $submit );
		}

		if ( '' === $name && '' !== $email ) {
			$local = strtok( $email, '@' );
			$name  = false === $local ? '' : trim( (string) $local );
		}

		if ( '' === $first && '' === $last ) {
			$parts = self::split_name( $name );
			$first = $parts['first_name'];
			$last  = $parts['last_name'];
		}

		return array_merge(
			$mapped,
			array(
				'EMAIL' => $email,
				'NAME'  => $name,
				'FNAME' => $first,
				'LNAME' => $last,
			)
		);
	}

	/**
	 * Get a submitted field value by WS Form field ID.
	 *
	 * @param object $submit   WS Form submit object.
	 * @param int    $field_id WS Form field ID.
	 * @return mixed
	 */
	public static function get_submit_field_value( object $submit, int $field_id ) {
		if ( $field_id <= 0 ) {
			return '';
		}

		$submit_field = 'field_' . $field_id;

		if ( class_exists( '\WS_Form_Action' ) && method_exists( '\WS_Form_Action', 'get_submit_value' ) ) {
			return \WS_Form_Action::get_submit_value( $submit, $submit_field, '' );
		}

		$meta = self::get_submit_meta( $submit );
		if ( ! isset( $meta[ $submit_field ] ) ) {
			return '';
		}

		$value = $meta[ $submit_field ];

		if ( is_array( $value ) ) {
			return $value['value'] ?? '';
		}

		return $value;
	}

	/**
	 * Resolve a value using WS Form's helper when available.
	 *
	 * @param object $submit     WS Form submit object.
	 * @param string $field_type Requested semantic field type.
	 * @return mixed
	 */
	private static function find_field_value( object $submit, string $field_type ) {
		if ( method_exists( $submit, 'find_field_value' ) ) {
			return $submit->find_field_value( $field_type );
		}

		return false;
	}

	/**
	 * Resolve explicit Mailchimp merge field mappings from the action config.
	 *
	 * @param object                           $submit             WS Form submit object.
	 * @param array<int, array<string, mixed>> $field_mapping_rows Mapping rows.
	 * @return array<string, string>
	 */
	private static function resolve_mapped_fields( object $submit, array $field_mapping_rows ): array {
		$mapped = array();

		foreach ( $field_mapping_rows as $row ) {
			$tag = strtoupper( trim( (string) ( $row['spmc4wp_mailchimp_merge_tag'] ?? '' ) ) );
			if ( '' === $tag ) {
				continue;
			}

			$field_id = (int) ( $row['ws_form_field'] ?? 0 );
			if ( $field_id <= 0 ) {
				continue;
			}

			$value = self::normalize_scalar( self::get_submit_field_value( $submit, $field_id ) );
			if ( '' === $value ) {
				continue;
			}

			$mapped[ $tag ] = $value;
		}

		return $mapped;
	}

	/**
	 * Resolve a fallback display name from full-name or generic text fields.
	 *
	 * @param object $submit WS Form submit object.
	 * @return string
	 */
	private static function resolve_full_name( object $submit ): string {
		$fields = self::get_fields( $submit );
		$meta   = self::get_submit_meta( $submit );

		foreach ( $fields as $field ) {
			$field_id = (int) ( $field['id'] ?? 0 );
			if ( 0 === $field_id ) {
				continue;
			}

			$type = strtolower( trim( (string) ( $field['type'] ?? '' ) ) );
			if ( ! in_array( $type, array( 'text', 'textarea' ), true ) ) {
				continue;
			}

			$label = strtolower( trim( (string) ( $field['label'] ?? '' ) ) );
			if ( false === strpos( $label, 'name' ) ) {
				continue;
			}

			$value = self::normalize_scalar( $meta[ 'field_' . $field_id ]['value'] ?? '' );
			if ( '' !== $value ) {
				return $value;
			}
		}

		return '';
	}

	/**
	 * Extract flattened form field metadata from the submit object.
	 *
	 * @param object $submit WS Form submit object.
	 * @return array<int, array<string, mixed>>
	 */
	private static function get_fields( object $submit ): array {
		$form_object = $submit->form_object ?? null;
		if ( ! is_object( $form_object ) || ! isset( $form_object->groups ) || ! is_array( $form_object->groups ) ) {
			return array();
		}

		$fields = array();

		foreach ( $form_object->groups as $group ) {
			if ( ! is_object( $group ) || ! isset( $group->sections ) || ! is_array( $group->sections ) ) {
				continue;
			}

			foreach ( $group->sections as $section ) {
				if ( ! is_object( $section ) || ! isset( $section->fields ) || ! is_array( $section->fields ) ) {
					continue;
				}

				foreach ( $section->fields as $field ) {
					if ( ! is_object( $field ) ) {
						continue;
					}

					$fields[] = array(
						'id'    => $field->id ?? 0,
						'type'  => $field->type ?? '',
						'label' => $field->label ?? '',
					);
				}
			}
		}

		return $fields;
	}

	/**
	 * Return normalized submission meta.
	 *
	 * @param object $submit WS Form submit object.
	 * @return array<string, mixed>
	 */
	private static function get_submit_meta( object $submit ): array {
		$meta = $submit->meta ?? array();

		return is_array( $meta ) ? $meta : array();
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
	 * Split a display name into first and last components.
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
