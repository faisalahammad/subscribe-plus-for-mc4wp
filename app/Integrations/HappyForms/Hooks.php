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
		add_action( 'happyforms_form_submit_before', array( $this, 'enqueue_frontend_styles' ), 5, 1 );
		add_action( 'happyforms_form_submit_before', array( $this->integration, 'render_checkbox' ), 20, 1 );
		add_action( 'happyforms_submission_success', array( $this->integration, 'handle_submission' ), 20, 3 );
	}

	/**
	 * Enqueue frontend CSS for HappyForms checkbox alignment.
	 *
	 * Runs before the checkbox markup is rendered so the stylesheet is loaded
	 * only on forms where the injected MC4WP checkbox appears.
	 *
	 * @param array<string, mixed> $form HappyForms form data.
	 * @return void
	 */
	public function enqueue_frontend_styles( array $form ): void {
		unset( $form );

		if ( ! wp_style_is( 'spmc4wp-happyforms-frontend', 'enqueued' ) ) {
			wp_enqueue_style(
				'spmc4wp-happyforms-frontend',
				SPMC4WP_URL . 'assets/build/happyforms-frontend.css',
				array(),
				SPMC4WP_VERSION
			);
		}
	}
}
