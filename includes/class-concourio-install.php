<?php
defined( 'ABSPATH' ) || exit;

/**
 * Tables, tâche planifiée de purge (RGPD).
 */
class Concourio_Install {

	const DB_VERSION = '4';

	public static function init() {
		add_action( 'concourio_daily', array( __CLASS__, 'purge' ) );
	}

	public static function activate() {
		Concourio_Migrate::deactivate_old_plugin();
		if ( ! wp_next_scheduled( 'concourio_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'concourio_daily' );
		}
		if ( defined( 'MD_CONCOURS_VERSION' ) ) {
			// The old plugin is still loaded in this request: tables are moved and created on the next load.
			return;
		}
		Concourio_Migrate::maybe_run();
		self::create_tables();
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( 'concourio_daily' );
	}

	public static function maybe_upgrade() {
		Concourio_Migrate::maybe_run();
		if ( defined( 'MD_CONCOURS_VERSION' ) ) {
			return;
		}
		if ( get_option( 'concourio_db_version' ) !== self::DB_VERSION ) {
			self::create_tables();
		}
	}

	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();
		$p       = $wpdb->prefix . 'concourio_participants';
		$e       = $wpdb->prefix . 'concourio_entries';

		self::shorten_email_index( $p );

		dbDelta(
			"CREATE TABLE $p (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  contest_id bigint(20) unsigned NOT NULL,
  first_name varchar(100) NOT NULL DEFAULT '',
  last_name varchar(100) NOT NULL DEFAULT '',
  email varchar(190) NOT NULL,
  email_norm varchar(190) NOT NULL,
  token char(40) NOT NULL,
  ref_code varchar(12) NOT NULL,
  referred_by bigint(20) unsigned NOT NULL DEFAULT 0,
  ip_hash char(32) NOT NULL DEFAULT '',
  country char(2) NOT NULL DEFAULT '',
  origin varchar(190) NOT NULL DEFAULT '',
  source_url varchar(255) NOT NULL DEFAULT '',
  confirmed tinyint(1) NOT NULL DEFAULT 0,
  newsletter tinyint(1) NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY contest_email (contest_id,email_norm(150)),
  UNIQUE KEY token (token),
  KEY contest_ref (contest_id,ref_code)
) $charset;"
		);

		dbDelta(
			"CREATE TABLE $e (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  contest_id bigint(20) unsigned NOT NULL,
  participant_id bigint(20) unsigned NOT NULL,
  action_id varchar(40) NOT NULL,
  points smallint(5) unsigned NOT NULL DEFAULT 1,
  value text NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY participant_action (participant_id,action_id),
  KEY contest_id (contest_id)
) $charset;"
		);

		// Marks the schema as current only if both tables really exist.
		foreach ( array( $p, $e ) as $table ) {
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) !== $table ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				return false;
			}
		}
		update_option( 'concourio_db_version', self::DB_VERSION, false );
		return true;
	}

	/**
	 * Before version 2.0 the (contest, e-mail) index used the whole e-mail column, 768 bytes
	 * in utf8mb4: too long for older MySQL setups. It is dropped here so that dbDelta()
	 * creates it again on the first 150 characters.
	 *
	 * @param string $table Participants table.
	 */
	private static function shorten_email_index( $table ) {
		global $wpdb;
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) !== $table ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			return;
		}
		$col = $wpdb->get_row( $wpdb->prepare( 'SHOW INDEX FROM %i WHERE Key_name = %s AND Column_name = %s', $table, 'contest_email', 'email_norm' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $col && null === $col->Sub_part ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i DROP INDEX contest_email', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		}
	}

	/**
	 * Supprime les participants des concours terminés depuis plus de N mois.
	 */
	public static function purge() {
		$months = (int) Concourio_Settings::get( 'retention_months' );
		if ( $months <= 0 ) {
			return;
		}
		$limit = time() - $months * 30 * DAY_IN_SECONDS;
		$ids   = get_posts(
			array(
				'post_type'   => CONCOURIO_CPT,
				'post_status' => 'any',
				'numberposts' => -1,
				'fields'      => 'ids',
			)
		);
		foreach ( $ids as $id ) {
			$s = Concourio_Contest::settings( $id );
			if ( $s['end'] && $s['end'] < $limit ) {
				Concourio_Participants::delete_contest( $id );
			}
		}
	}
}
