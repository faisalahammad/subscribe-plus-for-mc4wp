<?php
/**
 * JetFormBuilder MC4WP integration.
 *
 * @package SPMC4WP\Integrations\JetFormBuilder
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\JetFormBuilder;

/**
 * Connects JetFormBuilder submissions to MC4WP.
 */
class Integration extends \MC4WP_Integration {
	/**
	 * Tracks forms that already rendered the synthetic checkbox in the current request.
	 *
	 * @var array<int, bool>
	 */
	private array $rendered_forms = array();

	/**
	 * Tracks forms where a submit action button was encountered.
	 *
	 * @var array<int, bool>
	 */
	private array $saw_submit_button = array();

	/**
	 * Constructor.
	 *
	 * @param string $slug    Integration slug.
	 * @param array  $options MC4WP integration options.
	 */
	public function __construct( $slug, array $options ) {
		parent::__construct( $slug, $options );

		$this->name        = 'JetFormBuilder';
		$this->description = 'Subscribes JetFormBuilder submitters when they opt in.';
	}

	/**
	 * Register JetFormBuilder hooks.
	 *
	 * @return void
	 */
	protected function add_hooks() {
		( new Hooks( $this ) )->register();
	}

	/**
	 * Inject the MC4WP checkbox before the real submit action button.
	 *
	 * @param mixed      $prepend    Existing prepend markup.
	 * @param string     $field_name JetFormBuilder block type name.
	 * @param array      $attrs      Block attributes.
	 * @param mixed      $content    Block content.
	 * @param mixed|null $wp_block   Block instance.
	 * @return string
	 */
	public function render_checkbox_before_field( $prepend, string $field_name, array $attrs = array(), $content = null, $wp_block = null ): string {
		unset( $content, $wp_block );
		$prepend = is_string( $prepend ) ? $prepend : '';

		if ( 'submit-field' !== $field_name || 'submit' !== (string) ( $attrs['action_type'] ?? '' ) ) {
			return $prepend;
		}

		$form_id = $this->get_current_form_id();
		if ( $form_id <= 0 ) {
			return $prepend;
		}

		$this->saw_submit_button[ $form_id ] = true;

		if ( ! empty( $this->rendered_forms[ $form_id ] ) ) {
			return $prepend;
		}

		$this->rendered_forms[ $form_id ] = true;

		return $prepend . $this->get_checkbox_markup();
	}

	/**
	 * Append the MC4WP checkbox at the end of the form if no submit block was seen.
	 *
	 * @param mixed  $html         Existing trailing form markup.
	 * @param object $form_builder JetFormBuilder form builder instance.
	 * @return string
	 */
	public function render_checkbox_before_end_form( $html, object $form_builder ): string {
		$html    = is_string( $html ) ? $html : '';
		$form_id = (int) ( $form_builder->form_id ?? 0 );

		if ( $form_id <= 0 ) {
			return $html;
		}

		if ( empty( $this->saw_submit_button[ $form_id ] ) && empty( $this->rendered_forms[ $form_id ] ) ) {
			$html .= $this->get_checkbox_markup();
		}

		unset( $this->rendered_forms[ $form_id ], $this->saw_submit_button[ $form_id ] );

		return $html;
	}

	/**
	 * Subscribe a successful JetFormBuilder submission when the visitor opted in.
	 *
	 * @param object $handler    JetFormBuilder form handler instance.
	 * @param bool   $is_success Whether submission completed successfully.
	 * @return void
	 */
	public function handle_submission( object $handler, bool $is_success ): void {
		if ( ! $is_success || ! $this->submission_opted_in() ) {
			return;
		}

		$request = $this->get_parsed_request();
		$payload = SubscriptionDataBuilder::build( $request );

		if ( ! is_email( $payload['EMAIL'] ) ) {
			return;
		}

		$related_object_id = method_exists( $handler, 'get_form_id' ) ? (int) $handler->get_form_id() : 0;
		$this->perform_subscribe( $payload, $related_object_id );
	}

	/**
	 * Check whether JetFormBuilder is installed.
	 *
	 * @return bool
	 */
	public function is_installed() {
		return defined( 'JET_FORM_BUILDER_VERSION' ) || function_exists( 'jet_fb_handler' ) || class_exists( '\Jet_Form_Builder\Form_Handler' );
	}

	/**
	 * Call the parent MC4WP subscribe method.
	 *
	 * @param array<string, string> $data              Subscriber payload.
	 * @param int|string            $related_object_id Related object ID.
	 * @return bool
	 */
	protected function perform_subscribe( array $data, $related_object_id = 0 ): bool {
		return parent::subscribe( $data, $related_object_id );
	}

	/**
	 * Determine whether the current JetFormBuilder submission opted in.
	 *
	 * @return bool
	 */
	private function submission_opted_in(): bool {
		if ( ! empty( $this->options['implicit'] ) ) {
			return true;
		}

		$value = $this->get_request_value( $this->checkbox_name );

		return $this->is_checked_value( $value );
	}

	/**
	 * Get the current JetFormBuilder form ID during rendering.
	 *
	 * @return int
	 */
	private function get_current_form_id(): int {
		if ( function_exists( 'jet_fb_live' ) ) {
			$live = jet_fb_live();

			if ( is_object( $live ) ) {
				return (int) ( $live->form_id ?? 0 );
			}
		}

		return 0;
	}

	/**
	 * Read a request value from the validated JetFormBuilder request context when available.
	 *
	 * @param string $key Request key.
	 * @return mixed
	 */
	private function get_request_value( string $key ) {
		if ( function_exists( 'jet_fb_context' ) ) {
			$context = jet_fb_context();

			if ( is_object( $context ) && method_exists( $context, 'get_value' ) ) {
				return $context->get_value( $key );
			}
		}

		$value = $this->get_data()[ $key ] ?? null;

		if ( function_exists( 'wp_unslash' ) ) {
			return wp_unslash( $value );
		}

		return $value;
	}

	/**
	 * Get the parsed request payload from the JetFormBuilder request context.
	 *
	 * @return array<string, mixed>
	 */
	private function get_parsed_request(): array {
		if ( function_exists( 'jet_fb_context' ) ) {
			$context = jet_fb_context();

			if ( is_object( $context ) && method_exists( $context, 'resolve_request' ) ) {
				$request = $context->resolve_request();

				if ( is_array( $request ) ) {
					return $request;
				}
			}
		}

		return $this->get_data();
	}

	/**
	 * Determine whether a checkbox-like value should count as checked.
	 *
	 * @param mixed $value Checkbox value.
	 * @return bool
	 */
	private function is_checked_value( $value ): bool {
		if ( is_array( $value ) ) {
			$value = array_filter(
				array_map( 'strval', $value ),
				static function ( string $item ): bool {
					return '' !== $item && '0' !== $item && 'false' !== strtolower( $item );
				}
			);

			return array() !== array_values( $value );
		}

		if ( is_bool( $value ) ) {
			return $value;
		}

		$value = strtolower( trim( (string) $value ) );

		return in_array( $value, array( '1', 'true', 'yes', 'on', 'checked' ), true );
	}

	/**
	 * Build JetFormBuilder-compatible checkbox markup.
	 *
	 * @return string
	 */
	private function get_checkbox_markup(): string {
		// Empty when the integration is implicit or the checkbox is filtered off.
		if ( '' === $this->get_checkbox_html() ) {
			return '';
		}

		$checked = ! empty( $this->options['precheck'] ) ? ' checked="checked"' : '';
		$label   = wp_kses_post( (string) $this->get_label_text() );

		return sprintf(
			'<div class="jet-form-builder-row field-type-checkbox-field spmc4wp-jetformbuilder-row"><div class="jet-form-builder__field-wrap checkboxes-wrap checkradio-wrap"><input type="hidden" name="%1$s" value="0" /><label class="jet-form-builder__field-label for-checkbox"><input type="checkbox" class="jet-form-builder__field checkboxes-field checkradio-field" name="%1$s" value="1"%2$s><span>%3$s</span></label></div></div>',
			esc_attr( $this->checkbox_name ),
			$checked,
			$label
		);
	}
}
