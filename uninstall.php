<?php
/**
 * Remove all plugin data.
 *
 * @package RepoShelf
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'repo_shelf_token' );
delete_option( 'repo_shelf_cache_minutes' );
delete_option( 'repo_shelf_cache_version' );

global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one-off cleanup of our own transients.
$wpdb->query(
	"DELETE FROM {$wpdb->options}
	 WHERE option_name LIKE '\_transient\_repo\_shelf\_%'
	    OR option_name LIKE '\_transient\_timeout\_repo\_shelf\_%'"
);
