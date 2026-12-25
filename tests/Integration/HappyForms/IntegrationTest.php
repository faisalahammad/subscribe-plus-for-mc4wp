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

	public function get_checkbox_html(): string {
		return empty( $this->options['implicit'] ) ? '<input type="checkbox" name="' . $this->checkbox_name . '" value="1">' : '';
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
$GLOBALS['spmc4wp_enqueued_styles']   = array();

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

if ( ! function_exists( 'wp_style_is' ) ) {
	function wp_style_is( string $handle, string $status ): bool {
		if ( 'enqueued' !== $status ) {
			return false;
		}

		return in_array( $handle, $GLOBALS['spmc4wp_enqueued_styles'], true );
	}
}

if ( ! function_exists( 'wp_enqueue_style' ) ) {
	function wp_enqueue_style( string $handle, string $src = '', array $deps = array(), $ver = false ): void {
		$GLOBALS['spmc4wp_enqueued_styles'][] = $handle;
		$GLOBALS['spmc4wp_enqueued_style_args'][ $handle ] = array(
			'src'  => $src,
			'deps' => $deps,
			'ver'  => $ver,
		);
	}
}

if ( ! defined( 'SPMC4WP_URL' ) ) {
	define( 'SPMC4WP_URL', 'https://example.com/wp-content/plugins/subscribe-plus-for-mc4wp/' );
}

if ( ! defined( 'SPMC4WP_VERSION' ) ) {
	define( 'SPMC4WP_VERSION', '0.1.0' );
}

if ( ! function_exists( 'is_email' ) ) {
	function is_email( string $email ): bool {
		return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
	}
}

if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( string $value ): string {
		return htmlspecialchars( $value, ENT_QUOTES );
	}
}

if ( ! function_exists( 'wp_kses_post' ) ) {
	function wp_kses_post( string $value ): string {
		// Like WordPress, drop inputs and SVG.
		return (string) preg_replace( '#</?(?:input|svg|path)\b[^>]*>#i', '', $value );
	}
}

if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $value ) {
		return $value;
	}
}

require_once dirname( __DIR__, 3 ) . '/app/Integrations/HappyForms/SubscriptionDataBuilder.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/HappyForms/Hooks.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/HappyForms/Integration.php';

use SPMC4WP\Integrations\HappyForms\Integration;
use SPMC4WP\Tests\Support\LegacyTestCase;

final class TestableHappyFormsIntegration extends Integration {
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
final class HappyFormsIntegrationTest extends LegacyTestCase {
	public function test_legacy_happyforms_integration_scenarios(): void {
		$integration = new TestableHappyFormsIntegration( 'happyforms', array() );
		$integration->boot_hooks_for_test();

		$submit_before_hooks = array_values(
			array_filter(
				$GLOBALS['spmc4wp_registered_actions'],
				static function ( array $hook ): bool {
					return 'happyforms_form_submit_before' === $hook['hook'];
				}
			)
		);

		$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'happyforms_form_submit_before', 'Missing render hook.' );
		$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'happyforms_submission_success', 'Missing submit hook.' );
		$this->assertCount( 2, $submit_before_hooks );
		$this->assertSame( 5, $submit_before_hooks[0]['priority'] );
		$this->assertSame( 20, $submit_before_hooks[1]['priority'] );
		$this->assertSame( 1, $submit_before_hooks[0]['accepted_args'] );
		$this->assertSame( 1, $submit_before_hooks[1]['accepted_args'] );
		$this->assertSame( 20, $this->findRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'happyforms_submission_success' )['priority'] );
		$this->assertSame( 3, $this->findRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'happyforms_submission_success' )['accepted_args'] );

		$this->assertFalse( $integration->is_installed() );
		define( 'HAPPYFORMS_VERSION', '1.26.13' );
		$this->assertTrue( $integration->is_installed() );

		( new \SPMC4WP\Integrations\HappyForms\Hooks( $integration ) )->enqueue_frontend_styles( array( 'ID' => 44 ) );
		$this->assertContains( 'spmc4wp-happyforms-frontend', $GLOBALS['spmc4wp_enqueued_styles'] );
		$this->assertSame(
			'https://example.com/wp-content/plugins/subscribe-plus-for-mc4wp/assets/build/happyforms-frontend.css',
			$GLOBALS['spmc4wp_enqueued_style_args']['spmc4wp-happyforms-frontend']['src']
		);

		ob_start();
		$integration->render_checkbox(
			array(
				'ID' => 44,
			)
		);
		$markup = ob_get_clean();

		$this->assertStringContainsString( '_mc4wp_subscribe_happyforms', $markup );
		$this->assertStringContainsString( 'happyforms-part--submit', $markup );
		$this->assertStringContainsString( 'happyforms-part--choice', $markup );
		$this->assertStringContainsString( 'happyforms-part--checkbox', $markup );
		$this->assertStringContainsString( 'display-type--block', $markup );
		$this->assertStringContainsString( 'happyforms-part--width-full', $markup );
		$this->assertStringContainsString( 'happyforms-part--label-hidden', $markup );
		$this->assertStringContainsString( 'id="happyforms-checkbox_spmc4wp-part"', $markup );
		$this->assertStringContainsString( 'data-happyforms-type="checkbox"', $markup );
		$this->assertStringContainsString( 'data-happyforms-id="checkbox_spmc4wp"', $markup );
		$this->assertStringContainsString( '<div class="happyforms-part__label-container"></div>', $markup );
		$this->assertStringContainsString( '<input type="checkbox"', $markup );
		$this->assertStringContainsString( 'name="_mc4wp_subscribe_happyforms[]"', $markup );
		$this->assertStringContainsString( 'data-serialize=""', $markup );
		$this->assertStringContainsString( '<span class="checkmark"><svg', $markup );

		$_POST = array(
			'_mc4wp_subscribe_happyforms' => array( '1' ),
		);

		$integration->handle_submission(
			array(
				'email_1' => 'ada@example.com',
				'first_name' => 'Ada',
				'last_name'  => 'Lovelace',
			),
			array(
				'ID'    => 44,
				'parts' => array(
					array(
						'id'    => 'first_name',
						'type'  => 'single_line_text',
						'label' => 'First Name',
					),
					array(
						'id'    => 'last_name',
						'type'  => 'single_line_text',
						'label' => 'Last Name',
					),
					array(
						'id'    => 'email_1',
						'type'  => 'email',
						'label' => 'Email',
					),
				),
			),
			array()
		);

		$this->assertCount( 1, $integration->subscriptions );
		$this->assertSame( 'ada@example.com', $integration->subscriptions[0]['data']['EMAIL'] );
		$this->assertSame( 'Ada Lovelace', $integration->subscriptions[0]['data']['NAME'] );
		$this->assertSame( 44, $integration->subscriptions[0]['related_object_id'] );

		$_POST = array(
			'_mc4wp_subscribe_happyforms' => array(),
		);

		$integration->handle_submission(
			array(
				'email_1' => 'grace@example.com',
			),
			array(
				'ID'    => 44,
				'parts' => array(
					array(
						'id'    => 'email_1',
						'type'  => 'email',
						'label' => 'Email',
					),
				),
			),
			array()
		);

		$this->assertCount( 1, $integration->subscriptions );

		$_POST = array(
			'_mc4wp_subscribe_happyforms' => array( '1' ),
		);

		$integration->handle_submission(
			array(
				'email_1' => '',
			),
			array(
				'ID'    => 44,
				'parts' => array(
					array(
						'id'    => 'email_1',
						'type'  => 'email',
						'label' => 'Email',
					),
				),
			),
			array()
		);

		$this->assertCount( 1, $integration->subscriptions );
	}

	public function test_implicit_mode_renders_no_checkbox(): void {
		$integration = new TestableHappyFormsIntegration( 'happyforms', array( 'implicit' => 1 ) );

		$this->expectOutputString( '' );
		$integration->render_checkbox( array( 'ID' => 44 ) );
	}
}
