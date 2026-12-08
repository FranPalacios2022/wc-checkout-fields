<?php
/**
 * Delete the field settings when the plugin is removed. Values already saved
 * on orders are kept, because they are part of the order history.
 *
 * @package WCCF
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wccf_fields' );
