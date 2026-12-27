<?php
/**
 * Shared defaults for the Mailchimp form fields.
 *
 * @package SPMC4WP\Integrations
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * Provides the label and Mailchimp lists offered in form builders.
 */
final class FieldDefaults {
	/**
	 * Default checkbox label.
	 *
	 * @return string
	 */
	public static function label(): string {
		return __( 'Sign me up for the newsletter!', 'subscribe-plus-for-mc4wp' );
	}

	/**
	 * Mailchimp lists as ID => name.
	 *
	 * Only call this in a form builder: it can request the lists from Mailchimp.
	 *
	 * @return array<string, string>
	 */
	public static function lists(): array {
		if ( ! class_exists( '\MC4WP_MailChimp' ) ) {
			return array();
		}

		$lists = array();
		foreach ( ( new \MC4WP_MailChimp() )->get_lists() as $list ) {
			$lists[ (string) $list->id ] = (string) $list->name;
		}

		return $lists;
	}

	/**
	 * The list a new field starts with.
	 *
	 * @return string
	 */
	public static function default_list(): string {
		return (string) ( array_key_first( self::lists() ) ?? '' );
	}
}
