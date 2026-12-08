<?php
/**
 * Show saved values in the order admin, emails and customer account.
 *
 * @package WCCF
 */

namespace WCCF;

/**
 * Displays the values saved by the classic checkout.
 */
final class OrderDisplay {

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
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'render_admin' ) );
		add_filter( 'woocommerce_email_order_meta_fields', array( $this, 'email_fields' ), 10, 3 );
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'render_customer' ) );
	}

	/**
	 * Saved values of an order, as label => value. Empty values are skipped.
	 *
	 * @param \WC_Order $order       Order.
	 * @param bool      $emails_only Only fields marked "show in emails".
	 * @return array<string, string>
	 */
	public function values( $order, bool $emails_only = false ): array {
		$values = array();

		foreach ( $this->fields->all() as $field ) {
			if ( $emails_only && ! $field['show_in_emails'] ) {
				continue;
			}

			$value = (string) $order->get_meta( Fields::meta_key( $field['key'] ) );
			if ( '' !== $value ) {
				$values[ $field['label'] ] = $value;
			}
		}

		return $values;
	}

	/**
	 * Admin order screen, below the billing address.
	 *
	 * @param \WC_Order $order Order.
	 */
	public function render_admin( $order ): void {
		$this->render_list( $this->values( $order ) );
	}

	/**
	 * Thank-you page and My account → Orders.
	 *
	 * @param \WC_Order $order Order.
	 */
	public function render_customer( $order ): void {
		$values = $this->values( $order );

		if ( $values ) {
			echo '<h2>' . esc_html__( 'Additional information', 'wc-checkout-fields' ) . '</h2>';
			$this->render_list( $values );
		}
	}

	/**
	 * Add the fields marked "show in emails" to order emails.
	 *
	 * @param array<string, array{label: string, value: string}> $email_fields  Fields already added.
	 * @param bool                                               $sent_to_admin Whether the email goes to the admin.
	 * @param \WC_Order                                          $order         Order.
	 * @return array<string, array{label: string, value: string}>
	 */
	public function email_fields( $email_fields, $sent_to_admin, $order ): array {
		$email_fields = is_array( $email_fields ) ? $email_fields : array();

		foreach ( $this->values( $order, true ) as $label => $value ) {
			$email_fields[ 'wccf_' . md5( $label ) ] = array(
				'label' => $label,
				'value' => $value,
			);
		}

		return $email_fields;
	}

	/**
	 * Print label/value pairs.
	 *
	 * @param array<string, string> $values Label => value.
	 */
	private function render_list( array $values ): void {
		foreach ( $values as $label => $value ) {
			printf( '<p><strong>%s:</strong> %s</p>', esc_html( $label ), esc_html( $value ) );
		}
	}
}
