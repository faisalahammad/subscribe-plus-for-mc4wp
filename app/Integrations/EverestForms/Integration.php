<?php
/**
 * Everest Forms MC4WP integration.
 *
 * @package SPMC4WP\Integrations\EverestForms
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\EverestForms;

/**
 * Handles Everest Forms checkbox rendering and subscriptions.
 */
class Integration extends \MC4WP_Integration {
	/**
	 * Constructor.
	 *
	 * @param string $slug    Integration slug.
	 * @param array  $options MC4WP integration options.
	 */
	public function __construct( $slug, array $options ) {
		parent::__construct( $slug, $options );

		$this->name        = 'Everest Forms';
		$this->description = 'Subscribes Everest Forms submitters when they opt in.';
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
	 * Render the MC4WP checkbox before the Everest Forms submit button.
	 *
	 * @param array<string, mixed>|null $form_data Everest form data.
	 * @return void
	 */
	public function render_checkbox( ?array $form_data = null ): void {
		unset( $form_data );

		$this->output_checkbox();
	}

	/**
	 * Subscribe an Everest Forms submission when the opt-in checkbox was checked.
	 *
	 * @param array<int|string, array<string, mixed>> $form_fields Normalized Everest fields.
	 * @param array<string, mixed>                    $entry       Raw submission data.
	 * @param array<string, mixed>                    $form_data   Everest form configuration data.
	 * @param int|string                              $entry_id    Persisted Everest entry ID.
	 * @return void
	 */
	public function handle_submission( array $form_fields, array $entry, array $form_data, $entry_id ): void {
		if ( 'spam' === ( $entry['evf_spam_status'] ?? '' ) || ! $this->submission_opted_in() ) {
			return;
		}

		$payload = SubscriptionDataBuilder::build( $form_fields, $form_data );
		if ( ! is_email( $payload['EMAIL'] ) ) {
			return;
		}

		$this->perform_subscribe( $payload, $entry_id );
	}

	/**
	 * Check whether Everest Forms is installed.
	 *
	 * @return bool
	 */
	public function is_installed() {
		return defined( 'EVF_VERSION' ) || function_exists( 'evf' ) || class_exists( 'EverestForms' );
	}

	/**
	 * Call the parent MC4WP subscribe method.
	 *
	 * @param array<string, string> $data              Subscriber payload.
	 * @param int|string            $related_object_id Related entry ID.
	 * @return bool
	 */
	protected function perform_subscribe( array $data, $related_object_id = 0 ): bool {
		return parent::subscribe( $data, $related_object_id );
	}

	/**
	 * Determine whether the current Everest request opted in.
	 *
	 * @return bool
	 */
	private function submission_opted_in(): bool {
		if ( ! empty( $this->options['implicit'] ) ) {
			return true;
		}

		$checkbox_name = $this->get_checkbox_field_name();
		$value         = $this->get_request_value( $checkbox_name );

		return $this->is_checked_value( $value );
	}

	/**
	 * Get the MC4WP checkbox field name.
	 *
	 * @return string
	 */
	private function get_checkbox_field_name(): string {
		return '_mc4wp_subscribe_' . $this->slug;
	}

	/**
	 * Read a checkbox value from the current request.
	 *
	 * Everest Forms omits unknown fields from the normalized completion payload, so
	 * the opt-in must be read from the already-submitted request data. Everest Forms
	 * validates and nonces the submission before `everest_forms_process_complete`
	 * fires, and the value is normalized by `is_checked_value()`.
	 *
	 * @param string $checkbox_name Checkbox field name.
	 * @return mixed
	 */
	private function get_request_value( string $checkbox_name ) {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing -- See method docblock.
		if ( isset( $_POST[ $checkbox_name ] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing -- See method docblock.
			return function_exists( 'wp_unslash' ) ? wp_unslash( $_POST[ $checkbox_name ] ) : $_POST[ $checkbox_name ];
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Recommended -- Read-only GET fallback for non-AJAX Everest flows; normalized by is_checked_value().
		if ( isset( $_GET[ $checkbox_name ] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Recommended -- See method docblock.
			return function_exists( 'wp_unslash' ) ? wp_unslash( $_GET[ $checkbox_name ] ) : $_GET[ $checkbox_name ];
		}

		return null;
	}

	/**
	 * Determine whether a checkbox-like value should count as checked.
	 *
	 * @param mixed $value Checkbox value.
	 * @return bool
	 */
	private function is_checked_value( $value ): bool {
		if ( is_array( $value ) ) {
			$value = array_filter(
				array_map( 'strval', $value ),
				static function ( string $item ): bool {
					return '' !== $item && '0' !== $item && 'false' !== strtolower( $item );
				}
			);

			return array() !== array_values( $value );
		}

		if ( is_bool( $value ) ) {
			return $value;
		}

		$value = strtolower( trim( (string) $value ) );

		return in_array( $value, array( '1', 'true', 'yes', 'on' ), true );
	}
}
