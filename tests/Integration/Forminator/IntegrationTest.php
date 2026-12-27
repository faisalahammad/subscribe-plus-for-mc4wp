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

if ( ! function_exists( 'doing_action' ) ) {
	function doing_action( $hook = null ): bool {
		return ( $GLOBALS['spmc4wp_doing_action'] ?? '' ) === $hook;
	}
}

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

if ( ! function_exists( 'sanitize_html_class' ) ) {
	function sanitize_html_class( string $class ): string {
		return (string) preg_replace( '/[^A-Za-z0-9_-]/', '', $class );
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

if ( ! class_exists( 'Forminator_Base_Form_Model', false ) ) {
	class Forminator_Base_Form_Model {
		public static ?object $model = null;

		public static function get_model( $form_id ) {
			unset( $form_id );
			return self::$model;
		}
	}
}

require_once dirname( __DIR__, 3 ) . '/app/Integrations/Forminator/SubscriptionDataBuilder.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/Forminator/Hooks.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/Forminator/Integration.php';

use SPMC4WP\Integrations\Forminator\Integration;
use SPMC4WP\Tests\Support\LegacyTestCase;

final class TestableForminatorIntegration extends Integration {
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
final class ForminatorIntegrationTest extends LegacyTestCase {
	public function test_legacy_forminator_integration_scenarios(): void {
		$integration = new TestableForminatorIntegration( 'forminator', array() );
		$integration->boot_hooks_for_test();

		$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_filters'], 'forminator_cform_render_fields', 'Missing render hook.' );
		$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'forminator_custom_form_submit_before_set_fields', 'Missing submit hook.' );
		$this->assertSame( 20, $this->findRegisteredHook( $GLOBALS['spmc4wp_registered_filters'], 'forminator_cform_render_fields' )['priority'] );
		$this->assertSame( 2, $this->findRegisteredHook( $GLOBALS['spmc4wp_registered_filters'], 'forminator_cform_render_fields' )['accepted_args'] );
		$this->assertSame( 20, $this->findRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'forminator_custom_form_submit_before_set_fields' )['priority'] );
		$this->assertSame( 3, $this->findRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'forminator_custom_form_submit_before_set_fields' )['accepted_args'] );

		$this->assertFalse( $integration->is_installed() );
		define( 'FORMINATOR_VERSION', '1.52.0' );
		$this->assertTrue( $integration->is_installed() );

		$wrappers = array(
			array(
				'wrapper_id' => 'wrapper-existing',
				'fields'     => array(),
			),
		);

		$modified = $integration->inject_checkbox_wrapper( $wrappers, 42 );
		$this->assertCount( 2, $modified );
		$this->assertSame( 'wrapper-spmc4wp-forminator-42', $modified[1]['wrapper_id'] );

		// Forminator filters HTML fields with wp_kses_post() before the markup filter runs.
		$rendered = $integration->replace_checkbox_placeholder( '<form>' . wp_kses_post( $modified[1]['fields'][0]['variations'] ) . '</form>' );
		$this->assertStringContainsString( '<input type="checkbox" name="_mc4wp_subscribe_forminator"', $rendered );
		$this->assertStringContainsString( 'forminator-checkbox', $rendered );

		\Forminator_Base_Form_Model::$model = $this->make_form_instance(
			array(
				array(
					'element_id'  => 'name-1',
					'type'        => 'name',
					'field_label' => 'Full Name',
				),
				array(
					'element_id'  => 'email-1',
					'type'        => 'email',
					'field_label' => 'Email Address',
				),
			)
		);

		$entry = (object) array(
			'entry_id' => 1234,
		);

		$_POST = array( '_mc4wp_subscribe_forminator' => '1' );
		$integration->handle_submission(
			$entry,
			42,
			array(
				array(
					'name'  => 'name-1',
					'value' => array(
						'first-name' => 'Ada',
						'last-name'  => 'Lovelace',
					),
				),
				array(
					'name'  => 'email-1',
					'value' => 'ada@example.com',
				),
			)
		);

		$this->assertCount( 1, $integration->subscriptions );
		$this->assertSame( 'ada@example.com', $integration->subscriptions[0]['data']['EMAIL'] );
		$this->assertSame( 'Ada Lovelace', $integration->subscriptions[0]['data']['NAME'] );
		$this->assertSame( 1234, $integration->subscriptions[0]['related_object_id'] );

		$_POST = array( '_mc4wp_subscribe_forminator' => '0' );
		$integration->handle_submission(
			$entry,
			42,
			array(
				array(
					'name'  => 'email-1',
					'value' => 'grace@example.com',
				),
			)
		);
		$this->assertCount( 1, $integration->subscriptions );

		$_POST = array( '_mc4wp_subscribe_forminator' => '1' );
		\Forminator_Base_Form_Model::$model = null;
		$integration->handle_submission(
			$entry,
			42,
			array(
				array(
					'name'  => 'email-1',
					'value' => 'no-model@example.com',
				),
			)
		);
		$this->assertCount( 1, $integration->subscriptions );

		\Forminator_Base_Form_Model::$model = $this->make_form_instance(
			array(
				array(
					'element_id'  => 'email-1',
					'type'        => 'email',
					'field_label' => 'Email Address',
				),
			)
		);
		$integration->handle_submission(
			$entry,
			42,
			array(
				array(
					'name'  => 'email-1',
					'value' => '',
				),
			)
		);
		$this->assertCount( 1, $integration->subscriptions );
	}

	public function test_only_submitted_entries_subscribe(): void {
		\Forminator_Base_Form_Model::$model = $this->make_form_instance( array() );

		$integration = new TestableForminatorIntegration( 'forminator', array( 'implicit' => 1 ) );
		$data        = array(
			array(
				'name'  => 'email-1',
				'value' => 'ada@example.com',
			),
		);

		foreach ( array( 'spam', 'draft', 'abandoned' ) as $status ) {
			$integration->handle_submission( (object) array( 'entry_id' => 1, 'status' => $status ), 42, $data );
		}
		$integration->handle_submission( (object) array( 'entry_id' => 1, 'status' => 'active', 'is_spam' => 1 ), 42, $data );
		foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $prefix ) {
			$GLOBALS['spmc4wp_doing_action'] = $prefix . 'forminator_submit_preview_form_custom-forms';
			$integration->handle_submission( (object) array( 'entry_id' => null, 'status' => 'active' ), 42, $data );
		}
		unset( $GLOBALS['spmc4wp_doing_action'] );
		$this->assertCount( 0, $integration->subscriptions );

		$integration->handle_submission( (object) array( 'entry_id' => 1, 'status' => 'active' ), 42, $data );
		$integration->handle_submission( (object) array( 'entry_id' => 2, 'status' => 'pending' ), 42, $data );
		$this->assertCount( 2, $integration->subscriptions );
		$this->assertSame( '', $integration->subscriptions[0]['data']['FNAME'] );
	}

	public function test_implicit_mode_adds_no_field(): void {
		$integration = new TestableForminatorIntegration( 'forminator', array( 'implicit' => 1 ) );

		$this->assertSame( array(), $integration->inject_checkbox_wrapper( array(), 42 ) );
	}

	private function make_form_instance( array $fields ): object {
		return new class( $fields ) {
			private array $fields;

			public function __construct( array $fields ) {
				$this->fields = $fields;
			}

			public function get_fields(): array {
				return array_map(
					static function ( array $field ): object {
						return new class( $field ) {
							private array $field;

							public function __construct( array $field ) {
								$this->field = $field;
							}

							public function to_formatted_array(): array {
								return $this->field;
							}
						};
					},
					$this->fields
				);
			}
		};
	}
}
