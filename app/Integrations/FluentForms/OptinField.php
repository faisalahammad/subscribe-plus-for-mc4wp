<?php
/**
 * Mailchimp field for the Fluent Forms editor.
 *
 * @package SPMC4WP\Integrations\FluentForms
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\FluentForms;

defined( 'ABSPATH' ) || exit;

use FluentForm\App\Helpers\Helper;
use FluentForm\App\Services\FormBuilder\BaseFieldManager;
use FluentForm\App\Services\FormBuilder\Components\TermsAndConditions;
use SPMC4WP\Integrations\FieldDefaults;

/**
 * Adds an opt-in checkbox that uses the markup of the Fluent Forms terms field.
 */
final class OptinField extends BaseFieldManager {
	public const ELEMENT = 'spmc4wp_optin';

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct( self::ELEMENT, 'Mailchimp', array( 'mailchimp', 'newsletter', 'subscribe', 'opt-in' ) );

		add_filter( 'fluentform/conversational_accepted_field_elements', array( $this, 'pushFormInputType' ) );
		add_filter( 'fluentform/conversational_field_types', array( $this, 'add_conversational_type' ) );
		add_filter( 'fluentform/rendering_field_data_' . self::ELEMENT, array( $this, 'convert_for_conversational_form' ), 10, 2 );
		add_filter( 'fluentform/response_render_' . self::ELEMENT, array( $this, 'format_response' ) );
	}

	/**
	 * Default field definition for the editor.
	 *
	 * @return array<string, mixed>
	 */
	public function getComponent() {
		return array(
			'index'          => 30,
			'element'        => self::ELEMENT,
			'attributes'     => array(
				'type'  => 'checkbox',
				'name'  => 'mailchimp_optin',
				'value' => false,
				'class' => '',
			),
			'settings'       => array(
				'tnc_html'             => FieldDefaults::label(),
				'has_checkbox'         => true,
				'admin_field_label'    => 'Mailchimp',
				'container_class'      => '',
				'spmc4wp_list'         => FieldDefaults::default_list(),
				'spmc4wp_double_optin' => 'yes',
				'spmc4wp_precheck'     => 'no',
				'validation_rules'     => array(
					'required' => array(
						'value'   => false,
						'message' => __( 'This field is required', 'subscribe-plus-for-mc4wp' ),
					),
				),
				'conditional_logics'   => array(),
			),
			'editor_options' => array(
				'title'      => 'Mailchimp',
				'icon_class' => 'ff-edit-email',
				'template'   => 'termsCheckbox',
			),
		);
	}

	/**
	 * Built-in settings shown in the general section.
	 *
	 * @return array<int, string>
	 */
	public function getGeneralEditorElements() {
		return array( 'admin_field_label', 'validation_rules' );
	}

	/**
	 * Built-in settings shown in the advanced section.
	 *
	 * @return array<int, string>
	 */
	public function getAdvancedEditorElements() {
		return array( 'container_class', 'class', 'name', 'conditional_logics' );
	}

	/**
	 * Settings that only this field has.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function generalEditorElement() {
		$lists = array();
		foreach ( FieldDefaults::lists() as $id => $name ) {
			$lists[] = array(
				'value' => (string) $id,
				'label' => $name,
			);
		}

		return array(
			'tnc_html'             => array(
				'template'  => 'inputHTML',
				'label'     => __( 'Checkbox label', 'subscribe-plus-for-mc4wp' ),
				'help_text' => __( 'The text next to the opt-in checkbox.', 'subscribe-plus-for-mc4wp' ),
				'rows'      => 2,
				'cols'      => 2,
			),
			'spmc4wp_list'         => array(
				'template'  => 'select',
				'label'     => __( 'Mailchimp list', 'subscribe-plus-for-mc4wp' ),
				'help_text' => __( 'People who tick this field are added to this list.', 'subscribe-plus-for-mc4wp' ),
				'options'   => $lists,
			),
			'spmc4wp_double_optin' => array(
				'template'  => 'inputYesNoCheckBox',
				'label'     => __( 'Double opt-in', 'subscribe-plus-for-mc4wp' ),
				'help_text' => __( 'Ask people to confirm their email address before they are subscribed (recommended).', 'subscribe-plus-for-mc4wp' ),
			),
			'spmc4wp_precheck'     => array(
				'template'  => 'inputYesNoCheckBox',
				'label'     => __( 'Pre-check the checkbox', 'subscribe-plus-for-mc4wp' ),
				'help_text' => __( 'Not recommended: a pre-checked box may not count as consent in your country.', 'subscribe-plus-for-mc4wp' ),
			),
		);
	}

	/**
	 * Render the field in a standard form.
	 *
	 * @param array<string, mixed> $element Field data.
	 * @param object               $form    Fluent Forms form.
	 * @return void
	 */
	public function render( $element, $form ) {
		if ( 'yes' === ( $element['settings']['spmc4wp_precheck'] ?? 'no' ) ) {
			$element['attributes']['checked'] = 'checked';
		}

		( new TermsAndConditions() )->compile( $element, $form );
	}

	/**
	 * Let conversational forms show the field as their accept or decline question.
	 *
	 * @param array<string, mixed> $field Field data.
	 * @param object               $form  Fluent Forms form.
	 * @return array<string, mixed>
	 */
	public function convert_for_conversational_form( $field, $form ) {
		if ( ! Helper::isConversionForm( $form->id ) ) {
			return $field;
		}

		$field['element']                       = 'terms_and_condition';
		$field['settings']['tc_agree_text']     = __( 'Yes', 'subscribe-plus-for-mc4wp' );
		$field['settings']['tc_dis_agree_text'] = __( 'No', 'subscribe-plus-for-mc4wp' );
		$field['settings']['hide_disagree']     = false;

		if ( 'yes' === ( $field['settings']['spmc4wp_precheck'] ?? 'no' ) ) {
			$field['attributes']['value'] = 'on';
		}

		return $field;
	}

	/**
	 * Let conversational forms keep the field. Fluent Forms drops fields, and their answers, without a type.
	 *
	 * @param array<string, string> $types Question types keyed by element.
	 * @return array<string, string>
	 */
	public function add_conversational_type( $types ) {
		$types[ self::ELEMENT ] = $types['terms_and_condition'];

		return $types;
	}

	/**
	 * Show a readable answer in entries and emails.
	 *
	 * @param mixed $response Stored value.
	 * @return string
	 */
	public function format_response( $response ) {
		return 'on' === $response ? __( 'Yes', 'subscribe-plus-for-mc4wp' ) : __( 'No', 'subscribe-plus-for-mc4wp' );
	}
}
