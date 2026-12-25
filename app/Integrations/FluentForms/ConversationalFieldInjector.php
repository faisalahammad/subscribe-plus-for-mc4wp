<?php
/**
 * Fluent Forms conversational checkbox injector.
 *
 * @package SPMC4WP\Integrations\FluentForms
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\FluentForms;

/**
 * Appends a conversational opt-in field to Fluent Forms schemas.
 */
final class ConversationalFieldInjector {
	/**
	 * Append an opt-in checkbox field to a Fluent Forms conversational schema.
	 *
	 * @param object $form          Fluent Forms form object.
	 * @param string $field_name    Checkbox field name.
	 * @param string $label         Checkbox label.
	 * @param bool   $prechecked    Whether the checkbox should default to checked.
	 * @return object
	 */
	public static function inject( object $form, string $field_name, string $label, bool $prechecked = false ): object {
		if ( ! isset( $form->fields['fields'] ) || ! is_array( $form->fields['fields'] ) ) {
			return $form;
		}

		foreach ( $form->fields['fields'] as $field ) {
			if ( (string) ( $field['attributes']['name'] ?? '' ) === $field_name ) {
				return $form;
			}
		}

		$form->fields['fields'][] = array(
			'element'        => 'input_checkbox',
			'attributes'     => array(
				'type'  => 'checkbox',
				'name'  => $field_name,
				'value' => $prechecked ? array( '1' ) : array(),
			),
			'settings'       => array(
				'container_class'    => 'spmc4wp-fluent-forms-optin',
				'label'              => $label,
				'admin_field_label'  => 'Subscribe Plus Opt-in',
				'label_placement'    => '',
				'help_message'       => '',
				'validation_rules'   => array(
					'required' => array(
						'value'   => false,
						'message' => '',
					),
				),
				'conditional_logics' => array(),
				'advanced_options'   => array(
					array(
						'label'      => $label,
						'value'      => '1',
						'calc_value' => '',
						'image'      => '',
					),
				),
			),
			'editor_options' => array(
				'title'    => 'Check Box',
				'template' => 'inputCheckbox',
			),
			'uniqElKey'      => 'spmc4wp_fluent_forms_optin',
		);

		return $form;
	}
}
