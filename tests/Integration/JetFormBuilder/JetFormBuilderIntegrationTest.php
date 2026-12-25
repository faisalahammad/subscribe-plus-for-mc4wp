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
$GLOBALS['spmc4wp_registered_filters'] = array();
$GLOBALS['spmc4wp_jet_fb_live']        = (object) array(
	'form_id' => 0,
);
$GLOBALS['spmc4wp_jet_fb_context']     = new class() {
	public array $request = array();

	public function resolve_request( $secure = false ): array {
		unset( $secure );
		return $this->request;
	}

	public function get_value( $name = '' ) {
		return $this->request[ $name ] ?? null;
	}
};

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

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ): void {
		$GLOBALS['spmc4wp_registered_filters'][] = array(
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

if ( ! function_exists( 'jet_fb_context' ) ) {
	function jet_fb_context() {
		return $GLOBALS['spmc4wp_jet_fb_context'];
	}
}

if ( ! function_exists( 'jet_fb_live' ) ) {
	function jet_fb_live() {
		return $GLOBALS['spmc4wp_jet_fb_live'];
	}
}

require_once dirname( __DIR__, 3 ) . '/app/Integrations/JetFormBuilder/SubscriptionDataBuilder.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/JetFormBuilder/Hooks.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/JetFormBuilder/Integration.php';

use SPMC4WP\Integrations\JetFormBuilder\Integration;
use SPMC4WP\Tests\Support\LegacyTestCase;

final class TestableJetFormBuilderIntegration extends Integration {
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
final class JetFormBuilderIntegrationTest extends LegacyTestCase {
	public function test_legacy_jetformbuilder_integration_scenarios(): void {
		$integration = new TestableJetFormBuilderIntegration( 'jetformbuilder', array() );
		$integration->boot_hooks_for_test();

		$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_filters'], 'jet-form-builder/before-render-field', 'Missing before-render-field hook.' );
		$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_filters'], 'jet-form-builder/before-end-form', 'Missing before-end-form hook.' );
		$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'jet-form-builder/form-handler/after-send', 'Missing after-send hook.' );
		$this->assertSame( 20, $this->findRegisteredHook( $GLOBALS['spmc4wp_registered_filters'], 'jet-form-builder/before-render-field' )['priority'] );
		$this->assertSame( 5, $this->findRegisteredHook( $GLOBALS['spmc4wp_registered_filters'], 'jet-form-builder/before-render-field' )['accepted_args'] );
		$this->assertSame( 20, $this->findRegisteredHook( $GLOBALS['spmc4wp_registered_filters'], 'jet-form-builder/before-end-form' )['priority'] );
		$this->assertSame( 2, $this->findRegisteredHook( $GLOBALS['spmc4wp_registered_filters'], 'jet-form-builder/before-end-form' )['accepted_args'] );
		$this->assertSame( 20, $this->findRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'jet-form-builder/form-handler/after-send' )['priority'] );
		$this->assertSame( 2, $this->findRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'jet-form-builder/form-handler/after-send' )['accepted_args'] );

		$this->assertFalse( $integration->is_installed() );
		define( 'JET_FORM_BUILDER_VERSION', '3.5.6.3' );
		$this->assertTrue( $integration->is_installed() );

		$GLOBALS['spmc4wp_jet_fb_live']->form_id = 77;

			$prepended = $integration->render_checkbox_before_field(
				null,
				'submit-field',
				array(
					'action_type' => 'submit',
				),
				'',
				null
		);

		$this->assertStringContainsString( '_mc4wp_subscribe_jetformbuilder', $prepended );
		$this->assertStringContainsString( 'jet-form-builder__field-label', $prepended );
			$this->assertStringContainsString( 'type="hidden"', $prepended );
			$this->assertStringContainsString( 'type="checkbox"', $prepended );

			$unchanged = $integration->render_checkbox_before_field(
			'before',
			'text-field',
			array(
				'name' => 'full_name',
			),
			'',
			null
		);

			$this->assertSame( 'before', $unchanged );

			$null_unchanged = $integration->render_checkbox_before_field(
				null,
				'text-field',
				array(
					'name' => 'full_name',
				),
				'',
				null
			);

			$this->assertSame( '', $null_unchanged );

			$with_submit_seen = $integration->render_checkbox_before_end_form(
				null,
				(object) array(
					'form_id' => 77,
				)
			);

			$this->assertSame( '', $with_submit_seen );

			$fallback = $integration->render_checkbox_before_end_form(
				null,
				(object) array(
					'form_id' => 88,
				)
			);

		$this->assertStringContainsString( '_mc4wp_subscribe_jetformbuilder', $fallback );

		$GLOBALS['spmc4wp_jet_fb_context']->request = array(
			'_mc4wp_subscribe_jetformbuilder' => '1',
			'email_address'                   => 'ada@example.com',
			'first_name'                      => 'Ada',
			'last_name'                       => 'Lovelace',
		);

		$integration->handle_submission(
			new class() {
				public function get_form_id(): int {
					return 77;
				}
			},
			true
		);

		$this->assertCount( 1, $integration->subscriptions );
		$this->assertSame( 'ada@example.com', $integration->subscriptions[0]['data']['EMAIL'] );
		$this->assertSame( 'Ada Lovelace', $integration->subscriptions[0]['data']['NAME'] );
		$this->assertSame( 77, $integration->subscriptions[0]['related_object_id'] );

		$GLOBALS['spmc4wp_jet_fb_context']->request = array(
			'_mc4wp_subscribe_jetformbuilder' => '1',
			'email_address'                   => 'grace@example.com',
		);

		$integration->handle_submission(
			new class() {
				public function get_form_id(): int {
					return 77;
				}
			},
			false
		);

		$this->assertCount( 1, $integration->subscriptions );

		$GLOBALS['spmc4wp_jet_fb_context']->request = array(
			'_mc4wp_subscribe_jetformbuilder' => '0',
			'email_address'                   => 'grace@example.com',
		);

		$integration->handle_submission(
			new class() {
				public function get_form_id(): int {
					return 77;
				}
			},
			true
		);

		$this->assertCount( 1, $integration->subscriptions );

		$GLOBALS['spmc4wp_jet_fb_context']->request = array(
			'_mc4wp_subscribe_jetformbuilder' => '1',
			'full_name'                       => 'No Email',
		);

		$integration->handle_submission(
			new class() {
				public function get_form_id(): int {
					return 77;
				}
			},
			true
		);

		$this->assertCount( 1, $integration->subscriptions );
	}

	public function test_implicit_mode_renders_no_checkbox(): void {
		$integration = new TestableJetFormBuilderIntegration( 'jetformbuilder', array( 'implicit' => 1 ) );

		$this->assertSame( '', $integration->render_checkbox_before_end_form( '', (object) array( 'form_id' => 88 ) ) );
	}
}
