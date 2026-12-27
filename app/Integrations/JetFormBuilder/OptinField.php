<?php
/**
 * Mailchimp block for the JetFormBuilder editor.
 *
 * @package SPMC4WP\Integrations\JetFormBuilder
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\JetFormBuilder;

defined( 'ABSPATH' ) || exit;

use Jet_Form_Builder\Blocks\Types\Base;
use JFB_Modules\Option_Field\Blocks\Checkbox\Block_Render;
use JFB_Modules\Option_Field\Blocks\Checkbox\Block_Type as Checkbox;
use SPMC4WP\Integrations\FieldDefaults;

/**
 * Adds an opt-in checkbox that uses the markup of the JetFormBuilder checkbox field.
 */
final class OptinField extends Base {
	/**
	 * The block has no style controls.
	 *
	 * @var bool
	 */
	public $use_style_manager = false;

	/**
	 * Block name without the namespace.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'spmc4wp-optin';
	}

	/**
	 * Folder that holds block.json.
	 *
	 * @return string
	 */
	public function get_path_metadata_block() {
		return __DIR__ . '/block';
	}

	/**
	 * The value is only ever a tick, so dynamic presets do not apply.
	 *
	 * @return bool
	 */
	public function use_preset() {
		return false;
	}

	/**
	 * Load the block script in the form editor.
	 *
	 * @param object $editor JetFormBuilder editor.
	 * @param string $handle Editor script handle.
	 * @return void
	 */
	public function block_data( $editor, $handle ) {
		$lists = array();
		foreach ( FieldDefaults::lists() as $id => $name ) {
			$lists[] = array(
				'value' => (string) $id,
				'label' => $name,
			);
		}

		wp_enqueue_script(
			'spmc4wp-jetformbuilder-optin',
			SPMC4WP_URL . 'assets/build/jetformbuilder-optin.js',
			array( $handle, 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n' ),
			SPMC4WP_VERSION,
			true
		);
		wp_set_script_translations( 'spmc4wp-jetformbuilder-optin', 'subscribe-plus-for-mc4wp' );
		wp_localize_script(
			'spmc4wp-jetformbuilder-optin',
			'spmc4wpJetFormBuilder',
			array(
				'lists' => $lists,
				'label' => FieldDefaults::label(),
			)
		);
	}

	/**
	 * Render the field as a checkbox field with a single option.
	 *
	 * @param array<string, mixed>|null $wp_block Parsed block.
	 * @return string
	 */
	public function get_block_renderer( $wp_block = null ) {
		wp_enqueue_script( Checkbox::HANDLE );

		$this->block_attrs['field_options'] = array(
			array(
				'value' => '1',
				'label' => esc_html( $this->block_attrs['label'] ),
			),
		);
		$this->block_attrs['default']       = empty( $this->block_attrs['spmc4wp_precheck'] ) ? array() : array( '1' );
		$this->block_attrs['label']         = '';

		return ( new Block_Render( $this ) )->render();
	}
}
