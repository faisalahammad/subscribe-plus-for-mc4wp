<?php
declare(strict_types=1);

namespace Jet_Form_Builder\Blocks\Types {
	abstract class Base {
		public $use_style_manager = true;
		public $block_attrs       = array();
	}
}

namespace JFB_Modules\Option_Field\Blocks\Checkbox {
	final class Block_Type {
		public const HANDLE = 'jet-fb-checkbox-field';
	}

	final class Block_Render {
		private $block;

		public function __construct( $block ) {
			$this->block = $block;
		}

		public function render(): string {
			return json_encode( $this->block->block_attrs );
		}
	}
}

namespace {
	function wp_enqueue_script( $handle ): void {}

	function jet_fb_context(): object {
		return $GLOBALS['spmc4wp_jet_context'];
	}

	use SPMC4WP\Integrations\JetFormBuilder\Integration;
	use SPMC4WP\Integrations\JetFormBuilder\OptinField;
	use SPMC4WP\Tests\Support\FormFieldTestCase;

	/**
	 * @runTestsInSeparateProcesses
	 * @preserveGlobalState disabled
	 */
	final class JetFormBuilderIntegrationTest extends FormFieldTestCase {
		private function submit( Integration $integration, array $fields, bool $success = true ): void {
			$GLOBALS['spmc4wp_jet_context'] = new class( $fields ) {
				private array $fields;

				public function __construct( array $fields ) {
					$this->fields = $fields;
				}

				public function resolve_request(): array {
					return array_map( static fn( $field ) => $field[1], $this->fields );
				}

				public function iterate_parsers(): \Generator {
					foreach ( $this->fields as $name => $field ) {
						yield $name => new class( $field ) {
							private array $field;

							public function __construct( array $field ) {
								$this->field = $field;
							}

							public function get_type(): string {
								return $this->field[0];
							}

							public function get_value() {
								return $this->field[1];
							}

							public function get_settings(): array {
								return $this->field[2] ?? array();
							}
						};
					}
				}
			};

			$handler = new class() {
				public function get_form_id(): int {
					return 77;
				}
			};

			$integration->handle_submission( $handler, $success );
		}

		public function test_ticked_field_subscribes_with_its_own_settings(): void {
			$integration = new Integration( 'jetformbuilder', array() );
			$integration->boot();
			$this->assertRegisteredHook( $GLOBALS['spmc4wp_hooks'], 'jet-form-builder/form-handler/after-send' );
			$this->assertRegisteredHook( $GLOBALS['spmc4wp_hooks'], 'jet-form-builder/blocks/register' );

			$blocks = new class() {
				public $block;

				public function register_block_type( $block ): void {
					$this->block = $block;
				}
			};
			$integration->register_field( $blocks );
			$this->assertInstanceOf( OptinField::class, $blocks->block );

			$this->submit(
				$integration,
				array(
					'email'           => array( 'text-field', 'ada@example.com' ),
					'mailchimp_optin' => array( 'spmc4wp-optin', '1', array( 'spmc4wp_list' => 'list2', 'spmc4wp_double_optin' => false ) ),
				)
			);

			$this->assertCount( 1, $GLOBALS['spmc4wp_subscriptions'] );
			$this->assertSame( 'ada@example.com', $GLOBALS['spmc4wp_subscriptions'][0]['email'] );
			$this->assertSame( array( 'list2' ), $GLOBALS['spmc4wp_subscriptions'][0]['lists'] );
			$this->assertSame( 0, $GLOBALS['spmc4wp_subscriptions'][0]['double_optin'] );
			$this->assertSame( 77, $GLOBALS['spmc4wp_subscriptions'][0]['related_id'] );
		}

		public function test_no_subscription_without_consent(): void {
			$integration = new Integration( 'jetformbuilder', array( 'implicit' => 1 ) );
			$email       = array( 'email' => array( 'text-field', 'ada@example.com' ) );

			$this->submit( $integration, $email );
			$this->submit( $integration, $email + array( 'mailchimp_optin' => array( 'spmc4wp-optin', '' ) ) );
			$this->submit( $integration, $email + array( 'mailchimp_optin' => array( 'text-field', '1' ) ) );
			$this->submit( $integration, $email + array( 'mailchimp_optin' => array( 'spmc4wp-optin', '1' ) ), false );

			$this->assertSame( array(), $GLOBALS['spmc4wp_subscriptions'] );
		}

		public function test_block_renders_one_option(): void {
			$block = new OptinField();
			$metadata = json_decode( file_get_contents( $block->get_path_metadata_block() . '/block.json' ), true );
			$this->assertSame( 'jet-forms/' . $block->get_name(), $metadata['name'] );

			// Default values are not saved, and JetFormBuilder ignores a saved field without a name.
			$script = file_get_contents( dirname( __DIR__, 3 ) . '/assets/build/jetformbuilder-optin.js' );
			$this->assertStringContainsString( "name: 'mailchimp_optin_'", $script );
			$this->assertStringNotContainsString( 'mailchimp', $metadata['attributes']['name']['default'] );

			$block->block_attrs = array( 'label' => '<b>News</b>', 'spmc4wp_precheck' => true );
			$attrs              = json_decode( $block->get_block_renderer(), true );

			$this->assertSame( array( array( 'value' => '1', 'label' => '&lt;b&gt;News&lt;/b&gt;' ) ), $attrs['field_options'] );
			$this->assertSame( array( '1' ), $attrs['default'] );
			$this->assertSame( '', $attrs['label'] );
		}
	}
}
