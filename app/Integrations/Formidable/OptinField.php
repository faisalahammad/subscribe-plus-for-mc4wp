<?php
/**
 * Mailchimp field for the Formidable builder.
 *
 * @package SPMC4WP\Integrations\Formidable
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\Formidable;

defined( 'ABSPATH' ) || exit;

use SPMC4WP\Integrations\FieldDefaults;

/**
 * Adds an opt-in checkbox with its own Mailchimp settings.
 */
final class OptinField extends \FrmFieldType {
	/**
	 * Field type.
	 *
	 * @var string
	 */
	protected $type = 'spmc4wp_optin';

	/**
	 * The checkbox has its own label, so the field name must not be a label too.
	 *
	 * @var bool
	 */
	protected $has_for_label = false;

	/**
	 * Built-in settings that do not apply to this field.
	 *
	 * @return array<string, bool>
	 */
	protected function field_settings_for_type() {
		return array(
			'default' => false,
			'max'     => false,
		);
	}

	/**
	 * Options stored on the field.
	 *
	 * @return array<string, string>
	 */
	protected function extra_field_opts() {
		return array(
			'label'                => 'none',
			'spmc4wp_label'        => FieldDefaults::label(),
			'spmc4wp_list'         => '',
			'spmc4wp_double_optin' => '1',
			'spmc4wp_precheck'     => '0',
		);
	}

	/**
	 * Start a new field with the first Mailchimp list.
	 *
	 * @return array<string, mixed>
	 */
	public function get_new_field_defaults() {
		$field = parent::get_new_field_defaults();

		$field['field_options']['spmc4wp_list'] = FieldDefaults::default_list();

		return $field;
	}

	/**
	 * Let multilingual plugins translate the checkbox label.
	 *
	 * @return array<int, string>
	 */
	public function translatable_strings() {
		return array_merge( parent::translatable_strings(), array( 'spmc4wp_label' ) );
	}

	/**
	 * Show the Mailchimp settings in the builder.
	 *
	 * @param array<string, mixed> $args Includes 'field', 'display' and 'values'.
	 * @return void
	 */
	public function show_primary_options( $args ) {
		$field = $args['field'];
		$id    = (string) $field['id'];

		printf(
			'<p class="frm_form_field"><label for="spmc4wp_label_%1$s">%2$s</label><input type="text" id="spmc4wp_label_%1$s" name="field_options[spmc4wp_label_%1$s]" value="%3$s" data-changeme="spmc4wp_text_%1$s"></p>',
			esc_attr( $id ),
			esc_html__( 'Checkbox label', 'subscribe-plus-for-mc4wp' ),
			esc_attr( (string) \FrmField::get_option( $field, 'spmc4wp_label' ) )
		);

		$this->select_option(
			$field,
			'spmc4wp_list',
			__( 'Mailchimp list', 'subscribe-plus-for-mc4wp' ),
			array( '' => __( 'Select a list', 'subscribe-plus-for-mc4wp' ) ) + FieldDefaults::lists()
		);

		$this->select_option(
			$field,
			'spmc4wp_double_optin',
			__( 'Double opt-in (recommended)', 'subscribe-plus-for-mc4wp' ),
			array(
				'1' => __( 'Yes', 'subscribe-plus-for-mc4wp' ),
				'0' => __( 'No', 'subscribe-plus-for-mc4wp' ),
			)
		);

		$this->select_option(
			$field,
			'spmc4wp_precheck',
			__( 'Pre-check the checkbox (not recommended)', 'subscribe-plus-for-mc4wp' ),
			array(
				'0' => __( 'No', 'subscribe-plus-for-mc4wp' ),
				'1' => __( 'Yes', 'subscribe-plus-for-mc4wp' ),
			)
		);

		parent::show_primary_options( $args );
	}

	/**
	 * Preview in the builder.
	 *
	 * @param string $name Input name.
	 * @return void
	 */
	public function show_on_form_builder( $name = '' ) {
		$field = \FrmFieldsHelper::setup_edit_vars( $this->field );

		printf(
			'<div class="frm_checkbox"><label><input type="checkbox" disabled> <span id="spmc4wp_text_%1$s">%2$s</span></label></div>',
			esc_attr( (string) $field['id'] ),
			esc_html( (string) \FrmField::get_option( $field, 'spmc4wp_label' ) )
		);
	}

	/**
	 * Checkbox on the form.
	 *
	 * @param array<string, mixed> $args           Field arguments.
	 * @param array<string, mixed> $shortcode_atts Shortcode attributes.
	 * @return string
	 */
	public function front_field_input( $args, $shortcode_atts ) {
		return sprintf(
			'<div class="frm_checkbox"><label for="%1$s"><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s %4$s> %5$s</label></div>',
			esc_attr( $args['html_id'] ),
			esc_attr( $args['field_name'] ),
			checked( '1', (string) $this->field['value'], false ),
			$this->get_field_input_html_hook( $this->field ), // Escaped by Formidable.
			esc_html( (string) \FrmField::get_option( $this->field, 'spmc4wp_label' ) )
		);
	}

	/**
	 * Show a readable answer in entries and emails.
	 *
	 * @param mixed                $value Stored value.
	 * @param array<string, mixed> $atts  Display arguments.
	 * @return mixed
	 */
	protected function prepare_display_value( $value, $atts ) {
		return '1' === (string) $value ? __( 'Yes', 'subscribe-plus-for-mc4wp' ) : $value;
	}

	/**
	 * Only store a tick.
	 *
	 * @param mixed $value Submitted value.
	 * @return void
	 */
	public function sanitize_value( &$value ) {
		$value = '1' === $value ? '1' : '';
	}

	/**
	 * Output a labelled select in the field options.
	 *
	 * @param array<string, mixed>      $field   Field data.
	 * @param string                    $slug    Option name.
	 * @param string                    $label   Option label.
	 * @param array<int|string, string> $options Choices as value => label.
	 * @return void
	 */
	private function select_option( array $field, string $slug, string $label, array $options ): void {
		$id      = $slug . '_' . $field['id'];
		$current = (string) \FrmField::get_option( $field, $slug );

		printf( '<p class="frm_form_field"><label for="%1$s">%2$s</label><select id="%1$s" name="field_options[%1$s]">', esc_attr( $id ), esc_html( $label ) );
		foreach ( $options as $value => $text ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( (string) $value ), selected( (string) $value, $current, false ), esc_html( $text ) );
		}
		echo '</select></p>';
	}
}
