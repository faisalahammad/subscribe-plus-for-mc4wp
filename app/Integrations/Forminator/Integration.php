<?php
/**
 * Forminator MC4WP integration.
 *
 * @package SPMC4WP\Integrations\Forminator
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\Forminator;

/**
 * Connects Forminator custom-form submissions to MC4WP.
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

		$this->name        = 'Forminator';
		$this->description = 'Subscribes Forminator submitters when they opt in.';
	}

	/**
	 * Register Forminator hooks.
	 *
	 * @return void
	 */
	protected function add_hooks() {
		( new Hooks( $this ) )->register();
	}

	/**
	 * Inject the MC4WP checkbox into Forminator custom-form wrappers.
	 *
	 * We append a synthetic HTML field instead of a native Forminator checkbox
	 * field because this integration does not register itself in Forminator's
	 * field schema. The checkbox is therefore rendered inside the form UI but
	 * intentionally read back from the accepted request, not Forminator's saved
	 * field map.
	 *
	 * @param array<int, array<string, mixed>> $wrappers Existing wrapper data.
	 * @param int|string                       $form_id  Forminator form ID.
	 * @return array<int, array<string, mixed>>
	 */
	public function inject_checkbox_wrapper( array $wrappers, $form_id ): array {
		$form_id       = sanitize_html_class( (string) $form_id );
		$wrapper_id    = 'wrapper-spmc4wp-forminator-' . $form_id;
		$checkbox_html = $this->get_forminator_checkbox_markup();

		foreach ( $wrappers as $wrapper ) {
			if ( ( $wrapper['wrapper_id'] ?? '' ) === $wrapper_id ) {
				return $wrappers;
			}
		}

		$wrappers[] = array(
			'wrapper_id' => $wrapper_id,
			'fields'     => array(
				array(
					'element_id'   => 'html-spmc4wp-forminator-' . $form_id,
					'type'         => 'html',
					'field_label'  => '',
					'variations'   => $checkbox_html,
					'cols'         => 12,
					'wrapper_id'   => $wrapper_id . '-field',
					'custom-class' => 'spmc4wp-forminator-wrapper',
				),
			),
		);

		return $wrappers;
	}

	/**
	 * Subscribe a Forminator submission when the visitor opted in.
	 *
	 * @param object                           $entry            Saved Forminator entry model.
	 * @param int|string                       $form_id          Submitted form ID.
	 * @param array<int, array<string, mixed>> $field_data_array Normalized Forminator field data.
	 * @return void
	 */
	public function handle_submission( object $entry, $form_id, array $field_data_array ): void {
		if ( ! $this->submission_opted_in() ) {
			return;
		}

		if ( ! class_exists( '\Forminator_Base_Form_Model' ) ) {
			return;
		}

		$form = \Forminator_Base_Form_Model::get_model( $form_id );
		if ( ! is_object( $form ) ) {
			return;
		}

		$payload = SubscriptionDataBuilder::build( $form, $field_data_array );
		if ( ! is_email( $payload['EMAIL'] ) ) {
			return;
		}

		$entry_id = $entry->entry_id ?? 0;
		$this->perform_subscribe( $payload, $entry_id );
	}

	/**
	 * Check whether Forminator is installed.
	 *
	 * @return bool
	 */
	public function is_installed() {
		return defined( 'FORMINATOR_VERSION' ) || class_exists( 'Forminator_CForm_Front_Action' );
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
	 * Determine whether the current Forminator submission opted in.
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
	 * Read a request value after Forminator has validated the submission nonce.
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
	 * Build Forminator-compatible checkbox markup.
	 *
	 * @return string
	 */
	private function get_forminator_checkbox_markup(): string {
		$checked = ! empty( $this->options['precheck'] ) ? ' checked="checked"' : '';
		$label   = wp_kses_post( (string) $this->options['label'] );

		return sprintf(
			'<div class="forminator-field spmc4wp-forminator-checkbox"><input type="hidden" name="%1$s" value="0" /><div class="forminator-checkbox__wrapper"><label class="forminator-checkbox"><input type="checkbox" name="%1$s" value="1" class="forminator-checkbox--input"%2$s /><span class="forminator-checkbox-box" aria-hidden="true"></span><span class="forminator-checkbox-label">%3$s</span></label></div></div>',
			esc_attr( $this->checkbox_name ),
			$checked,
			$label
		);
	}
}
