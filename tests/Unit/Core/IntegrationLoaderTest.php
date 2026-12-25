<?php
declare(strict_types=1);

$GLOBALS['spmc4wp_registered_actions']      = array();
$GLOBALS['spmc4wp_registered_integrations'] = array();

if ( ! function_exists( 'add_action' ) ) {
	function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
		$GLOBALS['spmc4wp_registered_actions'][] = array(
			'hook'          => $hook,
			'callback'      => $callback,
			'priority'      => $priority,
			'accepted_args' => $accepted_args,
		);
	}
}

if ( ! function_exists( 'mc4wp_register_integration' ) ) {
	function mc4wp_register_integration( $slug, $class, $always_enabled = false ) {
		$GLOBALS['spmc4wp_registered_integrations'][] = array(
			'slug'           => $slug,
			'class'          => $class,
			'always_enabled' => $always_enabled,
		);
	}
}

require_once dirname( __DIR__, 3 ) . '/app/Runtime/IntegrationLoader.php';

use SPMC4WP\Runtime\IntegrationLoader;
use SPMC4WP\Tests\Support\LegacyTestCase;

/**
 * @runInSeparateProcess
 * @preserveGlobalState disabled
 */
final class IntegrationLoaderTest extends LegacyTestCase {
	public function test_registers_expected_integrations(): void {
		$loader = new IntegrationLoader();
		$loader->register();

		$this->assertSame( 'plugins_loaded', $GLOBALS['spmc4wp_registered_actions'][0]['hook'] );

		$loader->register_integrations();

		$this->assertCount( 10, $GLOBALS['spmc4wp_registered_integrations'] );
		$this->assertSame( 'wishlist-member-x', $GLOBALS['spmc4wp_registered_integrations'][0]['slug'] );
		$this->assertSame( 'event-tickets', $GLOBALS['spmc4wp_registered_integrations'][1]['slug'] );
		$this->assertSame( 'fluent-forms', $GLOBALS['spmc4wp_registered_integrations'][2]['slug'] );
		$this->assertSame( 'bit-form', $GLOBALS['spmc4wp_registered_integrations'][3]['slug'] );
		$this->assertSame( 'everest-forms', $GLOBALS['spmc4wp_registered_integrations'][4]['slug'] );
		$this->assertSame( 'formidable', $GLOBALS['spmc4wp_registered_integrations'][5]['slug'] );
		$this->assertSame( 'forminator', $GLOBALS['spmc4wp_registered_integrations'][6]['slug'] );
		$this->assertSame( 'happyforms', $GLOBALS['spmc4wp_registered_integrations'][7]['slug'] );
		$this->assertSame( 'jetformbuilder', $GLOBALS['spmc4wp_registered_integrations'][8]['slug'] );
		$this->assertSame( 'ws-form', $GLOBALS['spmc4wp_registered_integrations'][9]['slug'] );

		// Integrations with a field in the form builder are always on; the others are switched on by the site owner.
		$always_enabled = array_column( array_filter( $GLOBALS['spmc4wp_registered_integrations'], static fn( $integration ) => $integration['always_enabled'] ), 'slug' );
		$this->assertSame( array( 'fluent-forms', 'everest-forms', 'formidable', 'happyforms', 'jetformbuilder', 'ws-form' ), $always_enabled );
	}
}
