<?php
declare(strict_types=1);

require_once dirname( __DIR__, 3 ) . '/app/Integrations/WishlistMemberX/RegistrationFormInjector.php';

use SPMC4WP\Integrations\WishlistMemberX\RegistrationFormInjector;
use SPMC4WP\Tests\Support\LegacyTestCase;

/**
 * @runInSeparateProcess
 * @preserveGlobalState disabled
 */
final class RegistrationFormInjectorTest extends LegacyTestCase {
	public function test_injects_checkbox_inside_registration_form(): void {
		$html     = '<div class="wlm_regform_container wlm_regform_new_user"><form method="post" id="frm_new_user_reg" action="/register"><input type="text" name="email" /></form></div>';
		$checkbox = '<p class="mc4wp-checkbox-wrap"><input type="checkbox" name="_mc4wp_subscribe_wishlist-member-x" value="1" /></p>';
		$output   = RegistrationFormInjector::inject( $html, $checkbox );

		$this->assertStringContainsString(
			'<input type="text" name="email" />' . $checkbox . '</form>',
			$output
		);
		$this->assertStringNotContainsString(
			'</form></div>' . $checkbox,
			$output
		);
	}
}
