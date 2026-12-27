<?php
/**
 * WS Form Mailchimp field registration.
 *
 * @package SPMC4WP\Integrations\WsForm
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\WsForm;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the builder-visible Mailchimp opt-in field.
 */
final class FieldRegistrar {
	/**
	 * Register WS Form config filters.
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'wsf_config_field_types', array( $this, 'register_field_type' ) );
		add_filter( 'wsf_config_meta_keys', array( $this, 'register_meta_keys' ), 10, 2 );
	}

	/**
	 * Register the Mailchimp field type in the choice group.
	 *
	 * @param array<string, mixed> $field_types Current WS Form field types.
	 * @return array<string, mixed>
	 */
	public function register_field_type( array $field_types ): array {
		if ( isset( $field_types['choice']['types'][ Definition::FIELD_TYPE ] ) ) {
			return $field_types;
		}

		$checkbox_type = $field_types['choice']['types']['checkbox'] ?? array();

		$field_types['choice']['types'][ Definition::FIELD_TYPE ] = array_replace_recursive(
			$checkbox_type,
			array(
				'label'         => __( 'Mailchimp Opt-in', 'subscribe-plus-for-mc4wp' ),
				'description'   => __( 'A Mailchimp newsletter consent checkbox that behaves like a native WS Form field.', 'subscribe-plus-for-mc4wp' ),
				'label_default' => __( 'Mailchimp Opt-in', 'subscribe-plus-for-mc4wp' ),
				'icon'          => 'checkbox',
				'pro_required'  => false,
				'keyword'       => __( 'mailchimp newsletter opt-in subscribe', 'subscribe-plus-for-mc4wp' ),
				'data_source'   => array(
					'type' => 'data_grid',
					'id'   => Definition::GRID_META_KEY,
				),
			)
		);

		// The native tabs stay as they are; only the grid differs. Assigned whole: a recursive merge would add a second grid.
		$field_types['choice']['types'][ Definition::FIELD_TYPE ]['fieldsets']['checkboxes']['meta_keys'] = array( Definition::GRID_META_KEY );

		return $field_types;
	}

	/**
	 * Register the custom data grid used by the Mailchimp opt-in field.
	 *
	 * @param array<string, mixed> $meta_keys Existing meta keys.
	 * @param int                  $form_id   Form ID.
	 * @return array<string, mixed>
	 */
	public function register_meta_keys( array $meta_keys, int $form_id = 0 ): array {
		unset( $form_id );

		if ( isset( $meta_keys[ Definition::GRID_META_KEY ] ) ) {
			return $meta_keys;
		}

		$checkbox_grid = $meta_keys['data_grid_checkbox'] ?? array();

		$meta_keys[ Definition::GRID_META_KEY ]          = $checkbox_grid;
		$meta_keys[ Definition::GRID_META_KEY ]['label'] = __( 'Mailchimp Opt-in', 'subscribe-plus-for-mc4wp' );

		// Assigned whole: a recursive merge would keep the checkbox field's "Checkbox 2" and "Checkbox 3" rows.
		$meta_keys[ Definition::GRID_META_KEY ]['default'] = array(
			'rows_per_page' => 10,
			'group_index'   => 0,
			'default'       => array(),
			'columns'       => array(
				array(
					'id'    => 0,
					'label' => __( 'Label', 'subscribe-plus-for-mc4wp' ),
				),
			),
			'groups'        => array(
				array(
					'label'        => __( 'Mailchimp', 'subscribe-plus-for-mc4wp' ),
					'page'         => 0,
					'disabled'     => '',
					'mask_group'   => '',
					'label_render' => 'on',
					'rows'         => array(
						array(
							'id'   => 1,
							'data' => array( __( 'Sign me up for the newsletter!', 'subscribe-plus-for-mc4wp' ) ),
						),
					),
				),
			),
		);

		return $meta_keys;
	}
}
