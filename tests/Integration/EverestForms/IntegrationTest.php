<?php
declare(strict_types=1);

if ( ! class_exists( 'MC4WP_Integration', false ) ) {
abstract class MC4WP_Integration {
	public string $name = '';
	public string $description = '';
	public string $slug = '';
	public array $options = array();
	protected string $checkbox_name = '';

	public function __construct( $slug, array $options ) {
		$this->slug    = $slug;
		$this->options = array_merge( $this->get_default_options(), $options );

		if ( '' === $this->checkbox_name ) {
			$this->checkbox_name = '_mc4wp_subscribe_' . $this->slug;
		}
	}

	protected function get_default_options() {
		return array(
			'implicit' => 0,
			'label'    => 'Sign me up for the newsletter!',
			'precheck' => 0,
			'wrap_p'   => 1,
		);
	}

	public function get_data(): array {
		return array_merge( (array) $_GET, (array) $_POST );
	}

	public function checkbox_was_checked(): bool {
		$data = $this->get_data();

		return isset( $data[ $this->checkbox_name ] ) && 1 === (int) $data[ $this->checkbox_name ];
	}

	public function triggered( $object_id = null ): bool {
		unset( $object_id );

		return ! empty( $this->options['implicit'] ) || $this->checkbox_was_checked();
	}

	public function get_checkbox_html(): string {
		if ( ! empty( $this->options['implicit'] ) ) {
			return '';
		}

		$checked = ! empty( $this->options['precheck'] ) ? ' checked="checked"' : '';
		$wrapper = ! empty( $this->options['wrap_p'] ) ? 'p' : 'span';

		return '<input type="hidden" name="' . $this->checkbox_name . '" value="0" />'
			. '<' . $wrapper . ' class="mc4wp-checkbox mc4wp-checkbox-' . $this->slug . '">'
			. '<label><input type="checkbox" name="' . $this->checkbox_name . '" value="1"' . $checked . '>'
			. '<span>' . $this->options['label'] . '</span></label>'
			. '</' . $wrapper . '>';
	}

	public function output_checkbox(): void {
		echo $this->get_checkbox_html();
	}

	public function get_label_text(): string {
		return $this->options['label'];
	}

	protected function subscribe( array $data, $related_object_id = 0 ): bool {
		unset( $data, $related_object_id );
		return true;
	}

	abstract protected function add_hooks();
}
}

$GLOBALS['spmc4wp_registered_actions'] = array();

if ( ! function_exists( 'add_action' ) ) {
	function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ): void {
		$GLOBALS['spmc4wp_registered_actions'][] = array(
			'hook'          => $hook,
			'callback'      => $callback,
			'priority'      => $priority,
			'accepted_args' => $accepted_args,
		);
	}
}

if ( ! function_exists( 'is_email' ) ) {
	function is_email( string $email ): bool {
		return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
	}
}

require_once dirname( __DIR__, 3 ) . '/app/Integrations/EverestForms/SubscriptionDataBuilder.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/EverestForms/Hooks.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/EverestForms/Integration.php';

use SPMC4WP\Integrations\EverestForms\Integration;
use SPMC4WP\Tests\Support\LegacyTestCase;

final class TestableEverestFormsIntegration extends Integration {
	public array $subscriptions = array();

	protected function perform_subscribe( array $data, $related_object_id = 0 ): bool {
		$this->subscriptions[] = array(
			'data'              => $data,
			'related_object_id' => $related_object_id,
		);

		return true;
	}

	public function boot_hooks_for_test(): void {
		$this->add_hooks();
	}
}

/**
 * @runInSeparateProcess
 * @preserveGlobalState disabled
 */
final class EverestFormsIntegrationTest extends LegacyTestCase {
	public function test_legacy_everest_integration_scenarios(): void {
		$integration = new TestableEverestFormsIntegration( 'everest-forms', array() );
		$integration->boot_hooks_for_test();

		$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'everest_forms_display_submit_before', 'Missing render hook.' );
		$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'everest_forms_process_complete', 'Missing submit hook.' );
		$this->assertSame( 20, $this->findRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'everest_forms_display_submit_before' )['priority'] );
		$this->assertSame( 20, $this->findRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'everest_forms_process_complete' )['priority'] );

		ob_start();
		$integration->render_checkbox( array( 'id' => 55 ) );
		$markup = (string) ob_get_clean();

		$this->assertStringContainsString( '_mc4wp_subscribe_everest-forms', $markup );
		$this->assertFalse( $integration->is_installed() );
		define( 'EVF_VERSION', '3.4.4' );
		$this->assertTrue( $integration->is_installed() );

		$_POST = array( '_mc4wp_subscribe_everest-forms' => '1' );
		$integration->handle_submission(
			array(
				3 => array( 'type' => 'email', 'meta_key' => 'email', 'name' => 'Email', 'value' => 'ada@example.com' ),
				4 => array( 'type' => 'text', 'meta_key' => 'full_name', 'name' => 'Full Name', 'value' => 'Ada Lovelace' ),
			),
			array( 'id' => 91 ),
			array( 'id' => 91 ),
			1234
		);

		$this->assertCount( 1, $integration->subscriptions );
		$this->assertSame( 'ada@example.com', $integration->subscriptions[0]['data']['EMAIL'] );
		$this->assertSame( 1234, $integration->subscriptions[0]['related_object_id'] );

		$_POST = array( '_mc4wp_subscribe_everest-forms' => '0' );
		$integration->handle_submission(
			array(
				3 => array( 'type' => 'email', 'meta_key' => 'email', 'name' => 'Email', 'value' => 'grace@example.com' ),
			),
			array( 'id' => 92 ),
			array( 'id' => 92 ),
			999
		);

		$this->assertCount( 1, $integration->subscriptions );
	}

	public function test_spam_is_skipped_and_array_values_are_ignored(): void {
		$integration = new TestableEverestFormsIntegration( 'everest-forms', array( 'implicit' => 1 ) );
		$fields      = array(
			1 => array( 'type' => 'checkbox', 'meta_key' => 'choices', 'name' => 'Choices', 'value' => array( 'a', 'b' ) ),
			2 => array( 'type' => 'email', 'meta_key' => 'email', 'name' => 'Email', 'value' => 'ada@example.com' ),
		);

		$integration->handle_submission( $fields, array( 'evf_spam_status' => 'spam' ), array(), 1 );
		$this->assertCount( 0, $integration->subscriptions );

		$integration->handle_submission( $fields, array(), array(), 2 );
		$this->assertCount( 1, $integration->subscriptions );
		$this->assertSame( 'ada@example.com', $integration->subscriptions[0]['data']['EMAIL'] );
		$this->assertSame( '', $integration->subscriptions[0]['data']['FNAME'] );
	}
}
