<?php
/**
 * Formidable Forms MC4WP integration.
 *
 * @package SPMC4WP\Integrations\Formidable
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\Formidable;

/**
 * Connects Formidable submissions to MC4WP.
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

		$this->name        = 'Formidable Forms';
		$this->description = 'Subscribes Formidable submitters when they opt in.';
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
	 * Render the MC4WP checkbox near the Formidable submit button.
	 *
	 * @param array<string, mixed>|object|null $args Formidable hook arguments.
	 * @return void
	 */
	public function render_checkbox( $args = null ): void {
		unset( $args );

		$this->output_checkbox();
	}

	/**
	 * Subscribe a Formidable submission when the opt-in checkbox was checked.
	 *
	 * @param int|string           $entry_id Saved entry ID.
	 * @param int|string           $form_id  Submitted form ID.
	 * @param array<string, mixed> $args     Extra Formidable context.
	 * @return void
	 */
	public function handle_submission( $entry_id, $form_id, array $args = array() ): void {
		if ( ! empty( $args['is_child'] ) || ! $this->submission_opted_in() ) {
			return;
		}

		// Imported entries were not submitted by a visitor.
		if ( defined( 'WP_IMPORTING' ) && WP_IMPORTING ) {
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
		if ( ! is_array( $fields ) || array() === $fields ) {
			return;
		}

		$payload = SubscriptionDataBuilder::build( $fields, $entry );
		if ( ! is_email( $payload['EMAIL'] ) ) {
			return;
		}

		$this->perform_subscribe( $payload, $entry_id );
	}

	/**
	 * Check whether Formidable is installed.
	 *
	 * @return bool
	 */
	public function is_installed() {
		return class_exists( 'FrmHooksController' ) || class_exists( 'FrmEntry' );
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
	 * Determine whether the current Formidable submission opted in.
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
	 * Read a raw request value after the host plugin has processed submission security.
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

		return in_array( $value, array( '1', 'true', 'yes', 'on' ), true );
	}
}
