<?php
/**
 * HappyForms integration hook registrar.
 *
 * @package SPMC4WP\Integrations\HappyForms
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\HappyForms;

defined( 'ABSPATH' ) || exit;

/**
 * Registers HappyForms field and submission hooks.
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
		// HappyForms loads its field library on init, priority 0.
		add_action( 'init', array( $this->integration, 'register_field' ) );
		add_action( 'happyforms_submission_success', array( $this->integration, 'handle_submission' ), 20, 2 );
	}
}
