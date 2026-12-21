<?php
defined( 'ABSPATH' ) || exit;

/**
 * E-mails sent to participants: e-mail address confirmation, link to get back to their entry.
 * The link leads back to the contest page and signs the participant in again.
 * E-mails are written in the language of the page where the participant entered.
 */
class Concourio_Mail {

	public static function link_key( $p ) {
		return substr( hash_hmac( 'sha256', 'mdc-link|' . $p->id . '|' . $p->contest_id, $p->token . wp_salt( 'auth' ) ), 0, 32 );
	}

	public static function link_url( $p ) {
		return add_query_arg(
			array(
				'p' => (int) $p->id,
				'k' => self::link_key( $p ),
				'l' => Concourio_I18n::locale(),
			),
			rest_url( Concourio_Rest::NS . '/link' )
		);
	}

	/**
	 * @param object $p      Participant.
	 * @param string $reason confirm | resume
	 */
	public static function send_link( $p, $reason ) {
		// At most one e-mail (confirmation or resume link) per participant every 10 minutes,
		// however many times the public sign-up form is sent again.
		$lock = 'concourio_mail_' . $p->id;
		if ( get_transient( $lock ) ) {
			return false;
		}
		set_transient( $lock, 1, 10 * MINUTE_IN_SECONDS );

		$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$title = wp_strip_all_tags( get_the_title( $p->contest_id ) );

		if ( 'confirm' === $reason ) {
			/* translators: %s: contest title. */
			$subject = sprintf( __( 'Confirm your entry to the “%s” giveaway', 'concourio' ), $title );
			$intro   = __( 'Thank you for entering! Click the button below to confirm your e-mail address. Without confirmation, you cannot be drawn as a winner.', 'concourio' );
			$button  = __( 'Confirm my entry', 'concourio' );
		} else {
			/* translators: %s: contest title. */
			$subject = sprintf( __( 'Get back to your entry in the “%s” giveaway', 'concourio' ), $title );
			$intro   = __( 'Here is your personal link to get back to your entries and earn extra chances.', 'concourio' );
			$button  = __( 'Get back to my entry', 'concourio' );
		}

		$subject = apply_filters( 'concourio_mail_subject', $subject, $p, $reason );
		$color   = Concourio_Settings::get( 'accent_color' );
		$url     = self::link_url( $p );

		$html  = '<div style="font-family:Arial,Helvetica,sans-serif;max-width:560px;margin:0 auto;padding:24px;color:#1f2937;line-height:1.55">';
		$html .= '<p style="font-size:13px;color:#6b7280;margin:0 0 16px">' . esc_html( $site ) . '</p>';
		$html .= '<h1 style="font-size:20px;margin:0 0 16px">' . esc_html( $title ) . '</h1>';
		/* translators: %s: participant's first name. */
		$html .= '<p>' . esc_html( sprintf( __( 'Hello %s,', 'concourio' ), $p->first_name ) ) . '</p>';
		$html .= '<p>' . esc_html( $intro ) . '</p>';
		$html .= '<p style="margin:28px 0"><a href="' . esc_url( $url ) . '" style="background:' . esc_attr( $color ) . ';color:#fff;text-decoration:none;padding:12px 22px;border-radius:8px;font-weight:bold;display:inline-block">' . esc_html( $button ) . '</a></p>';
		$html .= '<p style="font-size:13px;color:#6b7280">' . esc_html__( 'If the button does not work, copy this link into your browser:', 'concourio' ) . '<br><a href="' . esc_url( $url ) . '" style="color:#6b7280;word-break:break-all">' . esc_html( $url ) . '</a></p>';
		$html .= '<p style="font-size:13px;color:#6b7280">' . esc_html__( 'Did not request this? Simply ignore this message.', 'concourio' ) . '</p>';
		$html .= '</div>';

		$html = apply_filters( 'concourio_mail_body', $html, $p, $reason, $url );

		return wp_mail( $p->email, $subject, $html, array( 'Content-Type: text/html; charset=UTF-8' ) );
	}
}
