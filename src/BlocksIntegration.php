<?php
/**
 * Block checkout support through WooCommerce's Additional Checkout Fields API.
 *
 * @package WCCF
 */

namespace WCCF;

/**
 * Registers the same fields in the block-based checkout. For block checkout
 * orders, WooCommerce stores the values and shows them in the order admin,
 * emails and order confirmation itself.
 */
final class BlocksIntegration {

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
		add_action( 'woocommerce_init', array( $this, 'register_fields' ) );
	}

	/**
	 * Map one field to the Additional Checkout Fields API format. That API has
	 * no date type, so dates are collected as text (YYYY-MM-DD).
	 *
	 * @param array<string, mixed> $field Field definition.
	 * @return array<string, mixed>
	 */
	public static function to_block_field( array $field ): array {
		$args = array(
			'id'       => 'wccf/' . $field['key'],
			'label'    => $field['label'],
			'location' => 'order',
			'type'     => 'select' === $field['type'] ? 'select' : 'text',
			'required' => $field['required'],
		);

		if ( 'select' === $field['type'] ) {
			$args['options'] = array_map(
				static function ( $option ) {
					return array(
						'value' => $option,
						'label' => $option,
					);
				},
				$field['options']
			);
		}

		if ( 'date' === $field['type'] ) {
			$args['label'] .= ' (YYYY-MM-DD)';
		}

		return $args;
	}

	/**
	 * Register every field. Requires WooCommerce 8.9+; older versions only get
	 * the classic checkout support.
	 */
	public function register_fields(): void {
		if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			return;
		}

		foreach ( $this->fields->all() as $field ) {
			try {
				woocommerce_register_additional_checkout_field( self::to_block_field( $field ) );
			} catch ( \Throwable $e ) {
				// An invalid field must never break the checkout.
				if ( function_exists( 'wc_get_logger' ) ) {
					wc_get_logger()->warning( $e->getMessage(), array( 'source' => 'wc-checkout-fields' ) );
				}
			}
		}
	}
}
