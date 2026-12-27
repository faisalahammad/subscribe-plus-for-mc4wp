<?php
/**
 * WS Form MC4WP integration.
 *
 * @package SPMC4WP\Integrations\WsForm
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\WsForm;

defined( 'ABSPATH' ) || exit;

/**
 * Connects the WS Form Mailchimp action to MC4WP.
 */
class Integration extends \MC4WP_Integration {
	/**
	 * Constructor.
	 *
	 * @param string $slug    Integration slug.
	 * @param array  $options MC4WP integration options.
	 */
	public function __construct( $slug, array $options ) {
		parent::__construct( $slug, $options );

		$this->name        = 'WS Form';
		$this->description = __( 'Subscribes WS Form submitters when they opt in.', 'subscribe-plus-for-mc4wp' );
	}

	/**
	 * Register WS Form runtime hooks.
	 *
	 * @return void
	 */
	protected function add_hooks() {
		add_action( Definition::ACTION_HOOK, array( $this, 'subscribe_from_ws_form' ), 10, 5 );
	}

	/**
	 * Subscribe a WS Form submitter from the action handoff.
	 *
	 * @param array<string, string> $subscriber_data Normalized subscriber data.
	 * @param string                $list_id         Mailchimp audience ID.
	 * @param bool                  $double_optin    Whether double opt-in is enabled.
	 * @param bool                  $update_existing Whether existing subscribers should be updated.
	 * @param int                   $form_id         Related WS Form ID.
	 * @return void
	 */
	public function subscribe_from_ws_form( array $subscriber_data, string $list_id, bool $double_optin = true, bool $update_existing = false, int $form_id = 0 ): void {
		if ( '' === $list_id || ! is_email( $subscriber_data['EMAIL'] ?? '' ) ) {
			return;
		}

		$original_options = $this->options;

		$this->options['double_optin']    = $double_optin;
		$this->options['update_existing'] = $update_existing;
		$this->options['lists']           = array( $list_id );

		$this->perform_subscribe( $subscriber_data, $form_id );

		$this->options = $original_options;
	}

	/**
	 * Check whether WS Form is installed.
	 *
	 * @return bool
	 */
	public function is_installed() {
		return defined( 'WS_FORM_VERSION' ) || class_exists( 'WS_Form' ) || class_exists( 'WS_Form_Action' );
	}

	/**
	 * Call the parent MC4WP subscribe method.
	 *
	 * @param array<string, string> $data              Subscriber payload.
	 * @param int|string            $related_object_id Related object ID.
	 * @return bool
	 */
	protected function perform_subscribe( array $data, $related_object_id = 0 ): bool {
		return parent::subscribe( $data, $related_object_id );
	}
}
