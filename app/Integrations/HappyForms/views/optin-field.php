<?php
/**
 * Mailchimp field on a HappyForms form.
 *
 * The happyforms_the_* functions escape their own output.
 *
 * @package SPMC4WP\Integrations\HappyForms
 *
 * @var array<string, mixed> $part Field data.
 * @var array<string, mixed> $form Form data.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="<?php happyforms_the_part_class( $part, $form ); ?>" id="<?php happyforms_the_part_id( $part, $form ); ?>-part" <?php happyforms_the_part_data_attributes( $part, $form ); ?>>
	<div class="happyforms-part-wrap">
		<div class="happyforms-part__el">
			<div class="happyforms-part__option happyforms-part-option">
				<label class="option-label">
					<input type="checkbox" class="happyforms-visuallyhidden happyforms-checkbox" name="<?php happyforms_the_part_name( $part, $form ); ?>" value="1" data-serialize <?php checked( '1', happyforms_get_part_value( $part, $form ) ); ?> <?php happyforms_the_part_attributes( $part, $form ); ?>>
					<span class="checkmark"><svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24"><path fill="currentColor" d="M20.285 2l-11.285 11.567-5.286-5.011-3.714 3.716 9 8.728 15-15.285z"/></svg></span>
					<span class="label-wrap"><span class="label"><?php echo esc_html( $part['label'] ); ?></span></span>
				</label>
			</div>
			<?php happyforms_part_error_message( happyforms_get_part_name( $part, $form ) ); ?>
		</div>
	</div>
</div>
