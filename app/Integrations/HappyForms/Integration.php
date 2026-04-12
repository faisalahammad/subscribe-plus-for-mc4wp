<?php
/**
 * HappyForms MC4WP integration.
 *
 * @package SPMC4WP\Integrations\HappyForms
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\HappyForms;

/**
 * Connects HappyForms submissions to MC4WP.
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

		$this->name        = 'HappyForms';
		$this->description = 'Subscribes HappyForms submitters when they opt in.';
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
	 * Render the MC4WP checkbox before the HappyForms submit button.
	 *
	 * @param array<string, mixed> $form HappyForms form data.
	 * @return void
	 */
	public function render_checkbox( array $form ): void {
		if ( empty( $form['ID'] ) ) {
			return;
		}

		echo wp_kses_post( $this->get_checkbox_markup() );
	}

	/**
	 * Subscribe a HappyForms submission when the visitor opted in.
	 *
	 * @param array<string, mixed> $submission Validated HappyForms submission values.
	 * @param array<string, mixed> $form       HappyForms form data.
	 * @param array<string, mixed> $message    HappyForms message payload.
	 * @return void
	 */
	public function handle_submission( array $submission, array $form, array $message ): void {
		unset( $message );

		if ( ! $this->submission_opted_in() ) {
			return;
		}

		$payload = SubscriptionDataBuilder::build( $form, $submission );
		if ( ! is_email( $payload['EMAIL'] ) ) {
			return;
		}

		$related_object_id = (int) ( $form['ID'] ?? 0 );
		$this->perform_subscribe( $payload, $related_object_id );
	}

	/**
	 * Check whether HappyForms is installed.
	 *
	 * @return bool
	 */
	public function is_installed() {
		return defined( 'HAPPYFORMS_VERSION' ) || function_exists( 'HappyForms' ) || class_exists( 'HappyForms' );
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
	 * Determine whether the current HappyForms submission opted in.
	 *
	 * @return bool
	 */
	private function submission_opted_in(): bool {
		if ( ! empty( $this->options['implicit'] ) ) {
			return true;
		}

		$value = $this->get_request_value( $this->checkbox_name );

		return $this->is_checked_value( $value );
	}

	/**
	 * Read a request value from the merged request payload.
	 *
	 * @param string $key Request key.
	 * @return mixed
	 */
	private function get_request_value( string $key ) {
		$value = $this->get_data()[ $key ] ?? null;

		if ( function_exists( 'wp_unslash' ) ) {
			return wp_unslash( $value );
		}

		return $value;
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

		return in_array( $value, array( '1', 'true', 'yes', 'on', 'checked' ), true );
	}

	/**
	 * Build HappyForms-compatible checkbox markup.
	 *
	 * @return string
	 */
	private function get_checkbox_markup(): string {
		$checked = ! empty( $this->options['precheck'] ) ? ' checked="checked"' : '';
		$label   = wp_kses_post( (string) $this->options['label'] );

		return sprintf(
			'<div class="happyforms-form__part happyforms-part happyforms-part--submit spmc4wp-happyforms-checkbox"><div class="happyforms-part-wrap"><div class="happyforms-part__el"><input type="hidden" name="%1$s" value="0" /><label class="option-label"><input type="checkbox" class="happyforms-visuallyhidden happyforms-checkbox" name="%1$s" value="1"%2$s /><span class="checkmark" aria-hidden="true"></span><span class="label-wrap"><span class="label">%3$s</span></span></label></div></div></div>',
			esc_attr( $this->checkbox_name ),
			$checked,
			$label
		);
	}
}
