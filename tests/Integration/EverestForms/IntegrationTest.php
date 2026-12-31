<?php
declare(strict_types=1);

abstract class EVF_Form_Fields {
	public $name;
	public $type;
	public $icon;
	public $order;
	public $group;
	protected $settings = array();

	public function __construct() {
		$this->init_hooks();
	}

	public function init_hooks() {}

	public function field_element( $element, $field, $args = array(), $display = true ) {
		if ( 'select' === $element ) {
			$html = $args['slug'] . '=' . $args['value'] . ':' . implode( ',', $args['options'] );
		} else {
			$html = $args['content'] ?? '';
		}
		if ( $display ) {
			echo $html;
		}
		return $html;
	}

	public function format( $field_id, $field_submit, $form_data, $meta_key ) {}
}

function evf_is_submitted_form( $form_id ) {
	return ! empty( $_POST );
}

if ( ! function_exists( 'sanitize_html_class' ) ) {
	function sanitize_html_class( $class ) {
		return preg_replace( '/[^A-Za-z0-9_-]/', '', $class );
	}
}

function evf(): object {
	static $evf = null;
	$evf = $evf ?? (object) array( 'task' => (object) array( 'form_fields' => array() ) );
	return $evf;
}

use SPMC4WP\Integrations\EverestForms\Integration;
use SPMC4WP\Integrations\EverestForms\OptinField;
use SPMC4WP\Tests\Support\FormFieldTestCase;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class EverestFormsIntegrationTest extends FormFieldTestCase {
	private function fields( string $optin ): array {
		return array(
			'e1' => array( 'type' => 'email', 'meta_key' => 'email', 'name' => 'Email', 'value' => 'ada@example.com' ),
			'm1' => array( 'type' => 'spmc4wp-optin', 'meta_key' => 'optin', 'name' => 'Newsletter name', 'value' => $optin ),
		);
	}

	public function test_ticked_field_subscribes_with_its_own_settings(): void {
		$integration = new Integration( 'everest-forms', array() );
		$integration->boot();
		$this->assertRegisteredHook( $GLOBALS['spmc4wp_hooks'], 'everest_forms_process_complete' );
		$this->assertSame( array( 'A', OptinField::class ), $integration->register_field( array( 'A' ) ) );

		$form_data = array( 'form_fields' => array( 'm1' => array( 'spmc4wp_list' => 'list2', 'spmc4wp_double_optin' => '0' ) ) );
		$integration->handle_submission( $this->fields( 'Yes' ), array(), $form_data, 12 );

		$this->assertCount( 1, $GLOBALS['spmc4wp_subscriptions'] );
		$this->assertSame( array( 'list2' ), $GLOBALS['spmc4wp_subscriptions'][0]['lists'] );
		$this->assertSame( 0, $GLOBALS['spmc4wp_subscriptions'][0]['double_optin'] );
		$this->assertSame( '', $GLOBALS['spmc4wp_subscriptions'][0]['name'] );
		$this->assertSame( 12, $GLOBALS['spmc4wp_subscriptions'][0]['related_id'] );
	}

	public function test_no_subscription_without_consent(): void {
		$integration = new Integration( 'everest-forms', array( 'implicit' => 1 ) );

		$integration->handle_submission( $this->fields( '' ), array(), array(), 1 );
		$integration->handle_submission( $this->fields( 'Yes' ), array( 'evf_spam_status' => 'spam' ), array(), 1 );
		$integration->handle_submission( array( 'e1' => $this->fields( '' )['e1'] ), array(), array(), 1 );

		$this->assertSame( array(), $GLOBALS['spmc4wp_subscriptions'] );
	}

	public function test_field_options_and_rendering(): void {
		$optin = new OptinField();
		$this->assertSame( 'list1', $optin->set_new_field_defaults( array( 'type' => 'spmc4wp-optin' ) )['spmc4wp_list'] );
		$this->assertSame( array( 'type' => 'text' ), $optin->set_new_field_defaults( array( 'type' => 'text' ) ) );
		$this->assertTrue( $optin->hide_field_label( array() )['label']['disabled'] );

		ob_start();
		$optin->spmc4wp_list( array( 'id' => 'm1' ) );
		$optin->spmc4wp_double_optin( array( 'id' => 'm1' ) );
		$options = (string) ob_get_clean();
		$this->assertStringContainsString( 'News &amp; &lt;b&gt;offers', $options );
		$this->assertStringContainsString( 'spmc4wp_double_optin=1', $options );

		$field = array(
			'id'               => 'm1',
			'label'            => '<script>x</script>',
			'spmc4wp_precheck' => '1',
			'properties'       => array( 'inputs' => array( 'primary' => array( 'id' => 'evf-1', 'class' => array(), 'data' => array( 'rule-required' => 'a"b' ), 'attr' => array( 'name' => 'everest_forms[form_fields][m1]', 'value' => 'default' ), 'required' => '' ) ) ),
		);

		$render = static function () use ( $optin, $field ): string {
			ob_start();
			$optin->field_display( $field, array(), array( 'id' => 9 ) );
			return (string) ob_get_clean();
		};

		$this->assertStringContainsString( "checked='checked'", $render() );
		$this->assertStringNotContainsString( '<script>', $render() );
		$this->assertStringContainsString( 'data-rule-required="a&quot;b"', $render() );
		$this->assertStringContainsString( 'name="everest_forms[form_fields][m1]"', $render() );
		$this->assertStringNotContainsString( 'value="default"', $render() );

		$optin->format( 'm1', '1', array(), 'optin' );
		$this->assertSame( 'Yes', evf()->task->form_fields['m1']['value'] );
		$optin->format( 'm1', '', array(), 'optin' );
		$this->assertSame( '', evf()->task->form_fields['m1']['value'] );

		// The visitor unticked the box, then hit a validation error elsewhere.
		$_POST = array( 'everest_forms' => array( 'form_fields' => array() ) );
		$this->assertStringNotContainsString( "checked='checked'", $render() );
	}
}
