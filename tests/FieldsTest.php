<?php

namespace WCCF\Tests;

use PHPUnit\Framework\TestCase;
use WCCF\Fields;

final class FieldsTest extends TestCase {

	protected function setUp(): void {
		wccf_reset();
	}

	public function test_key_is_derived_from_the_label(): void {
		$fields = Fields::normalize( array( array( 'label' => 'Delivery date', 'type' => 'date' ) ) );

		$this->assertSame( array( 'delivery_date' ), array_keys( $fields ) );
		$this->assertSame( 'date', $fields['delivery_date']['type'] );
	}

	public function test_explicit_key_is_sanitized(): void {
		$fields = Fields::normalize( array( array( 'label' => 'Tax ID', 'key' => 'Tax-ID!' ) ) );

		$this->assertSame( array( 'tax_id' ), array_keys( $fields ) );
	}

	public function test_rows_without_label_and_duplicate_keys_are_skipped(): void {
		$fields = Fields::normalize(
			array(
				array( 'label' => '' ),
				array( 'label' => 'Company' ),
				array( 'label' => 'Company' ),
				'not a row',
			)
		);

		$this->assertCount( 1, $fields );
	}

	public function test_labels_are_stripped_of_html(): void {
		$fields = Fields::normalize( array( array( 'label' => '<script>x</script>Gift note' ) ) );

		$this->assertSame( 'xGift note', reset( $fields )['label'] );
	}

	public function test_dropdown_options_are_parsed_and_deduplicated(): void {
		$fields = Fields::normalize( array( array( 'label' => 'Shift', 'type' => 'select', 'options' => 'Morning, Afternoon, , Morning' ) ) );

		$this->assertSame( array( 'Morning', 'Afternoon' ), $fields['shift']['options'] );
	}

	public function test_dropdown_without_options_becomes_text(): void {
		$fields = Fields::normalize( array( array( 'label' => 'Shift', 'type' => 'select', 'options' => ' , ' ) ) );

		$this->assertSame( 'text', $fields['shift']['type'] );
	}

	public function test_unknown_type_falls_back_to_text(): void {
		$fields = Fields::normalize( array( array( 'label' => 'File', 'type' => 'upload' ) ) );

		$this->assertSame( 'text', $fields['file']['type'] );
	}

	public function test_normalizing_twice_gives_the_same_result(): void {
		$once = Fields::normalize( array( array( 'label' => 'Shift', 'type' => 'select', 'options' => 'A, B', 'required' => '1' ) ) );

		$this->assertSame( $once, Fields::normalize( $once ) );
	}

	public function test_at_most_max_fields_are_kept(): void {
		$rows = array();
		for ( $i = 1; $i <= 8; $i++ ) {
			$rows[] = array( 'label' => "Field $i" );
		}

		$this->assertCount( Fields::MAX, Fields::normalize( $rows ) );
	}

	public function test_non_array_input_returns_no_fields(): void {
		$this->assertSame( array(), Fields::normalize( 'garbage' ) );
	}

	public function test_all_reads_the_saved_option(): void {
		$GLOBALS['wccf_test']['options'][ Fields::OPTION ] = array( array( 'label' => 'Company' ) );

		$this->assertArrayHasKey( 'company', ( new Fields() )->all() );
	}
}
