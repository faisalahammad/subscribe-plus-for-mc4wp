<?php
/**
 * WishList Member registration form injector.
 *
 * @package SPMC4WP\Integrations\WishlistMemberX
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\WishlistMemberX;

/**
 * Injects the MC4WP checkbox into WishList Member registration markup.
 */
final class RegistrationFormInjector {
	/**
	 * Inject markup into the new-user registration form before its closing tag.
	 *
	 * @param string $content  Full registration page markup.
	 * @param string $markup   HTML to inject.
	 * @return string
	 */
	public static function inject( string $content, string $markup ): string {
		if ( '' === $markup || false === strpos( $content, 'frm_new_user_reg' ) ) {
			return $content;
		}

		$pattern = '/(<form\b[^>]*id=(["\'])frm_new_user_reg\2[^>]*>.*?)(<\/form>)/is';

		return (string) preg_replace( $pattern, '$1' . $markup . '$3', $content, 1 );
	}
}
