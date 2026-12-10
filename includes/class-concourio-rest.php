<?php
defined( 'ABSPATH' ) || exit;

/**
 * API publique utilisée par le widget.
 * Aucune dépendance aux cookies ni aux nonces : le widget fonctionne même
 * si la page est servie depuis un cache (WP Rocket, Varnish, Cloudflare…).
 * Le participant est identifié par un jeton aléatoire gardé dans son navigateur.
 */
class Concourio_Rest {

	const NS = 'concourio/v1';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes() {
		foreach ( array( 'state', 'enter', 'action', 'day' ) as $route ) {
			register_rest_route(
				self::NS,
				'/' . $route,
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'route_' . $route ),
					// Public widget: only giveaways that are published (or editable by the current user).
					'permission_callback' => array( __CLASS__, 'can_access' ),
					'args'                => array(
						'contest' => array(
							'required'          => true,
							'type'              => 'integer',
							'sanitize_callback' => 'absint',
						),
					),
				)
			);
		}
		register_rest_route(
			self::NS,
			'/link',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'route_link' ),
				// Public on purpose: link sent by e-mail, checked against its signature (k) in route_link().
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Permission check of the widget routes: the giveaway must be published,
	 * unless the current user can edit it. Drafts, private and trashed giveaways are not exposed.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return true|WP_Error
	 */
	public static function can_access( WP_REST_Request $req ) {
		if ( Concourio_Contest::is_public( (int) $req->get_param( 'contest' ) ) ) {
			return true;
		}
		return self::err( __( 'Giveaway not found.', 'concourio' ), 404 );
	}

	private static function err( $message, $status = 400 ) {
		return new WP_Error( 'concourio_error', $message, array( 'status' => $status ) );
	}

	private static function out( $data ) {
		$r = rest_ensure_response( $data );
		$r->header( 'Cache-Control', 'no-store, private' );
		return $r;
	}

	private static function contest( WP_REST_Request $req ) {
		// Messages in the language of the page that shows the giveaway.
		Concourio_I18n::switch_to( (string) $req->get_param( 'locale' ) );
		$id = (int) $req->get_param( 'contest' );
		return Concourio_Contest::is_public( $id ) ? $id : 0;
	}

	private static function closed_message( $status ) {
		if ( 'upcoming' === $status ) {
			return __( 'The giveaway has not started yet.', 'concourio' );
		}
		if ( 'ended' === $status ) {
			return __( 'The giveaway is over.', 'concourio' );
		}
		return __( 'This giveaway is not open.', 'concourio' );
	}

	/* ------------------------------------------------------------------ État */

	public static function state( $id, $p ) {
		$s      = Concourio_Contest::settings( $id );
		$status = Concourio_Contest::status( $id );
		$out    = array(
			'status' => $status,
			'now'    => time(),
			'start'  => (int) $s['start'],
			'end'    => (int) $s['end'],
			'today'  => Concourio_Contest::today(),
			'me'     => null,
		);
		if ( $s['show_count'] ) {
			$out['totals'] = Concourio_Participants::totals( $id );
		}
		// Visiteur qui semble se connecter depuis un pays hors zone : simple avertissement.
		if ( 'ended' !== $status && Concourio_Geo::allowed( $id ) ) {
			$country = Concourio_Geo::country();
			if ( false === Concourio_Geo::in_zone( $id, $country ) ) {
				$out['geo'] = array(
					'country' => $country,
					'name'    => Concourio_Geo::name( $country ),
					'zone'    => Concourio_Geo::names( Concourio_Geo::allowed( $id ) ),
					'message' => Concourio_Geo::message( $id ),
				);
			}
		}
		if ( $s['show_winners'] && ( 'ended' === $status || Concourio_Contest::is_calendar( $id ) ) ) {
			$out['winners'] = Concourio_Contest::public_winners( $id );
		}
		if ( $p ) {
			$done = array();
			$days = array();
			foreach ( Concourio_Participants::entries( $p->id ) as $e ) {
				if ( 0 === strpos( $e->action_id, '_day:' ) ) {
					$days[] = substr( $e->action_id, 5 );
				} elseif ( 0 !== strpos( $e->action_id, 'refer:' ) ) {
					$done[ $e->action_id ] = true;
				}
			}
			$out['me'] = array(
				'first_name'   => $p->first_name,
				'points'       => Concourio_Participants::points( $p->id ),
				'done'         => (object) $done,
				'days'         => $days,
				'friends'      => Concourio_Participants::referral_count( $p->id ),
				'ref'          => $p->ref_code,
				'confirmed'    => (bool) $p->confirmed,
				'need_confirm' => $s['require_confirm'] && ! $p->confirmed,
				'eligible'     => Concourio_Participants::is_eligible( $id, $p ),
				'winner'       => Concourio_Contest::is_winner( $id, $p->id ),
			);
		}
		return $out;
	}

	public static function route_state( WP_REST_Request $req ) {
		$id = self::contest( $req );
		if ( ! $id ) {
			return self::err( __( 'Giveaway not found.', 'concourio' ), 404 );
		}
		$p = Concourio_Participants::by_token( $id, (string) $req->get_param( 'token' ) );
		return self::out( self::state( $id, $p ) );
	}

	/* ----------------------------------------------------------- Inscription */

	public static function route_enter( WP_REST_Request $req ) {
		$id = self::contest( $req );
		if ( ! $id ) {
			return self::err( __( 'Giveaway not found.', 'concourio' ), 404 );
		}
		$status = Concourio_Contest::status( $id );
		if ( 'running' !== $status ) {
			return self::err( self::closed_message( $status ), 403 );
		}
		// Champ piège invisible : seuls les robots le remplissent.
		if ( '' !== trim( (string) $req->get_param( 'website' ) ) ) {
			return self::err( __( 'Entry refused.', 'concourio' ) );
		}
		if ( (int) $req->get_param( 'elapsed' ) < 2000 ) {
			return self::err( __( 'Please wait a few seconds before entering.', 'concourio' ), 429 );
		}

		$s     = Concourio_Contest::settings( $id );
		$first = trim( sanitize_text_field( (string) $req->get_param( 'first_name' ) ) );
		$last  = trim( sanitize_text_field( (string) $req->get_param( 'last_name' ) ) );
		$email = sanitize_email( (string) $req->get_param( 'email' ) );

		if ( '' === $first ) {
			return self::err( __( 'Enter your first name.', 'concourio' ) );
		}
		if ( $s['ask_lastname'] && '' === $last ) {
			return self::err( __( 'Enter your last name.', 'concourio' ) );
		}
		if ( ! is_email( $email ) ) {
			return self::err( __( 'Invalid e-mail address.', 'concourio' ) );
		}
		if ( ! $req->get_param( 'consent' ) ) {
			return self::err( __( 'You must accept the rules to enter.', 'concourio' ) );
		}
		if ( Concourio_Settings::get( 'block_disposable' ) && Concourio_Fraud::is_disposable( $email ) ) {
			return self::err( __( 'Temporary e-mail addresses are not accepted.', 'concourio' ) );
		}

		$existing = Concourio_Participants::by_email( $id, $email );
		if ( $existing ) {
			Concourio_Mail::send_link( $existing, $existing->confirmed ? 'resume' : 'confirm' );
			return self::out(
				array(
					'resume'  => true,
					'message' => __( 'You have already entered this giveaway. We just sent you an e-mail with a link to get back to your entries.', 'concourio' ),
				)
			);
		}

		if ( ! Concourio_Fraud::rate_ok( $id ) ) {
			return self::err( __( 'Too many entries from this connection. Please try again later.', 'concourio' ), 429 );
		}
		$check = apply_filters( 'concourio_pre_enter', true, $id, $email, $req );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$ref      = strtolower( preg_replace( '/[^a-z0-9]/i', '', (string) $req->get_param( 'ref' ) ) );
		$referrer = $ref ? Concourio_Participants::by_ref( $id, $ref ) : null;
		$source   = esc_url_raw( (string) $req->get_param( 'page_url' ) );
		if ( $source && '' === wp_validate_redirect( $source, '' ) ) {
			$source = '';
		}

		$p = Concourio_Participants::create(
			$id,
			array(
				'first_name'  => $first,
				'last_name'   => $last,
				'email'       => $email,
				'referred_by' => $referrer ? $referrer->id : 0,
				'ip_hash'     => Concourio_Fraud::ip_hash(),
				'country'     => Concourio_Geo::country(),
				'origin'      => Concourio_Participants::sanitize_origin( (string) $req->get_param( 'origin' ) ),
				'source_url'  => $source,
				'confirmed'   => $s['require_confirm'] ? 0 : 1,
			)
		);
		if ( ! $p ) {
			return self::err( __( 'Your entry could not be saved. Please try again.', 'concourio' ), 500 );
		}
		Concourio_Fraud::rate_hit( $id );

		$points = max( 1, (int) $s['base_points'] );
		if ( Concourio_Contest::is_calendar( $id ) ) {
			$today = Concourio_Contest::today();
			if ( Concourio_Contest::is_calendar_day( $id, $today ) ) {
				Concourio_Participants::add_entry( $p, '_day:' . $today, $points );
			}
		} else {
			Concourio_Participants::add_entry( $p, '_base', $points );
		}

		if ( $s['require_confirm'] ) {
			Concourio_Mail::send_link( $p, 'confirm' );
		} else {
			self::credit_referral( $p );
		}
		do_action( 'concourio_participant_created', $p, $id );

		return self::out(
			array(
				'token' => $p->token,
				'state' => self::state( $id, $p ),
			)
		);
	}

	/* --------------------------------------------------------- Actions bonus */

	public static function route_action( WP_REST_Request $req ) {
		$id = self::contest( $req );
		if ( ! $id ) {
			return self::err( __( 'Giveaway not found.', 'concourio' ), 404 );
		}
		$status = Concourio_Contest::status( $id );
		if ( 'running' !== $status ) {
			return self::err( self::closed_message( $status ), 403 );
		}
		$p = Concourio_Participants::by_token( $id, (string) $req->get_param( 'token' ) );
		if ( ! $p ) {
			return self::err( __( 'Session expired: reload the page.', 'concourio' ), 401 );
		}
		$a = Concourio_Contest::find_action( $id, (string) $req->get_param( 'action' ) );
		if ( ! $a ) {
			return self::err( __( 'Unknown action.', 'concourio' ), 404 );
		}
		if ( Concourio_Participants::has_entry( $p->id, $a['id'] ) ) {
			return self::out( array( 'state' => self::state( $id, $p ) ) );
		}

		$value = null;
		switch ( Concourio_Actions::kind( $a['type'] ) ) {
			case 'refer':
				return self::err( __( 'This action is confirmed automatically when your friends enter.', 'concourio' ) );

			case 'question':
				$answer = trim( sanitize_textarea_field( (string) $req->get_param( 'answer' ) ) );
				if ( mb_strlen( $answer ) < max( 1, (int) $a['min'] ) ) {
					return self::err( __( 'Your answer is too short.', 'concourio' ) );
				}
				$value = mb_substr( $answer, 0, 2000 );
				break;

			case 'poll':
				$options = Concourio_Actions::options( $a );
				$choices = array();
				foreach ( (array) $req->get_param( 'choices' ) as $c ) {
					$c = (int) $c;
					if ( $c >= 0 && $c < count( $options ) ) {
						$choices[ $c ] = $c;
					}
				}
				$choices = array_values( $choices );
				if ( ! $choices ) {
					return self::err( __( 'Choose an answer.', 'concourio' ) );
				}
				if ( empty( $a['multiple'] ) ) {
					$choices = array( $choices[0] );
				}
				$value = wp_json_encode( $choices );
				break;

			case 'newsletter':
				if ( ! $req->get_param( 'consent' ) ) {
					return self::err( __( 'Tick the box to confirm your sign-up.', 'concourio' ) );
				}
				$r = Concourio_Newsletter::subscribe( $p, $a );
				if ( is_wp_error( $r ) ) {
					return self::err( __( 'The newsletter sign-up did not work. Please try again in a few minutes.', 'concourio' ), 502 );
				}
				Concourio_Participants::set_newsletter( $p->id );
				break;
		}

		Concourio_Participants::add_entry( $p, $a['id'], (int) $a['points'], $value );
		do_action( 'concourio_action_completed', $p, $a, $id );

		return self::out( array( 'state' => self::state( $id, Concourio_Participants::get( $p->id ) ) ) );
	}

	/* ------------------------------------------------- Calendrier : case du jour */

	public static function route_day( WP_REST_Request $req ) {
		$id = self::contest( $req );
		if ( ! $id || ! Concourio_Contest::is_calendar( $id ) ) {
			return self::err( __( 'Giveaway not found.', 'concourio' ), 404 );
		}
		$status = Concourio_Contest::status( $id );
		if ( 'running' !== $status ) {
			return self::err( self::closed_message( $status ), 403 );
		}
		$p = Concourio_Participants::by_token( $id, (string) $req->get_param( 'token' ) );
		if ( ! $p ) {
			return self::err( __( 'Session expired: reload the page.', 'concourio' ), 401 );
		}
		$today = Concourio_Contest::today();
		if ( ! Concourio_Contest::is_calendar_day( $id, $today ) ) {
			return self::err( __( 'No box to open today.', 'concourio' ) );
		}
		$s = Concourio_Contest::settings( $id );
		Concourio_Participants::add_entry( $p, '_day:' . $today, max( 1, (int) $s['base_points'] ) );
		return self::out( array( 'state' => self::state( $id, $p ) ) );
	}

	/* --------------------------------------- Lien reçu par e-mail (confirmation) */

	public static function route_link( WP_REST_Request $req ) {
		Concourio_I18n::switch_to( (string) $req->get_param( 'l' ) );
		$p = Concourio_Participants::get( (int) $req->get_param( 'p' ) );
		if ( ! $p || ! hash_equals( Concourio_Mail::link_key( $p ), (string) $req->get_param( 'k' ) ) ) {
			wp_die( esc_html__( 'This link is not valid.', 'concourio' ), esc_html__( 'Giveaway', 'concourio' ), array( 'response' => 403 ) );
		}
		$confirmed_now = false;
		if ( ! $p->confirmed ) {
			Concourio_Participants::confirm( $p->id );
			$confirmed_now = true;
			self::credit_referral( Concourio_Participants::get( $p->id ) );
		}
		$s   = Concourio_Contest::settings( $p->contest_id );
		$url = $s['share_url'] ? $s['share_url'] : ( $p->source_url ? $p->source_url : home_url( '/' ) );
		$url = preg_replace( '/#.*$/', '', wp_validate_redirect( $url, home_url( '/' ) ) );
		$url .= '#mdc-login=' . $p->contest_id . '.' . $p->token . ( $confirmed_now ? '.c' : '' );
		wp_safe_redirect( $url, 302 );
		exit;
	}

	/**
	 * Crédite le parrain quand l'ami est inscrit (et confirmé si la confirmation est exigée).
	 */
	public static function credit_referral( $p ) {
		if ( ! $p || ! $p->referred_by ) {
			return;
		}
		$referrer = Concourio_Participants::get( $p->referred_by );
		if ( ! $referrer || (int) $referrer->contest_id !== (int) $p->contest_id ) {
			return;
		}
		// Même connexion que le parrain : probablement la même personne.
		if ( $referrer->ip_hash && $referrer->ip_hash === $p->ip_hash ) {
			return;
		}
		$a = Concourio_Contest::refer_action( $p->contest_id );
		if ( ! $a || Concourio_Participants::referral_count( $referrer->id ) >= (int) $a['max'] ) {
			return;
		}
		Concourio_Participants::add_entry( $referrer, 'refer:' . $p->id, (int) $a['points'] );
	}
}
