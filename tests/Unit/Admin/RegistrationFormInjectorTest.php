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
		$html     = '<div class="wlm_regform_container wlm_regform_new_user"><form method="post" id="frm_new_user_reg" action="/register"><input type="text" name="email" /><input type="submit" id="wlm_new_user_submit_button" value="Submit Registration" /></form></div>';
		$checkbox = '<p class="mc4wp-checkbox-wrap"><input type="checkbox" name="_mc4wp_subscribe_wishlist-member-x" value="1" /></p>';
		$output   = RegistrationFormInjector::inject( $html, $checkbox );

		// Checkbox should appear before the submit button, not at the end of the form.
		$this->assertStringContainsString(
			$checkbox . '<input type="submit" id="wlm_new_user_submit_button"',
			$output
		);
		$this->assertStringNotContainsString(
			'</form></div>' . $checkbox,
			$output
		);
	}

	/**
	 * Fallback behavior: if no submit button found, insert before closing form tag.
	 */
	public function test_injects_checkbox_before_form_closing_tag_when_no_submit_button(): void {
		$html     = '<div class="wlm_regform_container wlm_regform_new_user"><form method="post" id="frm_new_user_reg" action="/register"><input type="text" name="email" /></form></div>';
		$checkbox = '<p class="mc4wp-checkbox-wrap"><input type="checkbox" name="_mc4wp_subscribe_wishlist-member-x" value="1" /></p>';
		$output   = RegistrationFormInjector::inject( $html, $checkbox );

		// Should fallback to inserting before </form> when no submit button.
		$this->assertStringContainsString(
			'<input type="text" name="email" />' . $checkbox . '</form>',
			$output
		);
	}
}
