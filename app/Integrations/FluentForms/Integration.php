<?php
/**
 * Fluent Forms MC4WP integration.
 *
 * @package SPMC4WP\Integrations\FluentForms
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\FluentForms;

/**
 * Handles Fluent Forms checkbox rendering and subscriptions.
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

		$this->name        = 'Fluent Forms';
		$this->description = 'Subscribes Fluent Forms submitters when they opt in.';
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
	 * Render the MC4WP checkbox near the standard Fluent Forms submit button.
	 *
	 * @param array<string, mixed> $button Fluent Forms submit button config.
	 * @param object               $form   Fluent Forms form object.
	 * @return void
	 */
	public function render_standard_checkbox( array $button = array(), ?object $form = null ): void {
		unset( $button, $form );

		$this->output_checkbox();
	}

	/**
	 * Inject a conversational checkbox field into the form schema.
	 *
	 * @param object $form Fluent Forms form object.
	 * @return object
	 */
	public function inject_conversational_checkbox( object $form ): object {
		if ( '' === $this->get_checkbox_html() || ! $this->is_conversational_form( $form ) ) {
			return $form;
		}

		return ConversationalFieldInjector::inject(
			$form,
			$this->get_checkbox_field_name(),
			(string) $this->get_label_text(),
			! empty( $this->options['precheck'] )
		);
	}

	/**
	 * Subscribe a Fluent Forms submission when the opt-in was checked.
	 *
	 * @param int|string           $insert_id Submission ID.
	 * @param array<string, mixed> $form_data Normalized submission data.
	 * @param object               $form      Fluent Forms form object.
	 * @return void
	 */
	public function handle_submission( $insert_id, array $form_data, object $form ): void {
		if ( ! $this->submission_opted_in( $form_data ) || $this->is_spam_submission( (int) $insert_id ) ) {
			return;
		}

		$payload = SubscriptionDataBuilder::build( $form, $form_data );
		if ( ! is_email( $payload['EMAIL'] ) ) {
			return;
		}

		$this->perform_subscribe( $payload, $insert_id );
	}

	/**
	 * Check whether Fluent Forms is installed.
	 *
	 * @return bool
	 */
	public function is_installed() {
		return defined( 'FLUENTFORM' );
	}

	/**
	 * Call the parent MC4WP subscribe method.
	 *
	 * @param array<string, string> $data              Subscriber payload.
	 * @param int|string            $related_object_id Related object ID.
	 * @return bool
	 */
	protected function perform_subscribe( array $data, $related_object_id = 0 ): bool {
		return parent::subscribe( $data, $related_object_id );
	}

	/**
	 * Return the MC4WP checkbox field name.
	 *
	 * @return string
	 */
	private function get_checkbox_field_name(): string {
		return '_mc4wp_subscribe_' . $this->slug;
	}

	/**
	 * Read the serialized AJAX payload from the current request.
	 *
	 * @return string|null
	 */
	private function get_posted_request_data(): ?string {
		$value = filter_input( INPUT_POST, 'data', FILTER_UNSAFE_RAW );
		if ( is_string( $value ) && '' !== $value ) {
			return $this->unslash_string( $value );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Fluent Forms has already validated the request before invoking the submission_inserted action.
		if ( isset( $_POST['data'] ) && is_string( $_POST['data'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing -- Fluent Forms has already validated the request before invoking the submission_inserted action.
			return $this->unslash_string( $_POST['data'] );
		}

		return null;
	}

	/**
	 * Determine whether a Fluent Forms submission opted in.
	 *
	 * @param array<string, mixed> $form_data Submitted form data.
	 * @return bool
	 */
	private function submission_opted_in( array $form_data ): bool {
		if ( ! empty( $this->options['implicit'] ) ) {
			return true;
		}

		$checkbox_name = $this->get_checkbox_field_name();
		$value         = $form_data[ $checkbox_name ] ?? null;

		if ( $this->is_checked_value( $value ) ) {
			return true;
		}

		// Fluent Forms drops fields that are not in the saved form schema, so read the raw request.
		// Fluent Forms AJAX submissions structure all inputs under `$_POST['data']` as a URL-encoded string.
		$raw_request_data = $this->get_posted_request_data();
		if ( is_string( $raw_request_data ) && '' !== $raw_request_data ) {
			parse_str( $raw_request_data, $parsed_data );
			if ( isset( $parsed_data[ $checkbox_name ] ) && $this->is_checked_value( $parsed_data[ $checkbox_name ] ) ) {
				return true;
			}
		}

		return $this->checkbox_was_checked();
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

	/**
	 * Determine whether the given Fluent Forms form is conversational.
	 *
	 * @param object $form Fluent Forms form object.
	 * @return bool
	 */
	private function is_conversational_form( object $form ): bool {
		$form_id = isset( $form->id ) ? (int) $form->id : 0;
		if ( $form_id <= 0 ) {
			return false;
		}

		$helper_class = '\FluentForm\App\Helpers\Helper';
		if ( ! class_exists( $helper_class ) || ! method_exists( $helper_class, 'isConversionForm' ) ) {
			return false;
		}

		return (bool) $helper_class::isConversionForm( $form_id );
	}

	/**
	 * Remove request slashes while remaining test-friendly outside WordPress.
	 *
	 * @param string $value Raw request value.
	 * @return string
	 */
	private function unslash_string( string $value ): string {
		if ( function_exists( 'wp_unslash' ) ) {
			return (string) wp_unslash( $value );
		}

		return stripslashes( $value );
	}
}
