<?php
/**
 * HappyForms integration hook registrar.
 *
 * @package SPMC4WP\Integrations\HappyForms
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\HappyForms;

/**
 * Registers HappyForms rendering and submission hooks.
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
	 * Register all HappyForms hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'happyforms_form_submit_before', array( $this->integration, 'render_checkbox' ), 20, 1 );
		add_action( 'happyforms_submission_success', array( $this->integration, 'handle_submission' ), 20, 3 );
	}
}
