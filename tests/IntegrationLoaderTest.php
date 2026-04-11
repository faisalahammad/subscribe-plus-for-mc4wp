<?php
declare(strict_types=1);

$GLOBALS['spmc4wp_registered_actions']      = array();
$GLOBALS['spmc4wp_registered_integrations'] = array();

function add_action($hook, $callback, $priority = 10, $accepted_args = 1) {
	$GLOBALS['spmc4wp_registered_actions'][] = array(
		'hook'          => $hook,
		'callback'      => $callback,
		'priority'      => $priority,
		'accepted_args' => $accepted_args,
	);
}

function mc4wp_register_integration($slug, $class, $always_enabled = false) {
	$GLOBALS['spmc4wp_registered_integrations'][] = array(
		'slug'           => $slug,
		'class'          => $class,
		'always_enabled' => $always_enabled,
	);
}

require_once dirname(__DIR__) . '/app/Runtime/IntegrationLoader.php';

use SPMC4WP\Runtime\IntegrationLoader;

function assert_same($expected, $actual, string $message): void {
	if ($expected !== $actual) {
		fwrite(STDERR, $message . PHP_EOL . 'Expected: ' . var_export($expected, true) . PHP_EOL . 'Actual: ' . var_export($actual, true) . PHP_EOL);
		exit(1);
	}
}

$loader = new IntegrationLoader();
$loader->register();

assert_same('plugins_loaded', $GLOBALS['spmc4wp_registered_actions'][0]['hook'], 'Loader should hook onto plugins_loaded.');

$loader->register_integrations();

assert_same( 6, count( $GLOBALS['spmc4wp_registered_integrations'] ), 'Loader should register only the active MC4WP integrations.' );
assert_same( 'wishlist-member-x', $GLOBALS['spmc4wp_registered_integrations'][0]['slug'], 'Loader should register the wishlist-member-x slug.' );
assert_same( 'event-tickets', $GLOBALS['spmc4wp_registered_integrations'][1]['slug'], 'Loader should register the event-tickets slug.' );
assert_same( 'fluent-forms', $GLOBALS['spmc4wp_registered_integrations'][2]['slug'], 'Loader should register the fluent-forms slug.' );
assert_same( 'bit-form', $GLOBALS['spmc4wp_registered_integrations'][3]['slug'], 'Loader should register the bit-form slug.' );
assert_same( 'everest-forms', $GLOBALS['spmc4wp_registered_integrations'][4]['slug'], 'Loader should register the everest-forms slug.' );
assert_same( 'formidable', $GLOBALS['spmc4wp_registered_integrations'][5]['slug'], 'Loader should register the formidable slug.' );

echo 'IntegrationLoaderTest passed' . PHP_EOL;
