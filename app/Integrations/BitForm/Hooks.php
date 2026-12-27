<?php
/**
 * Bit Form integration hook registrar.
 *
 * @package SPMC4WP\Integrations\BitForm
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\BitForm;

defined( 'ABSPATH' ) || exit;

/**
 * Registers Bit Form rendering and submission hooks.
 */
final class Hooks {
	/**
	 * Integration instance.
	 *
	 * @var Integration
	 */
	private Integration $integration;

	/**
	 * Constructor.
	 *
	 * @param Integration $integration Integration instance.
	 */
	public function __construct( Integration $integration ) {
		$this->integration = $integration;
	}

	/**
	 * Register all Bit Form hooks.
	 *
	 * Rendering:
	 *   bitform_filter_after_workflow_onload_fields runs after workflow on-load
	 *   processing and before the form HTML is generated. We use it to inject
	 *   a checkbox placeholder into the submit button's helperTxt property so
	 *   it is rendered natively by Bit Form's theme engine.
	 *   Filter signature: ( object $fields, int|string $form_id ) -> object $fields
	 *
	 *   Bit Form strips inputs from helperTxt with wp_kses_post(). pre_kses swaps
	 *   the placeholder for the checkbox when Bit Form filters the whole form,
	 *   whose allow list does include inputs.
	 *
	 * Submission:
	 *   bitform_after_save_entry_success fires once the DB transaction has
	 *   committed, guaranteeing the entry exists before we subscribe.
	 *   Hook signature: ( $form_instance, $submitted_data, $form_id, $entry_id )
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'bitform_filter_after_workflow_onload_fields', array( $this, 'enqueue_frontend_styles' ), 5, 2 );
		add_filter( 'bitform_filter_after_workflow_onload_fields', array( $this->integration, 'inject_checkbox_into_fields' ), 10, 2 );
		add_filter( 'pre_kses', array( $this->integration, 'replace_checkbox_placeholder' ), 10, 2 );
		add_action( 'bitform_after_save_entry_success', array( $this->integration, 'handle_submission' ), 20, 4 );
		add_action( 'bitform_update_entry', array( $this->integration, 'remember_draft' ), 20, 4 );
		add_action( 'bitform_after_update_entry_success', array( $this->integration, 'handle_completed_draft' ), 20, 4 );
	}

	/**
	 * Enqueue frontend CSS for checkbox positioning.
	 *
	 * Runs on the same filter as the checkbox injection but at an earlier
	 * priority.  This ensures the stylesheet is only loaded on pages that
	 * actually render a Bit Form.
	 *
	 * @param object     $fields  Bit Form fields object (passed through).
	 * @param int|string $form_id Bit Form form ID.
	 * @return object Unmodified $fields.
	 */
	public function enqueue_frontend_styles( object $fields, $form_id ): object {
		unset( $form_id );

		if ( ! wp_style_is( 'spmc4wp-bitform-frontend', 'enqueued' ) ) {
			wp_enqueue_style(
				'spmc4wp-bitform-frontend',
				SPMC4WP_URL . 'assets/build/bitform-frontend.css',
				array(),
				SPMC4WP_VERSION
			);
		}

		return $fields;
	}
}
