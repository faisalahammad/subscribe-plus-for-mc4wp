<?php
/**
 * Formidable MC4WP integration.
 *
 * @package SPMC4WP\Integrations\Formidable
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\Formidable;

defined( 'ABSPATH' ) || exit;

use SPMC4WP\Integrations\FormFieldIntegration;

/**
 * Subscribes Formidable submitters who ticked the Mailchimp field.
 */
class Integration extends FormFieldIntegration {
	/**
	 * Constructor.
	 *
	 * @param string $slug    Integration slug.
	 * @param array  $options MC4WP integration options.
	 */
	public function __construct( $slug, array $options ) {
		parent::__construct( $slug, $options );

		$this->name        = 'Formidable';
		$this->description = __( 'Add the Mailchimp field to a Formidable form to subscribe people who tick it. The label, list and double opt-in are set on the field.', 'subscribe-plus-for-mc4wp' );
	}

	/**
	 * Register Formidable hooks.
	 *
	 * @return void
	 */
	protected function add_hooks() {
		( new Hooks( $this ) )->register();
	}

	/**
	 * Add the Mailchimp field to the Formidable field list.
	 *
	 * @param array<string, mixed> $fields Available fields.
	 * @return array<string, mixed>
	 */
	public function register_field( $fields ) {
		$fields['spmc4wp_optin'] = array(
			'name' => 'Mailchimp',
			'icon' => 'frmfont frm_email_icon',
		);

		return $fields;
	}

	/**
	 * Tell Formidable which class handles the Mailchimp field.
	 *
	 * @param string $class_name Field class.
	 * @param string $type       Field type.
	 * @return string
	 */
	public function get_field_class( $class_name, $type ) {
		return 'spmc4wp_optin' === $type ? OptinField::class : $class_name;
	}

	/**
	 * Tick a pre-checked field, unless the visitor already submitted the form.
	 *
	 * @param mixed  $value Default value.
	 * @param object $field Formidable field.
	 * @return mixed
	 */
	public function get_default_value( $value, $field ) {
		if ( 'spmc4wp_optin' !== ( $field->type ?? '' ) ) {
			return $value;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only checks that a form was posted, so an unticked box stays unticked after a validation error.
		$submitted = isset( $_POST['item_meta'] );

		return ! $submitted && ! empty( $field->field_options['spmc4wp_precheck'] ) ? '1' : '';
	}

	/**
	 * Subscribe for each ticked Mailchimp field in a Formidable entry.
	 *
	 * @param int|string           $entry_id Saved entry ID.
	 * @param int|string           $form_id  Submitted form ID.
	 * @param array<string, mixed> $args     Extra Formidable context.
	 * @return void
	 */
	public function handle_submission( $entry_id, $form_id, array $args = array() ): void {
		// Imported entries were not submitted by a visitor.
		if ( ! empty( $args['is_child'] ) || ( defined( 'WP_IMPORTING' ) && WP_IMPORTING ) ) {
			return;
		}

		if ( ! class_exists( '\FrmEntry' ) || ! class_exists( '\FrmField' ) ) {
			return;
		}

		$entry = \FrmEntry::getOne( $entry_id, true );
		// is_draft is 0 for submitted entries; other values mark drafts and spam.
		if ( ! is_object( $entry ) || 0 !== (int) ( $entry->is_draft ?? 0 ) ) {
			return;
		}

		$fields = \FrmField::get_all_for_form( $form_id );
		if ( ! is_array( $fields ) ) {
			return;
		}

		$payload = SubscriptionDataBuilder::build( $fields, $entry );
		foreach ( $fields as $field ) {
			if ( 'spmc4wp_optin' !== ( $field->type ?? '' ) || '1' !== (string) ( $entry->metas[ $field->id ] ?? '' ) ) {
				continue;
			}

			$settings = (array) ( $field->field_options ?? array() );
			$this->subscribe_from_field(
				$payload,
				(string) ( $settings['spmc4wp_list'] ?? '' ),
				'0' !== (string) ( $settings['spmc4wp_double_optin'] ?? '1' ),
				$entry_id
			);
		}
	}

	/**
	 * Check whether Formidable is installed.
	 *
	 * @return bool
	 */
	public function is_installed() {
		return class_exists( 'FrmHooksController' ) || class_exists( 'FrmEntry' );
	}
}
