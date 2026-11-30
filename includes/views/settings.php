<?php
/**
 * Settings page template.
 *
 * @package K_Integrity_Guard
 * @var KINTGU_Settings $settings
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// This view is included inside a class method, so its variables are local, not global.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<div class="wrap">
	<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

	<form method="post" action="options.php">
		<?php
			settings_fields( KINTGU_Settings::PAGE );
			do_settings_sections( KINTGU_Settings::PAGE );
			submit_button( __( 'Save Settings', 'k-integrity-guard' ) );
		?>
	</form>

	<!-- Third-party Plugins Section -->
	<div class="kintgu-third-party-section">
		<h2><?php esc_html_e( 'Third-party Plugins', 'k-integrity-guard' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'Plugins not detected as hosted on WordPress.org. Ignore them or generate checksums for integrity verification.', 'k-integrity-guard' ); ?>
		</p>

		<form method="post" action="options.php" id="kintgu-third-party-plugins-form">
			<?php
				settings_fields( KINTGU_Settings::PAGE );
				KINTGU_Settings::section_field( 'third_party' );
				$settings->field_third_party_list();
				submit_button( __( 'Save Plugin Settings', 'k-integrity-guard' ), 'primary', 'submit', true, array( 'id' => 'kintgu-third-party-plugins-submit' ) );
			?>
		</form>
	</div>

	<!-- Third-party Themes Section -->
	<div class="kintgu-third-party-section">
		<h2><?php esc_html_e( 'Theme Snapshots', 'k-integrity-guard' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'WordPress.org does not publish theme checksums, so themes are verified against a snapshot. Generate one for each theme you want checked, or ignore it. Only the default themes that ship with your WordPress version are checked by the core scan; older default themes need a snapshot. If you edited a shipped default theme yourself, generate its snapshot: the core scan then accepts your edits and reports only later changes, until the theme is updated.', 'k-integrity-guard' ); ?>
		</p>

		<form method="post" action="options.php" id="kintgu-third-party-themes-form">
			<?php
				settings_fields( KINTGU_Settings::PAGE );
				KINTGU_Settings::section_field( 'third_party_themes' );
				$settings->field_third_party_themes_list();
				submit_button( __( 'Save Theme Settings', 'k-integrity-guard' ), 'primary', 'submit', true, array( 'id' => 'kintgu-third-party-themes-submit' ) );
			?>
		</form>
	</div>
</div>
