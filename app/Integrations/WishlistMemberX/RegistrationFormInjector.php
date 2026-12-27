<?php
/**
 * WishList Member registration form injector.
 *
 * @package SPMC4WP\Integrations\WishlistMemberX
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\WishlistMemberX;

defined( 'ABSPATH' ) || exit;

/**
 * Injects the MC4WP checkbox into WishList Member registration markup.
 */
final class RegistrationFormInjector {
	/**
	 * Inject markup into the new-user registration form before the submit button.
	 *
	 * @param string $content  Full registration page markup.
	 * @param string $markup   HTML to inject.
	 * @return string
	 */
	public static function inject( string $content, string $markup ): string {
		if ( '' === $markup || false === strpos( $content, 'frm_new_user_reg' ) ) {
			return $content;
		}

		// A "$" or a backslash in the label would otherwise be read as a preg_replace() reference.
		$markup = addcslashes( $markup, '\\$' );

		// Insert before the submit button for better UX (checkbox above submit button).
		$pattern = '/(<input\b[^>]*id=(["\'])wlm_new_user_submit_button\2[^>]*>)/is';
		$result  = preg_replace( $pattern, $markup . '$1', $content, 1 );

		// Fallback: if submit button not found, insert before closing form tag.
		if ( null === $result || $result === $content ) {
			$pattern = '/(<form\b[^>]*id=(["\'])frm_new_user_reg\2[^>]*>.*?)(<\/form>)/is';
			$result  = (string) preg_replace( $pattern, '$1' . $markup . '$3', $content, 1 );
		}

		return (string) $result;
	}
}
