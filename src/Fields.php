<?php
/**
 * Field definitions saved from the settings page.
 *
 * @package WCCF
 */

namespace WCCF;

/**
 * Reads and normalizes the configured checkout fields.
 */
final class Fields {

	const OPTION = 'wccf_fields';

	/** Maximum number of fields the settings page offers. */
	const MAX = 5;

	const TYPES = array( 'text', 'select', 'date' );

	/**
	 * Configured fields, keyed by field key.
	 *
	 * @return array<string, array{key: string, label: string, type: string, options: string[], required: bool, show_in_emails: bool}>
	 */
	public function all(): array {
		return self::normalize( get_option( self::OPTION, array() ) );
	}

	/**
	 * Turn raw rows (from the form or the database) into clean field definitions.
	 *
	 * - Rows without a label are skipped.
	 * - The key comes from the "key" column or, if empty, from the label.
	 * - Duplicate keys are skipped; at most MAX fields are kept.
	 * - A dropdown without options becomes a text field.
	 *
	 * @param mixed $raw Raw rows.
	 * @return array<string, array{key: string, label: string, type: string, options: string[], required: bool, show_in_emails: bool}>
	 */
	public static function normalize( $raw ): array {
		$fields = array();

		if ( ! is_array( $raw ) ) {
			return $fields;
		}

		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$label = trim( wp_strip_all_tags( (string) ( $row['label'] ?? '' ) ) );
			if ( '' === $label ) {
				continue;
			}

			$key = sanitize_key( str_replace( '-', '_', (string) ( $row['key'] ?? '' ) ) );
			if ( '' === $key ) {
				$key = str_replace( '-', '_', sanitize_title( $label ) );
			}
			if ( '' === $key || isset( $fields[ $key ] ) ) {
				continue;
			}

			$type    = in_array( $row['type'] ?? '', self::TYPES, true ) ? $row['type'] : 'text';
			$options = 'select' === $type ? self::parse_options( $row['options'] ?? array() ) : array();

			if ( 'select' === $type && ! $options ) {
				$type = 'text';
			}

			$fields[ $key ] = array(
				'key'            => $key,
				'label'          => $label,
				'type'           => $type,
				'options'        => $options,
				'required'       => ! empty( $row['required'] ),
				'show_in_emails' => ! empty( $row['show_in_emails'] ),
			);

			if ( count( $fields ) >= self::MAX ) {
				break;
			}
		}

		return $fields;
	}

	/**
	 * Dropdown options from a comma-separated string or an array.
	 *
	 * @param mixed $raw Options.
	 * @return string[]
	 */
	private static function parse_options( $raw ): array {
		$items = is_array( $raw ) ? $raw : explode( ',', (string) $raw );
		$clean = array();

		foreach ( $items as $item ) {
			$item = trim( wp_strip_all_tags( (string) $item ) );
			if ( '' !== $item ) {
				$clean[] = $item;
			}
		}

		return array_values( array_unique( $clean ) );
	}

	/**
	 * Order meta key where a field's value is stored.
	 *
	 * @param string $key Field key.
	 */
	public static function meta_key( string $key ): string {
		return '_wccf_' . $key;
	}

	/**
	 * Name of the field in the classic checkout form.
	 *
	 * @param string $key Field key.
	 */
	public static function input_name( string $key ): string {
		return 'wccf_' . $key;
	}
}
