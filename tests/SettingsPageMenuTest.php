<?php
declare(strict_types=1);

function __($text) {
	return $text;
}

function esc_html__($text) {
	return $text;
}

function esc_html($text) {
	return $text;
}

require_once dirname(__DIR__) . '/app/Admin/SettingsPage.php';

use SPMC4WP\Admin\SettingsPage;

function assert_true($condition, string $message): void {
	if (! $condition) {
		fwrite(STDERR, $message . PHP_EOL);
		exit(1);
	}
}

$page  = new SettingsPage();
$items = $page->add_menu_item(array());

assert_true(isset($items[0]['parent_slug']) && 'mailchimp-for-wp' === $items[0]['parent_slug'], 'Settings page should be added under the MC4WP menu.');
assert_true(isset($items[0]['slug']) && 'subscribe-plus' === $items[0]['slug'], 'Settings page should use an MC4WP submenu slug.');
assert_true(false === method_exists($page, 'register_settings'), 'Settings page should no longer expose a local settings registration method.');

echo 'SettingsPageMenuTest passed' . PHP_EOL;
