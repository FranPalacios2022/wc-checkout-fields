<?php

namespace WCCF\Tests;

use PHPUnit\Framework\TestCase;
use WCCF\BlocksIntegration;
use WCCF\Fields;
use WCCF\OrderDisplay;

final class OrderDisplayTest extends TestCase {

	protected function setUp(): void {
		wccf_reset();
		$GLOBALS['wccf_test']['options'][ Fields::OPTION ] = array(
			array( 'label' => 'Company', 'show_in_emails' => '1' ),
			array( 'label' => 'Internal note' ),
			array( 'label' => 'Shift', 'type' => 'select', 'options' => 'Morning, Afternoon' ),
		);
	}

	private function order(): \FakeOrder {
		$order = new \FakeOrder();
		$order->update_meta_data( '_wccf_company', 'ACME' );
		$order->update_meta_data( '_wccf_internal_note', 'Call first' );

		return $order;
	}

	public function test_values_skip_empty_fields(): void {
		$values = ( new OrderDisplay( new Fields() ) )->values( $this->order() );

		$this->assertSame( array( 'Company' => 'ACME', 'Internal note' => 'Call first' ), $values );
	}

	public function test_emails_only_include_marked_fields(): void {
		$fields = ( new OrderDisplay( new Fields() ) )->email_fields( array(), true, $this->order() );

		$this->assertCount( 1, $fields );
		$this->assertSame( array( 'label' => 'Company', 'value' => 'ACME' ), reset( $fields ) );
	}

	public function test_admin_output_is_escaped(): void {
		$order = new \FakeOrder();
		$order->update_meta_data( '_wccf_company', '<img src=x onerror=alert(1)>' );

		ob_start();
		( new OrderDisplay( new Fields() ) )->render_admin( $order );
		$html = ob_get_clean();

		$this->assertStringNotContainsString( '<img', $html );
		$this->assertStringContainsString( '&lt;img', $html );
	}

	public function test_block_field_mapping(): void {
		$all = ( new Fields() )->all();

		$select = BlocksIntegration::to_block_field( $all['shift'] );
		$this->assertSame( 'wccf/shift', $select['id'] );
		$this->assertSame( 'order', $select['location'] );
		$this->assertSame( array( 'value' => 'Morning', 'label' => 'Morning' ), $select['options'][0] );

		$date = BlocksIntegration::to_block_field( array( 'key' => 'when', 'label' => 'When', 'type' => 'date', 'options' => array(), 'required' => false ) );
		$this->assertSame( 'text', $date['type'] );
		$this->assertSame( 'When (YYYY-MM-DD)', $date['label'] );
	}
}
