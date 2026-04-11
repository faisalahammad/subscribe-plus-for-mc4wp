<?php
/**
 * Shared PHPUnit helpers for migrated legacy tests.
 *
 * @package SPMC4WP\Tests\Support
 */

declare(strict_types=1);

namespace SPMC4WP\Tests\Support;

use PHPUnit\Framework\TestCase;

abstract class LegacyTestCase extends TestCase {
	protected function setUp(): void {
		parent::setUp();

		$_GET  = array();
		$_POST = array();
	}

	/**
	 * @param array<int, array<string, mixed>> $hooks
	 * @return array<string, mixed>
	 */
	protected function findRegisteredHook( array $hooks, string $hook, string $message = '' ): array {
		foreach ( $hooks as $registered_hook ) {
			if ( ( $registered_hook['hook'] ?? '' ) === $hook ) {
				return $registered_hook;
			}
		}

		$this->fail( '' !== $message ? $message : 'Missing hook: ' . $hook );
	}

	/**
	 * @param array<int, array<string, mixed>> $hooks
	 */
	protected function assertRegisteredHook( array $hooks, string $hook, string $message = '' ): void {
		$this->findRegisteredHook( $hooks, $hook, $message );
	}
}
