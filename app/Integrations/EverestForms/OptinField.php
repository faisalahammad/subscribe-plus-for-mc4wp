<?php
/**
 * Mailchimp field for the Everest Forms builder.
 *
 * @package SPMC4WP\Integrations\EverestForms
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\EverestForms;

defined( 'ABSPATH' ) || exit;

use SPMC4WP\Integrations\FieldDefaults;

/**
 * Adds an opt-in checkbox with its own Mailchimp settings.
 */
final class OptinField extends \EVF_Form_Fields {
	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->name     = 'Mailchimp';
		$this->type     = 'spmc4wp-optin';
		$this->icon     = 'evf-icon evf-icon-checkbox';
		$this->order    = 160;
		$this->group    = 'advanced';
		$this->settings = array(
			'basic-options'    => array(
				'field_options' => array(
					'label',
					'spmc4wp_list',
					'spmc4wp_double_optin',
					'spmc4wp_precheck',
					'description',
					'required',
					'required_field_message_setting',
					'required_field_message',
				),
			),
			'advanced-options' => array(
				'field_options' => array(
					'meta',
					'css',
				),
			),
		);

		parent::__construct();
	}

	/**
	 * Register the hooks of this field.
	 *
	 * @return void
	 */
	public function init_hooks() {
		add_filter( 'everest_forms_field_new_default', array( $this, 'set_new_field_defaults' ) );
		add_filter( 'everest_forms_field_properties_' . $this->type, array( $this, 'hide_field_label' ) );
	}

	/**
	 * Start a new field with a useful label and the first Mailchimp list.
	 *
	 * @param array<string, mixed> $field New field.
	 * @return array<string, mixed>
	 */
	public function set_new_field_defaults( $field ) {
		if ( ( $field['type'] ?? '' ) === $this->type ) {
			$field['label']        = FieldDefaults::label();
			$field['spmc4wp_list'] = FieldDefaults::default_list();
		}

		return $field;
	}

	/**
	 * Hide the label above the field, because it is shown next to the checkbox.
	 *
	 * @param array<string, mixed> $properties Field properties.
	 * @return array<string, mixed>
	 */
	public function hide_field_label( $properties ) {
		$properties['label']['disabled'] = true;

		return $properties;
	}

	/**
	 * Mailchimp list option.
	 *
	 * @param array<string, mixed> $field Field data.
	 * @return void
	 */
	public function spmc4wp_list( $field ): void {
		$this->select_option(
			$field,
			'spmc4wp_list',
			__( 'Mailchimp list', 'subscribe-plus-for-mc4wp' ),
			__( 'People who tick this field are added to this list.', 'subscribe-plus-for-mc4wp' ),
			array( '' => __( 'Select a list', 'subscribe-plus-for-mc4wp' ) ) + FieldDefaults::lists(),
			''
		);
	}

	/**
	 * Double opt-in option.
	 *
	 * @param array<string, mixed> $field Field data.
	 * @return void
	 */
	public function spmc4wp_double_optin( $field ): void {
		$this->select_option(
			$field,
			'spmc4wp_double_optin',
			__( 'Double opt-in', 'subscribe-plus-for-mc4wp' ),
			__( 'Ask people to confirm their email address before they are subscribed (recommended).', 'subscribe-plus-for-mc4wp' ),
			array(
				'1' => __( 'Yes', 'subscribe-plus-for-mc4wp' ),
				'0' => __( 'No', 'subscribe-plus-for-mc4wp' ),
			),
			'1'
		);
	}

	/**
	 * Pre-check option.
	 *
	 * @param array<string, mixed> $field Field data.
	 * @return void
	 */
	public function spmc4wp_precheck( $field ): void {
		$this->select_option(
			$field,
			'spmc4wp_precheck',
			__( 'Pre-check the checkbox', 'subscribe-plus-for-mc4wp' ),
			__( 'Not recommended: a pre-checked box may not count as consent in your country.', 'subscribe-plus-for-mc4wp' ),
			array(
				'0' => __( 'No', 'subscribe-plus-for-mc4wp' ),
				'1' => __( 'Yes', 'subscribe-plus-for-mc4wp' ),
			),
			'0'
		);
	}

	/**
	 * Field preview inside the builder.
	 *
	 * @param array<string, mixed> $field Field data.
	 * @return void
	 */
	public function field_preview( $field ) {
		// The builder script updates ".label-title .text" while the label is typed.
		printf(
			'<label class="label-title"><input type="checkbox" disabled> <span class="text">%s</span></label>',
			esc_html( $field['label'] ?? '' )
		);

		$this->field_preview_option( 'description', $field );
	}

	/**
	 * Field display on the form.
	 *
	 * @param array<string, mixed> $field      Field data.
	 * @param array<string, mixed> $field_atts Field attributes.
	 * @param array<string, mixed> $form_data  Form data.
	 * @return void
	 */
	public function field_display( $field, $field_atts, $form_data ) {
		$primary = $field['properties']['inputs']['primary'];
		$checked = ! empty( $field['spmc4wp_precheck'] );

		if ( evf_is_submitted_form( $form_data['id'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Keeps the visitor's choice when the form is shown again after a validation error.
			$checked = ! empty( $_POST['everest_forms']['form_fields'][ $field['id'] ] );
		}

		printf(
			'<input type="checkbox" value="1" id="%1$s" class="%2$s"',
			esc_attr( $primary['id'] ),
			esc_attr( implode( ' ', (array) $primary['class'] ) )
		);

		foreach ( (array) $primary['data'] as $name => $value ) {
			printf( ' data-%1$s="%2$s"', esc_attr( sanitize_html_class( (string) $name ) ), esc_attr( (string) $value ) );
		}

		foreach ( (array) $primary['attr'] as $name => $value ) {
			// "value" is the field's default text; the checkbox must keep value="1".
			if ( 'value' === $name || '' === (string) $value ) {
				continue;
			}

			printf( ' %1$s="%2$s"', esc_attr( sanitize_html_class( (string) $name ) ), esc_attr( (string) $value ) );
		}

		// Everest Forms only has styles for a label next to a single checkbox under this class.
		printf(
			' %1$s %2$s> <label class="evf-privacy-policy-consent-message" for="%3$s">%4$s</label>',
			esc_attr( $primary['required'] ),
			checked( $checked, true, false ),
			esc_attr( $primary['id'] ),
			esc_html( $field['label'] ?? '' )
		);
	}

	/**
	 * Store a readable answer.
	 *
	 * @param string               $field_id     Field ID.
	 * @param mixed                $field_submit Submitted value.
	 * @param array<string, mixed> $form_data    Form data.
	 * @param string               $meta_key     Field meta key.
	 * @return void
	 */
	public function format( $field_id, $field_submit, $form_data, $meta_key ) {
		evf()->task->form_fields[ $field_id ] = array(
			'name'     => sanitize_text_field( $form_data['form_fields'][ $field_id ]['label'] ?? '' ),
			'value'    => '1' === $field_submit ? __( 'Yes', 'subscribe-plus-for-mc4wp' ) : '',
			'id'       => $field_id,
			'type'     => $this->type,
			'meta_key' => $meta_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Everest Forms field data, not a query.
		);
	}

	/**
	 * Output a labelled select in the field options.
	 *
	 * @param array<string, mixed>      $field         Field data.
	 * @param string                    $slug          Option name.
	 * @param string                    $label         Option label.
	 * @param string                    $tooltip       Option help text.
	 * @param array<int|string, string> $options       Choices as value => label.
	 * @param string                    $default_value Value used until the option is saved.
	 * @return void
	 */
	private function select_option( array $field, string $slug, string $label, string $tooltip, array $options, string $default_value ): void {
		$content = $this->field_element(
			'label',
			$field,
			array(
				'slug'    => $slug,
				'value'   => esc_html( $label ),
				'tooltip' => esc_html( $tooltip ),
			),
			false
		);

		$content .= $this->field_element(
			'select',
			$field,
			array(
				'slug'    => $slug,
				'value'   => (string) ( $field[ $slug ] ?? $default_value ),
				'options' => array_map( 'esc_html', $options ),
			),
			false
		);

		$this->field_element(
			'row',
			$field,
			array(
				'slug'    => $slug,
				'content' => $content,
			)
		);
	}
}
