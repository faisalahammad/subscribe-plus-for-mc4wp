<?php
/**
 * Everest Forms MC4WP integration.
 *
 * @package SPMC4WP\Integrations\EverestForms
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\EverestForms;

defined( 'ABSPATH' ) || exit;

use SPMC4WP\Integrations\FormFieldIntegration;

/**
 * Subscribes Everest Forms submitters who ticked the Mailchimp field.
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

		$this->name        = 'Everest Forms';
		$this->description = __( 'Add the Mailchimp field to an Everest Forms form to subscribe people who tick it. The label, list and double opt-in are set on the field.', 'subscribe-plus-for-mc4wp' );
	}

	/**
	 * Register Everest Forms hooks.
	 *
	 * @return void
	 */
	protected function add_hooks() {
		( new Hooks( $this ) )->register();
	}

	/**
	 * Add the Mailchimp field to the Everest Forms builder.
	 *
	 * @param array<int, string|object> $fields Field classes.
	 * @return array<int, string|object>
	 */
	public function register_field( $fields ) {
		$fields[] = OptinField::class;

		return $fields;
	}

	/**
	 * Subscribe for each ticked Mailchimp field in an Everest Forms submission.
	 *
	 * @param array<int|string, array<string, mixed>> $form_fields Normalized Everest fields.
	 * @param array<string, mixed>                    $entry       Raw submission data.
	 * @param array<string, mixed>                    $form_data   Everest form configuration data.
	 * @param int|string                              $entry_id    Persisted Everest entry ID.
	 * @return void
	 */
	public function handle_submission( array $form_fields, array $entry, array $form_data, $entry_id ): void {
		if ( 'spam' === ( $entry['evf_spam_status'] ?? '' ) ) {
			return;
		}

		$payload = SubscriptionDataBuilder::build( $form_fields, $form_data );
		foreach ( $form_fields as $field_id => $field ) {
			if ( 'spmc4wp-optin' !== ( $field['type'] ?? '' ) || empty( $field['value'] ) ) {
				continue;
			}

			$settings = $form_data['form_fields'][ $field_id ] ?? array();
			$this->subscribe_from_field(
				$payload,
				(string) ( $settings['spmc4wp_list'] ?? '' ),
				'0' !== (string) ( $settings['spmc4wp_double_optin'] ?? '1' ),
				$entry_id
			);
		}
	}

	/**
	 * Check whether Everest Forms is installed.
	 *
	 * @return bool
	 */
	public function is_installed() {
		return defined( 'EVF_VERSION' ) || function_exists( 'evf' ) || class_exists( 'EverestForms' );
	}
}
