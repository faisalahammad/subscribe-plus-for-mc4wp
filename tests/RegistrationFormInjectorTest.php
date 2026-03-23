<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Integrations/WishlistMemberX/RegistrationFormInjector.php';

use SPMC4WP\Integrations\WishlistMemberX\RegistrationFormInjector;

function assert_contains(string $needle, string $haystack, string $message): void {
	if (false === strpos($haystack, $needle)) {
		fwrite(STDERR, $message . PHP_EOL . 'Missing: ' . $needle . PHP_EOL);
		exit(1);
	}
}

function assert_not_contains(string $needle, string $haystack, string $message): void {
	if (false !== strpos($haystack, $needle)) {
		fwrite(STDERR, $message . PHP_EOL . 'Unexpected: ' . $needle . PHP_EOL);
		exit(1);
	}
}

$html = '<div class="wlm_regform_container wlm_regform_new_user"><form method="post" id="frm_new_user_reg" action="/register"><input type="text" name="email" /></form></div>';
$checkbox = '<p class="mc4wp-checkbox-wrap"><input type="checkbox" name="_mc4wp_subscribe_wishlist-member-x" value="1" /></p>';

$output = RegistrationFormInjector::inject($html, $checkbox);

assert_contains(
	'<input type="text" name="email" />' . $checkbox . '</form>',
	$output,
	'Checkbox should be injected inside the Wishlist Member registration form before the closing form tag.'
);
assert_not_contains(
	'</form></div>' . $checkbox,
	$output,
	'Checkbox should not be appended outside the form container.'
);

echo 'RegistrationFormInjectorTest passed' . PHP_EOL;
