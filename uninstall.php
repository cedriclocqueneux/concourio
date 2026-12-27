<?php
/**
 * Suppression de l'extension : les données ne sont effacées que si l'option
 * « Supprimer concours, participants et réglages » est cochée dans les réglages.
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$concourio_settings = get_option( 'concourio_settings', array() );
if ( empty( $concourio_settings['delete_on_uninstall'] ) ) {
	return;
}

global $wpdb;
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'concourio_entries' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'concourio_participants' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange

$concourio_ids = get_posts(
	array(
		'post_type'   => 'concourio',
		// Every status: 'any' leaves out the trash and auto-drafts.
		'post_status' => array_keys( get_post_stati() ),
		'numberposts' => -1,
		'fields'      => 'ids',
	)
);
foreach ( $concourio_ids as $concourio_id ) {
	wp_delete_post( $concourio_id, true );
}

foreach ( array( 'concourio_settings', 'concourio_db_version', 'concourio_newsletter_log', 'concourio_geo_db', 'concourio_migrated', 'widget_concourio_promo' ) as $concourio_opt ) {
	delete_option( $concourio_opt );
}

// Temporary data (e-mail and sign-up limits, totals, lists): a new installation must not inherit it.
$concourio_transients = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->prepare( 'SELECT option_name FROM %i WHERE option_name LIKE %s', $wpdb->options, $wpdb->esc_like( '_transient_concourio_' ) . '%' )
);
foreach ( $concourio_transients as $concourio_transient ) {
	delete_transient( substr( $concourio_transient, strlen( '_transient_' ) ) );
}
wp_clear_scheduled_hook( 'concourio_daily' );

// Base de géolocalisation téléchargée.
$concourio_up  = wp_upload_dir( null, false );
$concourio_dir = trailingslashit( $concourio_up['basedir'] ) . 'concourio';
foreach ( array( 'dbip-country-lite.mmdb', 'dbip-country-lite.mmdb.new', 'index.php' ) as $concourio_f ) {
	if ( file_exists( $concourio_dir . '/' . $concourio_f ) ) {
		wp_delete_file( $concourio_dir . '/' . $concourio_f );
	}
}
if ( is_dir( $concourio_dir ) ) {
	@rmdir( $concourio_dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
}
