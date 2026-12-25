<?php
declare(strict_types=1);

namespace FluentForm\App\Services\FormBuilder {
	abstract class BaseFieldManager {
		public $registered;

		public function __construct( $key, $title, $tags = array(), $position = 'advanced' ) {
			$this->registered = compact( 'key', 'title', 'tags', 'position' );
		}

		public function pushFormInputType( $types ) {
			$types[] = $this->registered['key'];
			return $types;
		}

		abstract public function getComponent();
		abstract public function render( $element, $form );
	}
}

namespace FluentForm\App\Services\FormBuilder\Components {
	final class TermsAndConditions {
		public function compile( $data, $form ): void {
			echo json_encode( $data['attributes'] );
		}
	}
}

namespace FluentForm\App\Helpers {
	final class Helper {
		public static function isConversionForm( $form_id ): bool {
			return 23 === $form_id;
		}
	}
}

namespace FluentForm\App\Models {
	final class Submission {
		public static function find( $id ): object {
			return (object) array( 'status' => 66 === $id ? 'spam' : 'unread' );
		}
	}
}

namespace {
	use SPMC4WP\Integrations\FluentForms\Integration;
	use SPMC4WP\Integrations\FluentForms\OptinField;
	use SPMC4WP\Tests\Support\FormFieldTestCase;

	/**
	 * @runTestsInSeparateProcesses
	 * @preserveGlobalState disabled
	 */
	final class FluentFormsIntegrationTest extends FormFieldTestCase {
		private function form( array $settings = array() ): object {
			return (object) array(
				'id'          => 22,
				'form_fields' => json_encode(
					array(
						'fields' => array(
							array(
								'element'    => 'input_email',
								'attributes' => array( 'name' => 'email' ),
							),
							array(
								'element' => 'container',
								'columns' => array(
									array(
										'fields' => array(
											array(
												'element'    => 'spmc4wp_optin',
												'attributes' => array( 'name' => 'mailchimp_optin' ),
												'settings'   => $settings,
											),
										),
									),
								),
							),
						),
					)
				),
			);
		}

		public function test_ticked_field_subscribes_with_its_own_settings(): void {
			$integration = new Integration( 'fluent-forms', array() );
			$integration->boot();
			$this->assertRegisteredHook( $GLOBALS['spmc4wp_hooks'], 'fluentform/submission_inserted' );
			$this->assertSame( array(), $integration->get_ui_elements() );

			$data = array(
				'email'           => 'ada@example.com',
				'mailchimp_optin' => 'on',
			);
			$integration->handle_submission( 5, $data, $this->form( array( 'spmc4wp_list' => 'list2', 'spmc4wp_double_optin' => 'no' ) ) );

			$this->assertCount( 1, $GLOBALS['spmc4wp_subscriptions'] );
			$this->assertSame(
				array(
					'email'        => 'ada@example.com',
					'name'         => '',
					'related_id'   => 5,
					'lists'        => array( 'list2' ),
					'double_optin' => 0,
				),
				$GLOBALS['spmc4wp_subscriptions'][0]
			);
			$this->assertSame( array( 'global-list' ), $integration->options['lists'] );

			// No list chosen: never fall back to a global list. Double opt-in is the default.
			$integration->handle_submission( 6, $data, $this->form() );
			$this->assertSame( array(), $GLOBALS['spmc4wp_subscriptions'][1]['lists'] );
			$this->assertSame( 1, $GLOBALS['spmc4wp_subscriptions'][1]['double_optin'] );
		}

		public function test_no_subscription_without_consent(): void {
			$integration = new Integration( 'fluent-forms', array( 'implicit' => 1 ) );
			$form        = $this->form( array( 'spmc4wp_list' => 'list1' ) );
			$email       = array( 'email' => 'ada@example.com' );

			$integration->handle_submission( 1, $email, $form );
			$integration->handle_submission( 1, $email + array( 'mailchimp_optin' => 'off' ), $form );
			$integration->handle_submission( 66, $email + array( 'mailchimp_optin' => 'on' ), $form );
			$integration->handle_submission( 1, array( 'mailchimp_optin' => 'on' ), $form );

			// The value alone is not enough when the form has no Mailchimp field.
			$integration->handle_submission( 1, $email + array( 'mailchimp_optin' => 'on' ), (object) array( 'form_fields' => '{"fields":[]}' ) );

			$this->assertSame( array(), $GLOBALS['spmc4wp_subscriptions'] );
		}

		public function test_field_definition_and_rendering(): void {
			$field     = new OptinField();
			$component = $field->getComponent();

			$this->assertSame( 'spmc4wp_optin', $component['element'] );
			$this->assertSame( 'list1', $component['settings']['spmc4wp_list'] );
			$this->assertSame( 'yes', $component['settings']['spmc4wp_double_optin'] );
			$this->assertSame( 'no', $component['settings']['spmc4wp_precheck'] );
			$this->assertSame( array( 'list1', 'list2' ), array_column( $field->generalEditorElement()['spmc4wp_list']['options'], 'value' ) );

			ob_start();
			$field->render( $component, (object) array( 'id' => 22 ) );
			$this->assertStringNotContainsString( 'checked', (string) ob_get_clean() );

			$component['settings']['spmc4wp_precheck'] = 'yes';
			ob_start();
			$field->render( $component, (object) array( 'id' => 22 ) );
			$this->assertStringContainsString( 'checked', (string) ob_get_clean() );

			$this->assertSame( $component, $field->convert_for_conversational_form( $component, (object) array( 'id' => 22 ) ) );
			$question = $field->convert_for_conversational_form( $component, (object) array( 'id' => 23 ) );
			$this->assertSame( 'terms_and_condition', $question['element'] );
			$this->assertSame( 'on', $question['attributes']['value'] );

			$this->assertRegisteredHook( $GLOBALS['spmc4wp_hooks'], 'fluentform/conversational_field_types' );
			$this->assertSame( 'Terms', $field->add_conversational_type( array( 'terms_and_condition' => 'Terms' ) )['spmc4wp_optin'] );

			$this->assertSame( 'Yes', $field->format_response( 'on' ) );
			$this->assertSame( 'No', $field->format_response( 'off' ) );
		}
	}
}
