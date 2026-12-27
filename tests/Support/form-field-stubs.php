<?php
/**
 * Stubs shared by the tests of integrations that add a Mailchimp field to a form builder.
 *
 * @package SPMC4WP\Tests\Support
 */

declare(strict_types=1);

abstract class MC4WP_Integration {
	public $name        = '';
	public $description = '';
	public $slug;
	public $options;

	public function __construct( $slug, array $options ) {
		$this->slug    = $slug;
		$this->options = array_merge(
			array(
				'lists'        => array( 'global-list' ),
				'double_optin' => 1,
				'implicit'     => 0,
			),
			$options
		);
	}

	public function get_ui_elements() {
		return array( 'lists', 'label' );
	}

	/** Records what MC4WP would subscribe, with the options it would use. */
	protected function subscribe( array $data, $related_object_id = 0 ) {
		$GLOBALS['spmc4wp_subscriptions'][] = array(
			'email'        => $data['EMAIL'],
			'name'         => $data['NAME'],
			'related_id'   => $related_object_id,
			'lists'        => $this->options['lists'],
			'double_optin' => $this->options['double_optin'],
		);

		return true;
	}

	public function boot(): void {
		$this->add_hooks();
	}

	abstract protected function add_hooks();
}

class MC4WP_MailChimp {
	public function get_lists(): array {
		return array(
			(object) array( 'id' => 'list1', 'name' => 'News & <b>offers</b>' ),
			(object) array( 'id' => 'list2', 'name' => 'Second' ),
		);
	}
}

$GLOBALS['spmc4wp_subscriptions'] = array();
$GLOBALS['spmc4wp_hooks']         = array();

function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['spmc4wp_hooks'][] = compact( 'hook', 'callback', 'priority', 'accepted_args' );
}

function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	add_action( $hook, $callback, $priority, $accepted_args );
}

function is_email( $email ) {
	return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
}

if ( ! function_exists( '__' ) ) {
	function __( $text ) {
		return $text;
	}
}

function esc_html__( $text ) {
	return esc_html( $text );
}

function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES );
}

function esc_attr( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES );
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $text ) {
		return trim( strip_tags( (string) $text ) );
	}
}

function checked( $checked, $current = true, $display = true ) {
	$html = (string) $checked === (string) $current ? " checked='checked'" : '';
	if ( $display ) {
		echo $html;
	}
	return $html;
}

function selected( $selected, $current = true, $display = true ) {
	$html = (string) $selected === (string) $current ? " selected='selected'" : '';
	if ( $display ) {
		echo $html;
	}
	return $html;
}
