<?php
/**
 * Base for integrations that add a Mailchimp field to a form builder.
 *
 * @package SPMC4WP\Integrations
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * Subscribes from settings stored on a form field instead of global integration options.
 */
abstract class FormFieldIntegration extends \MC4WP_Integration {
	/**
	 * Hide the global options: label, list, double opt-in and pre-check live on the field.
	 *
	 * @return array<int, string>
	 */
	public function get_ui_elements() {
		return array();
	}

	/**
	 * Subscribe with the settings of the field that was ticked.
	 *
	 * @param array<string, string> $payload           Subscriber payload.
	 * @param string                $list_id           Mailchimp list ID, empty when none was chosen.
	 * @param bool                  $double_optin      Whether double opt-in is enabled.
	 * @param int|string            $related_object_id Related entry or form ID.
	 * @return void
	 */
	protected function subscribe_from_field( array $payload, string $list_id, bool $double_optin, $related_object_id ): void {
		if ( ! is_email( $payload['EMAIL'] ?? '' ) ) {
			return;
		}

		$original_options = $this->options;

		// MC4WP logs a warning when the list is empty, so a field without a list is not silent.
		$this->options['lists']        = '' === $list_id ? array() : array( $list_id );
		$this->options['double_optin'] = $double_optin ? 1 : 0;

		$this->perform_subscribe( $payload, $related_object_id );

		$this->options = $original_options;
	}

	/**
	 * Call the parent MC4WP subscribe method.
	 *
	 * @param array<string, string> $data              Subscriber payload.
	 * @param int|string            $related_object_id Related object ID.
	 * @return bool
	 */
	protected function perform_subscribe( array $data, $related_object_id = 0 ): bool {
		return (bool) parent::subscribe( $data, $related_object_id );
	}
}
