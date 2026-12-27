<?php
/**
 * JetFormBuilder integration hook registrar.
 *
 * @package SPMC4WP\Integrations\JetFormBuilder
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\JetFormBuilder;

defined( 'ABSPATH' ) || exit;

/**
 * Registers JetFormBuilder field and submission hooks.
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
		add_action( 'jet-form-builder/blocks/register', array( $this->integration, 'register_field' ) );
		add_action( 'jet-form-builder/form-handler/after-send', array( $this->integration, 'handle_submission' ), 20, 2 );
	}
}
