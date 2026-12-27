<?php
/**
 * HappyForms MC4WP integration.
 *
 * @package SPMC4WP\Integrations\HappyForms
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\HappyForms;

defined( 'ABSPATH' ) || exit;

use SPMC4WP\Integrations\FormFieldIntegration;

/**
 * Subscribes HappyForms submitters who ticked the Mailchimp field.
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

		$this->name        = 'HappyForms';
		$this->description = __( 'Add the Mailchimp field to a HappyForms form to subscribe people who tick it. The label, list and double opt-in are set on the field.', 'subscribe-plus-for-mc4wp' );
	}

	/**
	 * Register HappyForms hooks.
	 *
	 * @return void
	 */
	protected function add_hooks() {
		( new Hooks( $this ) )->register();
	}

	/**
	 * Add the Mailchimp field to the HappyForms builder.
	 *
	 * @return void
	 */
	public function register_field(): void {
		if ( function_exists( 'happyforms_get_part_library' ) && class_exists( '\HappyForms_Form_Part' ) ) {
			// 98 puts the field after the input fields; HappyForms uses 1-29 and 100-110.
			happyforms_get_part_library()->register_part( OptinField::class, 98 );
		}
	}

	/**
	 * Subscribe for each ticked Mailchimp field in a HappyForms submission.
	 *
	 * @param array<string, mixed> $submission Validated HappyForms submission values.
	 * @param array<string, mixed> $form       HappyForms form data.
	 * @return void
	 */
	public function handle_submission( array $submission, array $form ): void {
		$fields = array();
		foreach ( $form['parts'] ?? array() as $index => $part ) {
			if ( 'spmc4wp_optin' !== ( $part['type'] ?? '' ) ) {
				continue;
			}

			if ( ! empty( $submission[ $part['id'] ] ) ) {
				$fields[] = $part;
			}

			// A label such as "Email me news" must not be read as the email field.
			unset( $form['parts'][ $index ], $submission[ $part['id'] ] );
		}

		if ( array() === $fields ) {
			return;
		}

		$payload = SubscriptionDataBuilder::build( $form, $submission );
		foreach ( $fields as $field ) {
			$this->subscribe_from_field(
				$payload,
				(string) ( $field['spmc4wp_list'] ?? '' ),
				! empty( $field['spmc4wp_double_optin'] ),
				(int) ( $form['ID'] ?? 0 )
			);
		}
	}

	/**
	 * Check whether HappyForms is installed.
	 *
	 * @return bool
	 */
	public function is_installed() {
		return defined( 'HAPPYFORMS_VERSION' ) || function_exists( 'HappyForms' ) || class_exists( 'HappyForms' );
	}
}
