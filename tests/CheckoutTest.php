<?php

namespace WCCF\Tests;

use PHPUnit\Framework\TestCase;
use WCCF\Checkout;
use WCCF\Fields;

final class CheckoutTest extends TestCase {

	protected function setUp(): void {
		wccf_reset();
		$GLOBALS['wccf_test']['options'][ Fields::OPTION ] = array(
			array( 'label' => 'Company', 'required' => '1' ),
			array( 'label' => 'Shift', 'type' => 'select', 'options' => 'Morning, Afternoon' ),
			array( 'label' => 'Delivery date', 'type' => 'date' ),
		);
	}

	private function checkout(): Checkout {
		return new Checkout( new Fields() );
	}

	public function test_fields_are_added_to_the_order_section(): void {
		$result = $this->checkout()->add_fields( array( 'order' => array( 'order_comments' => array() ) ) );

		$this->assertArrayHasKey( 'order_comments', $result['order'] );
		$this->assertTrue( $result['order']['wccf_company']['required'] );
		$this->assertSame( 'date', $result['order']['wccf_delivery_date']['type'] );
		$this->assertSame(
			array( '' => 'Choose an option', 'Morning' => 'Morning', 'Afternoon' => 'Afternoon' ),
			$result['order']['wccf_shift']['options']
		);
	}

	/**
	 * @dataProvider values
	 */
	public function test_sanitize_value( array $field, $raw, ?string $expected ): void {
		$this->assertSame( $expected, Checkout::sanitize_value( $field, $raw ) );
	}

	public static function values(): array {
		$text   = array( 'type' => 'text', 'options' => array() );
		$select = array( 'type' => 'select', 'options' => array( 'Morning', 'Afternoon' ) );
		$date   = array( 'type' => 'date', 'options' => array() );

		return array(
			'text is cleaned'          => array( $text, "  <b>ACME</b>\n Inc ", 'ACME Inc' ),
			'empty is allowed'         => array( $text, '', '' ),
			'array is invalid'         => array( $text, array( 'x' ), null ),
			'valid option'             => array( $select, 'Morning', 'Morning' ),
			'unknown option'           => array( $select, 'Night', null ),
			'valid date'               => array( $date, '2026-12-24', '2026-12-24' ),
			'impossible date'          => array( $date, '2026-02-30', null ),
			'wrong date format'        => array( $date, '24/12/2026', null ),
		);
	}

	public function test_invalid_values_add_validation_errors(): void {
		$errors = new \FakeErrors();

		$this->checkout()->validate(
			array( 'wccf_company' => 'ACME', 'wccf_shift' => 'Night', 'wccf_delivery_date' => 'tomorrow' ),
			$errors
		);

		$this->assertCount( 2, $errors->messages );
	}

	public function test_valid_values_add_no_errors(): void {
		$errors = new \FakeErrors();

		$this->checkout()->validate( array( 'wccf_company' => 'ACME', 'wccf_shift' => 'Morning' ), $errors );

		$this->assertSame( array(), $errors->messages );
	}

	public function test_save_stores_only_valid_non_empty_values(): void {
		$order = new \FakeOrder();

		$this->checkout()->save(
			$order,
			array( 'wccf_company' => 'ACME', 'wccf_shift' => 'Night', 'wccf_delivery_date' => '' )
		);

		$this->assertSame( array( '_wccf_company' => 'ACME' ), $order->meta );
	}

	public function test_register_hooks_into_woocommerce(): void {
		$this->checkout()->register();

		foreach ( array( 'woocommerce_checkout_fields', 'woocommerce_after_checkout_validation', 'woocommerce_checkout_create_order' ) as $hook ) {
			$this->assertArrayHasKey( $hook, $GLOBALS['wccf_test']['hooks'] );
		}
	}
}
