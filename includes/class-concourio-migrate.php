<?php
defined( 'ABSPATH' ) || exit;

/**
 * One-time move of the data of "MD Concours" (the plugin's name before 2.0) to the Concourio names:
 * tables, giveaways (post type), their meta, options, widgets, shortcodes and blocks in the content,
 * scheduled task and downloaded geolocation database. Runs once, on activation or on the first load.
 */
class Concourio_Migrate {

	const DONE = 'concourio_migrated';

	/** Old option name => new option name. */
	const OPTIONS = array(
		'mdc_settings'       => 'concourio_settings',
		'mdc_newsletter_log' => 'concourio_newsletter_log',
		'mdc_geo_db'         => 'concourio_geo_db',
		'widget_mdc_promo'   => 'widget_concourio_promo',
	);

	/** Old post meta key => new key. */
	const META = array(
		'_mdc_settings' => '_concourio_settings',
		'_mdc_actions'  => '_concourio_actions',
		'_mdc_winners'  => '_concourio_winners',
		'_mdc_excluded' => '_concourio_excluded',
		'_mdc_rp_id'    => '_concourio_rp_id',
	);

	/** Old text in contents => new text. */
	const CONTENT = array(
		'[md_concours_promo' => '[concourio_promo',
		'[md_concours '      => '[concourio ',
		'[md_concours]'      => '[concourio]',
		'wp:md-concours/'    => 'wp:concourio/',
	);

	const OLD_PLUGIN = 'md-concours/md-concours.php';

	/** On activation: the old plugin is switched off, its data is taken over on the next load. */
	public static function deactivate_old_plugin() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( is_plugin_active( self::OLD_PLUGIN ) ) {
			deactivate_plugins( self::OLD_PLUGIN );
		}
	}

	/** Both plugins are active (old one turned on again): tell the administrator. */
	public static function notice() {
		if ( ! defined( 'MD_CONCOURS_VERSION' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Concourio replaces MD Concours, its former name. Deactivate and delete MD Concours: your giveaways, participants and settings are then taken over by Concourio.', 'concourio' ) . '</p></div>';
	}

	public static function maybe_run() {
		if ( get_option( self::DONE ) ) {
			return;
		}
		// The old plugin is still loaded: wait until it is deactivated.
		if ( defined( 'MD_CONCOURS_VERSION' ) ) {
			return;
		}
		self::run();
		update_option( self::DONE, CONCOURIO_VERSION, true );
	}

	private static function run() {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange

		// Tables.
		foreach ( array( 'participants', 'entries' ) as $name ) {
			$old = $wpdb->prefix . 'mdc_' . $name;
			$new = $wpdb->prefix . 'concourio_' . $name;
			if ( ! self::table_exists( $old ) ) {
				continue;
			}
			// An empty new table (activation while the old plugin was still on) gives way to the old one.
			if ( self::table_exists( $new ) && ! $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $new ) ) ) {
				$wpdb->query( $wpdb->prepare( 'DROP TABLE %i', $new ) );
			}
			if ( ! self::table_exists( $new ) ) {
				$wpdb->query( $wpdb->prepare( 'RENAME TABLE %i TO %i', $old, $new ) );
			}
		}

		// Giveaways and their settings.
		$wpdb->update( $wpdb->posts, array( 'post_type' => CONCOURIO_CPT ), array( 'post_type' => 'md_concours' ) );
		foreach ( self::META as $old => $new ) {
			$wpdb->update( $wpdb->postmeta, array( 'meta_key' => $new ), array( 'meta_key' => $old ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		}

		// Shortcodes and blocks in posts, pages and reusable blocks.
		foreach ( self::CONTENT as $old => $new ) {
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->posts} SET post_content = REPLACE( post_content, %s, %s ) WHERE post_content LIKE %s",
					$old,
					$new,
					'%' . $wpdb->esc_like( $old ) . '%'
				)
			);
		}
		// phpcs:enable

		// Options.
		foreach ( self::OPTIONS as $old => $new ) {
			$value = get_option( $old, null );
			if ( null !== $value && null === get_option( $new, null ) ) {
				update_option( $new, $value );
			}
			delete_option( $old );
		}
		delete_option( 'mdc_db_version' );
		foreach ( array( 'mdc_lists_brevo', 'mdc_lists_mailchimp' ) as $transient ) {
			delete_transient( $transient );
		}

		// Widgets: positions in the sidebars, and shortcodes/blocks in text and block widgets.
		$sidebars = get_option( 'sidebars_widgets' );
		if ( is_array( $sidebars ) ) {
			update_option( 'sidebars_widgets', self::replace_deep( $sidebars, array( 'mdc_promo-' => 'concourio_promo-' ) ) );
		}
		foreach ( array( 'widget_block', 'widget_text', 'widget_custom_html' ) as $option ) {
			$value = get_option( $option );
			if ( is_array( $value ) ) {
				$new = self::replace_deep( $value, self::CONTENT );
				if ( $new !== $value ) {
					update_option( $option, $new );
				}
			}
		}

		// Daily task.
		wp_clear_scheduled_hook( 'mdc_daily' );

		// Geolocation database downloaded in uploads/md-concours.
		$up  = wp_upload_dir( null, false );
		$old = trailingslashit( $up['basedir'] ) . 'md-concours';
		$new = trailingslashit( $up['basedir'] ) . Concourio_Geo::DIR;
		if ( is_dir( $old ) ) {
			global $wp_filesystem;
			require_once ABSPATH . 'wp-admin/includes/file.php';
			if ( WP_Filesystem() && $wp_filesystem ) {
				if ( ! file_exists( $new ) ) {
					$wp_filesystem->move( $old, $new );
				} elseif ( ! file_exists( $new . '/' . Concourio_Geo::FILE ) && file_exists( $old . '/' . Concourio_Geo::FILE ) ) {
					$wp_filesystem->move( $old . '/' . Concourio_Geo::FILE, $new . '/' . Concourio_Geo::FILE );
				}
			}
		}

		// The post type changed: rebuild the permalinks on the next load.
		delete_option( 'rewrite_rules' );
	}

	private static function table_exists( $table ) {
		global $wpdb;
		return $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table; // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Replaces text in every string of an array, keys included.
	 *
	 * @param mixed $value Value.
	 * @param array $map   Old text => new text.
	 * @return mixed
	 */
	private static function replace_deep( $value, $map ) {
		if ( is_string( $value ) ) {
			return strtr( $value, $map );
		}
		if ( is_array( $value ) ) {
			$out = array();
			foreach ( $value as $k => $v ) {
				$out[ is_string( $k ) ? strtr( $k, $map ) : $k ] = self::replace_deep( $v, $map );
			}
			return $out;
		}
		return $value;
	}
}
