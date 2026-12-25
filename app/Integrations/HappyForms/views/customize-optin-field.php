<?php
/**
 * Settings of the Mailchimp field in the HappyForms builder.
 *
 * @package SPMC4WP\Integrations\HappyForms
 *
 * @var array<string, string> $lists Mailchimp lists.
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable Generic.PHP.DisallowAlternativePHPTags, PHPCompatibility.Miscellaneous.RemovedAlternativePHPTags -- Underscore.js template, not PHP tags.
?>
<script type="text/template" id="customize-happyforms-mailchimp-optin-template">
	<?php require happyforms_get_core_folder() . '/templates/customize-form-part-header.php'; ?>
	<p>
		<label for="<%= instance.id %>_title"><?php esc_html_e( 'Checkbox label', 'subscribe-plus-for-mc4wp' ); ?></label>
		<input type="text" id="<%= instance.id %>_title" class="widefat title" value="<%- instance.label %>" data-bind="label" />
	</p>
	<p>
		<label for="<%= instance.id %>_spmc4wp_list"><?php esc_html_e( 'Mailchimp list', 'subscribe-plus-for-mc4wp' ); ?></label>
		<select id="<%= instance.id %>_spmc4wp_list" class="widefat" data-bind="spmc4wp_list">
			<option value=""><?php esc_html_e( 'Select a list', 'subscribe-plus-for-mc4wp' ); ?></option>
			<?php foreach ( $lists as $spmc4wp_id => $spmc4wp_name ) : ?>
				<option value="<?php echo esc_attr( (string) $spmc4wp_id ); ?>" <% if ( '<?php echo esc_js( (string) $spmc4wp_id ); ?>' === instance.spmc4wp_list ) { %>selected<% } %>><?php echo esc_html( $spmc4wp_name ); ?></option>
			<?php endforeach; ?>
		</select>
	</p>
	<p>
		<label>
			<input type="checkbox" class="checkbox" value="1" <% if ( instance.spmc4wp_double_optin ) { %>checked<% } %> data-bind="spmc4wp_double_optin" /> <?php esc_html_e( 'Double opt-in (recommended)', 'subscribe-plus-for-mc4wp' ); ?>
		</label>
	</p>
	<p>
		<label>
			<input type="checkbox" class="checkbox" value="1" <% if ( instance.spmc4wp_precheck ) { %>checked<% } %> data-bind="spmc4wp_precheck" /> <?php esc_html_e( 'Pre-check the checkbox (not recommended)', 'subscribe-plus-for-mc4wp' ); ?>
		</label>
	</p>
	<p>
		<label>
			<input type="checkbox" class="checkbox" value="1" <% if ( instance.required ) { %>checked<% } %> data-bind="required" /> <?php esc_html_e( 'Require an answer', 'subscribe-plus-for-mc4wp' ); ?>
		</label>
	</p>
	<?php happyforms_customize_part_width_control(); ?>
	<p>
		<label for="<%= instance.id %>_css_class"><?php esc_html_e( 'Additional CSS class(es)', 'subscribe-plus-for-mc4wp' ); ?></label>
		<input type="text" id="<%= instance.id %>_css_class" class="widefat title" value="<%- instance.css_class %>" data-bind="css_class" />
	</p>
	<?php happyforms_customize_part_footer(); ?>
</script>
