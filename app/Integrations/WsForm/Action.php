<?php
/**
 * WS Form Mailchimp action.
 *
 * @package SPMC4WP\Integrations\WsForm
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\WsForm;

defined( 'ABSPATH' ) || exit;

/**
 * Registers a Mailchimp action in the WS Form builder.
 */
class Action extends \WS_Form_Action {
	/**
	 * Action ID.
	 *
	 * @var string
	 */
	public $id = Definition::ACTION_ID;

	/**
	 * Whether Pro is required.
	 *
	 * @var bool
	 */
	public $pro_required = false;

	/**
	 * Builder label.
	 *
	 * @var string
	 */
	public $label = '';

	/**
	 * Action menu label.
	 *
	 * @var string
	 */
	public $label_action = '';

	/**
	 * Supported events.
	 *
	 * @var array<int, string>
	 */
	public $events = array();

	/**
	 * Action can be added multiple times.
	 *
	 * @var bool
	 */
	public $multiple = true;

	/**
	 * Action requires configuration.
	 *
	 * @var bool
	 */
	public $configured = true;

	/**
	 * Execution priority.
	 *
	 * @var int
	 */
	public $priority = 150;

	/**
	 * Repost support.
	 *
	 * @var bool
	 */
	public $can_repost = false;

	/**
	 * Added to new forms.
	 *
	 * @var bool
	 */
	public $form_add = true;

	/**
	 * WooCommerce bypass.
	 *
	 * @var bool
	 */
	public $woocommerce_bypass = true;

	/**
	 * Selected audience ID.
	 *
	 * @var string
	 */
	private string $list_id = '';

	/**
	 * Mailchimp opt-in field ID.
	 *
	 * @var int
	 */
	private int $field_optin = 0;

	/**
	 * Subscriber email field ID.
	 *
	 * @var int
	 */
	private int $field_email = 0;

	/**
	 * Double opt-in enabled.
	 *
	 * @var bool
	 */
	private bool $double_optin = true;

	/**
	 * Update existing subscribers.
	 *
	 * @var bool
	 */
	private bool $update_existing = false;

	/**
	 * Merge field mapping rows.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $field_mapping = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->events = array( 'submit' );

		add_filter( 'wsf_config_meta_keys', array( $this, 'config_meta_keys' ), 10, 2 );
		add_action( 'init', array( $this, 'init' ) );
	}

	/**
	 * Register the action with WS Form.
	 *
	 * @return void
	 */
	public function init(): void {
		$this->label        = __( 'Mailchimp', 'subscribe-plus-for-mc4wp' );
		$this->label_action = __( 'Subscribe to Mailchimp', 'subscribe-plus-for-mc4wp' );

		$parent_class = get_parent_class( $this );
		if ( false !== $parent_class && method_exists( $parent_class, 'register' ) ) {
			parent::register( $this );
			return;
		}

		if ( property_exists( '\WS_Form_Action', 'actions' ) ) {
			\WS_Form_Action::$actions[ $this->id ] = $this;
		}
	}

	/**
	 * Process the action on submit.
	 *
	 * @param object               $form   Form object.
	 * @param object               $submit Submit object.
	 * @param array<string, mixed> $config Action config.
	 * @return void
	 */
	public function post( $form, &$submit, $config ): void {
		$this->load_config( (array) $config );

		if ( '' === $this->list_id || ! $this->is_opted_in( $submit ) ) {
			return;
		}

		$subscriber_data = SubscriptionDataBuilder::build(
			$submit,
			array(
				'email_field_id'     => $this->field_email,
				'field_mapping_rows' => $this->field_mapping,
			)
		);

		if ( ! is_email( $subscriber_data['EMAIL'] ) ) {
			return;
		}

		do_action(
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- The constant holds a spmc4wp_ prefixed name.
			Definition::ACTION_HOOK,
			$subscriber_data,
			$this->list_id,
			$this->double_optin,
			$this->update_existing,
			(int) ( $form->id ?? 0 )
		);
	}

	/**
	 * Return action sidebar settings.
	 *
	 * @return object
	 */
	public function get_action_settings() {
		$settings = array(
			'meta_keys' => array(
				Definition::meta_key( 'list' ),
				Definition::meta_key( 'field_optin' ),
				Definition::meta_key( 'field_email' ),
				Definition::meta_key( 'double_optin' ),
				Definition::meta_key( 'update_existing' ),
				Definition::meta_key( 'field_mapping' ),
			),
		);

		$parent_class = get_parent_class( $this );
		if ( false !== $parent_class && method_exists( $parent_class, 'get_settings_wrapper' ) ) {
			$settings = parent::get_settings_wrapper( $settings );
		} else {
			$settings = (object) array(
				'fieldsets' => array(
					$this->id => $settings,
				),
			);
		}

		$settings->label        = $this->label;
		$settings->label_action = $this->label_action;
		$settings->multiple     = $this->multiple;
		$settings->events       = $this->events;
		$settings->can_repost   = $this->can_repost;

		return $settings;
	}

	/**
	 * Register the action's builder meta keys.
	 *
	 * @param array<string, mixed> $meta_keys Existing meta keys.
	 * @param int                  $form_id   Form ID.
	 * @return array<string, mixed>
	 */
	public function config_meta_keys( array $meta_keys = array(), int $form_id = 0 ): array {
		unset( $form_id );

		$meta_keys[ Definition::meta_key( 'list' ) ] = array(
			'label'         => __( 'Audience', 'subscribe-plus-for-mc4wp' ),
			'type'          => 'select',
			'options'       => $this->get_list_options(),
			'options_blank' => __( 'Select...', 'subscribe-plus-for-mc4wp' ),
			'help'          => __( 'Choose which Mailchimp audience should receive subscribers from this form.', 'subscribe-plus-for-mc4wp' ),
			'default'       => '',
		);

		$meta_keys[ Definition::meta_key( 'field_optin' ) ] = array(
			'label'              => __( 'Opt-in Field', 'subscribe-plus-for-mc4wp' ),
			'type'               => 'select',
			'options'            => 'fields',
			'options_blank'      => __( 'Select...', 'subscribe-plus-for-mc4wp' ),
			'fields_filter_type' => array( Definition::FIELD_TYPE ),
			'help'               => __( 'Select the Mailchimp opt-in field that must be checked before subscribing.', 'subscribe-plus-for-mc4wp' ),
			'default'            => '',
		);

		$meta_keys[ Definition::meta_key( 'field_email' ) ] = array(
			'label'              => __( 'Email Field', 'subscribe-plus-for-mc4wp' ),
			'type'               => 'select',
			'options'            => 'fields',
			'options_blank'      => __( 'Select...', 'subscribe-plus-for-mc4wp' ),
			'fields_filter_type' => array( 'email' ),
			'help'               => __( 'Select which field contains the subscriber email address.', 'subscribe-plus-for-mc4wp' ),
			'default'            => '',
		);

		$meta_keys[ Definition::meta_key( 'double_optin' ) ] = array(
			'label'   => __( 'Use Double Opt-In', 'subscribe-plus-for-mc4wp' ),
			'type'    => 'checkbox',
			'help'    => __( 'If checked, Mailchimp sends a confirmation email before adding the subscriber.', 'subscribe-plus-for-mc4wp' ),
			'default' => 'on',
		);

		$meta_keys[ Definition::meta_key( 'update_existing' ) ] = array(
			'label'   => __( 'Update Existing Subscribers', 'subscribe-plus-for-mc4wp' ),
			'type'    => 'checkbox',
			'help'    => __( 'If checked, existing subscribers are updated with the current field values.', 'subscribe-plus-for-mc4wp' ),
			'default' => '',
		);

		$meta_keys['spmc4wp_mailchimp_merge_tag'] = array(
			'label'       => __( 'Mailchimp Merge Tag', 'subscribe-plus-for-mc4wp' ),
			'type'        => 'text',
			'placeholder' => 'FNAME',
			'help'        => __( 'Enter the Mailchimp merge tag to populate, such as FNAME or LNAME.', 'subscribe-plus-for-mc4wp' ),
			'default'     => '',
		);

		$meta_keys[ Definition::meta_key( 'field_mapping' ) ] = array(
			'label'            => __( 'Merge Field Mapping', 'subscribe-plus-for-mc4wp' ),
			'type'             => 'repeater',
			'help'             => __( 'Map Mailchimp merge tags to WS Form fields.', 'subscribe-plus-for-mc4wp' ),
			'meta_keys'        => array(
				'spmc4wp_mailchimp_merge_tag',
				'ws_form_field_edit',
			),
			'meta_keys_unique' => array(
				'spmc4wp_mailchimp_merge_tag',
			),
		);

		return $meta_keys;
	}

	/**
	 * Load action config into local properties.
	 *
	 * @param array<string, mixed> $config Action config.
	 * @return void
	 */
	private function load_config( array $config ): void {
		$this->list_id         = trim( (string) $this->get_config_value( $config, Definition::meta_key( 'list' ) ) );
		$this->field_optin     = $this->normalize_field_id( $this->get_config_value( $config, Definition::meta_key( 'field_optin' ) ) );
		$this->field_email     = $this->normalize_field_id( $this->get_config_value( $config, Definition::meta_key( 'field_email' ) ) );
		$this->double_optin    = $this->is_checked_value( $this->get_config_value( $config, Definition::meta_key( 'double_optin' ) ) );
		$this->update_existing = $this->is_checked_value( $this->get_config_value( $config, Definition::meta_key( 'update_existing' ) ) );

		$field_mapping       = $this->get_config_value( $config, Definition::meta_key( 'field_mapping' ) );
		$this->field_mapping = is_array( $field_mapping ) ? $field_mapping : array();
	}

	/**
	 * Read an action config value, falling back when WS Form helpers are not loaded.
	 *
	 * @param array<string, mixed> $config Action config.
	 * @param string               $key    Meta key.
	 * @return mixed
	 */
	private function get_config_value( array $config, string $key ) {
		$parent_class = get_parent_class( $this );
		if ( false !== $parent_class && method_exists( $parent_class, 'get_config' ) ) {
			return parent::get_config( $config, $key );
		}

		return $config[ $key ] ?? '';
	}

	/**
	 * Determine whether the Mailchimp opt-in field was checked.
	 *
	 * @param object $submit Submit object.
	 * @return bool
	 */
	private function is_opted_in( object $submit ): bool {
		$field_id = $this->field_optin > 0 ? $this->field_optin : $this->find_first_optin_field_id( $submit );
		if ( $field_id <= 0 ) {
			return false;
		}

		// WS Form keeps the value of a field that its conditional logic hid, and only lists the field here.
		if ( in_array( 'field_' . $field_id, (array) ( $submit->meta['wsf_meta_key_hidden'] ?? array() ), true ) ) {
			return false;
		}

		return $this->is_checked_value( SubscriptionDataBuilder::get_submit_field_value( $submit, $field_id ) );
	}

	/**
	 * Find the first Mailchimp opt-in field on the form.
	 *
	 * @param object $submit Submit object.
	 * @return int
	 */
	private function find_first_optin_field_id( object $submit ): int {
		$form_object = $submit->form_object ?? null;
		if ( ! is_object( $form_object ) || ! isset( $form_object->groups ) || ! is_array( $form_object->groups ) ) {
			return 0;
		}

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

					if ( Definition::FIELD_TYPE === ( $field->type ?? '' ) ) {
						return (int) ( $field->id ?? 0 );
					}
				}
			}
		}

		return 0;
	}

	/**
	 * Build select options for Mailchimp audiences.
	 *
	 * @return array<int, array<string, string>>
	 */
	private function get_list_options(): array {
		if ( ! class_exists( '\MC4WP_MailChimp' ) ) {
			return array();
		}

		$lists   = ( new \MC4WP_MailChimp() )->get_lists();
		$options = array();

		foreach ( $lists as $list ) {
			$options[] = array(
				'value' => (string) ( $list->id ?? '' ),
				'text'  => (string) ( $list->name ?? '' ),
			);
		}

		return $options;
	}

	/**
	 * Normalize a config field ID.
	 *
	 * @param mixed $value Raw config value.
	 * @return int
	 */
	private function normalize_field_id( $value ): int {
		return max( 0, (int) $value );
	}

	/**
	 * Determine whether a checkbox-like value counts as checked.
	 *
	 * @param mixed $value Checkbox-like value.
	 * @return bool
	 */
	private function is_checked_value( $value ): bool {
		if ( is_array( $value ) ) {
			return array() !== array_filter(
				$value,
				static function ( $item ): bool {
					return '' !== trim( (string) $item );
				}
			);
		}

		if ( is_bool( $value ) ) {
			return $value;
		}

		$value = strtolower( trim( (string) $value ) );

		return in_array( $value, array( '1', 'true', 'yes', 'on', 'checked' ), true );
	}
}
