<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Integrations/WishlistMemberX/TagSettings.php';

use SPMC4WP\Integrations\WishlistMemberX\TagSettings;

function assert_same($expected, $actual, string $message): void {
	if ($expected !== $actual) {
		fwrite(STDERR, $message . PHP_EOL . 'Expected: ' . var_export($expected, true) . PHP_EOL . 'Actual: ' . var_export($actual, true) . PHP_EOL);
		exit(1);
	}
}

$automatic = array( 'wlm-event-registered', 'wlm-status-registered' );

assert_same(
	array(),
	TagSettings::resolve_tags(
		array(
			'tag_mode'    => 'none',
			'custom_tags' => 'vip, customer',
		),
		$automatic
	),
	'Tag mode "none" should suppress all integration-provided tags.'
);

assert_same(
	array( 'vip', 'customer' ),
	TagSettings::resolve_tags(
		array(
			'tag_mode'    => 'custom',
			'custom_tags' => ' vip, customer , vip ,, ',
		),
		$automatic
	),
	'Tag mode "custom" should use only sanitized static tags.'
);

assert_same(
	array( 'wlm-event-registered', 'wlm-status-registered', 'vip', 'customer' ),
	TagSettings::resolve_tags(
		array(
			'tag_mode'    => 'auto_custom',
			'custom_tags' => 'vip, customer',
		),
		$automatic
	),
	'Tag mode "auto_custom" should append manual tags after the automatic tags.'
);

assert_same(
	'none',
	TagSettings::sanitize_mode( 'unexpected' ),
	'Unknown tag mode should fall back to "none".'
);

echo 'WishlistMemberXTagSettingsTest passed' . PHP_EOL;
