<?php
defined( 'ABSPATH' ) || exit;

/**
 * Affichage public : code court [concourio id="…"].
 * Les fichiers CSS/JS ne sont chargés que sur les pages qui contiennent un concours.
 */
class Concourio_Front {

	public static function init() {
		add_shortcode( 'concourio', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ) );
	}

	public static function register_assets() {
		if ( wp_script_is( 'concourio-front', 'registered' ) ) {
			return;
		}
		wp_register_style( 'concourio-front', CONCOURIO_URL . 'assets/css/front.css', array(), CONCOURIO_VERSION );
		wp_register_script( 'concourio-front', CONCOURIO_URL . 'assets/js/front.js', array(), CONCOURIO_VERSION, true );
		wp_add_inline_script(
			'concourio-front',
			'window.CONCOURIO_FRONT = ' . wp_json_encode( array( 'api' => esc_url_raw( rest_url( Concourio_Rest::NS ) ) ) ) . ';',
			'before'
		);
	}

	public static function maybe_enqueue() {
		self::register_assets();
		if ( is_singular() ) {
			$post = get_post();
			if ( $post && ( has_shortcode( $post->post_content, 'concourio' ) || Concourio_RafflePress::content_has_contest( $post->post_content ) ) ) {
				self::enqueue();
			}
		}
	}

	public static function enqueue() {
		self::register_assets();
		wp_enqueue_style( 'concourio-front' );
		wp_enqueue_script( 'concourio-front' );
	}

	public static function dates_label( $s ) {
		$fmt = array( 'Concourio_I18n', 'long_datetime' );
		if ( $s['start'] && $s['end'] ) {
			/* translators: 1: start date and time, 2: end date and time. */
			return sprintf( __( 'From %1$s to %2$s', 'concourio' ), $fmt( $s['start'] ), $fmt( $s['end'] ) );
		}
		if ( $s['end'] ) {
			/* translators: %s: end date and time. */
			return sprintf( __( 'Until %s', 'concourio' ), $fmt( $s['end'] ) );
		}
		if ( $s['start'] ) {
			/* translators: %s: start date and time. */
			return sprintf( __( 'Starting %s', 'concourio' ), $fmt( $s['start'] ) );
		}
		return '';
	}

	/** Text of the 🎁 chip: the prize value, or for a calendar “8 prizes to win, one per day”. */
	public static function prize_label( $id, $s ) {
		if ( '' !== trim( (string) $s['prize_value'] ) ) {
			return $s['prize_value'];
		}
		if ( 'calendar' !== $s['mode'] ) {
			return '';
		}
		$n = count( Concourio_Contest::calendar_days( $id ) );
		/* translators: %d: number of days / prizes. */
		return $n ? sprintf( _n( '%d prize to win, one per day', '%d prizes to win, one per day', $n, 'concourio' ), $n ) : '';
	}

	/** Plural forms for the widget: JavaScript picks one with Intl.PluralRules. */
	private static function plural( $noop ) {
		return array(
			'one'   => translate_nooped_plural( $noop, 1, 'concourio' ),
			'other' => translate_nooped_plural( $noop, 2, 'concourio' ),
		);
	}

	/** Texts of the widget, in the language of the page. %s / %d / %1$s are replaced by the script. */
	public static function strings() {
		return array(
			'error'          => __( 'Something went wrong. Please try again.', 'concourio' ),
			'offline'        => __( 'Cannot connect. Check your Internet connection.', 'concourio' ),
			/* translators: 1: days, 2: hours, 3: minutes (countdown). */
			'duration'       => __( '%1$s d %2$s h %3$s min', 'concourio' ),
			/* translators: 1: days, 2: hours (short countdown on small screens). */
			'duration_short' => __( '%1$s d %2$s h', 'concourio' ),
			'confirmed'      => __( 'Thank you, your e-mail address is confirmed!', 'concourio' ),
			'welcome_back'   => __( 'Welcome back! Here are your entries.', 'concourio' ),
			'rules'          => __( 'Contest rules', 'concourio' ),
			'open_pdf'       => __( 'Open the PDF', 'concourio' ),
			'close'          => __( 'Close', 'concourio' ),
			'before_start'   => __( 'Until the start', 'concourio' ),
			'time_left'      => __( 'Time left', 'concourio' ),
			'open'           => __( 'Open', 'concourio' ),
			'contest'        => __( 'Giveaway', 'concourio' ),
			'ended'          => __( 'Ended', 'concourio' ),
			'draft'          => __( 'This giveaway is not published yet: entries are disabled.', 'concourio' ),
			'upcoming'       => __( 'The giveaway has not started yet. Come back soon!', 'concourio' ),
			/* translators: %s: allowed countries. */
			'geo_title'      => __( '⚠️ Restricted giveaway: %s', 'concourio' ),
			/* translators: %s: visitor's apparent country. */
			'geo_small'      => __( 'Your connection seems to come from this country: %s. If you do live in the giveaway area (VPN, travelling abroad…), you can enter as usual.', 'concourio' ),
			'thanks_all'     => __( 'The giveaway is over. Thank you to all participants!', 'concourio' ),
			/* translators: %s: first name. */
			'you_won'        => __( 'Congratulations %s, you are one of the winners! We will contact you by e-mail.', 'concourio' ),
			/* translators: %s: number of entries, e.g. "3 entries". */
			'you_had'        => __( 'You had %s.', 'concourio' ),
			'winners'        => __( 'The winners', 'concourio' ),
			'winner'         => __( 'The winner', 'concourio' ),
			/* translators: %s: first name. */
			'hello_in'       => __( 'Hello %s, you are in!', 'concourio' ),
			/* translators: %s: number of entries, e.g. "3 entries". */
			'you_have'       => __( 'You have %s.', 'concourio' ),
			'more_cal'       => __( 'Come back every day to open the box of the day, and earn extra chances with the actions below.', 'concourio' ),
			'more'           => __( 'Earn extra chances with the actions below.', 'concourio' ),
			'need_confirm'   => __( 'Confirm your e-mail address with the link we just sent you: without confirmation, you cannot be drawn as a winner.', 'concourio' ),
			'need_mandatory' => __( 'You still have required actions to complete to take part in the draw.', 'concourio' ),
			'not_you'        => __( 'Not you?', 'concourio' ),
			'switch'         => __( 'Change participant', 'concourio' ),
			'enter'          => __( 'Enter', 'concourio' ),
			'read_rules'     => __( 'Read the rules', 'concourio' ),
			'intro_cal'      => __( 'Sign up to open the box of the day, then come back every day to try your luck.', 'concourio' ),
			/* translators: %s: number of entries, e.g. "1 entry". */
			'intro'          => __( 'Sign up to get %s, then earn extra chances.', 'concourio' ),
			'err_first'      => __( 'Enter your first name.', 'concourio' ),
			'err_last'       => __( 'Enter your last name.', 'concourio' ),
			'err_email'      => __( 'Invalid e-mail address.', 'concourio' ),
			'err_consent'    => __( 'You must accept the rules to enter.', 'concourio' ),
			'sending'        => __( 'Sending…', 'concourio' ),
			'saved_confirm'  => __( 'Entry saved! Check your inbox to confirm it.', 'concourio' ),
			'saved'          => __( 'Entry saved! Now earn extra chances.', 'concourio' ),
			'first_name'     => __( 'First name', 'concourio' ),
			'last_name'      => __( 'Last name', 'concourio' ),
			'email'          => __( 'E-mail address', 'concourio' ),
			'honeypot'       => __( 'Do not fill in', 'concourio' ),
			'surprise'       => __( '🔒 Surprise', 'concourio' ),
			'in_day'         => __( '✓ You are in', 'concourio' ),
			'open_box'       => __( 'Open the box', 'concourio' ),
			'box_opened'     => __( 'Box opened: you are in today’s draw!', 'concourio' ),
			'signup_to_open' => __( 'Sign up to open', 'concourio' ),
			'calendar'       => __( 'The calendar', 'concourio' ),
			'today'          => __( 'Today', 'concourio' ),
			/* translators: 1: boxes opened, 2: total boxes. */
			'opened_count'   => __( '%1$d / %2$d boxes opened', 'concourio' ),
			'extra'          => __( 'Earn extra chances', 'concourio' ),
			'extra_locked'   => __( 'Extra chances after signing up', 'concourio' ),
			/* translators: %d: entries per referred friend. */
			'per_friend'     => __( '+%d / friend', 'concourio' ),
			'required'       => __( 'Required', 'concourio' ),
			/* translators: %s: number of entries, e.g. "+2 entries". */
			'thanks_points'  => __( '+%s: thank you!', 'concourio' ),
			'validate'       => __( 'Confirm', 'concourio' ),
			/* translators: %d: seconds left. */
			'validate_wait'  => __( 'Confirm (%d s)', 'concourio' ),
			'hint_video'     => __( 'Play the video to be able to confirm.', 'concourio' ),
			'hint_link'      => __( 'Open the link to be able to confirm.', 'concourio' ),
			'watched'        => __( 'I watched the video', 'concourio' ),
			'done'           => __( 'Done!', 'concourio' ),
			/* translators: 1: giveaway title, 2: referral link. */
			'share_body'     => __( 'I entered the “%1$s” giveaway. Try your luck too: %2$s', 'concourio' ),
			'copy'           => __( 'Copy the link', 'concourio' ),
			'copied'         => __( 'Link copied ✓', 'concourio' ),
			/* translators: 1: number of entries, e.g. "3 entries", 2: maximum number of friends. */
			'refer_text'     => __( 'Share your personal link: you earn %1$s for each friend who enters (up to %2$d friends).', 'concourio' ),
			/* translators: %s: giveaway title. */
			'mail_subject'   => __( 'Giveaway: %s', 'concourio' ),
			'by_email'       => __( 'Send by e-mail', 'concourio' ),
			/* translators: 1: friends signed up, 2: maximum. */
			'friends'        => __( 'Friends signed up: %1$d / %2$d', 'concourio' ),
			'too_short'      => __( 'Your answer is too short.', 'concourio' ),
			'choose'         => __( 'Choose an answer.', 'concourio' ),
			'tick_box'       => __( 'Tick the box to confirm your sign-up.', 'concourio' ),
			/* translators: %s: number of entries. */
			'entries'        => self::plural( _n_noop( '%s entry', '%s entries', 'concourio' ) ),
		);
	}

	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'concourio' );
		$id   = (int) $atts['id'];
		$post = get_post( $id );
		if ( ! $post || CONCOURIO_CPT !== $post->post_type ) {
			/* translators: %d: contest ID. */
			return current_user_can( 'edit_posts' ) ? '<p><em>[concourio] ' . esc_html( sprintf( __( 'giveaway not found (ID %d).', 'concourio' ), $id ) ) . '</em></p>' : '';
		}
		if ( 'publish' !== $post->post_status && ! current_user_can( 'edit_post', $id ) ) {
			return '';
		}
		self::enqueue();

		$s       = Concourio_Contest::settings( $id );
		$actions = array_values( array_filter( array_map( array( 'Concourio_Actions', 'public_data' ), Concourio_Contest::actions( $id ) ) ) );
		$is_cal  = 'calendar' === $s['mode'];
		$cfg     = array(
			'id'           => $id,
			'title'        => get_the_title( $id ),
			'mode'         => $s['mode'],
			'share_url'    => $s['share_url'],
			'ask_lastname' => (int) $s['ask_lastname'],
			'consent'      => $s['consent_label'],
			'rules'        => Concourio_Rules::get( $id ),
			'base_points'  => (int) $s['base_points'],
			'actions'      => $actions,
			'brands'       => Concourio_Actions::brands(),
			'days'         => $is_cal ? Concourio_Contest::calendar_days( $id ) : array(),
			'locale'       => Concourio_I18n::locale(),
			'lang'         => Concourio_I18n::js_locale(),
			'i18n'         => self::strings(),
		);
		$cfg     = apply_filters( 'concourio_front_config', $cfg, $id );
		$accent  = Concourio_Settings::get( 'accent_color' );

		ob_start();
		include CONCOURIO_DIR . 'templates/widget.php';
		return ob_get_clean();
	}
}
