<?php
defined( 'ABSPATH' ) || exit;

/**
 * Translations.
 *
 * Source strings are in English. WordPress loads the translations of the "concourio" text domain
 * by itself (translate.wordpress.org, or a concourio-{locale}.mo file in wp-content/languages/plugins/).
 *
 * Visitors' requests (widget, e-mails) use the language of the page showing the contest,
 * which keeps multilingual sites (Polylang, WPML, TranslatePress) consistent.
 */
class Concourio_I18n {

	const DOMAIN = 'concourio';

	/** Locale of the current page, sent with the widget's requests. */
	public static function locale() {
		return determine_locale();
	}

	/** BCP 47 tag for JavaScript (fr_FR → fr-FR). */
	public static function js_locale() {
		return str_replace( '_', '-', self::locale() );
	}

	/**
	 * Switches to the locale sent by the widget, if it is installed on the site.
	 *
	 * @param string $locale Locale such as fr_FR.
	 */
	public static function switch_to( $locale ) {
		$locale = (string) $locale;
		if ( '' === $locale || ! preg_match( '/^[a-z]{2,3}(_[A-Z]{2})?(_[a-z0-9]+)?$/', $locale ) || determine_locale() === $locale ) {
			return;
		}
		if ( 'en_US' !== $locale && ! in_array( $locale, get_available_languages(), true ) ) {
			return;
		}
		switch_to_locale( $locale );
	}

	/** Short date and time for admin tables. */
	public static function short_datetime( $ts ) {
		/* translators: PHP date format for short dates with time in admin tables. */
		return wp_date( _x( 'Y-m-d H:i', 'short date and time format', 'concourio' ), $ts );
	}

	/** Long date and time, from the site settings (Settings → General). */
	public static function long_datetime( $ts ) {
		/* translators: 1: date, 2: time. */
		return sprintf( __( '%1$s at %2$s', 'concourio' ), wp_date( get_option( 'date_format' ), $ts ), wp_date( get_option( 'time_format' ), $ts ) );
	}
}
