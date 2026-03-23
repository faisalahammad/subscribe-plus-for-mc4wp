<?php
declare(strict_types=1);

function esc_html__($text) {
	return $text;
}

function esc_html($text) {
	return $text;
}

function esc_attr($text) {
	return $text;
}

function esc_attr__($text) {
	return $text;
}

function esc_js($text) {
	return $text;
}

function checked($checked, $current = true, $display = true) {
	if ($checked === $current) {
		return 'checked="checked"';
	}

	return '';
}

require_once dirname(__DIR__) . '/app/Integrations/WishlistMemberX/TagSettings.php';
require_once dirname(__DIR__) . '/app/Integrations/WishlistMemberX/TagSettingsRenderer.php';

use SPMC4WP\Integrations\WishlistMemberX\TagSettingsRenderer;

function assert_contains(string $needle, string $haystack, string $message): void {
	if (false === strpos($haystack, $needle)) {
		fwrite(STDERR, $message . PHP_EOL . 'Missing: ' . $needle . PHP_EOL);
		exit(1);
	}
}

$html = TagSettingsRenderer::render(
	'wishlist-member-x',
	array(
		'tag_mode'    => 'custom',
		'custom_tags' => 'vip, customer',
	)
);

assert_contains('mc4wp_integrations[wishlist-member-x][tag_mode]', $html, 'Renderer should output a tag mode field.');
assert_contains('mc4wp_integrations[wishlist-member-x][custom_tags]', $html, 'Renderer should output a custom tags field.');
assert_contains('Use custom tags only', $html, 'Renderer should describe the custom-only mode.');
assert_contains('vip, customer', $html, 'Renderer should render the current custom tag value.');
assert_contains("selected.value === 'custom'", $html, 'Renderer should only show custom tags input for the custom-only mode.');

echo 'WishlistMemberXTagSettingsRendererTest passed' . PHP_EOL;
