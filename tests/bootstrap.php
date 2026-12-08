<?php
/**
 * Unit tests run without WordPress or WooCommerce. The functions the plugin
 * calls are replaced by the small stubs below; state lives in
 * $GLOBALS['wccf_test'] so each test can set it up.
 */

require dirname( __DIR__ ) . '/vendor/autoload.php';

define( 'ABSPATH', __DIR__ . '/' );

function wccf_reset(): void {
	$GLOBALS['wccf_test'] = array(
		'options' => array(),
		'hooks'   => array(),
	);
}
wccf_reset();

function add_filter( $hook, $callback, $priority = 10, $args = 1 ) {
	$GLOBALS['wccf_test']['hooks'][ $hook ][] = $callback;
	return true;
}

function add_action( $hook, $callback, $priority = 10, $args = 1 ) {
	return add_filter( $hook, $callback, $priority, $args );
}

function get_option( $name, $default = false ) {
	return array_key_exists( $name, $GLOBALS['wccf_test']['options'] ) ? $GLOBALS['wccf_test']['options'][ $name ] : $default;
}

function __( $text, $domain = 'default' ) {
	return $text;
}

function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES );
}

function esc_html__( $text, $domain = 'default' ) {
	return esc_html( $text );
}

function wp_strip_all_tags( $text ) {
	return trim( strip_tags( (string) $text ) );
}

function wp_unslash( $value ) {
	return is_string( $value ) ? stripslashes( $value ) : $value;
}

function sanitize_text_field( $text ) {
	return trim( preg_replace( '/[\r\n\t ]+/', ' ', strip_tags( (string) $text ) ) );
}

function sanitize_key( $key ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
}

function sanitize_title( $title ) {
	$title = strtolower( strip_tags( (string) $title ) );
	$title = preg_replace( '/[^a-z0-9]+/', '-', $title );
	return trim( $title, '-' );
}

/**
 * Just enough of WC_Order: order meta in memory.
 */
final class FakeOrder {
	public $meta = array();

	public function update_meta_data( $key, $value ) {
		$this->meta[ $key ] = $value;
	}

	public function get_meta( $key ) {
		return $this->meta[ $key ] ?? '';
	}
}

/**
 * Just enough of WP_Error to collect validation messages.
 */
final class FakeErrors {
	public $messages = array();

	public function add( $code, $message ) {
		$this->messages[] = $message;
	}
}
