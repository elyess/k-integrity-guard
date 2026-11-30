<?php
/**
 * History page template.
 *
 * @package K_Integrity_Guard
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// This view is included inside a class method, so its variables are local, not global.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

// Delete, bulk delete and empty-history are handled in K_Integrity_Guard::handle_history_actions() before output.
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only display parameters (view ID and result counts); every deletion is nonce-checked there.
// Handle view details.
if ( isset( $_GET['action'], $_GET['scan_id'] ) && 'view' === sanitize_key( $_GET['action'] ) ) {
	$scan_id = absint( $_GET['scan_id'] );
	$scan    = KINTGU_DB::get_scan( $scan_id );

	if ( $scan ) {
		include __DIR__ . '/history-detail.php';
		return;
	}
}

$table = new KINTGU_History_Table();
$table->prepare_items();
?>

<div class="wrap">
	<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

	<?php if ( isset( $_GET['deleted'] ) ) : ?>
		<div class="notice notice-success is-dismissible">
			<p>
				<?php
				$count = absint( $_GET['deleted'] );
				echo esc_html(
					sprintf(
						/* translators: %d: number of scans deleted */
						_n( '%d scan deleted successfully.', '%d scans deleted successfully.', $count, 'k-integrity-guard' ),
						$count
					)
				);
				?>
			</p>
		</div>
	<?php endif; ?>

	<?php if ( isset( $_GET['emptied'] ) ) : ?>
		<div class="notice notice-success is-dismissible">
			<p>
				<?php
				$count = absint( $_GET['emptied'] );
				echo esc_html(
					sprintf(
						/* translators: %d: number of scans deleted */
						__( 'History emptied. %d scans deleted.', 'k-integrity-guard' ),
						$count
					)
				);
				?>
			</p>
		</div>
	<?php endif; ?>

	<p class="description">
		<?php esc_html_e( 'View the complete history of all integrity scans. Click on a scan to see detailed results.', 'k-integrity-guard' ); ?>
	</p>

	<form method="post" id="kintgu-history-form">
		<?php $table->views(); ?>
		<?php $table->display(); ?>
	</form>

	<div class="kintgu-history-actions" style="margin-top: 20px;">
		<form method="post" style="display:inline;">
			<?php wp_nonce_field( 'kintgu_empty_history' ); ?>
			<input type="hidden" name="kintgu_empty_history" value="1" />
			<button type="submit" class="button button-secondary" onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to delete all scan history? This action cannot be undone.', 'k-integrity-guard' ) ); ?>');">
				<?php esc_html_e( 'Empty History', 'k-integrity-guard' ); ?>
			</button>
		</form>
	</div>
</div>
