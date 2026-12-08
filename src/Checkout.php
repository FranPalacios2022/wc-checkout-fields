<?php
/**
 * Classic (shortcode) checkout: show, validate and save the fields.
 *
 * @package WCCF
 */

namespace WCCF;

/**
 * Hooks the configured fields into the classic checkout form.
 */
final class Checkout {

	/**
	 * Field definitions.
	 *
	 * @var Fields
	 */
	private $fields;

	/**
	 * Constructor.
	 *
	 * @param Fields $fields Field definitions.
	 */
	public function __construct( Fields $fields ) {
		$this->fields = $fields;
	}

	/**
	 * Register hooks.
	 */
	public function register(): void {
		add_filter( 'woocommerce_checkout_fields', array( $this, 'add_fields' ) );
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'save' ), 10, 2 );
	}

	/**
	 * Add the fields to the "order" section, below the order notes.
	 * WooCommerce itself checks required fields.
	 *
	 * @param array<string, array<string, mixed>> $checkout_fields Checkout fields by section.
	 * @return array<string, array<string, mixed>>
	 */
	public function add_fields( array $checkout_fields ): array {
		$priority = 200;

		foreach ( $this->fields->all() as $field ) {
			$definition = array(
				'type'     => $field['type'],
				'label'    => $field['label'],
				'required' => $field['required'],
				'class'    => array( 'form-row-wide' ),
				'priority' => $priority,
			);

			if ( 'select' === $field['type'] ) {
				$definition['options'] = array( '' => __( 'Choose an option', 'wc-checkout-fields' ) )
					+ array_combine( $field['options'], $field['options'] );
			}

			$checkout_fields['order'][ Fields::input_name( $field['key'] ) ] = $definition;
			$priority += 10;
		}

		return $checkout_fields;
	}

	/**
	 * Clean a submitted value.
	 *
	 * @param array<string, mixed> $field Field definition.
	 * @param mixed                $raw   Submitted value.
	 * @return string|null The clean value ('' when empty), or null when it is invalid.
	 */
	public static function sanitize_value( array $field, $raw ): ?string {
		if ( null === $raw || '' === $raw ) {
			return '';
		}

		if ( ! is_scalar( $raw ) ) {
			return null;
		}

		$value = sanitize_text_field( wp_unslash( (string) $raw ) );

		if ( 'select' === $field['type'] ) {
			return in_array( $value, $field['options'], true ) ? $value : null;
		}

		if ( 'date' === $field['type'] ) {
			if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) || ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
				return null;
			}
		}

		return $value;
	}

	/**
	 * Reject values that are not valid for their field (e.g. a dropdown value
	 * that is not one of the options, or a malformed date).
	 *
	 * @param array<string, mixed> $data   Posted checkout data.
	 * @param \WP_Error            $errors Validation errors.
	 */
	public function validate( array $data, $errors ): void {
		foreach ( $this->fields->all() as $field ) {
			$raw = $data[ Fields::input_name( $field['key'] ) ] ?? '';

			if ( null === self::sanitize_value( $field, $raw ) ) {
				/* translators: %s: field label. */
				$errors->add( 'validation', sprintf( __( '%s is not valid.', 'wc-checkout-fields' ), '<strong>' . esc_html( $field['label'] ) . '</strong>' ) );
			}
		}
	}

	/**
	 * Save each non-empty value on the order (HPOS-compatible).
	 *
	 * @param \WC_Order            $order Order being created.
	 * @param array<string, mixed> $data  Posted checkout data.
	 */
	public function save( $order, array $data ): void {
		foreach ( $this->fields->all() as $field ) {
			$value = self::sanitize_value( $field, $data[ Fields::input_name( $field['key'] ) ] ?? '' );

			if ( null !== $value && '' !== $value ) {
				$order->update_meta_data( Fields::meta_key( $field['key'] ), $value );
			}
		}
	}
}
