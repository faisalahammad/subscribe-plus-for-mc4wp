<?php
/**
 * Bit Form MC4WP integration.
 *
 * @package SPMC4WP\Integrations\BitForm
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\BitForm;

/**
 * Handles Bit Form checkbox rendering and subscriptions.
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

		$this->name        = 'Bit Form';
		$this->description = 'Subscribes Bit Form submitters when they opt in.';
	}

	/**
	 * Register Bit Form hooks.
	 *
	 * @return void
	 */
	protected function add_hooks() {
		( new Hooks( $this ) )->register();
	}

	/**
	 * Inject the MC4WP opt-in checkbox into the Bit Form fields object.
	 *
	 * Bit Form's rendering pipeline has no "before submit button" action hook,
	 * so we hook into bitform_filter_after_workflow_onload_fields (which runs
	 * after workflow processing, before HTML generation) and append the
	 * checkbox HTML to the submit button's helperTxt property.
	 *
	 * Bit Form's ClassicInputWrapper::helperText() renders whatever is in
	 * $field->helperTxt immediately after the field input, which places our
	 * MC4WP checkbox visually below the submit button and inside the <form> tag.
	 *
	 * @param object     $fields  Bit Form fields object (stdClass map of field objects).
	 * @param int|string $form_id Bit Form form ID.
	 * @return object                 Modified fields object.
	 */
	public function inject_checkbox_into_fields( object $fields, $form_id ): object {
		unset( $form_id );

		ob_start();
		$this->output_checkbox();
		$checkbox_html = ob_get_clean();

		if ( '' === $checkbox_html ) {
			return $fields;
		}

		foreach ( $fields as $field_key => $field ) {
			if (
				isset(
					$field->typ,
					// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Bit Form uses btnTyp in its field objects.
					$field->btnTyp
				)
				&& 'button' === $field->typ
				// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Bit Form uses btnTyp in its field objects.
				&& 'submit' === $field->btnTyp
			) {
				// The helperTxt block is rendered natively by Bit Form inside the input wrapper,
				// which is perfectly suitable for appending our checkbox. Note that button fields
				// deliberately skip rendering subtitle, so helperTxt must be used.
				//
				// Bit Form renders the helper text AFTER the button field wrapper in the DOM.
				// A separate stylesheet (bitform-frontend.css) applies flexbox ordering to
				// visually reposition the checkbox ABOVE the submit button.
				// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Bit Form uses helperTxt in its field objects.
					$existing_helper_txt = isset( $field->helperTxt ) ? $field->helperTxt : '';
				// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Bit Form uses helperTxt in its field objects.
				$fields->{$field_key}->helperTxt = $existing_helper_txt . $checkbox_html;
				break;
			}
		}

		return $fields;
	}

	/**
	 * Process a Bit Form entry after it has been saved to the database.
	 *
	 * Signature matches bitform_after_save_entry_success:
	 *   do_action( 'bitform_after_save_entry_success', $this, $submitted_data, $form_id, $entry_id )
	 *
	 * Bit Form strips any field that is not declared in the form schema from
	 * $submitted_data (via validateFormSubmission). Our opt-in checkbox is
	 * added by MC4WP and is NOT in the Bit Form schema, so we must inspect
	 * the raw $_POST superglobal to detect whether the visitor checked it.
	 *
	 * @param object               $form_instance Bit Form FormManager instance.
	 * @param array<string, mixed> $submitted_data Entry values keyed by Bit Form field key.
	 * @param int|string           $form_id        Bit Form form ID.
	 * @param int                  $entry_id       Database entry ID.
	 * @return void
	 */
	public function handle_submission( $form_instance, array $submitted_data, $form_id, int $entry_id ): void {
		if ( ! $this->submission_opted_in() ) {
			return;
		}

		$payload = SubscriptionDataBuilder::build( $form_instance, $submitted_data );
		if ( ! is_email( $payload['EMAIL'] ) ) {
			return;
		}

		$this->perform_subscribe( $payload, $entry_id );
	}

	/**
	 * Check whether Bit Form is installed.
	 *
	 * We test for the BITFORMS_VERSION constant defined in the plugin's main
	 * file, which loads unconditionally and therefore provides a reliable
	 * detection point regardless of whether the plugin is network-activated.
	 *
	 * @return bool
	 */
	public function is_installed() {
		return defined( 'BITFORMS_VERSION' );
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
	 * Determine whether the opt-in checkbox was checked in the current request.
	 *
	 * Because Bit Form removes unknown fields from $submitted_data via its own
	 * schema validation, we fall back to inspecting $_POST directly. MC4WP
	 * always appends a hidden input with value "0" and optionally a checkbox
	 * with value "1". However, custom setups may send "on", "yes", or "true",
	 * which we must also explicitly allow.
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
	 * Return the MC4WP checkbox field name.
	 *
	 * @return string
	 */
	private function get_checkbox_field_name(): string {
		return '_mc4wp_subscribe_' . $this->slug;
	}

	/**
	 * Read a checkbox value from the current request.
	 *
	 * Bit Form strips unknown fields before invoking the save-success hook, so the
	 * raw checkbox value is only available from the already-accepted request data.
	 *
	 * @param string $checkbox_name Checkbox field name.
	 * @return mixed
	 */
	private function get_request_value( string $checkbox_name ) {
		$post_value = $this->read_input_var( INPUT_POST, $checkbox_name );
		if ( null !== $post_value ) {
			return $post_value;
		}

		return $this->read_input_var( INPUT_GET, $checkbox_name );
	}

	/**
	 * Read and unslash a request value from the selected input source.
	 *
	 * @param int    $input_type    PHP input source constant.
	 * @param string $checkbox_name Checkbox field name.
	 * @return mixed
	 */
	private function read_input_var( int $input_type, string $checkbox_name ) {
		$value = filter_input( $input_type, $checkbox_name, FILTER_DEFAULT, FILTER_REQUIRE_ARRAY );
		if ( null === $value ) {
			$value = filter_input( $input_type, $checkbox_name, FILTER_UNSAFE_RAW );
		}

		if ( null !== $value ) {
			return $this->unslash_request_value( $value );
		}

		if ( INPUT_POST === $input_type ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing -- Bit Form already validated and saved the submission before this observer hook runs.
			return isset( $_POST[ $checkbox_name ] ) ? $this->unslash_request_value( $_POST[ $checkbox_name ] ) : null;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Recommended -- Read-only fallback used outside the WordPress runtime and in CLI tests.
		return isset( $_GET[ $checkbox_name ] ) ? $this->unslash_request_value( $_GET[ $checkbox_name ] ) : null;
	}

	/**
	 * Remove request slashes while remaining test-friendly outside WordPress.
	 *
	 * @param mixed $value Raw request value.
	 * @return mixed
	 */
	private function unslash_request_value( $value ) {
		if ( function_exists( 'wp_unslash' ) ) {
			return wp_unslash( $value );
		}

		if ( is_array( $value ) ) {
			return array_map( array( $this, 'unslash_request_value' ), $value );
		}

		return is_string( $value ) ? stripslashes( $value ) : $value;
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
