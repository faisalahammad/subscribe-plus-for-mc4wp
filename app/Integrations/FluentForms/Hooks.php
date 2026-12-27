<?php
/**
 * Fluent Forms integration hook registrar.
 *
 * @package SPMC4WP\Integrations\FluentForms
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\FluentForms;

defined( 'ABSPATH' ) || exit;

/**
 * Registers Fluent Forms field and submission hooks.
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
		$this->integration->register_field();
		add_action( 'fluentform/submission_inserted', array( $this->integration, 'handle_submission' ), 20, 3 );
	}
}
