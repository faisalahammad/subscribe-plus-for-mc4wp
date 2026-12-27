<?php
/**
 * Everest Forms integration hook registrar.
 *
 * @package SPMC4WP\Integrations\EverestForms
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\EverestForms;

defined( 'ABSPATH' ) || exit;

/**
 * Registers Everest Forms field and submission hooks.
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
		add_filter( 'everest_forms_fields', array( $this->integration, 'register_field' ) );
		add_action( 'everest_forms_process_complete', array( $this->integration, 'handle_submission' ), 20, 4 );
	}
}
