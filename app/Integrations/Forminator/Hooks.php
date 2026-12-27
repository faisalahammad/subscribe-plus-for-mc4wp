<?php
/**
 * Forminator integration hook registrar.
 *
 * @package SPMC4WP\Integrations\Forminator
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\Forminator;

defined( 'ABSPATH' ) || exit;

/**
 * Registers Forminator rendering and submission hooks.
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
	 * Register all Forminator hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'forminator_cform_render_fields', array( $this->integration, 'inject_checkbox_wrapper' ), 20, 2 );
		add_filter( 'forminator_render_fields_markup', array( $this->integration, 'replace_checkbox_placeholder' ), 20, 1 );
		add_action( 'forminator_custom_form_submit_before_set_fields', array( $this->integration, 'handle_submission' ), 20, 3 );
	}
}
