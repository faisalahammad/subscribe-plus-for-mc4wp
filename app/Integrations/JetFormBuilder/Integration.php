<?php
/**
 * JetFormBuilder MC4WP integration.
 *
 * @package SPMC4WP\Integrations\JetFormBuilder
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\JetFormBuilder;

defined( 'ABSPATH' ) || exit;

use SPMC4WP\Integrations\FormFieldIntegration;

/**
 * Subscribes JetFormBuilder submitters who ticked the Mailchimp field.
 */
class Integration extends FormFieldIntegration {
	/**
	 * Constructor.
	 *
	 * @param string $slug    Integration slug.
	 * @param array  $options MC4WP integration options.
	 */
	public function __construct( $slug, array $options ) {
		parent::__construct( $slug, $options );

		$this->name        = 'JetFormBuilder';
		$this->description = __( 'Add the Mailchimp field to a JetFormBuilder form to subscribe people who tick it. The label, list and double opt-in are set on the field.', 'subscribe-plus-for-mc4wp' );
	}

	/**
	 * Register JetFormBuilder hooks.
	 *
	 * @return void
	 */
	protected function add_hooks() {
		( new Hooks( $this ) )->register();
	}

	/**
	 * Add the Mailchimp block to the JetFormBuilder editor.
	 *
	 * @param object $blocks JetFormBuilder blocks module.
	 * @return void
	 */
	public function register_field( object $blocks ): void {
		// The field reuses the checkbox renderer that JetFormBuilder ships in its option-field module.
		if ( class_exists( '\JFB_Modules\Option_Field\Blocks\Checkbox\Block_Render' ) ) {
			$blocks->register_block_type( new OptinField() );
		}
	}

	/**
	 * Subscribe for each ticked Mailchimp field in a successful JetFormBuilder submission.
	 *
	 * @param object $handler    JetFormBuilder form handler instance.
	 * @param bool   $is_success Whether submission completed successfully.
	 * @return void
	 */
	public function handle_submission( object $handler, bool $is_success ): void {
		if ( ! $is_success || ! function_exists( 'jet_fb_context' ) ) {
			return;
		}

		$context = jet_fb_context();
		$payload = SubscriptionDataBuilder::build( $context->resolve_request() );

		foreach ( $context->iterate_parsers() as $parser ) {
			if ( 'spmc4wp-optin' !== $parser->get_type() || '1' !== (string) $parser->get_value() ) {
				continue;
			}

			$settings = $parser->get_settings();
			$this->subscribe_from_field(
				$payload,
				(string) ( $settings['spmc4wp_list'] ?? '' ),
				(bool) ( $settings['spmc4wp_double_optin'] ?? true ),
				(int) $handler->get_form_id()
			);
		}
	}

	/**
	 * Check whether JetFormBuilder is installed.
	 *
	 * @return bool
	 */
	public function is_installed() {
		return defined( 'JET_FORM_BUILDER_VERSION' ) || function_exists( 'jet_fb_handler' ) || class_exists( '\Jet_Form_Builder\Form_Handler' );
	}
}
