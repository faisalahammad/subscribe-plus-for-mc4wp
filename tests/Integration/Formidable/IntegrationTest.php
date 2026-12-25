<?php
declare(strict_types=1);

final class FrmField {
	public static array $fields = array();

	public static function get_all_for_form( $form_id ): array {
		return self::$fields;
	}

	public static function get_option( $field, $option ) {
		return $field[ $option ] ?? '';
	}
}

final class FrmEntry {
	public static ?object $entry = null;

	public static function getOne( $id, $meta = false ) {
		return self::$entry;
	}
}

if ( ! class_exists( 'FrmEntryMeta', false ) ) {
	final class FrmEntryMeta {
		public static function get_entry_meta_by_field( $entry, $field_id ) {
			return 'email_address' === $field_id || 10 === $field_id ? 'ada@example.com' : '';
		}
	}
}

abstract class FrmFieldType {
	public $field;

	public function __construct( $field = null ) {
		$this->field = $field;
	}

	public function get_new_field_defaults() {
		return array( 'field_options' => $this->extra_field_opts() );
	}

	public function show_primary_options( $args ) {}

	public function translatable_strings() {
		return array( 'name' );
	}

	protected function get_field_input_html_hook( $field ) {
		return '';
	}
}

use SPMC4WP\Integrations\Formidable\Integration;
use SPMC4WP\Integrations\Formidable\OptinField;
use SPMC4WP\Tests\Support\FormFieldTestCase;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class FormidableIntegrationTest extends FormFieldTestCase {
	protected function setUp(): void {
		parent::setUp();

		\FrmField::$fields = array(
			(object) array( 'id' => 10, 'type' => 'email', 'field_key' => 'email_address', 'name' => 'Email Address' ),
			(object) array( 'id' => 11, 'type' => 'spmc4wp_optin', 'field_key' => 'optin', 'name' => 'Mailchimp', 'field_options' => array( 'spmc4wp_list' => 'list2', 'spmc4wp_double_optin' => '0' ) ),
		);
		\FrmEntry::$entry  = (object) array( 'id' => 7, 'is_draft' => 0, 'metas' => array( 10 => 'ada@example.com', 11 => '1' ) );
	}

	public function test_ticked_field_subscribes_with_its_own_settings(): void {
		$integration = new Integration( 'formidable', array() );
		$integration->boot();
		$this->assertRegisteredHook( $GLOBALS['spmc4wp_hooks'], 'frm_after_create_entry' );
		$this->assertArrayHasKey( 'spmc4wp_optin', $integration->register_field( array() ) );
		$this->assertSame( OptinField::class, $integration->get_field_class( '', 'spmc4wp_optin' ) );
		$this->assertSame( 'Other', $integration->get_field_class( 'Other', 'text' ) );

		$integration->handle_submission( 7, 18 );

		$this->assertCount( 1, $GLOBALS['spmc4wp_subscriptions'] );
		$this->assertSame( 'ada@example.com', $GLOBALS['spmc4wp_subscriptions'][0]['email'] );
		$this->assertSame( array( 'list2' ), $GLOBALS['spmc4wp_subscriptions'][0]['lists'] );
		$this->assertSame( 0, $GLOBALS['spmc4wp_subscriptions'][0]['double_optin'] );
	}

	public function test_no_subscription_without_consent(): void {
		$integration = new Integration( 'formidable', array( 'implicit' => 1 ) );

		$integration->handle_submission( 7, 18, array( 'is_child' => true ) );
		// 1 is a draft, 4 is spam.
		foreach ( array( 1, 4 ) as $status ) {
			\FrmEntry::$entry->is_draft = $status;
			$integration->handle_submission( 7, 18 );
		}

		\FrmEntry::$entry->is_draft = 0;
		\FrmEntry::$entry->metas    = array( 10 => 'ada@example.com' );
		$integration->handle_submission( 7, 18 );

		\FrmEntry::$entry->metas[11] = '1';
		define( 'WP_IMPORTING', true );
		$integration->handle_submission( 7, 18 );

		$this->assertSame( array(), $GLOBALS['spmc4wp_subscriptions'] );
	}

	public function test_field_rendering_and_defaults(): void {
		$integration = new Integration( 'formidable', array() );
		$prechecked  = (object) array( 'type' => 'spmc4wp_optin', 'field_options' => array( 'spmc4wp_precheck' => '1' ) );

		$this->assertSame( 'keep', $integration->get_default_value( 'keep', (object) array( 'type' => 'text' ) ) );
		$this->assertSame( '1', $integration->get_default_value( '', $prechecked ) );
		$_POST = array( 'item_meta' => array( 10 => 'x' ) );
		$this->assertSame( '', $integration->get_default_value( '', $prechecked ) );

		$field = new OptinField( array( 'id' => 11, 'value' => '1', 'spmc4wp_label' => '<script>x</script>' ) );
		$html  = $field->front_field_input( array( 'html_id' => 'field_optin', 'field_name' => 'item_meta[11]' ), array() );
		$this->assertStringContainsString( 'name="item_meta[11]" value="1"', $html );
		$this->assertStringContainsString( "checked='checked'", $html );
		$this->assertStringNotContainsString( '<script>', $html );
		$this->assertSame( 'list1', $field->get_new_field_defaults()['field_options']['spmc4wp_list'] );
		$this->assertSame( '1', $field->get_new_field_defaults()['field_options']['spmc4wp_double_optin'] );

		ob_start();
		$field->show_primary_options( array( 'field' => array( 'id' => 11, 'spmc4wp_list' => 'list2' ) ) );
		$options = (string) ob_get_clean();
		$this->assertStringContainsString( 'name="field_options[spmc4wp_list_11]"', $options );
		$this->assertMatchesRegularExpression( "/value=\"list2\"\s+selected='selected'/", $options );
		$this->assertStringContainsString( 'News &amp; &lt;b&gt;offers', $options );

		$value = 'anything';
		$field->sanitize_value( $value );
		$this->assertSame( '', $value );
	}
}
