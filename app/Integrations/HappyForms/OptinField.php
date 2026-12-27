<?php
/**
 * Mailchimp field for the HappyForms builder.
 *
 * @package SPMC4WP\Integrations\HappyForms
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\HappyForms;

defined( 'ABSPATH' ) || exit;

use SPMC4WP\Integrations\FieldDefaults;

/**
 * Adds an opt-in checkbox with its own Mailchimp settings.
 */
final class OptinField extends \HappyForms_Form_Part {
	/**
	 * Field type.
	 *
	 * @var string
	 */
	public $type = 'spmc4wp_optin';

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->label       = 'Mailchimp';
		$this->description = __( 'For subscribing people to a Mailchimp list when they tick a checkbox.', 'subscribe-plus-for-mc4wp' );

		add_filter( 'happyforms_part_class', array( $this, 'add_part_classes' ), 10, 2 );
		add_filter( 'happyforms_part_value', array( $this, 'precheck' ), 10, 2 );
		add_filter( 'happyforms_stringify_part_value', array( $this, 'format_value' ), 10, 2 );
	}

	/**
	 * Settings stored on the field.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function get_customize_fields() {
		$fields = array(
			'type'                 => array(
				'default'  => $this->type,
				'sanitize' => 'sanitize_text_field',
			),
			'label'                => array(
				'default'  => FieldDefaults::label(),
				'sanitize' => 'sanitize_text_field',
			),
			'spmc4wp_list'         => array(
				'default'  => '',
				'sanitize' => 'sanitize_text_field',
			),
			'spmc4wp_double_optin' => array(
				'default'  => 1,
				'sanitize' => 'happyforms_sanitize_checkbox',
			),
			'spmc4wp_precheck'     => array(
				'default'  => 0,
				'sanitize' => 'happyforms_sanitize_checkbox',
			),
			'width'                => array(
				'default'  => 'full',
				'sanitize' => 'sanitize_key',
			),
			'css_class'            => array(
				'default'  => '',
				'sanitize' => 'happyforms_sanitize_classnames',
			),
			'required'             => array(
				'default'  => 0,
				'sanitize' => 'happyforms_sanitize_checkbox',
			),
		);

		return happyforms_get_part_customize_fields( $fields, $this->type );
	}

	/**
	 * Print the settings template for the Customizer.
	 *
	 * @return void
	 */
	public function customize_templates() {
		$lists = FieldDefaults::lists();

		require __DIR__ . '/views/customize-optin-field.php';
	}

	/**
	 * Load the builder script.
	 *
	 * @param array<int, string> $deps Script dependencies.
	 * @return void
	 */
	public function customize_enqueue_scripts( $deps = array() ) {
		wp_enqueue_script( 'spmc4wp-happyforms-optin', SPMC4WP_URL . 'assets/build/happyforms-optin.js', $deps, SPMC4WP_VERSION, true );
		wp_localize_script( 'spmc4wp-happyforms-optin', 'spmc4wpHappyForms', array( 'defaultList' => FieldDefaults::default_list() ) );
	}

	/**
	 * Print the field on the form.
	 *
	 * @param array<string, mixed> $part_data Field data.
	 * @param array<string, mixed> $form_data Form data.
	 * @return void
	 */
	public function frontend_template( $part_data = array(), $form_data = array() ) {
		$part = wp_parse_args( $part_data, $this->get_customize_defaults() );
		$form = $form_data;

		require __DIR__ . '/views/optin-field.php';
	}

	/**
	 * Read the submitted value.
	 *
	 * @param array<string, mixed> $part_data Field data.
	 * @param array<string, mixed> $form_data Form data.
	 * @param array<string, mixed> $request   Submitted values.
	 * @return string
	 */
	public function sanitize_value( $part_data = array(), $form_data = array(), $request = array() ) {
		return '1' === ( $request[ happyforms_get_part_name( $part_data, $form_data ) ] ?? '' ) ? '1' : '';
	}

	/**
	 * Validate the submitted value.
	 *
	 * HappyForms passes the value first, unlike the parameter names of the parent class.
	 *
	 * @param mixed $value Submitted value.
	 * @param mixed $part  Field data.
	 * @return mixed
	 */
	public function validate_value( $value, $part = array() ) {
		if ( ! empty( $part['required'] ) && '1' !== $value ) {
			return new \WP_Error( 'error', happyforms_get_validation_message( 'no_selection' ) );
		}

		return $value;
	}

	/**
	 * Reuse the styles of the HappyForms checkbox field.
	 *
	 * @param array<int, string>   $classes Field classes.
	 * @param array<string, mixed> $part    Field data.
	 * @return array<int, string>
	 */
	public function add_part_classes( $classes, $part ) {
		if ( $this->type === $part['type'] ) {
			array_push( $classes, 'happyforms-part--choice', 'happyforms-part--checkbox', 'happyforms-part--label-hidden', 'display-type--block' );
		}

		return $classes;
	}

	/**
	 * Tick a pre-checked field. A submitted value takes precedence over this default.
	 *
	 * @param mixed                $value Default value.
	 * @param array<string, mixed> $part  Field data.
	 * @return mixed
	 */
	public function precheck( $value, $part ) {
		return $this->type === $part['type'] && ! empty( $part['spmc4wp_precheck'] ) ? '1' : $value;
	}

	/**
	 * Store a readable answer.
	 *
	 * @param mixed                $value Field value.
	 * @param array<string, mixed> $part  Field data.
	 * @return mixed
	 */
	public function format_value( $value, $part ) {
		return $this->type === $part['type'] && '1' === $value ? __( 'Yes', 'subscribe-plus-for-mc4wp' ) : $value;
	}
}
