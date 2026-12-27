<?php
/**
 * Shared WS Form integration identifiers.
 *
 * @package SPMC4WP\Integrations\WsForm
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\WsForm;

defined( 'ABSPATH' ) || exit;

/**
 * Shared identifiers for the WS Form integration.
 */
final class Definition {
	/**
	 * Mailchimp field type key.
	 */
	public const FIELD_TYPE = 'spmc4wp_mailchimp_optin';

	/**
	 * Mailchimp action ID.
	 */
	public const ACTION_ID = 'spmc4wp_mailchimp';

	/**
	 * Mailchimp opt-in field data grid key.
	 */
	public const GRID_META_KEY = 'spmc4wp_data_grid_checkbox';

	/**
	 * Action hook used to hand off subscription intent.
	 */
	public const ACTION_HOOK = 'spmc4wp_ws_form_subscribe';

	/**
	 * Build an action meta key.
	 *
	 * @param string $suffix Action meta suffix.
	 * @return string
	 */
	public static function meta_key( string $suffix ): string {
		return 'action_' . self::ACTION_ID . '_' . $suffix;
	}
}
