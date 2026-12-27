<?php
/**
 * Fluent Forms MC4WP integration.
 *
 * @package SPMC4WP\Integrations\FluentForms
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\FluentForms;

defined( 'ABSPATH' ) || exit;

use SPMC4WP\Integrations\FormFieldIntegration;

/**
 * Subscribes Fluent Forms submitters who ticked the Mailchimp field.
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

		$this->name        = 'Fluent Forms';
		$this->description = __( 'Add the Mailchimp field to a Fluent Forms form to subscribe people who tick it. The label, list and double opt-in are set on the field.', 'subscribe-plus-for-mc4wp' );
	}

	/**
	 * Register Fluent Forms hooks.
	 *
	 * @return void
	 */
	protected function add_hooks() {
		( new Hooks( $this ) )->register();
	}

	/**
	 * Add the Mailchimp field to the Fluent Forms editor.
	 *
	 * @return void
	 */
	public function register_field(): void {
		if ( class_exists( '\FluentForm\App\Services\FormBuilder\BaseFieldManager' ) ) {
			new OptinField();
		}
	}

	/**
	 * Subscribe for each ticked Mailchimp field in a Fluent Forms submission.
	 *
	 * @param int|string           $insert_id Submission ID.
	 * @param array<string, mixed> $form_data Normalized submission data.
	 * @param object               $form      Fluent Forms form object.
	 * @return void
	 */
	public function handle_submission( $insert_id, array $form_data, object $form ): void {
		$fields = array_filter(
			SubscriptionDataBuilder::get_fields( $form ),
			static function ( array $field ) use ( $form_data ): bool {
				return 'spmc4wp_optin' === ( $field['element'] ?? '' )
					&& 'on' === ( $form_data[ $field['attributes']['name'] ?? '' ] ?? '' );
			}
		);

		if ( array() === $fields || $this->is_spam_submission( (int) $insert_id ) ) {
			return;
		}

		$payload = SubscriptionDataBuilder::build( $form, $form_data );
		foreach ( $fields as $field ) {
			$settings = $field['settings'] ?? array();
			$this->subscribe_from_field(
				$payload,
				(string) ( $settings['spmc4wp_list'] ?? '' ),
				'no' !== ( $settings['spmc4wp_double_optin'] ?? 'yes' ),
				$insert_id
			);
		}
	}

	/**
	 * Determine whether Fluent Forms stored the submission as spam.
	 *
	 * @param int $insert_id Submission ID.
	 * @return bool
	 */
	private function is_spam_submission( int $insert_id ): bool {
		$model = '\FluentForm\App\Models\Submission';
		if ( $insert_id <= 0 || ! class_exists( $model ) ) {
			return false;
		}

		$submission = $model::find( $insert_id );

		return is_object( $submission ) && 'spam' === (string) $submission->status;
	}

	/**
	 * Check whether Fluent Forms is installed.
	 *
	 * @return bool
	 */
	public function is_installed() {
		return defined( 'FLUENTFORM' );
	}
}
