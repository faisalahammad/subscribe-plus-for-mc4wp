<?php
/**
 * Formidable integration hook registrar.
 *
 * @package SPMC4WP\Integrations\Formidable
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\Formidable;

/**
 * Registers Formidable hooks for the MC4WP integration.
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
	 * Register host-plugin hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'frm_before_submit_btn', array( $this->integration, 'render_checkbox' ), 20, 1 );
		add_action( 'frm_after_create_entry', array( $this->integration, 'handle_submission' ), 20, 3 );
	}
}
