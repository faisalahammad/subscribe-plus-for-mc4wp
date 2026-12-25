<?php
/**
 * Fluent Forms integration hook registrar.
 *
 * @package SPMC4WP\Integrations\FluentForms
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\FluentForms;

/**
 * Registers Fluent Forms rendering and submission hooks.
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
	 * Register all host-plugin hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'fluentform/render_item_submit_button', array( $this->integration, 'render_standard_checkbox' ), 5, 2 );
		// Multi-step forms render this instead of the submit button action.
		add_action( 'fluentform/render_item_step_end', array( $this->integration, 'render_standard_checkbox' ), 5, 2 );
		add_action( 'fluentform/submission_inserted', array( $this->integration, 'handle_submission' ), 20, 3 );
		add_filter( 'fluentform/rendering_form', array( $this->integration, 'inject_conversational_checkbox' ), 20, 1 );
	}
}
