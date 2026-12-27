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

		protected function subscribe( array $data, $related_object_id = 0 ): bool {
			unset( $data, $related_object_id );
			return true;
		}

		abstract protected function add_hooks();
	}
}

$GLOBALS['spmc4wp_registered_actions'] = array();
$GLOBALS['spmc4wp_registered_filters'] = array();
$GLOBALS['spmc4wp_fired_actions']      = array();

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

if ( ! function_exists( 'do_action' ) ) {
	function do_action( $hook, ...$args ): void {
		$GLOBALS['spmc4wp_fired_actions'][] = array(
			'hook' => $hook,
			'args' => $args,
		);
	}
}

if ( ! function_exists( '__' ) ) {
	function __( string $text, string $domain = '' ): string {
		unset( $domain );
		return $text;
	}
}

if ( ! function_exists( 'esc_html__' ) ) {
	function esc_html__( string $text, string $domain = '' ): string {
		unset( $domain );
		return $text;
	}
}

if ( ! function_exists( 'is_email' ) ) {
	function is_email( string $email ): bool {
		return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
	}
}

if ( ! function_exists( 'admin_url' ) ) {
	function admin_url( string $path = '' ): string {
		return 'https://example.com/wp-admin/' . ltrim( $path, '/' );
	}
}

if ( ! defined( 'WS_FORM_VERSION' ) ) {
	define( 'WS_FORM_VERSION', '1.10.82' );
}

if ( ! class_exists( 'WS_Form_Action', false ) ) {
	abstract class WS_Form_Action {
		public static array $actions = array();

		public function register( $object ) {
			self::$actions[ $object->id ] = $object;
		}

		protected function get_settings_wrapper( $settings ) {
			return (object) array(
				'fieldsets' => array(
					$this->id => $settings,
				),
			);
		}

		protected function get_config( $config, string $key ) {
			return $config[ $key ] ?? '';
		}

		public static function get_submit_value( $submit, $submit_field, $default_value = '', $protected = false ) {
			unset( $protected );

			if ( ! isset( $submit->meta[ $submit_field ] ) ) {
				return $default_value;
			}

			$value = $submit->meta[ $submit_field ];

			if ( is_array( $value ) ) {
				return $value['value'] ?? $default_value;
			}

			return $value;
		}

		protected function success( $logs, $action_js = false, $label_prefix = true ): void {
			unset( $logs, $action_js, $label_prefix );
		}

		protected function error( $log ): void {
			unset( $log );
		}
	}
}

if ( ! class_exists( 'MC4WP_MailChimp', false ) ) {
	class MC4WP_MailChimp {
		public function get_lists(): array {
			return array(
				(object) array(
					'id'   => 'aud_123',
					'name' => 'Primary Audience',
				),
			);
		}

		public function get_list_merge_fields( string $list_id ): array {
			unset( $list_id );

			return array(
				(object) array(
					'tag'  => 'FNAME',
					'name' => 'First Name',
				),
				(object) array(
					'tag'  => 'LNAME',
					'name' => 'Last Name',
				),
			);
		}
	}
}

require_once dirname( __DIR__, 3 ) . '/app/Integrations/WsForm/Definition.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/WsForm/SubscriptionDataBuilder.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/WsForm/FieldRegistrar.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/WsForm/Action.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/WsForm/Bootstrap.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/WsForm/Integration.php';

use SPMC4WP\Integrations\WsForm\Action;
use SPMC4WP\Integrations\WsForm\Bootstrap;
use SPMC4WP\Integrations\WsForm\Definition;
use SPMC4WP\Integrations\WsForm\FieldRegistrar;
use SPMC4WP\Integrations\WsForm\Integration;
use SPMC4WP\Tests\Support\LegacyTestCase;

final class TestableWsFormIntegration extends Integration {
	public array $subscriptions = array();

	protected function perform_subscribe( array $data, $related_object_id = 0 ): bool {
		$this->subscriptions[] = array(
			'data'              => $data,
			'related_object_id' => $related_object_id,
			'options'           => $this->options,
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
final class IntegrationTest extends LegacyTestCase {
	public function test_registers_builder_field_and_action(): void {
		$bootstrap = new Bootstrap();
		$bootstrap->boot();

		$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_filters'], 'wsf_config_field_types' );
		$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_filters'], 'wsf_config_meta_keys' );
		$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'init' );

		$field_registrar = new FieldRegistrar();
		$field_types     = $field_registrar->register_field_type(
			array(
				'choice' => array(
					'label' => 'Choice',
					'types' => array(
						'checkbox' => array(
							'label'       => 'Checkbox',
							'data_source' => array(
								'type' => 'data_grid',
								'id'   => 'data_grid_checkbox',
							),
							'fieldsets'   => array(
								'basic'      => array( 'meta_keys' => array( 'label', 'default_value_checkbox' ) ),
								'checkboxes' => array( 'meta_keys' => array( 'data_grid_checkbox', 'data_grid_rows_randomize' ) ),
							),
						),
					),
				),
			)
		);

		$this->assertArrayHasKey( Definition::FIELD_TYPE, $field_types['choice']['types'] );
		$this->assertSame( 'Mailchimp Opt-in', $field_types['choice']['types'][ Definition::FIELD_TYPE ]['label'] );
		$this->assertSame( Definition::GRID_META_KEY, $field_types['choice']['types'][ Definition::FIELD_TYPE ]['data_source']['id'] );
		$this->assertSame(
			array(
				'basic'      => array( 'meta_keys' => array( 'label', 'default_value_checkbox' ) ),
				'checkboxes' => array( 'meta_keys' => array( Definition::GRID_META_KEY ) ),
			),
			$field_types['choice']['types'][ Definition::FIELD_TYPE ]['fieldsets']
		);

		$meta_keys = $field_registrar->register_meta_keys(
			array(
				'data_grid_checkbox' => array(
					'default' => array(
						'groups' => array(
							array( 'rows' => array( array( 'id' => 1 ), array( 'id' => 2 ), array( 'id' => 3 ) ) ),
						),
					),
				),
			)
		);

		$this->assertArrayHasKey( Definition::GRID_META_KEY, $meta_keys );
		$this->assertSame(
			'Sign me up for the newsletter!',
			$meta_keys[ Definition::GRID_META_KEY ]['default']['groups'][0]['rows'][0]['data'][0]
		);

		$this->assertCount( 1, $meta_keys[ Definition::GRID_META_KEY ]['default']['groups'][0]['rows'] );

		$action   = new Action();
		$settings = $action->get_action_settings();
		$keys     = $settings->fieldsets[ Definition::ACTION_ID ]['meta_keys'];

		$this->assertContains( Definition::meta_key( 'list' ), $keys );
		$this->assertContains( Definition::meta_key( 'field_optin' ), $keys );
		$this->assertContains( Definition::meta_key( 'field_email' ), $keys );
		$this->assertContains( Definition::meta_key( 'field_mapping' ), $keys );

		$action_meta_keys = $action->config_meta_keys( array(), 0 );
		$this->assertSame( Definition::FIELD_TYPE, $action_meta_keys[ Definition::meta_key( 'field_optin' ) ]['fields_filter_type'][0] );
		$this->assertSame( 'repeater', $action_meta_keys[ Definition::meta_key( 'field_mapping' ) ]['type'] );
		$this->assertSame( 'text', $action_meta_keys['spmc4wp_mailchimp_merge_tag']['type'] );

		$action->init();

		if ( property_exists( 'WS_Form_Action', 'actions' ) ) {
			$this->assertArrayHasKey( Definition::ACTION_ID, WS_Form_Action::$actions );
		} else {
			$this->assertTrue( true );
		}
	}

	public function test_action_only_fires_subscription_hook_when_opted_in(): void {
		$action = new Action();
		$form   = (object) array( 'id' => 98 );
		$submit = $this->make_submit(
			array(
				'field_21' => array( 'value' => array( 'Sign me up for the newsletter!' ) ),
				'field_11' => array( 'value' => 'ada@example.com' ),
				'field_12' => array( 'value' => 'Ada' ),
				'field_13' => array( 'value' => 'Lovelace' ),
			),
			array(
				'email' => 'ada@example.com',
			),
			$this->make_form_object()
		);

		$config = array(
			Definition::meta_key( 'list' )          => 'aud_123',
			Definition::meta_key( 'field_optin' )   => '21',
			Definition::meta_key( 'field_email' )   => '11',
			Definition::meta_key( 'double_optin' )  => 'on',
			Definition::meta_key( 'update_existing' ) => '',
			Definition::meta_key( 'field_mapping' ) => array(
				array(
					'spmc4wp_mailchimp_merge_tag' => 'FNAME',
					'ws_form_field'          => '12',
				),
				array(
					'spmc4wp_mailchimp_merge_tag' => 'LNAME',
					'ws_form_field'          => '13',
				),
			),
		);

		$action->post( $form, $submit, $config );

		$this->assertCount( 1, $GLOBALS['spmc4wp_fired_actions'] );
		$this->assertSame( Definition::ACTION_HOOK, $GLOBALS['spmc4wp_fired_actions'][0]['hook'] );
		$this->assertSame( 'ada@example.com', $GLOBALS['spmc4wp_fired_actions'][0]['args'][0]['EMAIL'] );
		$this->assertSame( 'Ada', $GLOBALS['spmc4wp_fired_actions'][0]['args'][0]['FNAME'] );
		$this->assertSame( 'aud_123', $GLOBALS['spmc4wp_fired_actions'][0]['args'][1] );
		$this->assertTrue( $GLOBALS['spmc4wp_fired_actions'][0]['args'][2] );
		$this->assertFalse( $GLOBALS['spmc4wp_fired_actions'][0]['args'][3] );
		$this->assertSame( 98, $GLOBALS['spmc4wp_fired_actions'][0]['args'][4] );

		$unchecked_submit = $this->make_submit(
			array(
				'field_21' => array( 'value' => array() ),
				'field_11' => array( 'value' => 'grace@example.com' ),
			),
			array(
				'email' => 'grace@example.com',
			),
			$this->make_form_object()
		);

		$action->post( $form, $unchecked_submit, $config );

		$this->assertCount( 1, $GLOBALS['spmc4wp_fired_actions'] );

		$hidden_submit                              = clone $submit;
		$hidden_submit->meta['wsf_meta_key_hidden'] = array( 'field_21' );

		$action->post( $form, $hidden_submit, $config );

		$this->assertCount( 1, $GLOBALS['spmc4wp_fired_actions'] );
	}

	public function test_runtime_integration_consumes_action_hook_payload(): void {
		$integration = new TestableWsFormIntegration( 'ws-form', array() );
		$integration->boot_hooks_for_test();

		$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], Definition::ACTION_HOOK );
		$this->assertFalse( $integration->is_installed() && ! defined( 'WS_FORM_VERSION' ) );
		$this->assertTrue( $integration->is_installed() );

		$integration->subscribe_from_ws_form(
			array(
				'EMAIL' => 'ada@example.com',
				'NAME'  => 'Ada Lovelace',
				'FNAME' => 'Ada',
				'LNAME' => 'Lovelace',
			),
			'aud_123',
			true,
			true,
			77
		);

		$this->assertCount( 1, $integration->subscriptions );
		$this->assertSame( 'ada@example.com', $integration->subscriptions[0]['data']['EMAIL'] );
		$this->assertSame( array( 'aud_123' ), $integration->subscriptions[0]['options']['lists'] );
		$this->assertTrue( $integration->subscriptions[0]['options']['double_optin'] );
		$this->assertTrue( $integration->subscriptions[0]['options']['update_existing'] );
		$this->assertSame( 77, $integration->subscriptions[0]['related_object_id'] );

		$integration->subscribe_from_ws_form(
			array(
				'EMAIL' => 'not-an-email',
			),
			'aud_123',
			false,
			false,
			78
		);

		$this->assertCount( 1, $integration->subscriptions );
	}

	private function make_submit( array $meta, array $typed_values, object $form_object ): object {
		return new class( $meta, $typed_values, $form_object ) {
			public array $meta;
			public object $form_object;
			private array $typed_values;

			public function __construct( array $meta, array $typed_values, object $form_object ) {
				$this->meta         = $meta;
				$this->typed_values = $typed_values;
				$this->form_object  = $form_object;
			}

			public function find_field_value( $field_type ) {
				return $this->typed_values[ $field_type ] ?? false;
			}
		};
	}

	private function make_form_object(): object {
		return (object) array(
			'groups' => array(
				(object) array(
					'sections' => array(
						(object) array(
							'fields' => array(
								(object) array(
									'id'   => 21,
									'type' => Definition::FIELD_TYPE,
								),
							),
						),
					),
				),
			),
		);
	}
}
