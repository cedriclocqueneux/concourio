<?php
defined( 'ABSPATH' ) || exit;

/**
 * Administration : type de contenu « Concours », réglages, participants, tirage au sort, export.
 */
class Concourio_Admin {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_cpt' ) );
		add_action( 'add_meta_boxes_' . CONCOURIO_CPT, array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post_' . CONCOURIO_CPT, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_filter( 'manage_' . CONCOURIO_CPT . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . CONCOURIO_CPT . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );

		foreach ( array( 'export', 'draw', 'accept', 'refuse', 'pick', 'unwin', 'reset_winners', 'delete_participant', 'test_newsletter', 'geo_download', 'clear_log' ) as $a ) {
			add_action( 'admin_post_concourio_' . $a, array( __CLASS__, 'handle_' . $a ) );
		}
	}

	public static function register_cpt() {
		register_post_type(
			CONCOURIO_CPT,
			array(
				'labels'        => array(
					'name'               => _x( 'Giveaways', 'post type general name', 'concourio' ),
					'singular_name'      => _x( 'Giveaway', 'post type singular name', 'concourio' ),
					'menu_name'          => _x( 'Giveaways', 'admin menu', 'concourio' ),
					'add_new'            => __( 'New giveaway', 'concourio' ),
					'add_new_item'       => __( 'New giveaway', 'concourio' ),
					'edit_item'          => __( 'Edit giveaway', 'concourio' ),
					'new_item'           => __( 'New giveaway', 'concourio' ),
					'view_item'          => __( 'View giveaway', 'concourio' ),
					'search_items'       => __( 'Search giveaways', 'concourio' ),
					'not_found'          => __( 'No giveaways', 'concourio' ),
					'not_found_in_trash' => __( 'No giveaways in the trash', 'concourio' ),
					'all_items'          => __( 'All giveaways', 'concourio' ),
				),
				'public'        => false,
				'show_ui'       => true,
				'show_in_menu'  => true,
				'show_in_rest'  => false,
				'menu_icon'     => 'dashicons-awards',
				'menu_position' => 26,
				'supports'      => array( 'title', 'editor', 'thumbnail' ),
				'map_meta_cap'  => true,
			)
		);
	}

	private static function can_edit( $contest ) {
		return $contest && Concourio_Contest::exists( $contest ) && current_user_can( 'edit_post', $contest );
	}

	/* -------------------------------------------------------------- Menus */

	public static function menu() {
		$parent = 'edit.php?post_type=' . CONCOURIO_CPT;
		add_submenu_page( $parent, __( 'Participants', 'concourio' ), __( 'Participants', 'concourio' ), 'edit_posts', 'concourio-participants', array( __CLASS__, 'page_participants' ) );
		add_submenu_page( $parent, __( 'General giveaway settings', 'concourio' ), __( 'Settings', 'concourio' ), 'manage_options', 'concourio-settings', array( __CLASS__, 'page_settings' ) );
	}

	public static function assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || CONCOURIO_CPT !== $screen->post_type ) {
			return;
		}
		wp_enqueue_style( 'concourio-admin', CONCOURIO_URL . 'assets/css/admin.css', array(), CONCOURIO_VERSION );

		if ( false !== strpos( $screen->id, 'concourio-participants' ) ) {
			wp_enqueue_script( 'concourio-admin', CONCOURIO_URL . 'assets/js/admin.js', array(), CONCOURIO_VERSION, true );
		}

		if ( 'post' === $screen->base ) {
			global $post;
			$lists = array();
			foreach ( Concourio_Newsletter::providers() as $key => $label ) {
				$lists[ $key ] = array(
					'label'      => $label,
					'configured' => Concourio_Newsletter::is_configured( $key ),
					'lists'      => Concourio_Newsletter::lists( $key ),
				);
			}
			$types = array();
			foreach ( Concourio_Actions::types() as $key => $t ) {
				$types[ $key ] = $t;
			}
			wp_enqueue_media();
			wp_enqueue_script( 'concourio-admin', CONCOURIO_URL . 'assets/js/admin.js', array(), CONCOURIO_VERSION, true );
			wp_add_inline_script(
				'concourio-admin',
				'window.CONCOURIO_ADMIN = ' . wp_json_encode(
					array(
						'types'     => $types,
						'brands'    => Concourio_Actions::brands(),
						'actions'   => $post ? Concourio_Contest::actions( $post->ID ) : array(),
						'providers' => $lists,
						'consent'   => Concourio_Actions::default_consent(),
						'i18n'      => self::js_strings(),
						'rules_tpl' => array(
							'classic'  => Concourio_Rules::template( 'classic' ),
							'calendar' => Concourio_Rules::template( 'calendar' ),
						),
					)
				) . ';',
				'before'
			);
		}
	}

	/** Texts of the action editor (assets/js/admin.js). */
	private static function js_strings() {
		return array(
			'url'           => __( 'Link address', 'concourio' ),
			'wait'          => __( 'Delay before it can be confirmed (seconds)', 'concourio' ),
			'video_url'     => __( 'YouTube video address', 'concourio' ),
			'video_wait'    => __( 'Minimum viewing time (seconds)', 'concourio' ),
			'share_url'     => __( 'Address to share', 'concourio' ),
			'share_help'    => __( 'Empty = giveaway page, with the participant’s referral link.', 'concourio' ),
			'share_text'    => __( 'Suggested text', 'concourio' ),
			'max'           => __( 'Maximum number of friends counted', 'concourio' ),
			'question'      => __( 'Question', 'concourio' ),
			'min'           => __( 'Minimum answer length (characters)', 'concourio' ),
			'options'       => __( 'Possible answers (one per line)', 'concourio' ),
			'multiple'      => __( 'Several answers allowed', 'concourio' ),
			'provider'      => __( 'Service', 'concourio' ),
			'list'          => __( 'List / audience', 'concourio' ),
			'consent'       => __( 'Consent text (box unchecked by default)', 'concourio' ),
			'doi'           => __( 'Double opt-in: the service sends a confirmation e-mail', 'concourio' ),
			'template'      => __( 'Brevo double opt-in template ID', 'concourio' ),
			'template_help' => __( 'Empty = template set in the settings.', 'concourio' ),
			'redirect'      => __( 'Page shown after confirmation', 'concourio' ),
			'redirect_help' => __( 'Empty = giveaway page.', 'concourio' ),
			'one_refer'     => __( 'The giveaway already has a referral action.', 'concourio' ),
			'no_key'        => __( '(API key missing)', 'concourio' ),
			'choose_list'   => __( 'Choose a list…', 'concourio' ),
			'audience_id'   => __( 'Audience ID (e.g. a1b2c3d4e5)', 'concourio' ),
			'list_id'       => __( 'List ID (e.g. 12)', 'concourio' ),
			'per_friend'    => __( 'per friend', 'concourio' ),
			'mandatory_tag' => __( 'required', 'concourio' ),
			'up'            => __( 'Move up', 'concourio' ),
			'down'          => __( 'Move down', 'concourio' ),
			'delete'        => __( 'Delete', 'concourio' ),
			'confirm_del'   => __( 'Delete this action? Entries already earned with it still count.', 'concourio' ),
			'title'         => __( 'Displayed title', 'concourio' ),
			'desc'          => __( 'Explanation text (optional)', 'concourio' ),
			'points_refer'  => __( 'Entries earned per friend who signs up', 'concourio' ),
			'points'        => __( 'Entries earned', 'concourio' ),
			'mandatory'     => __( 'Action required to be drawn', 'concourio' ),
			'gdpr'          => __( 'GDPR: newsletter sign-up remains a bonus, it cannot be required.', 'concourio' ),
			'empty'         => __( 'No actions yet. Participants will only be able to sign up.', 'concourio' ),
			'replace_rules' => __( 'Replace the current rules text with the template?', 'concourio' ),
			'pdf_title'     => __( 'Giveaway rules (PDF)', 'concourio' ),
			'pdf_button'    => __( 'Use this file', 'concourio' ),
			/* translators: %s: country. */
			'remove'        => __( 'Remove %s', 'concourio' ),
		);
	}

	/* ---------------------------------------------------------- Meta boxes */

	public static function meta_boxes() {
		add_meta_box( 'concourio_settings', __( 'Giveaway settings', 'concourio' ), array( __CLASS__, 'box_settings' ), CONCOURIO_CPT, 'normal', 'high' );
		add_meta_box( 'concourio_rules', __( 'Giveaway rules', 'concourio' ), array( __CLASS__, 'box_rules' ), CONCOURIO_CPT, 'normal', 'low' );
		add_meta_box( 'concourio_actions', __( 'Actions to earn extra chances', 'concourio' ), array( __CLASS__, 'box_actions' ), CONCOURIO_CPT, 'normal', 'default' );
		add_meta_box( 'concourio_shortcode', __( 'Embedding', 'concourio' ), array( __CLASS__, 'box_shortcode' ), CONCOURIO_CPT, 'side', 'high' );
	}

	private static function dt_value( $ts ) {
		return $ts ? wp_date( 'Y-m-d\TH:i', $ts ) : '';
	}

	private static function parse_dt( $v ) {
		$v = trim( (string) $v );
		if ( '' === $v ) {
			return 0;
		}
		$d = date_create_immutable_from_format( 'Y-m-d\TH:i', $v, wp_timezone() );
		return $d ? $d->getTimestamp() : 0;
	}

	public static function box_settings( $post ) {
		$s = Concourio_Contest::settings( $post->ID );
		wp_nonce_field( 'concourio_save', 'concourio_nonce' );
		?>
		<p class="description"><?php esc_html_e( 'The title is the prize name and the main text its description. The featured image (right-hand column) is shown under the title of the giveaway.', 'concourio' ); ?></p>
		<table class="form-table mdc-form-table">
			<tr>
				<th><label for="mdc-mode"><?php esc_html_e( 'Giveaway type', 'concourio' ); ?></label></th>
				<td>
					<select name="mdc[mode]" id="mdc-mode">
						<option value="classic" <?php selected( $s['mode'], 'classic' ); ?>><?php esc_html_e( 'Classic: one prize draw at the end', 'concourio' ); ?></option>
						<option value="calendar" <?php selected( $s['mode'], 'calendar' ); ?>><?php esc_html_e( 'Calendar: a prize to win every day', 'concourio' ); ?></option>
					</select>
					<p class="description mdc-only-calendar"><?php esc_html_e( 'Each day between the start and the end becomes a box. Participants open the box of the day to take part in that day’s draw. Bonus actions count for every day on which they opened a box.', 'concourio' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="mdc-start"><?php esc_html_e( 'Start', 'concourio' ); ?></label></th>
				<td><input type="datetime-local" id="mdc-start" name="mdc[start]" value="<?php echo esc_attr( self::dt_value( $s['start'] ) ); ?>"></td>
			</tr>
			<tr>
				<th><label for="mdc-end"><?php esc_html_e( 'End', 'concourio' ); ?></label></th>
				<td><input type="datetime-local" id="mdc-end" name="mdc[end]" value="<?php echo esc_attr( self::dt_value( $s['end'] ) ); ?>">
				<p class="description"><?php /* translators: %s: site time zone. */ echo esc_html( sprintf( __( 'Site time zone: %s. In calendar mode, set for example December 1 at 00:00 and December 25 at 00:00 for 24 boxes.', 'concourio' ), wp_timezone_string() ) ); ?></p></td>
			</tr>
			<tr class="mdc-only-calendar">
				<th><label for="mdc-day-prizes"><?php esc_html_e( 'Calendar prizes', 'concourio' ); ?></label></th>
				<td><textarea id="mdc-day-prizes" name="mdc[day_prizes]" rows="8" class="large-text" placeholder="<?php echo esc_attr( __( 'Day 1: …', 'concourio' ) . "\n" . __( 'Day 2: …', 'concourio' ) ); ?>"><?php echo esc_textarea( $s['day_prizes'] ); ?></textarea>
				<p class="description"><?php esc_html_e( 'One prize per line, in the order of the days. Line 1 is the first day.', 'concourio' ); ?></p></td>
			</tr>
			<tr>
				<th><label for="mdc-prize-value"><?php esc_html_e( 'Prize value', 'concourio' ); ?></label></th>
				<td><input type="text" id="mdc-prize-value" name="mdc[prize_value]" value="<?php echo esc_attr( $s['prize_value'] ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Value: $199', 'concourio' ); ?>">
				<p class="description"><?php esc_html_e( 'Shown under the title, next to the dates (🎁). In calendar mode, empty = “8 prizes to win, one per day”.', 'concourio' ); ?></p></td>
			</tr>
			<tr>
				<th><label for="mdc-winners"><?php esc_html_e( 'Winners per draw', 'concourio' ); ?></label></th>
				<td><input type="number" min="1" max="100" id="mdc-winners" name="mdc[winners_count]" value="<?php echo esc_attr( $s['winners_count'] ); ?>" class="small-text">
				<label class="mdc-inline"><input type="checkbox" name="mdc[unique_winner]" value="1" <?php checked( $s['unique_winner'] ); ?>> <?php esc_html_e( 'A person can only win once', 'concourio' ); ?></label></td>
			</tr>
			<tr>
				<th><label for="mdc-base"><?php esc_html_e( 'Entries on sign-up', 'concourio' ); ?></label></th>
				<td><input type="number" min="1" max="100" id="mdc-base" name="mdc[base_points]" value="<?php echo esc_attr( $s['base_points'] ); ?>" class="small-text">
				<p class="description mdc-only-calendar"><?php esc_html_e( 'In calendar mode: entries earned for each box opened.', 'concourio' ); ?></p></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Form', 'concourio' ); ?></th>
				<td>
					<label><input type="checkbox" name="mdc[ask_lastname]" value="1" <?php checked( $s['ask_lastname'] ); ?>> <?php esc_html_e( 'Ask for the last name', 'concourio' ); ?></label><br>
					<label><input type="checkbox" name="mdc[require_confirm]" value="1" <?php checked( $s['require_confirm'] ); ?>> <?php esc_html_e( 'Require e-mail address confirmation (recommended against cheating)', 'concourio' ); ?></label>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Countries', 'concourio' ); ?></th>
				<td><?php self::geo_field( $s ); ?></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Excluded from the draw', 'concourio' ); ?></th>
				<td>
					<label><input type="checkbox" name="mdc[exclude_sites]" value="1" <?php checked( $s['exclude_sites'] ); ?>> <?php esc_html_e( 'Participants who came from a giveaway listing site', 'concourio' ); ?></label><br>
					<label><input type="checkbox" name="mdc[exclude_abroad]" value="1" <?php checked( $s['exclude_abroad'] ); ?>> <?php esc_html_e( 'Participants whose connection is outside the giveaway countries', 'concourio' ); ?></label>
					<p class="description"><?php esc_html_e( 'These participants can still enter, but the draw will not suggest them. Giveaway sites are the keywords set in Settings; the country only applies if the giveaway is restricted to certain countries, and participants whose country is unknown are kept. You can change these options again when drawing.', 'concourio' ); ?></p>
					<p class="mdc-warn"><?php /* translators: %s: rules tag. */ printf( esc_html__( 'Announce it in the rules: the %s tag adds the matching clause (it is in the rules template).', 'concourio' ), '<code>{exclusions}</code>' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="mdc-consent"><?php esc_html_e( 'Checkbox', 'concourio' ); ?></label></th>
				<td><input type="text" id="mdc-consent" name="mdc[consent_label]" value="<?php echo esc_attr( $s['consent_label'] ); ?>" class="large-text"></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Display', 'concourio' ); ?></th>
				<td>
					<label><input type="checkbox" name="mdc[show_count]" value="1" <?php checked( $s['show_count'] ); ?>> <?php esc_html_e( 'Show the total number of entries', 'concourio' ); ?></label><br>
					<label><input type="checkbox" name="mdc[show_winners]" value="1" <?php checked( $s['show_winners'] ); ?>> <?php esc_html_e( 'Show the winners (first name and last name initial)', 'concourio' ); ?></label>
				</td>
			</tr>
			<tr>
				<th><label for="mdc-share"><?php esc_html_e( 'Giveaway page', 'concourio' ); ?></label></th>
				<td><input type="url" id="mdc-share" name="mdc[share_url]" value="<?php echo esc_attr( $s['share_url'] ); ?>" class="regular-text">
				<p class="description"><?php esc_html_e( 'Address used for shares, referrals and links sent by e-mail. Empty: the page where the giveaway is displayed.', 'concourio' ); ?></p></td>
			</tr>
		</table>
		<?php
	}

	/** Restriction à certains pays : case, pays choisis (étiquettes), message facultatif. */
	private static function geo_field( $s ) {
		$countries = Concourio_Geo::countries();
		$selected  = $s['geo_countries'] ? (array) $s['geo_countries'] : array( 'FR' );
		echo '<label><input type="checkbox" name="mdc[geo_limit]" value="1" id="mdc-geo-limit" ' . checked( $s['geo_limit'], 1, false ) . '> ' . esc_html__( 'Restrict the giveaway to certain countries', 'concourio' ) . '</label>';
		echo '<div class="mdc-geo" id="mdc-geo"' . ( $s['geo_limit'] ? '' : ' hidden' ) . '>';
		echo '<p class="mdc-geo-chips" id="mdc-geo-chips">';
		foreach ( $selected as $code ) {
			if ( isset( $countries[ $code ] ) ) {
				echo '<span class="mdc-chip">' . esc_html( $countries[ $code ] ) . '<input type="hidden" name="mdc[geo_countries][]" value="' . esc_attr( $code ) . '"><button type="button" class="mdc-chip-x" aria-label="' . /* translators: %s: country. */ esc_attr( sprintf( __( 'Remove %s', 'concourio' ), $countries[ $code ] ) ) . '">×</button></span>';
			}
		}
		echo '</p><p><select id="mdc-geo-add"><option value="">' . esc_html__( 'Add a country…', 'concourio' ) . '</option>';
		foreach ( $countries as $code => $name ) {
			echo '<option value="' . esc_attr( $code ) . '">' . esc_html( $name ) . '</option>';
		}
		echo '</select> <button type="button" class="button-link" id="mdc-geo-drom">' . esc_html__( '+ French overseas departments and territories', 'concourio' ) . '</button></p>';
		echo '<p><label for="mdc-geo-msg">' . esc_html__( 'Message to visitors located elsewhere (optional):', 'concourio' ) . '</label><br>';
		echo '<textarea id="mdc-geo-msg" name="mdc[geo_message]" rows="2" class="large-text" placeholder="' . esc_attr( Concourio_Geo::default_message( count( $selected ) ) ) . '">' . esc_textarea( $s['geo_message'] ) . '</textarea></p>';
		echo '<p class="description">' . esc_html__( 'The country is guessed from the IP address. A visitor who seems to connect from another country sees a clearly visible warning, but can still enter (VPN, travelling…). The guessed country of each participant is shown in the list of participants.', 'concourio' ) . ' ' . esc_html__( 'Tag:', 'concourio' ) . ' <code>{countries}</code>.</p>';
		$src = Concourio_Geo::source_label();
		if ( ! $src ) {
			$url = add_query_arg( array( 'post_type' => CONCOURIO_CPT, 'page' => 'concourio-settings' ), admin_url( 'edit.php' ) ) . '#mdc-geo-settings';
			/* translators: %s: link to the settings. */
			echo wp_kses( '<p class="mdc-warn">' . sprintf( esc_html__( 'No geolocation source is available yet: %s in the settings.', 'concourio' ), '<a href="' . esc_url( $url ) . '">' . esc_html__( 'download the country database', 'concourio' ) . '</a>' ) . '</p>', self::allowed_html() );
		}
		echo '</div>';
	}

	public static function box_rules( $post ) {
		$s    = Concourio_Contest::settings( $post->ID );
		$mode = $s['rules_mode'];
		if ( '' === $mode && $s['rules_url'] ) {
			$mode = 'url';
		}
		$pdf_url = $s['rules_pdf'] ? wp_get_attachment_url( (int) $s['rules_pdf'] ) : '';
		$modes   = array(
			''     => __( 'None', 'concourio' ),
			'text' => __( 'Text (shown in a dialog)', 'concourio' ),
			'pdf'  => __( 'PDF file', 'concourio' ),
			'url'  => __( 'Link to a page', 'concourio' ),
		);
		echo '<p class="mdc-rules-modes">';
		foreach ( $modes as $k => $label ) {
			echo '<label class="mdc-inline-first"><input type="radio" name="mdc[rules_mode]" value="' . esc_attr( $k ) . '" ' . checked( $mode, $k, false ) . '> ' . esc_html( $label ) . '</label> ';
		}
		echo '</p>';

		echo '<div class="mdc-rules-pane" data-rules="text">';
		echo '<p><button type="button" class="button" id="mdc-rules-template">' . esc_html__( 'Insert the rules template', 'concourio' ) . '</button> ';
		echo '<span class="description">' . esc_html__( 'Replaces the current text with a template to review and adapt (age, area, deadlines…). This template does not replace legal advice.', 'concourio' ) . '</span></p>';
		wp_editor(
			$s['rules_text'],
			'mdcrulestext',
			array(
				'textarea_name' => 'mdc[rules_text]',
				'textarea_rows' => 14,
				'media_buttons' => false,
				'teeny'         => true,
			)
		);
		$tags = array();
		foreach ( Concourio_Rules::tags() as $tag => $desc ) {
			$tags[] = '<code title="' . esc_attr( $desc ) . '">' . esc_html( $tag ) . '</code>';
		}
		echo wp_kses( '<p class="description">' . esc_html__( 'Tags replaced on display:', 'concourio' ) . ' ' . implode( ' ', $tags ) . '. ' . esc_html__( 'Organizer, address and contact e-mail are set in Giveaways → Settings.', 'concourio' ) . '</p>', self::allowed_html() );
		echo '</div>';

		echo '<div class="mdc-rules-pane" data-rules="pdf">';
		echo '<input type="hidden" name="mdc[rules_pdf]" id="mdc-rules-pdf" value="' . (int) $s['rules_pdf'] . '">';
		echo '<p><button type="button" class="button" id="mdc-rules-pdf-btn">' . esc_html__( 'Choose or upload a PDF', 'concourio' ) . '</button> ';
		echo '<a id="mdc-rules-pdf-name" href="' . esc_url( $pdf_url ) . '" target="_blank" rel="noopener">' . esc_html( $pdf_url ? wp_basename( $pdf_url ) : '' ) . '</a> ';
		echo '<button type="button" class="button-link mdc-danger" id="mdc-rules-pdf-clear"' . ( $pdf_url ? '' : ' hidden' ) . '>' . esc_html__( 'Remove', 'concourio' ) . '</button></p>';
		echo '<p class="description">' . esc_html__( 'The PDF opens in a dialog on computers and in a new tab on mobile.', 'concourio' ) . '</p>';
		echo '</div>';

		echo '<div class="mdc-rules-pane" data-rules="url">';
		echo '<p><input type="url" name="mdc[rules_url]" value="' . esc_attr( $s['rules_url'] ) . '" class="large-text" placeholder="' . esc_attr__( 'https://…/giveaway-rules/', 'concourio' ) . '"></p>';
		echo '</div>';
	}

	public static function box_actions( $post ) {
		?>
		<p class="description"><?php esc_html_e( 'Each action gives extra entries. Actions on social networks cannot be verified: participants confirm them themselves after opening the link.', 'concourio' ); ?></p>
		<div id="mdc-builder" class="mdc-builder"></div>
		<div class="mdc-builder-add">
			<select id="mdc-add-type"></select>
			<button type="button" class="button button-secondary" id="mdc-add-btn"><?php esc_html_e( 'Add the action', 'concourio' ); ?></button>
		</div>
		<input type="hidden" name="concourio_actions_json" id="mdc-actions-json" value="">
		<?php
	}

	public static function box_shortcode( $post ) {
		if ( 'auto-draft' === $post->post_status ) {
			echo '<p>' . esc_html__( 'Save the giveaway to get its embed code.', 'concourio' ) . '</p>';
			return;
		}
		$code = '[concourio id="' . (int) $post->ID . '"]';
		echo '<p>' . esc_html__( 'Paste this code into a post or a page (“Shortcode” block):', 'concourio' ) . '</p>';
		echo '<input type="text" readonly class="widefat mdc-code" value="' . esc_attr( $code ) . '" onfocus="this.select()">';
		$url = self::page_url( $post->ID );
		$t   = Concourio_Participants::totals( $post->ID );
		/* translators: 1: number of participants, 2: number of entries. */
		echo wp_kses( '<p>' . sprintf( esc_html__( '%1$s participant(s), %2$s entry(ies)', 'concourio' ), '<strong>' . (int) $t['participants'] . '</strong>', '<strong>' . (int) $t['entries'] . '</strong>' ) . '</p>', self::allowed_html() );
		echo '<p><a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Participants and prize draw', 'concourio' ) . '</a></p>';

		/* Reprise d'un ancien concours RafflePress */
		$rp    = (int) get_post_meta( $post->ID, Concourio_RafflePress::META, true );
		$gives = Concourio_RafflePress::giveaways();
		echo '<hr><p><label for="mdc-rp"><strong>' . esc_html__( 'Replace a RafflePress giveaway', 'concourio' ) . '</strong></label></p>';
		if ( $gives ) {
			echo '<select id="mdc-rp" name="mdc[rp_id]" class="widefat"><option value="0">' . esc_html__( '— None —', 'concourio' ) . '</option>';
			foreach ( $gives as $gid => $gname ) {
				echo '<option value="' . (int) $gid . '" ' . selected( $rp, $gid, false ) . '>' . esc_html( '#' . $gid . ' ' . $gname ) . '</option>';
			}
			echo '</select>';
		} else {
			echo '<input type="number" min="0" id="mdc-rp" name="mdc[rp_id]" value="' . ( $rp ? (int) $rp : '' ) . '" class="small-text" placeholder="ID">';
		}
		/* translators: %s: RafflePress shortcode. */
		echo wp_kses( '<p class="description">' . sprintf( esc_html__( 'Posts that contain this RafflePress giveaway (%s shortcode or RafflePress block) will show this giveaway instead, once it is published. No need to edit the posts.', 'concourio' ), '<code>[rafflepress id="…"]</code>' ) . '</p>', self::allowed_html() );
	}

	private static function sanitize_countries( $in ) {
		$list = Concourio_Geo::countries();
		$out  = array();
		foreach ( (array) $in as $c ) {
			$c = strtoupper( sanitize_text_field( (string) $c ) );
			if ( isset( $list[ $c ] ) ) {
				$out[ $c ] = $c;
			}
		}
		return array_values( $out );
	}

	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['concourio_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['concourio_nonce'] ) ), 'concourio_save' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in = isset( $_POST['mdc'] ) && is_array( $_POST['mdc'] ) ? wp_unslash( $_POST['mdc'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		$consent = isset( $in['consent_label'] ) ? sanitize_text_field( $in['consent_label'] ) : '';
		$s       = array(
			'mode'            => ( isset( $in['mode'] ) && 'calendar' === $in['mode'] ) ? 'calendar' : 'classic',
			'start'           => self::parse_dt( isset( $in['start'] ) ? $in['start'] : '' ),
			'end'             => self::parse_dt( isset( $in['end'] ) ? $in['end'] : '' ),
			'winners_count'   => max( 1, min( 100, (int) ( isset( $in['winners_count'] ) ? $in['winners_count'] : 1 ) ) ),
			'unique_winner'   => empty( $in['unique_winner'] ) ? 0 : 1,
			'base_points'     => max( 1, min( 100, (int) ( isset( $in['base_points'] ) ? $in['base_points'] : 1 ) ) ),
			'require_confirm' => empty( $in['require_confirm'] ) ? 0 : 1,
			'ask_lastname'    => empty( $in['ask_lastname'] ) ? 0 : 1,
			'rules_mode'      => ( isset( $in['rules_mode'] ) && in_array( $in['rules_mode'], array( 'text', 'pdf', 'url' ), true ) ) ? $in['rules_mode'] : '',
			'rules_text'      => isset( $in['rules_text'] ) ? wp_kses_post( $in['rules_text'] ) : '',
			'rules_pdf'       => isset( $in['rules_pdf'] ) ? absint( $in['rules_pdf'] ) : 0,
			'rules_url'       => esc_url_raw( isset( $in['rules_url'] ) ? $in['rules_url'] : '' ),
			'consent_label'   => '' !== $consent ? $consent : Concourio_Contest::defaults()['consent_label'],
			'prize_value'     => sanitize_text_field( isset( $in['prize_value'] ) ? $in['prize_value'] : '' ),
			'day_prizes'      => sanitize_textarea_field( isset( $in['day_prizes'] ) ? $in['day_prizes'] : '' ),
			'show_count'      => empty( $in['show_count'] ) ? 0 : 1,
			'show_winners'    => empty( $in['show_winners'] ) ? 0 : 1,
			'share_url'       => esc_url_raw( isset( $in['share_url'] ) ? $in['share_url'] : '' ),
			'geo_limit'       => empty( $in['geo_limit'] ) ? 0 : 1,
			'geo_countries'   => self::sanitize_countries( isset( $in['geo_countries'] ) ? $in['geo_countries'] : array() ),
			'geo_message'     => sanitize_textarea_field( isset( $in['geo_message'] ) ? $in['geo_message'] : '' ),
			'exclude_sites'   => empty( $in['exclude_sites'] ) ? 0 : 1,
			'exclude_abroad'  => empty( $in['exclude_abroad'] ) ? 0 : 1,
		);
		if ( ! $s['geo_countries'] ) {
			$s['geo_limit'] = 0; // Aucun pays choisi : pas de restriction.
		}
		update_post_meta( $post_id, '_concourio_settings', wp_slash( $s ) );
		if ( isset( $in['rp_id'] ) ) {
			Concourio_RafflePress::set( $post_id, absint( $in['rp_id'] ) );
		}

		if ( isset( $_POST['concourio_actions_json'] ) && '' !== $_POST['concourio_actions_json'] ) {
			$raw = json_decode( wp_unslash( $_POST['concourio_actions_json'] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			if ( is_array( $raw ) ) {
				update_post_meta( $post_id, '_concourio_actions', wp_slash( Concourio_Actions::sanitize_list( $raw ) ) );
			}
		}
		Concourio_Participants::flush( $post_id );
	}

	/* ------------------------------------------------- Liste des concours */

	public static function columns( $cols ) {
		$new = array();
		foreach ( $cols as $k => $v ) {
			$new[ $k ] = $v;
			if ( 'title' === $k ) {
				$new['concourio_status']       = __( 'Status', 'concourio' );
				$new['concourio_dates']        = __( 'Dates', 'concourio' );
				$new['concourio_participants'] = __( 'Participants', 'concourio' );
				$new['concourio_code']         = __( 'Code', 'concourio' );
			}
		}
		unset( $new['date'] );
		return $new;
	}

	public static function status_label( $status ) {
		$labels = array(
			'draft'    => __( 'Draft', 'concourio' ),
			'upcoming' => __( 'Upcoming', 'concourio' ),
			'running'  => __( 'Running', 'concourio' ),
			'ended'    => __( 'Ended', 'concourio' ),
			'missing'  => '—',
		);
		return isset( $labels[ $status ] ) ? $labels[ $status ] : $status;
	}

	public static function column( $col, $id ) {
		$s = Concourio_Contest::settings( $id );
		switch ( $col ) {
			case 'concourio_status':
				$st = Concourio_Contest::status( $id );
				echo '<span class="mdc-pill mdc-pill--' . esc_attr( $st ) . '">' . esc_html( self::status_label( $st ) ) . '</span>';
				if ( 'calendar' === $s['mode'] ) {
					echo ' <span class="mdc-pill">' . esc_html__( 'Calendar', 'concourio' ) . '</span>';
				}
				break;
			case 'concourio_dates':
				echo esc_html( ( $s['start'] ? Concourio_I18n::short_datetime( $s['start'] ) : '—' ) . ' → ' . ( $s['end'] ? Concourio_I18n::short_datetime( $s['end'] ) : '—' ) );
				break;
			case 'concourio_participants':
				$t = Concourio_Participants::totals( $id );
				echo (int) $t['participants'];
				break;
			case 'concourio_code':
				echo '<code>[concourio id="' . (int) $id . '"]</code>';
				break;
		}
	}

	public static function row_actions( $actions, $post ) {
		if ( CONCOURIO_CPT === $post->post_type ) {
			$url                      = self::page_url( $post->ID );
			$actions['concourio_particip'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Participants', 'concourio' ) . '</a>';
		}
		return $actions;
	}

	/* ------------------------------------------------------ Participants */

	/**
	 * Tags and attributes allowed in the HTML built by the admin screens (participant details,
	 * statistics, winners, notices). Used with wp_kses() when that HTML is printed.
	 */
	public static function allowed_html() {
		$common = array(
			'class'         => true,
			'style'         => true,
			'title'         => true,
			'id'            => true,
			'hidden'        => true,
			'aria-label'    => true,
			'aria-hidden'   => true,
			'aria-expanded' => true,
			'aria-controls' => true,
		);
		$tags   = array( 'span', 'small', 'strong', 'b', 'em', 'i', 'code', 'br', 'p', 'div', 'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'table', 'thead', 'tbody', 'tr', 'blockquote', 'time', 'abbr', 'mark' );
		$out    = array();
		foreach ( $tags as $tag ) {
			$out[ $tag ] = $common;
		}
		$out['a']      = $common + array(
			'href'   => true,
			'target' => true,
			'rel'    => true,
		);
		$out['th']     = $common + array(
			'colspan' => true,
			'scope'   => true,
		);
		$out['td']     = $common + array( 'colspan' => true );
		$out['button'] = $common + array( 'type' => true );
		return $out;
	}

	const VIEW_NONCE = 'concourio_view';
	const VIEW_FIELD = 'concourio_nonce';

	/**
	 * Admin page URL carrying a nonce: the parameters of the plugin's admin screens
	 * (giveaway, search, page, messages) are only read when this nonce is valid.
	 *
	 * @param string $page Admin page slug.
	 * @param array  $args Query parameters.
	 */
	public static function admin_url( $page, $args = array() ) {
		return add_query_arg(
			array_merge(
				array(
					'post_type' => CONCOURIO_CPT,
					'page'      => $page,
				),
				$args,
				array( self::VIEW_FIELD => wp_create_nonce( self::VIEW_NONCE ) )
			),
			admin_url( 'edit.php' )
		);
	}

	/**
	 * Display parameters of the admin screens, read only if the request carries a valid nonce.
	 * Without it, every parameter keeps its default value.
	 *
	 * @param string $key     Parameter.
	 * @param string $type    int, key or text.
	 * @param mixed  $default Default value.
	 */
	private static function view_param( $key, $type = 'int', $default = 0 ) {
		if ( ! isset( $_GET[ self::VIEW_FIELD ], $_GET[ $key ] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_GET[ self::VIEW_FIELD ] ) ), self::VIEW_NONCE ) ) {
			return $default;
		}
		$value = wp_unslash( $_GET[ $key ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized just below, per type.
		if ( ! is_string( $value ) ) {
			return $default;
		}
		if ( 'int' === $type ) {
			return absint( $value );
		}
		return 'key' === $type ? sanitize_key( $value ) : sanitize_text_field( $value );
	}

	private static function page_url( $contest, $extra = array() ) {
		return self::admin_url( 'concourio-participants', array_merge( array( 'contest' => $contest ), $extra ) );
	}

	public static function page_participants() {
		$contest  = self::view_param( 'contest' );
		$contests = get_posts(
			array(
				'post_type'   => CONCOURIO_CPT,
				'post_status' => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'numberposts' => 200,
			)
		);
		// Only the giveaways the current user may edit (private giveaways of other authors are left out).
		$contests = array_filter(
			$contests,
			function ( $c ) {
				return current_user_can( 'edit_post', $c->ID );
			}
		);
		echo '<div class="wrap mdc-admin"><h1>' . esc_html__( 'Participants', 'concourio' ) . '</h1>';

		echo '<form method="get" class="mdc-picker"><input type="hidden" name="post_type" value="' . esc_attr( CONCOURIO_CPT ) . '"><input type="hidden" name="page" value="concourio-participants">' . '<input type="hidden" name="' . esc_attr( self::VIEW_FIELD ) . '" value="' . esc_attr( wp_create_nonce( self::VIEW_NONCE ) ) . '">';
		echo '<select name="contest" onchange="this.form.submit()"><option value="">' . esc_html__( 'Choose a giveaway…', 'concourio' ) . '</option>';
		foreach ( $contests as $c ) {
			echo '<option value="' . (int) $c->ID . '" ' . selected( $contest, $c->ID, false ) . '>' . esc_html( get_the_title( $c ) . ' (' . self::status_label( Concourio_Contest::status( $c->ID ) ) . ')' ) . '</option>';
		}
		echo '</select> <noscript><button class="button">' . esc_html__( 'Show', 'concourio' ) . '</button></noscript></form>';

		if ( ! self::can_edit( $contest ) ) {
			echo '<p>' . esc_html__( 'Choose a giveaway from the list.', 'concourio' ) . '</p></div>';
			return;
		}

		$s       = Concourio_Contest::settings( $contest );
		$totals  = Concourio_Participants::totals( $contest );
		$status  = Concourio_Contest::status( $contest );
		$rounds  = Concourio_Contest::rounds( $contest );
		$winners = Concourio_Contest::winners( $contest );

		echo '<div class="mdc-cards">';
		echo '<div class="mdc-card"><span>' . esc_html( self::status_label( $status ) ) . '</span><small>' . esc_html__( 'Status', 'concourio' ) . '</small></div>';
		echo '<div class="mdc-card"><span>' . (int) $totals['participants'] . '</span><small>' . esc_html__( 'Participants', 'concourio' ) . '</small></div>';
		echo '<div class="mdc-card"><span>' . (int) $totals['entries'] . '</span><small>' . esc_html__( 'Entries', 'concourio' ) . '</small></div>';
		if ( 'main' === key( $rounds ) ) {
			echo '<div class="mdc-card"><span>' . count( Concourio_Participants::pool( $contest, 'main' ) ) . '</span><small>' . esc_html__( 'Eligible for the draw', 'concourio' ) . '</small></div>';
		}
		echo '</div>';

		/* Statistiques des actions */
		self::render_stats( $contest, $totals );
		self::render_origins( $contest, (int) $totals['participants'] );

		/* Tirage au sort */
		echo '<h2>' . esc_html__( 'Prize draw', 'concourio' ) . '</h2>';
		if ( 'ended' !== $status && 'classic' === $s['mode'] ) {
			echo '<p class="mdc-warn">' . esc_html__( 'The giveaway is not over: a draw now will not take future entries into account.', 'concourio' ) . '</p>';
		}
		echo '<p>' . esc_html__( 'The draw suggests a random participant: accept or refuse them. Only accepted winners appear on the giveaway.', 'concourio' )
			. ( $s['show_winners'] ? '' : ' ' . esc_html__( '(Public display of winners is turned off in the giveaway settings.)', 'concourio' ) ) . ' ' . esc_html__( 'You can also choose a winner yourself.', 'concourio' ) . '</p>';
		echo '<table class="widefat striped mdc-rounds"><thead><tr><th>' . esc_html__( 'Draw', 'concourio' ) . '</th><th>' . esc_html__( 'Eligible', 'concourio' ) . '</th><th>' . esc_html__( 'Winner(s)', 'concourio' ) . '</th><th>' . esc_html__( 'Draw or choose', 'concourio' ) . '</th></tr></thead><tbody>';
		foreach ( $rounds as $round => $label ) {
			self::render_round( $contest, $s, $round, $label, $winners );
		}
		echo '</tbody></table>';
		self::people_datalist( $contest );
		if ( $winners ) {
			$reset = wp_nonce_url( admin_url( 'admin-post.php?action=concourio_reset_winners&contest=' . $contest ), 'concourio_reset_' . $contest );
			echo '<p><a href="' . esc_url( $reset ) . '" class="mdc-danger" onclick="return confirm(' . esc_attr( wp_json_encode( __( 'Clear all winners of this giveaway?', 'concourio' ) ) ) . ')">' . esc_html__( 'Clear all winners', 'concourio' ) . '</a></p>';
		}
		echo '<p class="description">' . esc_html__( 'Each entry counts as one ticket: the more entries a participant has, the higher their chances of being drawn. Required actions and e-mail confirmation (if required) are taken into account.', 'concourio' ) . '</p>';

		/* Réponses aux questions et sondages */
		self::render_answers( $contest );

		/* Export */
		$export = wp_nonce_url( admin_url( 'admin-post.php?action=concourio_export&contest=' . $contest ), 'concourio_export_' . $contest );
		echo '<h2>' . esc_html__( 'List of participants', 'concourio' ) . '</h2>';
		echo '<p><a class="button" href="' . esc_url( $export ) . '">' . esc_html__( 'Export to CSV (Excel)', 'concourio' ) . '</a></p>';

		$q      = self::view_param( 's', 'text', '' );
		$paged  = max( 1, self::view_param( 'paged', 'int', 1 ) );
		$per    = 50;
		list( $rows, $total ) = Concourio_Participants::query( $contest, $q, $per, ( $paged - 1 ) * $per );

		echo '<form method="get" class="mdc-search"><input type="hidden" name="post_type" value="' . esc_attr( CONCOURIO_CPT ) . '"><input type="hidden" name="page" value="concourio-participants"><input type="hidden" name="contest" value="' . (int) $contest . '">' . '<input type="hidden" name="' . esc_attr( self::VIEW_FIELD ) . '" value="' . esc_attr( wp_create_nonce( self::VIEW_NONCE ) ) . '">';
		echo '<input type="search" name="s" value="' . esc_attr( $q ) . '" placeholder="' . esc_attr__( 'Name or e-mail', 'concourio' ) . '"> <button class="button">' . esc_html__( 'Search', 'concourio' ) . '</button></form>';

		echo '<table class="widefat mdc-ptable"><thead><tr><th>' . esc_html__( 'Participant', 'concourio' ) . '</th><th>' . esc_html__( 'E-mail', 'concourio' ) . '</th><th>' . esc_html__( 'Entries', 'concourio' ) . '</th><th>' . esc_html__( 'Guessed country', 'concourio' ) . '</th><th>' . esc_html__( 'Origin', 'concourio' ) . '</th><th>' . esc_html__( 'E-mail confirmed', 'concourio' ) . '</th><th>' . esc_html__( 'Newsletter', 'concourio' ) . '</th><th>' . esc_html__( 'Referred', 'concourio' ) . '</th><th>' . esc_html__( 'Signed up', 'concourio' ) . '</th><th></th></tr></thead>';
		if ( ! $rows ) {
			echo '<tbody><tr><td colspan="10">' . esc_html__( 'No participants.', 'concourio' ) . '</td></tr></tbody>';
		}
		$details = self::participant_details( $contest, $rows );
		foreach ( $rows as $r ) {
			$del    = wp_nonce_url( admin_url( 'admin-post.php?action=concourio_delete_participant&contest=' . $contest . '&pid=' . $r->id ), 'concourio_del_' . $contest );
			$d      = isset( $details[ (int) $r->id ] ) ? $details[ (int) $r->id ] : array( 'items' => '', 'summary' => '' );
			$target = 'mdc-did-' . (int) $r->id;
			echo '<tbody class="mdc-p"><tr><td><button type="button" class="button-link mdc-did-toggle" aria-expanded="false" aria-controls="' . esc_attr( $target ) . '" title="' . esc_attr__( 'See what this participant did', 'concourio' ) . '">' . esc_html( trim( $r->first_name . ' ' . $r->last_name ) ) . ' <span class="mdc-caret" aria-hidden="true">▸</span></button>' . ( Concourio_Contest::is_winner( $contest, $r->id ) ? ' 🏆' : '' ) . '</td>';
			echo '<td>' . esc_html( $r->email ) . '</td>';
			echo '<td><button type="button" class="button-link mdc-did-toggle mdc-pts-btn" aria-expanded="false" aria-controls="' . esc_attr( $target ) . '" title="' . esc_attr( $d['summary'] ) . '">' . (int) $r->pts . '</button></td>';
			echo wp_kses( '<td>' . self::country( $contest, $r->country ) . '</td>', self::allowed_html() );
			echo wp_kses( '<td>' . self::origin( $r->origin ) . '</td>', self::allowed_html() );
			echo '<td>' . ( $r->confirmed ? esc_html__( 'Yes', 'concourio' ) : esc_html__( 'No', 'concourio' ) ) . '</td>';
			echo '<td>' . ( $r->newsletter ? esc_html__( 'Yes', 'concourio' ) : '—' ) . '</td>';
			echo '<td>' . ( $r->referred_by ? esc_html__( 'Yes', 'concourio' ) : '—' ) . '</td>';
			echo '<td>' . esc_html( Concourio_I18n::short_datetime( strtotime( $r->created_at . ' UTC' ) ) ) . '</td>';
			echo '<td><a class="mdc-danger" href="' . esc_url( $del ) . '" onclick="return confirm(' . esc_attr( wp_json_encode( __( 'Delete this participant and all their entries?', 'concourio' ) ) ) . ')">' . esc_html__( 'Delete', 'concourio' ) . '</a></td></tr>';
			echo wp_kses( '<tr class="mdc-did-row" id="' . esc_attr( $target ) . '" hidden><td colspan="10">' . $d['items'] . '</td></tr></tbody>', self::allowed_html() );
		}
		echo '</table>';

		$pages = (int) ceil( $total / $per );
		if ( $pages > 1 ) {
			echo '<div class="tablenav"><div class="tablenav-pages">';
			echo wp_kses_post(
				paginate_links(
				array(
					'base'    => add_query_arg( 'paged', '%#%', self::page_url( $contest, array( 's' => $q ) ) ),
					'format'  => '',
					'current' => $paged,
					'total'   => $pages,
				)
				)
			);
			echo '</div></div>';
		}
		echo '</div>';
	}

	private static function action_url( $action, $contest, $pid, $round ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=concourio_' . $action . '&contest=' . $contest . '&pid=' . (int) $pid . '&round=' . rawurlencode( $round ) ), 'concourio_' . $action . '_' . $contest );
	}

	/**
	 * Pays supposé d'un participant, signalé s'il est hors de la zone du concours.
	 *
	 * @param bool $short true : rien si le pays est inconnu (à côté d'un nom).
	 */
	private static function country( $contest, $code, $short = false ) {
		if ( ! $code ) {
			return $short ? '' : '<span class="mdc-muted">—</span>';
		}
		$name = esc_html( Concourio_Geo::name( $code ) );
		if ( false === Concourio_Geo::in_zone( $contest, $code ) ) {
			return '<span class="mdc-out" title="' . esc_attr__( 'Outside the giveaway area (or VPN, travelling…)', 'concourio' ) . '">⚠ ' . $name . ' · ' . esc_html__( 'outside area', 'concourio' ) . '</span>';
		}
		return $name;
	}

	/**
	 * Provenance d'un participant, en rouge si elle correspond à un site de concours (réglage).
	 *
	 * @param bool $short true : rien si la provenance est inconnue (à côté d'un nom).
	 */
	private static function origin( $origin, $short = false ) {
		$label = Concourio_Participants::origin_label( $origin );
		if ( '' === $label ) {
			return $short ? '' : '<span class="mdc-muted">—</span>';
		}
		if ( Concourio_Participants::origin_flagged( $origin ) ) {
			return '<span class="mdc-out" title="' . esc_attr__( 'Came from a giveaway listing site (see Settings → Giveaway sites).', 'concourio' ) . '">⚠ ' . esc_html( $label ) . '</span>';
		}
		return esc_html( $label );
	}

	private static function person( $p ) {
		$c = isset( $p->country ) ? self::country( $p->contest_id, $p->country, true ) : '';
		$o = isset( $p->origin ) ? self::origin( $p->origin, true ) : '';
		return esc_html( trim( $p->first_name . ' ' . $p->last_name ) ) . ' – <a href="mailto:' . esc_attr( $p->email ) . '">' . esc_html( $p->email ) . '</a>' . ( $c ? ' · ' . $c : '' ) . ( $o ? ' · ' . $o : '' );
	}

	/** Indices de fidélité, en pastilles : autres concours, commentaires, abonné avant le concours, parrainé. */
	private static function loyalty_html( $p, $with_newsletter = false ) {
		$l    = Concourio_Participants::loyalty( $p );
		$tags = array();
		if ( $l['contests'] ) {
			/* translators: %d: number of other giveaways. */
			$tags[] = sprintf( _n( 'Entered %d other giveaway', 'Entered %d other giveaways', $l['contests'], 'concourio' ), $l['contests'] );
		}
		if ( $l['comments'] ) {
			/* translators: %d: number of comments. */
			$tags[] = sprintf( _n( '%d comment on the site', '%d comments on the site', $l['comments'], 'concourio' ), $l['comments'] );
		}
		if ( $with_newsletter ) {
			$since = Concourio_Newsletter::subscriber_since( $p->email );
			$start = (int) Concourio_Contest::settings( $p->contest_id )['start'];
			if ( $since && ( ! $start || $since < $start ) ) {
				/* translators: %s: date. */
				$tags[] = sprintf( __( 'Newsletter subscriber since %s', 'concourio' ), wp_date( get_option( 'date_format' ), $since ) );
			}
		}
		if ( $p->referred_by ) {
			$tags[] = __( 'Invited by a participant', 'concourio' );
		}
		if ( ! $tags ) {
			return '<span class="mdc-loyal is-none">' . esc_html__( 'No sign of loyalty yet', 'concourio' ) . '</span>';
		}
		$out = '';
		foreach ( $tags as $t ) {
			$out .= '<span class="mdc-loyal">🏠 ' . esc_html( $t ) . '</span> ';
		}
		return $out;
	}

	/** Une ligne du tableau des tirages : gagnants acceptés, proposition en attente, tirage et choix manuel. */
	private static function render_round( $contest, $s, $round, $label, $winners ) {
		$rw       = array_filter(
			$winners,
			function ( $w ) use ( $round ) {
				return $w['round'] === $round;
			}
		);
		$accepted = array_filter(
			$rw,
			function ( $w ) {
				return 'accepted' === $w['status'];
			}
		);
		$pending  = array_filter(
			$rw,
			function ( $w ) {
				return 'pending' === $w['status'];
			}
		);
		$pool_all = self::draw_pool( $contest, $s, $round, $winners );
		$pool     = self::filter_pool( $contest, $pool_all, self::default_filters( $s ) );

		echo '<tr><td><strong>' . esc_html( $label ) . '</strong><br><small>' . /* translators: 1: accepted winners, 2: winners per draw. */ esc_html( sprintf( __( '%1$d / %2$d winner(s) accepted', 'concourio' ), count( $accepted ), (int) $s['winners_count'] ) ) . '</small></td>';
		echo '<td>' . count( Concourio_Participants::pool( $contest, $round ) ) . '</td><td>';
		if ( ! $rw ) {
			echo '—';
		}
		foreach ( $accepted as $w ) {
			$p = Concourio_Participants::get( $w['pid'] );
			if ( ! $p ) {
				continue;
			}
			/* translators: %s: date and time. */
			$how = empty( $w['manual'] ) ? __( 'drawn, accepted on %s', 'concourio' ) : __( 'chosen, accepted on %s', 'concourio' );
			echo wp_kses( '<div class="mdc-winner">🏆 ' . self::person( $p ) . ' <small>(' . esc_html( sprintf( $how, Concourio_I18n::short_datetime( $w['at'] ) ) ) . ')</small> ', self::allowed_html() );
			echo '<a href="' . esc_url( self::action_url( 'unwin', $contest, $p->id, $round ) ) . '" class="mdc-danger" onclick="return confirm(' . esc_attr( wp_json_encode( __( 'Remove this winner? They can no longer be drawn for this draw.', 'concourio' ) ) ) . ')">' . esc_html__( 'Remove', 'concourio' ) . '</a><div class="mdc-loyalty">' . wp_kses( self::loyalty_html( $p, true ), self::allowed_html() ) . '</div></div>';
		}
		foreach ( $pending as $w ) {
			$p = Concourio_Participants::get( $w['pid'] );
			if ( ! $p ) {
				continue;
			}
			$chance = ! empty( $w['total'] ) ? round( 100 * $w['pts'] / $w['total'], 1 ) : 0;
			echo wp_kses( '<div class="mdc-pending"><strong>' . esc_html__( 'Suggested by the draw:', 'concourio' ) . '</strong> ' . self::person( $p ), self::allowed_html() );
			/* translators: 1: number of entries, 2: chance in percent. */
			echo '<br><small>' . esc_html( sprintf( __( '%1$d entry(ies), %2$s%% chance', 'concourio' ), (int) ( isset( $w['pts'] ) ? $w['pts'] : 0 ), number_format_i18n( $chance, 1 ) ) . ', ' . ( $p->confirmed ? __( 'e-mail confirmed', 'concourio' ) : __( 'e-mail not confirmed', 'concourio' ) ) ) . '</small>';
			echo wp_kses( '<div class="mdc-loyalty">' . self::loyalty_html( $p, true ) . '</div>', self::allowed_html() );
			$applied = self::filters_label( isset( $w['filters'] ) ? $w['filters'] : array() );
			if ( $applied ) {
				/* translators: %s: exclusions applied, e.g. "giveaway sites excluded". */
				echo '<small class="mdc-muted">' . esc_html( sprintf( __( 'Draw made with: %s.', 'concourio' ), $applied ) ) . '</small>';
			}
			echo '<div class="mdc-pending-actions"><a class="button button-primary" href="' . esc_url( self::action_url( 'accept', $contest, $p->id, $round ) ) . '">' . esc_html__( 'Accept', 'concourio' ) . '</a> ';
			echo '<a class="button" href="' . esc_url( self::action_url( 'refuse', $contest, $p->id, $round ) ) . '" onclick="return confirm(' . esc_attr( wp_json_encode( __( 'Refuse this participant? They will no longer be suggested for this draw.', 'concourio' ) ) ) . ')">' . esc_html__( 'Refuse', 'concourio' ) . '</a></div></div>';
		}
		echo '</td><td>';

		if ( $pending ) {
			echo '<p class="description">' . esc_html__( 'Accept or refuse the suggestion before a new draw.', 'concourio' ) . '</p>';
		} else {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( 'concourio_draw_' . $contest );
			echo '<input type="hidden" name="action" value="concourio_draw"><input type="hidden" name="contest" value="' . (int) $contest . '"><input type="hidden" name="round" value="' . esc_attr( $round ) . '">';
			$def = self::default_filters( $s );
			echo '<p class="mdc-draw-filters"><label><input type="checkbox" name="exclude_sites" value="1" ' . checked( $def['sites'], true, false ) . '> ' . esc_html__( 'Exclude giveaway sites', 'concourio' ) . '</label>';
			if ( ! empty( $s['geo_limit'] ) ) {
				echo ' <label><input type="checkbox" name="exclude_abroad" value="1" ' . checked( $def['abroad'], true, false ) . '> ' . esc_html__( 'Exclude participants outside the area', 'concourio' ) . '</label>';
			}
			echo '</p>';
			echo '<button class="button button-primary"' . ( $pool ? '' : ' disabled' ) . '>' . esc_html( count( $accepted ) >= (int) $s['winners_count'] ? __( 'Suggest an extra winner', 'concourio' ) : __( 'Suggest a random winner', 'concourio' ) ) . '</button>';
			$out = count( $pool_all ) - count( $pool );
			/* translators: %d: number of participants. */
			$txt = $pool ? sprintf( __( '%d possible participant(s)', 'concourio' ), count( $pool ) ) : __( 'No more participants to suggest', 'concourio' );
			if ( $out > 0 ) {
				/* translators: %d: number of participants excluded by the giveaway settings. */
				$txt .= ' ' . sprintf( _n( '(%d excluded by the giveaway settings)', '(%d excluded by the giveaway settings)', $out, 'concourio' ), $out );
			}
			echo ' <small>' . esc_html( $txt ) . '</small></form>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="mdc-pick">';
		wp_nonce_field( 'concourio_pick_' . $contest );
		echo '<input type="hidden" name="action" value="concourio_pick"><input type="hidden" name="contest" value="' . (int) $contest . '"><input type="hidden" name="round" value="' . esc_attr( $round ) . '">';
		echo '<input type="email" name="email" list="mdc-people" placeholder="' . esc_attr__( 'Participant’s e-mail', 'concourio' ) . '" required class="regular-text"> ';
		echo '<button class="button">' . esc_html__( 'Choose as winner', 'concourio' ) . '</button></form>';
		echo '</td></tr>';
	}

	/** Liste de suggestions pour le choix manuel (participants les plus actifs). */
	private static function people_datalist( $contest ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT p.email, p.first_name, p.last_name, SUM(e.points) AS pts FROM %i p LEFT JOIN %i e ON e.participant_id = p.id WHERE p.contest_id = %d GROUP BY p.id ORDER BY pts DESC LIMIT 1000', Concourio_Participants::table(), Concourio_Participants::etable(), $contest ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
		echo '<datalist id="mdc-people">';
		foreach ( $rows as $r ) {
			echo '<option value="' . esc_attr( $r->email ) . '">' . esc_html( trim( $r->first_name . ' ' . $r->last_name ) . ' (' . (int) $r->pts . ')' ) . '</option>';
		}
		echo '</datalist>';
	}

	/**
	 * Participants qui peuvent encore être proposés pour un tirage : éligibles, ni déjà gagnants
	 * (ou proposés) de ce tirage, ni gagnants d'un autre tirage si « une seule fois », ni refusés.
	 *
	 * @return int[] [ pid => participations ]
	 */
	private static function draw_pool( $contest, $s, $round, $winners, $filters = array() ) {
		$pool     = Concourio_Participants::pool( $contest, $round );
		$excluded = get_post_meta( $contest, '_concourio_excluded', true );
		foreach ( $winners as $w ) {
			if ( $w['round'] === $round || $s['unique_winner'] ) {
				unset( $pool[ (int) $w['pid'] ] );
			}
		}
		foreach ( is_array( $excluded ) ? $excluded : array() as $x ) {
			if ( $x['round'] === $round ) {
				unset( $pool[ (int) $x['pid'] ] );
			}
		}
		return self::filter_pool( $contest, $pool, $filters );
	}

	/** Options d'exclusion du concours (réglage), sous la forme attendue par draw_pool(). */
	private static function default_filters( $s ) {
		return array(
			'sites'  => ! empty( $s['exclude_sites'] ),
			'abroad' => ! empty( $s['exclude_abroad'] ) && ! empty( $s['geo_limit'] ),
		);
	}

	/**
	 * Retire du tirage les participants venus d'un site de concours et/ou connectés hors de la zone.
	 * Un pays inconnu ne fait pas exclure le participant.
	 */
	private static function filter_pool( $contest, $pool, $filters ) {
		if ( ! $pool || ( empty( $filters['sites'] ) && empty( $filters['abroad'] ) ) ) {
			return $pool;
		}
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, origin, country FROM %i WHERE contest_id = %d', Concourio_Participants::table(), $contest ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table de l'extension.
		foreach ( $rows as $r ) {
			$pid = (int) $r->id;
			if ( ! isset( $pool[ $pid ] ) ) {
				continue;
			}
			if ( ! empty( $filters['sites'] ) && Concourio_Participants::origin_flagged( $r->origin ) ) {
				unset( $pool[ $pid ] );
			} elseif ( ! empty( $filters['abroad'] ) && false === Concourio_Geo::in_zone( $contest, $r->country ) ) {
				unset( $pool[ $pid ] );
			}
		}
		return $pool;
	}

	/** Libellé des exclusions appliquées à un tirage. */
	private static function filters_label( $filters ) {
		$out = array();
		if ( ! empty( $filters['sites'] ) ) {
			$out[] = __( 'giveaway sites excluded', 'concourio' );
		}
		if ( ! empty( $filters['abroad'] ) ) {
			$out[] = __( 'outside the area excluded', 'concourio' );
		}
		return implode( ', ', $out );
	}

	private static function save_winners( $contest, $winners ) {
		update_post_meta( $contest, '_concourio_winners', array_values( $winners ) );
	}

	private static function exclude( $contest, $pid, $round ) {
		$excluded   = get_post_meta( $contest, '_concourio_excluded', true );
		$excluded   = is_array( $excluded ) ? $excluded : array();
		$excluded[] = array(
			'pid'   => (int) $pid,
			'round' => $round,
		);
		update_post_meta( $contest, '_concourio_excluded', $excluded );
	}

	private static function render_answers( $contest ) {
		global $wpdb;
		$blocks = array();
		foreach ( Concourio_Contest::actions( $contest ) as $a ) {
			$kind = Concourio_Actions::kind( $a['type'] );
			if ( 'poll' === $kind ) {
				$opts   = Concourio_Actions::options( $a );
				$counts = array_fill( 0, count( $opts ), 0 );
				$values = $wpdb->get_col( $wpdb->prepare( 'SELECT value FROM %i WHERE contest_id = %d AND action_id = %s', Concourio_Participants::etable(), $contest, $a['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
				foreach ( $values as $v ) {
					foreach ( (array) json_decode( $v, true ) as $i ) {
						if ( isset( $counts[ $i ] ) ) {
							++$counts[ $i ];
						}
					}
				}
				$n    = max( 1, count( $values ) );
				$html = '<h3>' . esc_html( $a['question'] ? $a['question'] : $a['title'] ) . ' <small>(' . /* translators: %d: number of answers. */ esc_html( sprintf( _n( '%d answer', '%d answers', count( $values ), 'concourio' ), count( $values ) ) ) . ')</small></h3><table class="widefat mdc-poll">';
				foreach ( $opts as $i => $o ) {
					$pct   = round( 100 * $counts[ $i ] / $n );
					$html .= '<tr><td>' . esc_html( $o ) . '</td><td class="mdc-bar-cell"><span class="mdc-bar" style="width:' . (int) $pct . '%"></span></td><td>' . (int) $counts[ $i ] . ' (' . (int) $pct . ' %)</td></tr>';
				}
				$blocks[] = $html . '</table>';
			} elseif ( 'question' === $kind ) {
				$count    = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE contest_id = %d AND action_id = %s', Concourio_Participants::etable(), $contest, $a['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
				$last     = $wpdb->get_col( $wpdb->prepare( 'SELECT value FROM %i WHERE contest_id = %d AND action_id = %s ORDER BY id DESC LIMIT 5', Concourio_Participants::etable(), $contest, $a['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
				$html     = '<h3>' . esc_html( $a['question'] ? $a['question'] : $a['title'] ) . ' <small>(' . /* translators: %d: number of answers. */ esc_html( sprintf( _n( '%d answer, all in the CSV export', '%d answers, all in the CSV export', $count, 'concourio' ), $count ) ) . ')</small></h3><ul class="mdc-answers">';
				foreach ( $last as $v ) {
					$html .= '<li>' . esc_html( $v ) . '</li>';
				}
				$blocks[] = $html . '</ul>';
			}
		}
		if ( $blocks ) {
			echo wp_kses( '<h2>' . esc_html__( 'Questions and polls', 'concourio' ) . '</h2>' . implode( '', $blocks ), self::allowed_html() );
		}
	}

	/* ------------------------------------------------ Statistiques et détail */

	/** Pourcentage arrondi, sans division par zéro. */
	private static function pct( $n, $total ) {
		return $total ? round( 100 * $n / $total ) : 0;
	}

	/** Barre + « 42 (35 %) ». */
	private static function bar_cell( $n, $total ) {
		$pct = self::pct( $n, $total );
		return '<td class="mdc-bar-cell"><span class="mdc-bar" style="width:' . (int) $pct . '%"></span></td><td class="mdc-num">' . esc_html( number_format_i18n( $n ) ) . ' <small>(' . (int) $pct . ' %)</small></td>';
	}

	/** Indicateurs globaux et statistiques par action. */
	private static function render_stats( $contest, $totals ) {
		global $wpdb;
		$p     = Concourio_Participants::table();
		$e     = Concourio_Participants::etable();
		$total = (int) $totals['participants'];
		if ( ! $total ) {
			return;
		}
		$g = $wpdb->get_row( $wpdb->prepare( 'SELECT SUM(confirmed) AS confirmed, SUM(newsletter) AS newsletter, SUM(referred_by > 0) AS referred FROM %i WHERE contest_id = %d', $p, $contest ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT action_id, COUNT(DISTINCT participant_id) AS people, COUNT(*) AS n, SUM(points) AS pts FROM %i WHERE contest_id = %d GROUP BY action_id', $e, $contest ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
		$by   = array();
		$days = array( 'people' => 0, 'n' => 0 );
		$ref  = $wpdb->get_row( $wpdb->prepare( 'SELECT COUNT(DISTINCT participant_id) AS people, COUNT(*) AS n, COALESCE(SUM(points),0) AS pts FROM %i WHERE contest_id = %d AND action_id LIKE %s', $e, $contest, $wpdb->esc_like( 'refer:' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
		foreach ( $rows as $r ) {
			if ( 0 === strpos( $r->action_id, '_day:' ) ) {
				$days['n'] += (int) $r->n;
			} else {
				$by[ $r->action_id ] = $r;
			}
		}
		if ( Concourio_Contest::is_calendar( $contest ) ) {
			$days['people'] = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(DISTINCT participant_id) FROM %i WHERE contest_id = %d AND action_id LIKE %s', $e, $contest, $wpdb->esc_like( '_day:' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
		}

		echo '<h2>' . esc_html__( 'Statistics', 'concourio' ) . '</h2>';
		echo '<div class="mdc-cards mdc-cards--stats">';
		$cards = array(
			array( (int) $g->confirmed, __( 'E-mail confirmed', 'concourio' ) ),
			array( (int) $g->newsletter, __( 'Newsletter', 'concourio' ) ),
			array( (int) $g->referred, __( 'Came through a friend', 'concourio' ) ),
		);
		foreach ( $cards as $c ) {
			echo '<div class="mdc-card"><span>' . esc_html( number_format_i18n( $c[0] ) ) . ' <em>' . (int) self::pct( $c[0], $total ) . ' %</em></span><small>' . esc_html( $c[1] ) . '</small></div>';
		}
		echo '<div class="mdc-card"><span>' . esc_html( number_format_i18n( $totals['entries'] / $total, 1 ) ) . '</span><small>' . esc_html__( 'Entries per participant', 'concourio' ) . '</small></div>';
		echo '</div>';

		echo '<table class="widefat striped mdc-stats-table"><thead><tr><th>' . esc_html__( 'Action', 'concourio' ) . '</th><th colspan="2">' . esc_html__( 'Participants who did it', 'concourio' ) . '</th><th>' . esc_html__( 'Entries earned', 'concourio' ) . '</th></tr></thead><tbody>';
		if ( Concourio_Contest::is_calendar( $contest ) ) {
			/* translators: %s: average number of boxes opened. */
			$avg = $days['people'] ? sprintf( __( 'average %s boxes', 'concourio' ), number_format_i18n( $days['n'] / $days['people'], 1 ) ) : '';
			echo wp_kses( '<tr><td><span class="mdc-badge mdc-badge--sm" style="background:#16a34a">🎄</span> ' . esc_html__( 'Opened at least one box', 'concourio' ) . ( $avg ? ' <small class="mdc-muted">' . esc_html( $avg ) . '</small>' : '' ) . '</td>' . self::bar_cell( $days['people'], $total ) . '<td class="mdc-num">' . esc_html( number_format_i18n( $days['n'] ) ) . '</td></tr>', self::allowed_html() );
		}
		$brands = Concourio_Actions::brands();
		$types  = Concourio_Actions::types();
		foreach ( Concourio_Contest::actions( $contest ) as $a ) {
			$t     = isset( $types[ $a['type'] ] ) ? $types[ $a['type'] ] : null;
			$brand = $t && isset( $brands[ $t['brand'] ] ) ? $brands[ $t['brand'] ] : array( '#888', '•' );
			$kind  = Concourio_Actions::kind( $a['type'] );
			if ( 'refer' === $kind ) {
				$people = (int) $ref->people;
				/* translators: %d: number of friends. */
				$extra = $ref->n ? ' <small class="mdc-muted">' . esc_html( sprintf( _n( '%d friend signed up', '%d friends signed up', (int) $ref->n, 'concourio' ), (int) $ref->n ) ) . '</small>' : '';
				$pts   = (int) $ref->pts;
			} else {
				$row    = isset( $by[ $a['id'] ] ) ? $by[ $a['id'] ] : null;
				$people = $row ? (int) $row->people : 0;
				$pts    = $row ? (int) $row->pts : 0;
				$extra  = '';
			}
			$label = '<span class="mdc-badge mdc-badge--sm" style="background:' . esc_attr( $brand[0] ) . '">' . esc_html( $brand[1] ) . '</span> ' . esc_html( $a['title'] ) . ( ! empty( $a['mandatory'] ) ? ' <span class="mdc-tag">' . esc_html__( 'required', 'concourio' ) . '</span>' : '' ) . $extra;
			echo wp_kses( '<tr><td>' . $label . '</td>' . self::bar_cell( $people, $total ) . '<td class="mdc-num">' . esc_html( number_format_i18n( $pts ) ) . '</td></tr>', self::allowed_html() );
		}
		echo '</tbody></table>';
	}

	/** Participants par provenance (15 premières), sites de concours en rouge. */
	private static function render_origins( $contest, $total ) {
		global $wpdb;
		if ( ! $total ) {
			return;
		}
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT origin, COUNT(*) AS n FROM %i WHERE contest_id = %d GROUP BY origin ORDER BY n DESC LIMIT 15', Concourio_Participants::table(), $contest ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table de l'extension.
		$flag = 0;
		foreach ( $wpdb->get_results( $wpdb->prepare( 'SELECT origin, COUNT(*) AS n FROM %i WHERE contest_id = %d GROUP BY origin', Concourio_Participants::table(), $contest ) ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table de l'extension.
			if ( Concourio_Participants::origin_flagged( $r->origin ) ) {
				$flag += (int) $r->n;
			}
		}
		echo '<h3>' . esc_html__( 'Where participants come from', 'concourio' );
		if ( $flag ) {
			/* translators: 1: number of participants, 2: percentage. */
			echo ' <small class="mdc-out">⚠ ' . esc_html( sprintf( __( '%1$d from giveaway sites (%2$d %%)', 'concourio' ), $flag, self::pct( $flag, $total ) ) ) . '</small>';
		}
		echo '</h3><table class="widefat striped mdc-stats-table"><thead><tr><th>' . esc_html__( 'Origin', 'concourio' ) . '</th><th colspan="2">' . esc_html__( 'Participants', 'concourio' ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$label = '' === $r->origin ? '<span class="mdc-muted">' . esc_html__( 'Not recorded (before version 1.7)', 'concourio' ) . '</span>' : self::origin( $r->origin );
			echo wp_kses( '<tr><td>' . $label . '</td>' . self::bar_cell( (int) $r->n, $total ) . '</tr>', self::allowed_html() );
		}
		echo '</tbody></table>';
		echo '<p class="description">' . esc_html__( 'The origin is the site visitors came from before arriving on the giveaway page, or the utm_source of a tracked link (e.g. ?utm_source=newsletter). Some sites and apps hide it: those visitors count as “Direct / unknown”.', 'concourio' ) . '</p>';
	}

	/**
	 * Ce que chaque participant de la page a fait : [ pid => [ 'items' => html, 'summary' => texte ] ].
	 *
	 * @param object[] $rows Participants affichés.
	 */
	private static function participant_details( $contest, $rows ) {
		global $wpdb;
		if ( ! $rows ) {
			return array();
		}
		$ids     = array_map( 'intval', wp_list_pluck( $rows, 'id' ) );
		$in      = implode( ',', array_fill( 0, count( $ids ), '%d' ) ); // Un %d par participant.
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $in ne contient que des %d.
		$entries = $wpdb->get_results( $wpdb->prepare( "SELECT participant_id, action_id, points, value, created_at FROM %i WHERE participant_id IN ($in) ORDER BY created_at", array_merge( array( Concourio_Participants::etable() ), $ids ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $in ne contient que des %d.
		$friends = $wpdb->get_results( $wpdb->prepare( "SELECT referred_by, first_name, last_name FROM %i WHERE referred_by IN ($in) ORDER BY id", array_merge( array( Concourio_Participants::table() ), $ids ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
		$mine    = array();
		foreach ( $entries as $e ) {
			$mine[ (int) $e->participant_id ][ $e->action_id ] = $e;
		}
		$fr = array();
		foreach ( $friends as $f ) {
			$fr[ (int) $f->referred_by ][] = trim( $f->first_name . ' ' . mb_substr( $f->last_name, 0, 1 ) . ( $f->last_name ? '.' : '' ) );
		}
		$actions = Concourio_Contest::actions( $contest );
		$out     = array();
		foreach ( $rows as $r ) {
			$pid  = (int) $r->id;
			$done = isset( $mine[ $pid ] ) ? $mine[ $pid ] : array();
			$li   = array();
			$sum  = array();
			$when = function ( $e ) {
				return Concourio_I18n::short_datetime( strtotime( $e->created_at . ' UTC' ) );
			};
			$pts  = function ( $n ) {
				return '<span class="mdc-pts">+' . (int) $n . '</span>';
			};
			if ( isset( $done['_base'] ) ) {
				$li[] = '<li class="is-done">✓ ' . esc_html__( 'Sign-up', 'concourio' ) . ' ' . $pts( $done['_base']->points ) . ' <small>' . esc_html( $when( $done['_base'] ) ) . '</small></li>';
			}
			$days = array();
			foreach ( $done as $aid => $e ) {
				if ( 0 === strpos( $aid, '_day:' ) ) {
					$days[] = wp_date( _x( 'M j', 'short day format', 'concourio' ), strtotime( substr( $aid, 5 ) . ' 12:00:00' ) );
				}
			}
			if ( $days ) {
				/* translators: 1: number of boxes, 2: list of days. */
				$li[]  = '<li class="is-done">✓ ' . esc_html( sprintf( _n( '%1$d box opened: %2$s', '%1$d boxes opened: %2$s', count( $days ), 'concourio' ), count( $days ), implode( ', ', $days ) ) ) . '</li>';
				$sum[] = '🎄 ' . count( $days );
			}
			foreach ( $actions as $a ) {
				$kind = Concourio_Actions::kind( $a['type'] );
				if ( 'refer' === $kind ) {
					$names = isset( $fr[ $pid ] ) ? $fr[ $pid ] : array();
					$n     = 0;
					foreach ( $done as $aid => $e ) {
						if ( 0 === strpos( $aid, 'refer:' ) ) {
							$n += (int) $e->points;
						}
					}
					if ( $names ) {
						/* translators: %s: list of friends. */
						$li[]  = '<li class="is-done">✓ ' . esc_html( $a['title'] ) . ' ' . ( $n ? $pts( $n ) : '' ) . ' <small>' . esc_html( sprintf( __( 'friends: %s', 'concourio' ), implode( ', ', $names ) ) ) . '</small></li>';
						$sum[] = $a['title'] . ' (' . count( $names ) . ')';
					} else {
						$li[] = '<li class="is-todo">– ' . esc_html( $a['title'] ) . '</li>';
					}
					continue;
				}
				if ( ! isset( $done[ $a['id'] ] ) ) {
					$li[] = '<li class="is-todo">– ' . esc_html( $a['title'] ) . ( ! empty( $a['mandatory'] ) ? ' <span class="mdc-tag">' . esc_html__( 'required', 'concourio' ) . '</span>' : '' ) . '</li>';
					continue;
				}
				$e      = $done[ $a['id'] ];
				$detail = '';
				if ( 'question' === $kind && '' !== (string) $e->value ) {
					$detail = '<blockquote>' . esc_html( $e->value ) . '</blockquote>';
				} elseif ( 'poll' === $kind ) {
					$opts = Concourio_Actions::options( $a );
					$txt  = array();
					foreach ( (array) json_decode( $e->value, true ) as $i ) {
						if ( isset( $opts[ $i ] ) ) {
							$txt[] = $opts[ $i ];
						}
					}
					$detail = $txt ? ' <em>« ' . esc_html( implode( ' | ', $txt ) ) . ' »</em>' : '';
				}
				$li[]  = '<li class="is-done">✓ ' . esc_html( $a['title'] ) . ' ' . $pts( $e->points ) . ' <small>' . esc_html( $when( $e ) ) . '</small>' . $detail . '</li>';
				$sum[] = $a['title'];
			}
			$meta = array();
			if ( $r->origin ) {
				$meta[] = esc_html__( 'Origin:', 'concourio' ) . ' ' . self::origin( $r->origin );
			}
			if ( $r->source_url ) {
				$meta[] = esc_html__( 'Signed up from:', 'concourio' ) . ' <a href="' . esc_url( $r->source_url ) . '" target="_blank" rel="noopener">' . esc_html( wp_parse_url( $r->source_url, PHP_URL_PATH ) ? wp_parse_url( $r->source_url, PHP_URL_PATH ) : $r->source_url ) . '</a>';
			}
			if ( $r->referred_by ) {
				$ref = Concourio_Participants::get( $r->referred_by );
				if ( $ref ) {
					$meta[] = esc_html__( 'Invited by:', 'concourio' ) . ' ' . esc_html( trim( $ref->first_name . ' ' . $ref->last_name ) );
				}
			}
			$out[ $pid ] = array(
				'items'   => '<ul class="mdc-did">' . implode( '', $li ) . '</ul>' . ( $meta ? '<p class="mdc-did-meta">' . implode( ' · ', $meta ) . '</p>' : '' ) . '<p class="mdc-loyalty">' . self::loyalty_html( $r ) . '</p>',
				/* translators: %s: list of actions done. */
				'summary' => $sum ? sprintf( __( 'Done: %s', 'concourio' ), implode( ', ', $sum ) ) : __( 'No bonus action yet', 'concourio' ),
			);
		}
		return $out;
	}

	/* --------------------------------------------------- Actions admin-post */

	private static function back( $contest, $msg, $extra = array() ) {
		wp_safe_redirect( self::page_url( $contest, array_merge( array( 'concourio_msg' => $msg ), $extra ) ) );
		exit;
	}

	/** Vérifie le jeton et les droits, et renvoie [ concours, participant, tirage ] pour les liens d'action. */
	private static function round_request( $action ) {
		$contest = isset( $_REQUEST['contest'] ) ? absint( $_REQUEST['contest'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		check_admin_referer( 'concourio_' . $action . '_' . $contest );
		if ( ! self::can_edit( $contest ) ) {
			wp_die( esc_html__( 'Access denied.', 'concourio' ) );
		}
		$round  = isset( $_REQUEST['round'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['round'] ) ) : 'main';
		$rounds = Concourio_Contest::rounds( $contest );
		if ( ! isset( $rounds[ $round ] ) ) {
			self::back( $contest, 'badround' );
		}
		$pid = isset( $_REQUEST['pid'] ) ? absint( $_REQUEST['pid'] ) : 0;
		return array( $contest, $pid, $round );
	}

	/** Tire un participant au hasard (pondéré par ses participations) et le propose, sans le valider. */
	public static function handle_draw() {
		list( $contest, , $round ) = self::round_request( 'draw' );
		$s       = Concourio_Contest::settings( $contest );
		$winners = Concourio_Contest::winners( $contest );
		foreach ( $winners as $w ) {
			if ( $w['round'] === $round && 'pending' === $w['status'] ) {
				self::back( $contest, 'pending' );
			}
		}
		// Cases cochées au moment du tirage (jeton vérifié dans round_request()).
		$filters = array(
			'sites'  => ! empty( $_POST['exclude_sites'] ), // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'abroad' => ! empty( $_POST['exclude_abroad'] ) && ! empty( $s['geo_limit'] ), // phpcs:ignore WordPress.Security.NonceVerification.Missing
		);
		$pool    = self::draw_pool( $contest, $s, $round, $winners, $filters );
		if ( ! $pool ) {
			self::back( $contest, 'empty' );
		}
		$total  = array_sum( $pool );
		$ticket = random_int( 1, $total );
		foreach ( $pool as $pid => $pts ) {
			$ticket -= $pts;
			if ( $ticket <= 0 ) {
				$winners[] = array(
					'pid'    => $pid,
					'round'  => $round,
					'at'     => time(),
					'status'  => 'pending',
					'pts'     => $pts,
					'total'   => $total,
					'filters' => $filters,
				);
				break;
			}
		}
		self::save_winners( $contest, $winners );
		self::back( $contest, 'proposed' );
	}

	public static function handle_accept() {
		list( $contest, $pid, $round ) = self::round_request( 'accept' );
		$winners = Concourio_Contest::winners( $contest );
		$found   = false;
		foreach ( $winners as $i => $w ) {
			if ( (int) $w['pid'] === $pid && $w['round'] === $round && 'pending' === $w['status'] ) {
				$winners[ $i ]['status'] = 'accepted';
				$winners[ $i ]['at']     = time();
				$found                   = true;
			}
		}
		if ( ! $found ) {
			self::back( $contest, 'badround' );
		}
		self::save_winners( $contest, $winners );
		do_action( 'concourio_winner_accepted', $contest, $pid, $round );
		do_action( 'concourio_winners_drawn', $contest, $round, Concourio_Contest::accepted_winners( $contest ) );
		self::back( $contest, 'accepted' );
	}

	/** Refuser une proposition ou retirer un gagnant : il ne sera plus proposé pour ce tirage. */
	private static function drop( $action, $msg ) {
		list( $contest, $pid, $round ) = self::round_request( $action );
		$winners = array_filter(
			Concourio_Contest::winners( $contest ),
			function ( $w ) use ( $pid, $round ) {
				return ! ( (int) $w['pid'] === $pid && $w['round'] === $round );
			}
		);
		self::save_winners( $contest, $winners );
		self::exclude( $contest, $pid, $round );
		self::back( $contest, $msg );
	}

	public static function handle_refuse() {
		self::drop( 'refuse', 'refused' );
	}

	public static function handle_unwin() {
		self::drop( 'unwin', 'unwin' );
	}

	/** Gagnant choisi par l'organisateur : validé directement. */
	public static function handle_pick() {
		list( $contest, , $round ) = self::round_request( 'pick' );
		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- jeton vérifié dans round_request().
		$p     = $email ? Concourio_Participants::by_email( $contest, $email ) : null;
		if ( ! $p ) {
			self::back( $contest, 'notfound' );
		}
		$winners = Concourio_Contest::winners( $contest );
		foreach ( $winners as $i => $w ) {
			if ( (int) $w['pid'] === (int) $p->id && $w['round'] === $round ) {
				if ( 'accepted' === $w['status'] ) {
					self::back( $contest, 'already' );
				}
				unset( $winners[ $i ] ); // Il était proposé : on le valide comme choix manuel.
			}
		}
		$winners[] = array(
			'pid'    => (int) $p->id,
			'round'  => $round,
			'at'     => time(),
			'status' => 'accepted',
			'manual' => 1,
		);
		self::save_winners( $contest, $winners );

		$excluded = get_post_meta( $contest, '_concourio_excluded', true );
		if ( is_array( $excluded ) ) {
			$excluded = array_values(
				array_filter(
					$excluded,
					function ( $x ) use ( $p, $round ) {
						return ! ( (int) $x['pid'] === (int) $p->id && $x['round'] === $round );
					}
				)
			);
			update_post_meta( $contest, '_concourio_excluded', $excluded );
		}
		do_action( 'concourio_winner_accepted', $contest, (int) $p->id, $round );
		do_action( 'concourio_winners_drawn', $contest, $round, Concourio_Contest::accepted_winners( $contest ) );
		$pool = Concourio_Participants::pool( $contest, $round );
		self::back( $contest, isset( $pool[ (int) $p->id ] ) ? 'picked' : 'picked_ineligible' );
	}

	public static function handle_reset_winners() {
		$contest = isset( $_GET['contest'] ) ? absint( $_GET['contest'] ) : 0;
		check_admin_referer( 'concourio_reset_' . $contest );
		if ( ! self::can_edit( $contest ) ) {
			wp_die( esc_html__( 'Access denied.', 'concourio' ) );
		}
		delete_post_meta( $contest, '_concourio_winners' );
		delete_post_meta( $contest, '_concourio_excluded' );
		self::back( $contest, 'reset' );
	}

	public static function handle_delete_participant() {
		$contest = isset( $_GET['contest'] ) ? absint( $_GET['contest'] ) : 0;
		check_admin_referer( 'concourio_del_' . $contest );
		if ( ! self::can_edit( $contest ) ) {
			wp_die( esc_html__( 'Access denied.', 'concourio' ) );
		}
		$p = Concourio_Participants::get( isset( $_GET['pid'] ) ? absint( $_GET['pid'] ) : 0 );
		if ( $p && (int) $p->contest_id === $contest ) {
			Concourio_Participants::delete( $p->id );
		}
		self::back( $contest, 'deleted' );
	}

	private static function csv_cell( $v ) {
		$v = (string) $v;
		// Évite l'injection de formules dans Excel.
		return ( '' !== $v && in_array( $v[0], array( '=', '+', '-', '@' ), true ) ) ? "'" . $v : $v;
	}

	public static function handle_export() {
		$contest = isset( $_GET['contest'] ) ? absint( $_GET['contest'] ) : 0;
		check_admin_referer( 'concourio_export_' . $contest );
		if ( ! self::can_edit( $contest ) ) {
			wp_die( esc_html__( 'Access denied.', 'concourio' ) );
		}
		global $wpdb;
		$actions = Concourio_Contest::actions( $contest );
		$days    = Concourio_Contest::is_calendar( $contest ) ? Concourio_Contest::calendar_days( $contest ) : array();
		$pool    = Concourio_Contest::is_calendar( $contest ) ? array() : Concourio_Participants::pool( $contest, 'main' );
		$win     = array();
		foreach ( Concourio_Contest::winners( $contest ) as $w ) {
			$label                    = 'main' !== $w['round'] ? $w['round'] : __( 'yes', 'concourio' );
			$win[ (int) $w['pid'] ][] = 'pending' === $w['status'] ? $label . ' ' . __( '(suggested, not accepted)', 'concourio' ) : $label;
		}

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( _x( 'giveaway', 'export file name', 'concourio' ) ) . '-' . $contest . '-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite

		$head = array( 'ID', __( 'First name', 'concourio' ), __( 'Last name', 'concourio' ), __( 'E-mail', 'concourio' ), __( 'Entries', 'concourio' ), __( 'Guessed country', 'concourio' ), __( 'Origin', 'concourio' ), __( 'E-mail confirmed', 'concourio' ), __( 'Newsletter', 'concourio' ), __( 'Eligible', 'concourio' ), __( 'Winner', 'concourio' ), __( 'Referred by (ID)', 'concourio' ), __( 'Friends referred', 'concourio' ), __( 'Signed up', 'concourio' ) );
		$yes  = __( 'yes', 'concourio' );
		$no   = __( 'no', 'concourio' );
		foreach ( $days as $d ) {
			/* translators: %d: day number. */
			$head[] = sprintf( __( 'Day %d', 'concourio' ), $d['n'] );
		}
		foreach ( $actions as $a ) {
			$head[] = $a['title'];
		}
		fputcsv( $out, $head, ';', '"', '' );

		$offset = 0;
		do {
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE contest_id = %d ORDER BY id LIMIT 500 OFFSET %d', Concourio_Participants::table(), $contest, $offset ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
			if ( ! $rows ) {
				break;
			}
			$ids     = array_map( 'intval', wp_list_pluck( $rows, 'id' ) );
			$in      = implode( ',', array_fill( 0, count( $ids ), '%d' ) ); // Un %d par participant.
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $in ne contient que des %d.
			$entries = $wpdb->get_results( $wpdb->prepare( "SELECT participant_id, action_id, points, value FROM %i WHERE participant_id IN ($in)", array_merge( array( Concourio_Participants::etable() ), $ids ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
			$by      = array();
			foreach ( $entries as $e ) {
				$by[ $e->participant_id ][ $e->action_id ] = $e;
			}
			foreach ( $rows as $r ) {
				$mine    = isset( $by[ $r->id ] ) ? $by[ $r->id ] : array();
				$pts     = 0;
				$friends = 0;
				foreach ( $mine as $aid => $e ) {
					$pts += (int) $e->points;
					if ( 0 === strpos( $aid, 'refer:' ) ) {
						++$friends;
					}
				}
				$eligible = $days ? ( Concourio_Participants::is_eligible( $contest, $r ) ? $yes : $no ) : ( isset( $pool[ (int) $r->id ] ) ? $yes : $no );
				$country  = $r->country ? Concourio_Geo::name( $r->country ) . ( false === Concourio_Geo::in_zone( $contest, $r->country ) ? ' ' . __( '(outside area)', 'concourio' ) : '' ) : '';
				$line     = array( $r->id, $r->first_name, $r->last_name, $r->email, $pts, $country, Concourio_Participants::origin_label( $r->origin ) . ( Concourio_Participants::origin_flagged( $r->origin ) ? ' ' . __( '(giveaway site)', 'concourio' ) : '' ), $r->confirmed ? $yes : $no, $r->newsletter ? $yes : $no, $eligible, isset( $win[ (int) $r->id ] ) ? implode( ', ', $win[ (int) $r->id ] ) : '', $r->referred_by ? $r->referred_by : '', $friends, Concourio_I18n::short_datetime( strtotime( $r->created_at . ' UTC' ) ) );
				foreach ( $days as $d ) {
					$line[] = isset( $mine[ '_day:' . $d['date'] ] ) ? $yes : '';
				}
				foreach ( $actions as $a ) {
					if ( ! isset( $mine[ $a['id'] ] ) ) {
						$line[] = '';
						continue;
					}
					$kind = Concourio_Actions::kind( $a['type'] );
					$v    = $mine[ $a['id'] ]->value;
					if ( 'poll' === $kind ) {
						$opts = Concourio_Actions::options( $a );
						$txt  = array();
						foreach ( (array) json_decode( $v, true ) as $i ) {
							if ( isset( $opts[ $i ] ) ) {
								$txt[] = $opts[ $i ];
							}
						}
						$line[] = implode( ' | ', $txt );
					} elseif ( 'question' === $kind ) {
						$line[] = $v;
					} else {
						$line[] = $yes;
					}
				}
				fputcsv( $out, array_map( array( __CLASS__, 'csv_cell' ), $line ), ';', '"', '' );
			}
			$offset += 500;
		} while ( count( $rows ) === 500 );

		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	public static function handle_test_newsletter() {
		check_admin_referer( 'concourio_test_newsletter' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Access denied.', 'concourio' ) );
		}
		$provider = isset( $_GET['provider'] ) ? sanitize_key( $_GET['provider'] ) : 'brevo';
		$lists    = Concourio_Newsletter::lists( $provider, true );
		$args     = array(
			'concourio_test'    => $provider,
			'concourio_test_ok' => $lists ? 1 : 0,
			'concourio_test_n'  => count( $lists ),
		);
		wp_safe_redirect( self::admin_url( 'concourio-settings', $args ) );
		exit;
	}

	public static function handle_geo_download() {
		check_admin_referer( 'concourio_geo_download' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Access denied.', 'concourio' ) );
		}
		if ( ! empty( $_GET['delete'] ) ) {
			Concourio_Geo::delete_db();
			$msg = 'geo_deleted';
		} else {
			$msg = true === Concourio_Geo::download() ? 'geo_ok' : 'geo_error';
		}
		wp_safe_redirect( self::admin_url( 'concourio-settings', array( 'concourio_msg' => $msg ) ) . '#mdc-geo-settings' );
		exit;
	}

	/** Réglages : source de géolocalisation et base locale des pays. */
	private static function geo_settings() {
		$info = Concourio_Geo::db_info();
		$link = wp_nonce_url( admin_url( 'admin-post.php?action=concourio_geo_download' ), 'concourio_geo_download' );
		echo '<h2 id="mdc-geo-settings">' . esc_html__( 'Geolocation (giveaways restricted to certain countries)', 'concourio' ) . '</h2>';
		echo '<table class="form-table"><tr><th>' . esc_html__( 'Source used', 'concourio' ) . '</th><td>';
		$src = Concourio_Geo::source_label();
		if ( 'Cloudflare' === $src ) {
			echo '<p><strong>Cloudflare</strong>: ' . esc_html__( 'your site runs through Cloudflare, which gives the country of each visitor. Nothing else to do.', 'concourio' ) . '</p>';
		} elseif ( $src && ! $info['ok'] ) {
			echo '<p><strong>' . esc_html( ucfirst( $src ) ) . '</strong>: ' . esc_html__( 'your server gives the country of each visitor.', 'concourio' ) . '</p>';
		} elseif ( $info['ok'] ) {
			/* translators: 1: database version (YYYY-MM), 2: update date. */
			echo '<p><strong>' . esc_html__( 'Local DB-IP database', 'concourio' ) . '</strong>, ' . esc_html( sprintf( __( 'version %1$s, updated on %2$s. It updates itself every month.', 'concourio' ), $info['date'], wp_date( get_option( 'date_format' ), $info['updated'] ) ) ) . '</p>';
		} else {
			echo '<p class="mdc-warn">' . esc_html__( 'No source yet: the participants’ country will remain unknown and no warning will be shown.', 'concourio' ) . '</p>';
		}
		$ip = Concourio_Fraud::ip();
		$me = Concourio_Geo::country();
		/* translators: %s: IP address. */
		echo '<p class="description">' . esc_html__( 'Your current connection:', 'concourio' ) . ' ' . ( $me ? esc_html( Concourio_Geo::name( $me ) ) : esc_html__( 'unknown country', 'concourio' ) ) . ( $ip && ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ? ' ' . esc_html( sprintf( __( '(local or private IP address: %s)', 'concourio' ), $ip ) ) : '' ) . '.</p>';
		echo '</td></tr><tr><th>' . esc_html__( 'Country database', 'concourio' ) . '</th><td>';
		if ( $info['ok'] ) {
			echo '<p><a class="button" href="' . esc_url( $link ) . '">' . esc_html__( 'Update now', 'concourio' ) . '</a> <a class="button-link mdc-danger" href="' . esc_url( add_query_arg( 'delete', 1, $link ) ) . '">' . esc_html__( 'Delete the database', 'concourio' ) . '</a></p>';
		} else {
			echo '<p><a class="button button-primary" href="' . esc_url( $link ) . '">' . esc_html__( 'Download the country database', 'concourio' ) . '</a></p>';
		}
		if ( $info['error'] ) {
			echo '<p class="mdc-warn">' . esc_html__( 'Last error:', 'concourio' ) . ' ' . esc_html( $info['error'] ) . '</p>';
		}
		/* translators: 1: DB-IP link, 2: folder. */
		echo wp_kses( '<p class="description">' . sprintf( esc_html__( 'Free “IP to Country Lite” database by %1$s (CC BY 4.0 licence), a few megabytes, stored in %2$s. Lookups happen on your server: visitors’ IP addresses are sent to no one. Not needed if your site runs through Cloudflare, except for connections that bypass it.', 'concourio' ), '<a href="https://db-ip.com" target="_blank" rel="noopener">DB-IP.com</a>', '<code>wp-content/uploads/concourio/</code>' ) . '</p>', self::allowed_html() );
		echo '</td></tr></table>';
	}

	public static function notices() {
		$screen = get_current_screen();
		$msg = self::view_param( 'concourio_msg', 'key', '' );
		if ( ! $screen || CONCOURIO_CPT !== $screen->post_type || '' === $msg ) {
			return;
		}
		$n    = self::view_param( 'n' );
		$text = array(
			'proposed'          => __( 'A participant has been drawn: accept or refuse them.', 'concourio' ),
			'pending'           => __( 'A suggestion is already waiting for your decision for this draw.', 'concourio' ),
			'empty'             => __( 'No more eligible participants to suggest for this draw.', 'concourio' ),
			'accepted'          => __( 'Winner accepted.', 'concourio' ),
			'refused'           => __( 'Suggestion refused. You can suggest another winner.', 'concourio' ),
			'picked'            => __( 'Winner chosen and accepted.', 'concourio' ),
			'picked_ineligible' => __( 'Winner chosen and accepted. Warning: this participant did not meet all the draw conditions (required actions, confirmed e-mail or box of the day).', 'concourio' ),
			'notfound'          => __( 'No participant in this giveaway with this e-mail address.', 'concourio' ),
			'already'           => __( 'This participant is already a winner of this draw.', 'concourio' ),
			'unwin'             => __( 'Winner removed. You can run a new draw.', 'concourio' ),
			'reset'             => __( 'All winners have been cleared.', 'concourio' ),
			'deleted'           => __( 'Participant deleted.', 'concourio' ),
			'badround'          => __( 'Unknown draw.', 'concourio' ),
			'geo_ok'            => __( 'Country database downloaded.', 'concourio' ),
			'geo_error'         => __( 'Downloading the country database failed (details in the Geolocation section).', 'concourio' ),
			'geo_deleted'       => __( 'Country database deleted.', 'concourio' ),
		);
		if ( isset( $text[ $msg ] ) ) {
			$type = in_array( $msg, array( 'badround', 'pending', 'empty', 'notfound', 'already', 'picked_ineligible', 'geo_error' ), true ) ? 'warning' : ( 'proposed' === $msg ? 'info' : 'success' );
			echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( $text[ $msg ] ) . '</p></div>';
		}
	}

	/* ------------------------------------------------------------ Réglages */

	public static function register_settings() {
		register_setting(
			'concourio_settings',
			Concourio_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'Concourio_Settings', 'sanitize' ),
			)
		);
	}

	/** Saved key shown as dots and its last 5 characters, never in full. */
	private static function mask_key( $key ) {
		$key = (string) $key;
		return str_repeat( '•', 8 ) . ( strlen( $key ) > 12 ? substr( $key, -5 ) : '' );
	}

	public static function handle_clear_log() {
		check_admin_referer( 'concourio_clear_log' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Access denied.', 'concourio' ) );
		}
		delete_option( 'concourio_newsletter_log' );
		wp_safe_redirect( add_query_arg( array( 'post_type' => CONCOURIO_CPT, 'page' => 'concourio-settings' ), admin_url( 'edit.php' ) ) );
		exit;
	}

	private static function key_field( $provider, $label, $help ) {
		$const   = Concourio_Newsletter::key_constant( $provider );
		$saved   = Concourio_Settings::get( $provider . '_key' );
		$name    = Concourio_Settings::OPTION . '[' . $provider . '_key]';
		echo '<tr><th><label for="mdc-' . esc_attr( $provider ) . '-key">' . esc_html( $label ) . '</label></th><td>';
		if ( $const ) {
			/* translators: 1: wp-config.php, 2: constant name. */
			echo wp_kses( '<p>' . sprintf( esc_html__( 'Key defined in %1$s (%2$s).', 'concourio' ), '<code>wp-config.php</code>', '<code>' . esc_html( $const ) . '</code>' ) . ' <code class="mdc-key-mask">' . esc_html( self::mask_key( constant( $const ) ) ) . '</code></p>', self::allowed_html() );
		} else {
			if ( $saved ) {
				/* translators: %s: masked key, e.g. ••••••••abcde. */
				echo wp_kses( '<p class="mdc-key-saved">✓ ' . sprintf( esc_html__( 'Key saved: %s', 'concourio' ), '<code class="mdc-key-mask">' . esc_html( self::mask_key( $saved ) ) . '</code>' ) . '</p>', self::allowed_html() );
			}
			echo '<input type="password" autocomplete="new-password" id="mdc-' . esc_attr( $provider ) . '-key" name="' . esc_attr( $name ) . '" value="" class="regular-text" placeholder="' . ( $saved ? esc_attr__( 'Paste a new key to replace it', 'concourio' ) : '' ) . '">';
			if ( $saved ) {
				echo ' <label><input type="checkbox" name="' . esc_attr( Concourio_Settings::OPTION . '[' . $provider . '_key_clear]' ) . '" value="1"> ' . esc_html__( 'Clear the key', 'concourio' ) . '</label>';
			}
		}
		echo '<p class="description">' . wp_kses_post( $help ) . '</p>';
		if ( Concourio_Newsletter::is_configured( $provider ) ) {
			$test = wp_nonce_url( admin_url( 'admin-post.php?action=concourio_test_newsletter&provider=' . $provider ), 'concourio_test_newsletter' );
			echo '<p><a class="button" href="' . esc_url( $test ) . '">' . esc_html__( 'Test the connection', 'concourio' ) . '</a></p>';
		}
		echo '</td></tr>';
	}

	public static function page_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s = Concourio_Settings::all();
		$o = Concourio_Settings::OPTION;
		echo '<div class="wrap mdc-admin"><h1>' . esc_html__( 'General giveaway settings', 'concourio' ) . '</h1>';

		$prov = self::view_param( 'concourio_test', 'key', '' );
		if ( '' !== $prov ) {
			$ok    = (bool) self::view_param( 'concourio_test_ok' );
			$label = isset( Concourio_Newsletter::providers()[ $prov ] ) ? Concourio_Newsletter::providers()[ $prov ] : $prov;
			if ( $ok ) {
				/* translators: 1: service name, 2: number of lists. */
				echo '<div class="notice notice-success"><p>' . esc_html( sprintf( __( 'Connected to %1$s: %2$d list(s) found.', 'concourio' ), $label, self::view_param( 'concourio_test_n' ) ) ) . '</p></div>';
			} else {
				/* translators: %s: service name. */
				echo '<div class="notice notice-error"><p>' . esc_html( sprintf( __( 'Cannot connect to %s, or no lists. See the log at the bottom of the page.', 'concourio' ), $label ) ) . '</p></div>';
			}
		}

		echo '<form method="post" action="options.php">';
		settings_fields( 'concourio_settings' );
		?>
		<h2><?php esc_html_e( 'Appearance', 'concourio' ); ?></h2>
		<table class="form-table">
			<tr><th><label for="mdc-accent"><?php esc_html_e( 'Main color', 'concourio' ); ?></label></th>
			<td><input type="color" id="mdc-accent" name="<?php echo esc_attr( $o ); ?>[accent_color]" value="<?php echo esc_attr( $s['accent_color'] ); ?>">
			<p class="description"><?php esc_html_e( 'Buttons and highlighted elements of the widget. Everything else uses the theme’s font and colors.', 'concourio' ); ?></p></td></tr>
		</table>

		<h2><?php esc_html_e( 'Organizer', 'concourio' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Used in the rules, with the tags {organizer}, {address}, {company_id} and {contact_email}.', 'concourio' ); ?></p>
		<table class="form-table">
			<tr><th><label for="mdc-org-name"><?php esc_html_e( 'Name', 'concourio' ); ?></label></th>
			<td><input type="text" id="mdc-org-name" name="<?php echo esc_attr( $o ); ?>[org_name]" value="<?php echo esc_attr( $s['org_name'] ); ?>" class="regular-text" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"></td></tr>
			<tr><th><label for="mdc-org-id"><?php esc_html_e( 'Legal status and company number', 'concourio' ); ?></label></th>
			<td><input type="text" id="mdc-org-id" name="<?php echo esc_attr( $o ); ?>[org_id]" value="<?php echo esc_attr( $s['org_id'] ); ?>" class="large-text" placeholder="<?php esc_attr_e( 'Ltd, company number …', 'concourio' ); ?>">
			<p class="description"><?php esc_html_e( 'For an individual or a non-profit, enter for example “non-profit association”, or leave the sentence to adapt in the rules.', 'concourio' ); ?></p></td></tr>
			<tr><th><label for="mdc-org-address"><?php esc_html_e( 'Address', 'concourio' ); ?></label></th>
			<td><input type="text" id="mdc-org-address" name="<?php echo esc_attr( $o ); ?>[org_address]" value="<?php echo esc_attr( $s['org_address'] ); ?>" class="large-text"></td></tr>
			<tr><th><label for="mdc-org-email"><?php esc_html_e( 'Contact e-mail', 'concourio' ); ?></label></th>
			<td><input type="email" id="mdc-org-email" name="<?php echo esc_attr( $o ); ?>[org_email]" value="<?php echo esc_attr( $s['org_email'] ); ?>" class="regular-text">
			<p class="description"><?php esc_html_e( 'For complaints and personal data requests.', 'concourio' ); ?></p></td></tr>
		</table>

		<h2><?php esc_html_e( 'Winners', 'concourio' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Used in the rules, with the tags {reply_delay} and {politeness} (already included in the rules template). Changes apply at once to every giveaway whose rules use these tags.', 'concourio' ); ?></p>
		<table class="form-table">
			<tr><th><label for="mdc-reply-delay"><?php esc_html_e( 'Time to reply', 'concourio' ); ?></label></th>
			<td><input type="number" min="1" max="365" id="mdc-reply-delay" name="<?php echo esc_attr( $o ); ?>[reply_delay]" value="<?php echo esc_attr( $s['reply_delay'] ); ?>" class="small-text">
				<select name="<?php echo esc_attr( $o ); ?>[reply_unit]" aria-label="<?php esc_attr_e( 'Unit', 'concourio' ); ?>">
					<option value="days" <?php selected( $s['reply_unit'], 'days' ); ?>><?php esc_html_e( 'days', 'concourio' ); ?></option>
					<option value="hours" <?php selected( $s['reply_unit'], 'hours' ); ?>><?php esc_html_e( 'hours', 'concourio' ); ?></option>
				</select>
			<p class="description"><?php esc_html_e( 'Time the winner has to reply to the e-mail announcing their win and give their postal address. After that, another participant is drawn. A few days is common; avoid less than 48 hours, as many people do not check their e-mail every day.', 'concourio' ); ?></p></td></tr>
			<tr><th><?php esc_html_e( 'Politeness clause', 'concourio' ); ?></th>
			<td><label><input type="checkbox" name="<?php echo esc_attr( $o ); ?>[politeness]" value="1" <?php checked( $s['politeness'] ); ?>> <?php esc_html_e( 'Require a hello and a thank you in the winner’s reply', 'concourio' ); ?></label>
			<p class="description"><?php esc_html_e( 'Some participants enter dozens of giveaways a day and reply with nothing but their address, sometimes copied and pasted. With this option, the rules state that the winner’s reply must include a greeting and a word of thanks, otherwise the prize goes to another participant. It rewards those who are genuinely happy to win, and reminds everyone that a giveaway takes time (and often money) to organize. The criterion is simple and easy to check: there is a hello and a thank you, or there is not. You do not have to judge the tone.', 'concourio' ); ?></p>
			<p class="description"><?php esc_html_e( 'Tip: in your e-mail to the winner, add a link to the rules and ask them to reply “as set out in the rules”.', 'concourio' ); ?></p></td></tr>
		</table>

		<h2>Brevo</h2>
		<table class="form-table">
			<?php self::key_field( 'brevo', __( 'API key', 'concourio' ), esc_html__( 'Brevo → Settings → SMTP & API → API keys. You can also define it in wp-config.php:', 'concourio' ) . ' <code>define( \'CONCOURIO_BREVO_API_KEY\', \'…\' );</code>' ); ?>
			<tr><th><?php esc_html_e( 'Attributes', 'concourio' ); ?></th><td>
				<label><?php esc_html_e( 'First name', 'concourio' ); ?> <input type="text" name="<?php echo esc_attr( $o ); ?>[brevo_attr_first]" value="<?php echo esc_attr( $s['brevo_attr_first'] ); ?>" class="small-text mdc-attr"></label>
				<label><?php esc_html_e( 'Last name', 'concourio' ); ?> <input type="text" name="<?php echo esc_attr( $o ); ?>[brevo_attr_last]" value="<?php echo esc_attr( $s['brevo_attr_last'] ); ?>" class="small-text mdc-attr"></label>
				<p class="description"><?php esc_html_e( 'Names of the contact attributes in Brevo (FIRSTNAME / LASTNAME, or PRENOM / NOM on a French account). Empty = not sent.', 'concourio' ); ?></p>
			</td></tr>
			<tr><th><label for="mdc-doi"><?php esc_html_e( 'Double opt-in template', 'concourio' ); ?></label></th>
			<td><input type="number" min="0" id="mdc-doi" name="<?php echo esc_attr( $o ); ?>[brevo_doi_template]" value="<?php echo esc_attr( $s['brevo_doi_template'] ); ?>" class="small-text">
			<p class="description"><?php /* translators: %s: Brevo link tag. */ printf( esc_html__( 'ID of the Brevo template used by default when a newsletter action uses double opt-in. The template must contain the %s link.', 'concourio' ), '<code>{{ doubleoptin }}</code>' ); ?></p></td></tr>
		</table>

		<h2>Mailchimp</h2>
		<table class="form-table">
			<?php self::key_field( 'mailchimp', __( 'API key', 'concourio' ), esc_html__( 'Mailchimp → Profile → Extras → API keys. The key ends with the data center (-us21…). Or in wp-config.php:', 'concourio' ) . ' <code>define( \'CONCOURIO_MAILCHIMP_API_KEY\', \'…\' );</code>' ); ?>
			<tr><th><?php esc_html_e( 'Merge fields', 'concourio' ); ?></th><td>
				<label><?php esc_html_e( 'First name', 'concourio' ); ?> <input type="text" name="<?php echo esc_attr( $o ); ?>[mailchimp_attr_first]" value="<?php echo esc_attr( $s['mailchimp_attr_first'] ); ?>" class="small-text mdc-attr"></label>
				<label><?php esc_html_e( 'Last name', 'concourio' ); ?> <input type="text" name="<?php echo esc_attr( $o ); ?>[mailchimp_attr_last]" value="<?php echo esc_attr( $s['mailchimp_attr_last'] ); ?>" class="small-text mdc-attr"></label>
				<p class="description"><?php esc_html_e( 'FNAME / LNAME by default. With double opt-in, Mailchimp sends the audience’s confirmation e-mail.', 'concourio' ); ?></p>
			</td></tr>
		</table>

		<h2><?php esc_html_e( 'Anti-cheating', 'concourio' ); ?></h2>
		<table class="form-table">
			<tr><th><label for="mdc-ip"><?php esc_html_e( 'Sign-ups per connection', 'concourio' ); ?></label></th>
			<td><input type="number" min="0" id="mdc-ip" name="<?php echo esc_attr( $o ); ?>[ip_limit]" value="<?php echo esc_attr( $s['ip_limit'] ); ?>" class="small-text"> <?php esc_html_e( 'per hour and per giveaway (0 = no limit)', 'concourio' ); ?>
			<p class="description"><?php esc_html_e( 'IP addresses are never stored in clear text.', 'concourio' ); ?></p></td></tr>
			<tr><th><?php esc_html_e( 'Disposable e-mails', 'concourio' ); ?></th>
			<td><label><input type="checkbox" name="<?php echo esc_attr( $o ); ?>[block_disposable]" value="1" <?php checked( $s['block_disposable'] ); ?>> <?php esc_html_e( 'Refuse temporary addresses (Yopmail, Mailinator, 10 Minute Mail…)', 'concourio' ); ?></label></td></tr>
			<tr><th><label for="mdc-flags"><?php esc_html_e( 'Giveaway sites', 'concourio' ); ?></label></th>
			<td><input type="text" id="mdc-flags" name="<?php echo esc_attr( $o ); ?>[origin_flags]" value="<?php echo esc_attr( $s['origin_flags'] ); ?>" class="regular-text">
			<p class="description"><?php esc_html_e( 'Words that identify giveaway listing sites in the participants’ origin, separated by commas (e.g. concours, reflexemedia). Matching origins are shown in red in the list of participants. This is only information: every participant still takes part in the draw.', 'concourio' ); ?></p></td></tr>
		</table>

		<h2><?php esc_html_e( 'Personal data', 'concourio' ); ?></h2>
		<table class="form-table">
			<tr><th><label for="mdc-ret"><?php esc_html_e( 'Retention', 'concourio' ); ?></label></th>
			<td><input type="number" min="0" id="mdc-ret" name="<?php echo esc_attr( $o ); ?>[retention_months]" value="<?php echo esc_attr( $s['retention_months'] ); ?>" class="small-text"> <?php esc_html_e( 'months after the end of the giveaway (0 = keep)', 'concourio' ); ?>
			<p class="description"><?php esc_html_e( 'Participants are then deleted automatically. Newsletter subscribers stay in Brevo or Mailchimp.', 'concourio' ); ?></p></td></tr>
			<tr><th><?php esc_html_e( 'Uninstall', 'concourio' ); ?></th>
			<td><label><input type="checkbox" name="<?php echo esc_attr( $o ); ?>[delete_on_uninstall]" value="1" <?php checked( $s['delete_on_uninstall'] ); ?>> <?php esc_html_e( 'Delete giveaways, participants and settings when the plugin is deleted', 'concourio' ); ?></label></td></tr>
		</table>
		<?php
		submit_button();
		echo '</form>';

		self::geo_settings();

		$log = get_option( 'concourio_newsletter_log', array() );
		if ( $log ) {
			echo '<h2>' . esc_html__( 'Newsletter error log', 'concourio' ) . '</h2><table class="widefat striped"><tbody>';
			foreach ( $log as $l ) {
				echo '<tr><td>' . esc_html( Concourio_I18n::short_datetime( $l['t'] ) ) . '</td><td>' . esc_html( $l['p'] ) . '</td><td>' . esc_html( $l['m'] ) . '</td></tr>';
			}
			echo '</tbody></table>';
			$clear = wp_nonce_url( admin_url( 'admin-post.php?action=concourio_clear_log' ), 'concourio_clear_log' );
			echo '<p><a class="button" href="' . esc_url( $clear ) . '">' . esc_html__( 'Clear the log', 'concourio' ) . '</a></p>';
		}
		echo '</div>';
	}
}
