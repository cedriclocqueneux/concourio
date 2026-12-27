<?php
/**
 * Plugin Name:       Concourio
 * Plugin URI:        https://github.com/cedriclocqueneux/concourio
 * Description:       Giveaways, prize draws and advent calendars on your own site: bonus actions (social networks, referrals, questions, polls), newsletter sign-up (Brevo, Mailchimp), manual draw, rules template, country warning. Can take over old RafflePress giveaway shortcodes.
 * Version:           2.0.3
 * Author:            Maison et Domotique
 * Author URI:        https://www.maison-et-domotique.com/
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Text Domain:       concourio
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */

defined( 'ABSPATH' ) || exit;

define( 'CONCOURIO_VERSION', '2.0.3' );
define( 'CONCOURIO_FILE', __FILE__ );
define( 'CONCOURIO_DIR', plugin_dir_path( __FILE__ ) );
define( 'CONCOURIO_URL', plugin_dir_url( __FILE__ ) );
define( 'CONCOURIO_CPT', 'concourio' );

require_once CONCOURIO_DIR . 'includes/class-concourio-i18n.php';
require_once CONCOURIO_DIR . 'includes/class-concourio-settings.php';
require_once CONCOURIO_DIR . 'includes/class-concourio-install.php';
require_once CONCOURIO_DIR . 'includes/class-concourio-migrate.php';
require_once CONCOURIO_DIR . 'includes/class-concourio-actions.php';
require_once CONCOURIO_DIR . 'includes/class-concourio-contest.php';
require_once CONCOURIO_DIR . 'includes/class-concourio-rules.php';
require_once CONCOURIO_DIR . 'includes/class-concourio-rafflepress.php';
require_once CONCOURIO_DIR . 'includes/class-concourio-participants.php';
require_once CONCOURIO_DIR . 'includes/class-concourio-fraud.php';
require_once CONCOURIO_DIR . 'includes/class-concourio-geo.php';
require_once CONCOURIO_DIR . 'includes/class-concourio-newsletter.php';
require_once CONCOURIO_DIR . 'includes/class-concourio-mail.php';
require_once CONCOURIO_DIR . 'includes/class-concourio-rest.php';
require_once CONCOURIO_DIR . 'includes/class-concourio-front.php';
require_once CONCOURIO_DIR . 'includes/class-concourio-promo.php';
require_once CONCOURIO_DIR . 'includes/class-concourio-admin.php';

register_activation_hook( __FILE__, array( 'Concourio_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Concourio_Install', 'deactivate' ) );

add_action(
	'plugins_loaded',
	function () {
		Concourio_Install::maybe_upgrade();
		add_action( 'admin_notices', array( 'Concourio_Migrate', 'notice' ) );
		Concourio_Install::init();
		Concourio_Geo::init();
		Concourio_Rest::init();
		Concourio_Front::init();
		Concourio_Promo::init();
		Concourio_RafflePress::init();
		Concourio_Admin::init();
	}
);
