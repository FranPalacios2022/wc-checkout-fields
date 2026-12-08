<?php
/**
 * WooCommerce → Checkout Fields screen.
 *
 * @package WCCF
 */

namespace WCCF;

/**
 * A table with one row per field, saved through the Settings API.
 */
final class SettingsPage {

	const PAGE = 'wc-checkout-fields';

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
	 * Register admin hooks.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_page' ), 60 );
		add_action( 'admin_init', array( $this, 'register_setting' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WCCF_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Add the page under the WooCommerce menu.
	 */
	public function add_page(): void {
		add_submenu_page(
			'woocommerce',
			__( 'Checkout Fields', 'wc-checkout-fields' ),
			__( 'Checkout Fields', 'wc-checkout-fields' ),
			'manage_woocommerce',
			self::PAGE,
			array( $this, 'render' )
		);
	}

	/**
	 * Register the option; Fields::normalize() cleans what the form sends.
	 */
	public function register_setting(): void {
		register_setting(
			self::PAGE,
			Fields::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Fields::class, 'normalize' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public function action_links( array $links ): array {
		$url = admin_url( 'admin.php?page=' . self::PAGE );
		array_unshift( $links, sprintf( '<a href="%s">%s</a>', esc_url( $url ), esc_html__( 'Settings', 'wc-checkout-fields' ) ) );

		return $links;
	}

	/**
	 * Render the form: saved fields first, then empty rows up to Fields::MAX.
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$rows = array_values( $this->fields->all() );
		$name = Fields::OPTION;
		$types = array(
			'text'   => __( 'Text', 'wc-checkout-fields' ),
			'select' => __( 'Dropdown', 'wc-checkout-fields' ),
			'date'   => __( 'Date', 'wc-checkout-fields' ),
		);
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Checkout Fields', 'wc-checkout-fields' ); ?></h1>
			<p><?php esc_html_e( 'Fields appear below the order notes at checkout. Leave the label empty to remove a field. For dropdowns, separate the options with commas.', 'wc-checkout-fields' ); ?></p>
			<form method="post" action="options.php">
				<?php settings_fields( self::PAGE ); ?>
				<table class="widefat striped" role="presentation">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Label', 'wc-checkout-fields' ); ?></th>
							<th><?php esc_html_e( 'Key (optional)', 'wc-checkout-fields' ); ?></th>
							<th><?php esc_html_e( 'Type', 'wc-checkout-fields' ); ?></th>
							<th><?php esc_html_e( 'Dropdown options', 'wc-checkout-fields' ); ?></th>
							<th><?php esc_html_e( 'Required', 'wc-checkout-fields' ); ?></th>
							<th><?php esc_html_e( 'Show in emails', 'wc-checkout-fields' ); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php for ( $i = 0; $i < Fields::MAX; $i++ ) : ?>
						<?php
						$row  = $rows[ $i ] ?? array();
						$base = $name . '[' . $i . ']';
						?>
						<tr>
							<td><input type="text" class="regular-text" name="<?php echo esc_attr( $base . '[label]' ); ?>" value="<?php echo esc_attr( $row['label'] ?? '' ); ?>" /></td>
							<td><input type="text" name="<?php echo esc_attr( $base . '[key]' ); ?>" value="<?php echo esc_attr( $row['key'] ?? '' ); ?>" placeholder="delivery_date" /></td>
							<td>
								<select name="<?php echo esc_attr( $base . '[type]' ); ?>">
									<?php foreach ( $types as $value => $label ) : ?>
										<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $row['type'] ?? 'text', $value ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
							<td><input type="text" name="<?php echo esc_attr( $base . '[options]' ); ?>" value="<?php echo esc_attr( implode( ', ', $row['options'] ?? array() ) ); ?>" placeholder="Morning, Afternoon" /></td>
							<td><input type="checkbox" name="<?php echo esc_attr( $base . '[required]' ); ?>" value="1" <?php checked( ! empty( $row['required'] ) ); ?> /></td>
							<td><input type="checkbox" name="<?php echo esc_attr( $base . '[show_in_emails]' ); ?>" value="1" <?php checked( ! empty( $row['show_in_emails'] ) ); ?> /></td>
						</tr>
					<?php endfor; ?>
					</tbody>
				</table>
				<p class="description"><?php esc_html_e( 'Changing a key later hides the values already saved under the old key.', 'wc-checkout-fields' ); ?></p>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
