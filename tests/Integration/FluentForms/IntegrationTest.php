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
$GLOBALS['spmc4wp_registered_filters'] = array();

if ( ! function_exists( 'add_action' ) ) {
	function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ): void {
		$GLOBALS['spmc4wp_registered_actions'][] = compact( 'hook', 'callback', 'priority', 'accepted_args' );
	}
}

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ): void {
		$GLOBALS['spmc4wp_registered_filters'][] = compact( 'hook', 'callback', 'priority', 'accepted_args' );
	}
}

if ( ! function_exists( 'is_email' ) ) {
	function is_email( string $email ): bool {
		return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
	}
}

if ( ! class_exists( 'SPMC4WP_FluentForms_Helper_Stub', false ) ) {
	final class SPMC4WP_FluentForms_Helper_Stub {
		public static array $conversational_forms = array();
		public static function isConversionForm( $form_id ): bool {
			return ! empty( self::$conversational_forms[ (int) $form_id ] );
		}
	}
}
if ( ! class_exists( 'SPMC4WP_FluentForms_Submission_Stub', false ) ) {
	final class SPMC4WP_FluentForms_Submission_Stub {
		public static array $statuses = array();
		public static function find( $id ): ?object {
			return isset( self::$statuses[ $id ] ) ? (object) array( 'status' => self::$statuses[ $id ] ) : null;
		}
	}
}
if ( ! class_exists( 'FluentForm\\App\\Models\\Submission', false ) ) {
	class_alias( 'SPMC4WP_FluentForms_Submission_Stub', 'FluentForm\\App\\Models\\Submission' );
}
if ( ! class_exists( 'FluentForm\\App\\Helpers\\Helper', false ) ) {
	class_alias( 'SPMC4WP_FluentForms_Helper_Stub', 'FluentForm\\App\\Helpers\\Helper' );
}

require_once dirname( __DIR__, 3 ) . '/app/Integrations/FluentForms/SubscriptionDataBuilder.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/FluentForms/ConversationalFieldInjector.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/FluentForms/Hooks.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/FluentForms/Integration.php';

use SPMC4WP\Integrations\FluentForms\Integration;
use SPMC4WP\Tests\Support\LegacyTestCase;

final class TestableFluentFormsIntegration extends Integration {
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
final class FluentFormsIntegrationTest extends LegacyTestCase {
	public function test_legacy_fluent_forms_scenarios(): void {
		$integration = new TestableFluentFormsIntegration( 'fluent-forms', array() );
		$integration->boot_hooks_for_test();

		$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'fluentform/render_item_submit_button', 'Missing render hook.' );
		$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'fluentform/render_item_step_end', 'Missing multi-step render hook.' );
		$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'fluentform/submission_inserted', 'Missing submit hook.' );
		$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_filters'], 'fluentform/rendering_form', 'Missing conversational filter.' );
		$this->assertSame( 5, $this->findRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'fluentform/render_item_submit_button' )['priority'] );

		ob_start();
		$integration->render_standard_checkbox( array(), (object) array( 'id' => 22 ) );
		$standard_markup = (string) ob_get_clean();
		$this->assertStringContainsString( '_mc4wp_subscribe_fluent-forms', $standard_markup );

		$form = (object) array(
			'id'     => 22,
			'fields' => array(
				'fields'       => array(
					array(
						'element'    => 'input_email',
						'attributes' => array( 'name' => 'email' ),
					),
				),
				'submitButton' => array( 'element' => 'button' ),
			),
		);

		$classic = $integration->inject_conversational_checkbox( $form );
		$this->assertCount( 1, $classic->fields['fields'] );

		SPMC4WP_FluentForms_Helper_Stub::$conversational_forms[23] = true;
		$conversational = $integration->inject_conversational_checkbox(
			(object) array(
				'id'     => 23,
				'fields' => array(
					'fields'       => array(
						array(
							'element'    => 'input_email',
							'attributes' => array( 'name' => 'email' ),
						),
					),
					'submitButton' => array( 'element' => 'button' ),
				),
			)
		);
		$fields     = $conversational->fields['fields'];
		$last_field = end( $fields );

		$this->assertSame( 'input_checkbox', $last_field['element'] );
		$this->assertSame( '_mc4wp_subscribe_fluent-forms', $last_field['attributes']['name'] );
		$this->assertSame( '1', $last_field['settings']['advanced_options'][0]['value'] );
		$this->assertCount( count( $fields ), $integration->inject_conversational_checkbox( $conversational )->fields['fields'] );

		$submitted_form = (object) array(
			'id'     => 22,
			'fields' => array(
				'fields' => array(
					array(
						'element'    => 'input_name',
						'attributes' => array( 'name' => 'names' ),
						'fields'     => array(
							'first_name' => array(
								'attributes' => array( 'name' => 'first_name' ),
								'settings'   => array( 'visible' => true ),
							),
							'last_name'  => array(
								'attributes' => array( 'name' => 'last_name' ),
								'settings'   => array( 'visible' => true ),
							),
						),
					),
					array(
						'element'    => 'input_email',
						'attributes' => array( 'name' => 'email' ),
					),
				),
			),
		);

		$integration->handle_submission(
			91,
			array(
				'_mc4wp_subscribe_fluent-forms' => '1',
				'email'                         => 'jane@example.com',
				'names'                         => array(
					'first_name' => 'Jane',
					'last_name'  => 'Doe',
				),
			),
			$submitted_form
		);
		$this->assertCount( 1, $integration->subscriptions );
		$this->assertSame( 'jane@example.com', $integration->subscriptions[0]['data']['EMAIL'] );
		$this->assertSame( 'Jane Doe', $integration->subscriptions[0]['data']['NAME'] );
		$this->assertSame( 91, $integration->subscriptions[0]['related_object_id'] );

		$_POST = array( '_mc4wp_subscribe_fluent-forms' => '1' );
		$integration->handle_submission( 95, array( 'email' => 'classic-request@example.com' ), $submitted_form );
		$this->assertCount( 2, $integration->subscriptions );

		$_POST = array( '_mc4wp_subscribe_fluent-forms' => '0' );
		$integration->handle_submission(
			92,
			array(
				'_mc4wp_subscribe_fluent-forms' => '0',
				'email'                         => 'skip@example.com',
			),
			$submitted_form
		);
		$this->assertCount( 2, $integration->subscriptions );

		$_POST = array();
		$integration->handle_submission(
			93,
			array(
				'_mc4wp_subscribe_fluent-forms' => array( 'yes' ),
				'email'                         => 'conv@example.com',
			),
			$submitted_form
		);
		$this->assertCount( 3, $integration->subscriptions );
		$this->assertSame( 'conv@example.com', $integration->subscriptions[2]['data']['EMAIL'] );

		$integration->handle_submission(
			94,
			array(
				'_mc4wp_subscribe_fluent-forms' => '1',
				'email'                         => '',
			),
			$submitted_form
		);
		$this->assertCount( 3, $integration->subscriptions );
		$this->assertFalse( $integration->is_installed() );
	}

	public function test_implicit_spam_conversational_and_column_fields(): void {
		SPMC4WP_FluentForms_Helper_Stub::$conversational_forms[23] = true;

		$form = (object) array(
			'id'     => 23,
			'fields' => array(
				'fields' => array(
					array(
						'element' => 'container',
						'columns' => array(
							array(
								'fields' => array(
									array(
										'element'    => 'input_email',
										'attributes' => array( 'name' => 'work_address' ),
									),
								),
							),
						),
					),
				),
			),
		);
		$data = array( 'work_address' => 'ada@example.com' );

		// Fluent Forms drops the opt-in from conversational submissions, so it only exists in the raw request.
		$explicit = new TestableFluentFormsIntegration( 'fluent-forms', array() );
		$explicit->handle_submission( 1, $data, $form );
		$this->assertCount( 0, $explicit->subscriptions );

		$_POST['data'] = 'work_address=ada%40example.com&_mc4wp_subscribe_fluent-forms%5B%5D=1';
		$explicit->handle_submission( 1, $data, $form );
		$this->assertCount( 1, $explicit->subscriptions );
		$this->assertSame( 'ada@example.com', $explicit->subscriptions[0]['data']['EMAIL'] );
		$this->assertSame( '', $explicit->subscriptions[0]['data']['FNAME'] );

		SPMC4WP_FluentForms_Submission_Stub::$statuses = array( 2 => 'spam', 3 => 'unread' );
		$_POST    = array();
		$implicit = new TestableFluentFormsIntegration( 'fluent-forms', array( 'implicit' => 1 ) );
		$implicit->handle_submission( 2, $data, $form );
		$this->assertCount( 0, $implicit->subscriptions );
		$implicit->handle_submission( 3, $data, $form );
		$this->assertCount( 1, $implicit->subscriptions );

		$this->assertCount( 1, $implicit->inject_conversational_checkbox( $form )->fields['fields'] );
	}
}
