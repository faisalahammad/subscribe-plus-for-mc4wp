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
		$GLOBALS['spmc4wp_registered_actions'][] = compact( 'hook', 'callback', 'priority', 'accepted_args' );
	}
}

if ( ! function_exists( 'is_email' ) ) {
	function is_email( string $email ): bool {
		return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
	}
}

if ( ! class_exists( 'SPMC4WP_FrmField_Stub', false ) ) {
	final class SPMC4WP_FrmField_Stub {
		public static array $fields = array();
		public static function get_all_for_form( $form_id, $limit = '', $inc_embed = 'exclude', $inc_repeat = 'include' ): array {
			unset( $form_id, $limit, $inc_embed, $inc_repeat );
			return self::$fields;
		}
	}
}

if ( ! class_exists( 'SPMC4WP_FrmEntry_Stub', false ) ) {
	final class SPMC4WP_FrmEntry_Stub {
		public static ?object $entry = null;
		public static function getOne( $id, $meta = false ) {
			unset( $id, $meta );
			return self::$entry;
		}
	}
}

if ( ! class_exists( 'SPMC4WP_FrmEntryMeta_Stub', false ) ) {
	final class SPMC4WP_FrmEntryMeta_Stub {
		public static array $values = array();
		public static function get_entry_meta_by_field( $entry, $field_id ) {
			unset( $entry );
			return self::$values[ (string) $field_id ] ?? '';
		}
	}
}

require_once dirname( __DIR__, 3 ) . '/app/Integrations/Formidable/SubscriptionDataBuilder.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/Formidable/Hooks.php';
require_once dirname( __DIR__, 3 ) . '/app/Integrations/Formidable/Integration.php';

use SPMC4WP\Integrations\Formidable\Integration;
use SPMC4WP\Tests\Support\LegacyTestCase;

final class TestableFormidableIntegration extends Integration {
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
final class FormidableIntegrationTest extends LegacyTestCase {
	public function test_legacy_formidable_scenarios(): void {
		$integration = new TestableFormidableIntegration( 'formidable', array() );
		$integration->boot_hooks_for_test();

		$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'frm_before_submit_btn', 'Missing render hook.' );
		$this->assertRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'frm_after_create_entry', 'Missing submit hook.' );
		$this->assertSame( 20, $this->findRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'frm_before_submit_btn' )['priority'] );
		$this->assertSame( 20, $this->findRegisteredHook( $GLOBALS['spmc4wp_registered_actions'], 'frm_after_create_entry' )['priority'] );

		ob_start();
		$integration->render_checkbox( array( 'form' => (object) array( 'id' => 18 ) ) );
		$markup = (string) ob_get_clean();
		$this->assertStringContainsString( '_mc4wp_subscribe_formidable', $markup );
		$this->assertFalse( $integration->is_installed() );

		if ( ! class_exists( 'FrmField', false ) ) {
			class_alias( 'SPMC4WP_FrmField_Stub', 'FrmField' );
		}
		if ( ! class_exists( 'FrmEntry', false ) ) {
			class_alias( 'SPMC4WP_FrmEntry_Stub', 'FrmEntry' );
		}
		if ( ! class_exists( 'FrmEntryMeta', false ) ) {
			class_alias( 'SPMC4WP_FrmEntryMeta_Stub', 'FrmEntryMeta' );
		}
		if ( ! class_exists( 'FrmHooksController', false ) ) {
			class_alias( 'SPMC4WP_FrmField_Stub', 'FrmHooksController' );
		}
		$this->assertTrue( $integration->is_installed() );

		\FrmField::$fields = array(
			(object) array( 'id' => 10, 'type' => 'email', 'field_key' => 'email_address', 'name' => 'Email Address' ),
			(object) array( 'id' => 11, 'type' => 'name', 'field_key' => 'full_name', 'name' => 'Full Name' ),
		);
		\FrmEntry::$entry = (object) array( 'id' => 1234, 'form_id' => 18, 'metas' => array() );
		\FrmEntryMeta::$values = array(
			'email_address' => 'ada@example.com',
			'full_name'     => array( 'first' => 'Ada', 'last' => 'Lovelace' ),
		);

		$_POST = array( '_mc4wp_subscribe_formidable' => '1' );
		$integration->handle_submission( 1234, 18, array() );
		$this->assertCount( 1, $integration->subscriptions );
		$this->assertSame( 'ada@example.com', $integration->subscriptions[0]['data']['EMAIL'] );
		$this->assertSame( 1234, $integration->subscriptions[0]['related_object_id'] );

		$_POST = array( '_mc4wp_subscribe_formidable' => '0' );
		$integration->handle_submission( 1234, 18, array() );
		$this->assertCount( 1, $integration->subscriptions );

		$_POST = array( '_mc4wp_subscribe_formidable' => '1' );
		$integration->handle_submission( 1234, 18, array( 'is_child' => true ) );
		$this->assertCount( 1, $integration->subscriptions );

		// 1 is a draft, 4 is spam.
		foreach ( array( 1, 4 ) as $status ) {
			\FrmEntry::$entry->is_draft = $status;
			$integration->handle_submission( 1234, 18, array() );
		}
		$this->assertCount( 1, $integration->subscriptions );

		\FrmEntry::$entry->is_draft = 0;
		$integration->handle_submission( 1234, 18, array() );
		$this->assertCount( 2, $integration->subscriptions );

		define( 'WP_IMPORTING', true );
		$integration->handle_submission( 1234, 18, array() );
		$this->assertCount( 2, $integration->subscriptions );
	}
}
