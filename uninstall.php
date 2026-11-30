<?php
/**
 * Uninstall cleanup for K'Integrity Guard.
 *
 * @package K_Integrity_Guard
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove plugin data for the current site.
 *
 * @return void
 */
function kintgu_uninstall_site() {
	global $wpdb;

	foreach ( array( 'kintgu_options', 'kintgu_last_scan_result', 'kintgu_db_version', 'kintgu_show_first_scan_notice', 'kintgu_storage_key' ) as $option ) {
		delete_option( $option );
	}

	// Covers kintgu_changed_plugins/themes, scan job and core checksum cache transients.
	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_kintgu_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_kintgu_' ) . '%'
		)
	);

	$wpdb->query( 'DROP TABLE IF EXISTS ' . esc_sql( $wpdb->prefix . 'kintgu_scan_history' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared

	wp_clear_scheduled_hook( 'kintgu_daily_scan' );

	$uploads = wp_upload_dir( null, false );
	kintgu_uninstall_rmdir( trailingslashit( $uploads['basedir'] ) . 'k-integrity-guard' );
}

/**
 * Recursively delete a directory.
 *
 * @param string $dir Absolute path.
 * @return void
 */
function kintgu_uninstall_rmdir( $dir ) {
	if ( ! is_dir( $dir ) || is_link( $dir ) ) {
		return;
	}
	$it = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::CHILD_FIRST
	);
	foreach ( $it as $f ) {
		/** @var SplFileInfo $f */
		if ( $f->isDir() && ! $f->isLink() ) {
			rmdir( $f->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		} else {
			wp_delete_file( $f->getPathname() );
		}
	}
	rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}

if ( is_multisite() ) {
	foreach ( array( 'kintgu_options', 'kintgu_last_scan_result', 'kintgu_db_version', 'kintgu_show_first_scan_notice', 'kintgu_storage_key' ) as $kintgu_option ) {
		delete_site_option( $kintgu_option );
	}
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $kintgu_site_id ) {
		switch_to_blog( $kintgu_site_id );
		kintgu_uninstall_site();
		restore_current_blog();
	}
} else {
	kintgu_uninstall_site();
}
