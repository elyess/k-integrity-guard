<?php
/**
 * Tests for KINTGU_DB.
 *
 * @package K_Integrity_Guard
 */

class Test_KINTGU_DB extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		KINTGU_DB::create_table();
		KINTGU_DB::delete_all_scans();
	}

	public function test_get_and_delete_scans() {
		$a = KINTGU_DB::insert_scan( array( 'summary' => 'first' ) );
		$b = KINTGU_DB::insert_scan( array( 'summary' => 'second', 'status' => 'warning' ) );
		$this->assertIsInt( $a );
		$this->assertIsInt( $b );

		$scans = KINTGU_DB::get_scans();
		$this->assertCount( 2, $scans['items'] );
		$this->assertSame( 2, $scans['total'] );

		$warning = KINTGU_DB::get_scans( array( 'status' => 'warning' ) );
		$this->assertCount( 1, $warning['items'] );
		$this->assertSame( 1, $warning['total'] );

		$this->assertSame( 2, KINTGU_DB::delete_scans( array( $a, $b ) ) );
		$this->assertSame( 0, KINTGU_DB::get_scans()['total'] );
	}

	public function test_delete_all_scans_returns_row_count() {
		KINTGU_DB::insert_scan( array( 'summary' => 'one' ) );
		KINTGU_DB::insert_scan( array( 'summary' => 'two' ) );
		KINTGU_DB::insert_scan( array( 'summary' => 'three' ) );

		$this->assertSame( 3, KINTGU_DB::delete_all_scans() );
		$this->assertSame( 0, KINTGU_DB::get_scans()['total'] );
	}

	/** Data saved by 1.2.0 and earlier under the "kig" prefix survives the update. */
	public function test_maybe_upgrade_carries_over_kig_data() {
		global $wpdb;
		// RENAME TABLE and SHOW TABLES need real tables, not the test suite's temporary ones.
		remove_filter( 'query', array( $this, '_create_temporary_tables' ) );
		remove_filter( 'query', array( $this, '_drop_temporary_tables' ) );
		$old = $wpdb->prefix . 'kig_scan_history';
		$new = KINTGU_DB::get_table_name();
		// phpcs:disable WordPress.DB
		$wpdb->query( "DROP TABLE IF EXISTS `{$new}`" );
		$wpdb->query( "CREATE TABLE `{$old}` (id bigint(20) unsigned NOT NULL AUTO_INCREMENT, summary text NOT NULL, PRIMARY KEY  (id))" );
		$wpdb->query( "INSERT INTO `{$old}` (summary) VALUES ('old scan')" );
		update_option( 'kig_options', array( 'x' => 1 ) );
		delete_option( KINTGU_DB::DB_VERSION_OPTION );

		KINTGU_DB::maybe_upgrade();

		$this->assertSame( array( 'x' => 1 ), get_option( 'kintgu_options' ) );
		$this->assertFalse( get_option( 'kig_options' ) );
		$this->assertSame( 'old scan', $wpdb->get_var( "SELECT summary FROM `{$new}`" ) );
		$this->assertNull( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $old ) ) );

		// DDL commits the transaction, so clean up by hand.
		delete_option( 'kintgu_options' );
		$wpdb->query( "DROP TABLE IF EXISTS `{$new}`" );
		// phpcs:enable
	}
}
