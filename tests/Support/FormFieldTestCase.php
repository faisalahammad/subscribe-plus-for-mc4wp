<?php
/**
 * Base for tests of integrations that add a Mailchimp field to a form builder.
 *
 * @package SPMC4WP\Tests\Support
 */

declare(strict_types=1);

namespace SPMC4WP\Tests\Support;

abstract class FormFieldTestCase extends LegacyTestCase {
	protected function setUp(): void {
		parent::setUp();

		// Loaded here, not at the top of the test files, so the stubs only exist in the test's own process.
		require_once __DIR__ . '/form-field-stubs.php';
	}
}
