<?php
/**
 * Formidable integration hook registrar.
 *
 * @package SPMC4WP\Integrations\Formidable
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\Formidable;

defined( 'ABSPATH' ) || exit;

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
		add_filter( 'frm_available_fields', array( $this->integration, 'register_field' ) );
		add_filter( 'frm_get_field_type_class', array( $this->integration, 'get_field_class' ), 10, 2 );
		add_filter( 'frm_get_default_value', array( $this->integration, 'get_default_value' ), 10, 2 );
		add_action( 'frm_after_create_entry', array( $this->integration, 'handle_submission' ), 20, 3 );
	}
}
