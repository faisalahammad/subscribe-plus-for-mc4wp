<?php
/**
 * WishList Member tag settings renderer.
 *
 * @package SPMC4WP\Integrations\WishlistMemberX
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\WishlistMemberX;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the WishList Member tag settings fields.
 */
final class TagSettingsRenderer {
	/**
	 * Render the tag settings section for the integration page.
	 *
	 * @param string               $slug Integration slug.
	 * @param array<string, mixed> $opts Current integration options.
	 * @return string
	 */
	public static function render( string $slug, array $opts ): string {
		$settings    = TagSettings::sanitize_options( $opts );
		$field_name  = 'mc4wp_integrations[' . $slug . ']';
		$custom_tags = $settings['custom_tags'];

		ob_start();
		?>
		<h2><?php echo esc_html__( 'Tag Settings', 'subscribe-plus-for-mc4wp' ); ?></h2>
		<table class="form-table" role="presentation">
			<tbody>
				<tr valign="top">
					<th scope="row"><?php echo esc_html__( 'Tag behavior', 'subscribe-plus-for-mc4wp' ); ?></th>
					<td class="nowrap">
						<label>
							<input type="radio" name="<?php echo esc_attr( $field_name . '[tag_mode]' ); ?>" value="<?php echo esc_attr( TagSettings::MODE_NONE ); ?>" <?php echo checked( $settings['tag_mode'], TagSettings::MODE_NONE, false ); ?> />
							<?php echo esc_html__( 'Disable all tags', 'subscribe-plus-for-mc4wp' ); ?>
						</label>
						<br />
						<label>
							<input type="radio" name="<?php echo esc_attr( $field_name . '[tag_mode]' ); ?>" value="<?php echo esc_attr( TagSettings::MODE_CUSTOM ); ?>" <?php echo checked( $settings['tag_mode'], TagSettings::MODE_CUSTOM, false ); ?> />
							<?php echo esc_html__( 'Use custom tags only', 'subscribe-plus-for-mc4wp' ); ?>
						</label>
						<br />
						<label>
							<input type="radio" name="<?php echo esc_attr( $field_name . '[tag_mode]' ); ?>" value="<?php echo esc_attr( TagSettings::MODE_AUTO_CUSTOM ); ?>" <?php echo checked( $settings['tag_mode'], TagSettings::MODE_AUTO_CUSTOM, false ); ?> />
							<?php echo esc_html__( 'Use automatic WishList Member tags and custom tags', 'subscribe-plus-for-mc4wp' ); ?>
						</label>
					</td>
				</tr>
				<tr valign="top" class="spmc4wp-custom-tags-row">
					<th scope="row">
						<label for="<?php echo esc_attr( 'spmc4wp-custom-tags-' . $slug ); ?>">
							<?php echo esc_html__( 'Custom tags', 'subscribe-plus-for-mc4wp' ); ?>
						</label>
					</th>
					<td>
						<input
							type="text"
							class="regular-text"
							id="<?php echo esc_attr( 'spmc4wp-custom-tags-' . $slug ); ?>"
							name="<?php echo esc_attr( $field_name . '[custom_tags]' ); ?>"
							value="<?php echo esc_attr( $custom_tags ); ?>"
							placeholder="<?php echo esc_attr__( 'Example: vip, customer', 'subscribe-plus-for-mc4wp' ); ?>"
						/>
						<p class="description"><?php echo esc_html__( 'Enter a comma-separated list of Mailchimp tags to apply on signup and later membership sync updates.', 'subscribe-plus-for-mc4wp' ); ?></p>
					</td>
				</tr>
			</tbody>
		</table>
		<?php
		wp_print_inline_script_tag(
			sprintf(
				'( function () {
	var radios = document.querySelectorAll( \'input[name=\' + JSON.stringify( %1$s ) + \']\' );
	var row = document.querySelector( \'.spmc4wp-custom-tags-row\' );
	if ( ! row || ! radios.length ) {
		return;
	}
	function updateRow() {
		var selected = Array.prototype.filter.call( radios, function ( radio ) {
			return radio.checked;
		} )[0];
		row.style.display = selected && selected.value !== %2$s ? \'\' : \'none\';
	}
	for ( var i = 0; i < radios.length; i++ ) {
		radios[ i ].addEventListener( \'change\', updateRow );
	}
	updateRow();
}() );',
				wp_json_encode( $field_name . '[tag_mode]' ),
				wp_json_encode( TagSettings::MODE_NONE )
			)
		);

		return (string) ob_get_clean();
	}
}
