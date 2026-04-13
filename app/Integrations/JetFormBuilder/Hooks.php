<?php
/**
 * JetFormBuilder integration hook registrar.
 *
 * @package SPMC4WP\Integrations\JetFormBuilder
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\JetFormBuilder;

/**
 * Registers JetFormBuilder rendering and submission hooks.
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
	 * Register all JetFormBuilder hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'jet-form-builder/before-render-field', array( $this->integration, 'render_checkbox_before_field' ), 20, 5 );
		add_filter( 'jet-form-builder/before-end-form', array( $this->integration, 'render_checkbox_before_end_form' ), 20, 2 );
		add_action( 'jet-form-builder/form-handler/after-send', array( $this->integration, 'handle_submission' ), 20, 2 );
	}
}
