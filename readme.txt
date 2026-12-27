=== Concourio – Giveaways & Advent Calendars ===
Contributors: cedriclocqueneux
Tags: giveaway, contest, sweepstakes, advent calendar, prize draw
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Giveaways and advent calendars with bonus actions, Brevo/Mailchimp sign-up, a country warning and a fair, controlled prize draw.

== Description ==

Concourio runs giveaways on your own WordPress site, with no account to create. Participants and their entries are stored in your own database. Third-party services are only reached for the features you use: newsletter sign-up (Brevo, Mailchimp), the optional country database (DB-IP), embedded YouTube videos and social share links. See *External services* below.

**Two giveaway types**

* **Classic**: participants sign up, earn extra entries with bonus actions, and one draw takes place at the end.
* **Advent calendar**: one box per day, with one prize and one draw per day.

**21 bonus actions**

Follow or visit on Facebook, Instagram, X, YouTube, TikTok, Pinterest and LinkedIn, share, watch a YouTube video, leave a Trustpilot review, visit a page, answer a question, take a poll, refer friends with a personal link, or sign up to your newsletter. You choose how many entries each action is worth, and which actions are required.

**Fair and controlled draw**

* The draw is weighted: one entry is one ticket.
* The draw suggests a winner, and you accept or refuse them. You can also pick a winner yourself.
* Only accepted winners are shown, and only if you want them to be.

**Everything a real giveaway needs**

* Rules shown in a dialog, as a PDF or as a link, with a ready-to-adapt template whose tags (prize, dates, organizer…) stay up to date.
* Country warning: you list the countries the giveaway is open to. Visitors who seem to connect from elsewhere see a warning, but they are not blocked; the guessed country of each participant is shown in the admin, and you can leave them out of the draw.
* A promotion card (block, widget, shortcode) for your home page or sidebar, with a live countdown and an "Enter now" button.
* Anti-cheating:
  * optional e-mail confirmation and a honeypot field;
  * a limit on sign-ups per connection;
  * disposable e-mail addresses are refused.
* Cache friendly: it works with page caches and CDNs.
* CSV export, poll results, and automatic deletion of participants after a delay you choose (GDPR).
* Old RafflePress giveaways can be taken over without editing your posts.
* Translation ready, with French included. On multilingual sites, the widget and e-mails follow the page language.

== Installation ==

1. Upload the `concourio` folder to `/wp-content/plugins/`, or install the ZIP from *Plugins → Add New → Upload*.
2. Activate the plugin.
3. Go to *Giveaways → Settings* to set the colors, the organizer details used in the rules and, optionally, your Brevo or Mailchimp API key.
4. Create a giveaway in *Giveaways → New giveaway*, then paste its shortcode `[concourio id="…"]` into a post or page.
5. Draw the winners in *Giveaways → Participants*.

== Frequently Asked Questions ==

= Does it work with page caching? =

Yes. The widget loads its data from a small REST API that uses no cookies or nonces, so cached pages keep working.

= How is the country detected? =

From your CDN or server headers (Cloudflare `CF-IPCountry`, CloudFront…). Otherwise, it uses a free local database (DB-IP Lite) that you download from the settings. Lookups happen on your server. The country is only a hint: it is used to warn visitors and never blocks them.

= Is the newsletter sign-up required to enter? =

No. For GDPR reasons, newsletter actions can never be required. They only give extra entries.

= Can I replace my RafflePress giveaways? =

Yes. In the *Embedding* box of a giveaway, choose the RafflePress giveaway it replaces. Posts that contain the old shortcode or block then show the new giveaway, even after RafflePress is deactivated.

== Screenshots ==

1. The giveaway widget: prize, countdown, sign-up form and bonus actions.
2. A participant's view: entries, actions done and the personal referral link.
3. Advent calendar: one box and one prize per day.
4. Promotion banner (home page) and card (sidebar) with a live countdown.
5. Participants page: statistics per action and the manual draw (accept or refuse the suggested winner).
6. Everything a participant did, in one click.

== External services ==

This plugin connects to the following third-party services, only for features you turn on.

**Brevo** – newsletter sign-up. When a participant completes a Brevo newsletter action, their e-mail, first name, last name and the chosen list ID are sent to the Brevo API (api.brevo.com). Your lists are also read from the API to fill the action editor, and, for the winner suggested by the draw only, the date the address was added to Brevo (shown as a loyalty sign). [Terms of use](https://www.brevo.com/legal/termsofuse/), [privacy policy](https://www.brevo.com/legal/privacypolicy/).

**Mailchimp** – newsletter sign-up. When a participant completes a Mailchimp newsletter action, their e-mail, first name, last name and the chosen audience ID are sent to the Mailchimp API. Your audiences are also read from the API to fill the action editor. [Terms](https://mailchimp.com/legal/terms/), [privacy policy](https://mailchimp.com/legal/privacy/).

**DB-IP** – country database. When you click *Download the country database*, and then once a month, the free "IP to Country Lite" file is downloaded from download.db-ip.com. No data about your visitors is sent. [Licence (CC BY 4.0)](https://db-ip.com/db/lite.php).

**YouTube** – when a visitor plays a "Watch a video" action, the video is embedded from youtube-nocookie.com. [Terms](https://www.youtube.com/t/terms), [privacy policy](https://policies.google.com/privacy).

**Social share links** – the share buttons open Facebook, X, LinkedIn or WhatsApp in the visitor's browser with the page address and suggested text. Nothing is sent until the visitor clicks.

== Trademarks ==

RafflePress is a trademark of its owner. Concourio is an independent project: it is not affiliated with, endorsed by or sponsored by RafflePress. The name is only used to describe compatibility with existing RafflePress shortcodes and blocks. Other product names mentioned belong to their respective owners.

== Changelog ==

= 2.0.3 =
* CSV export: no more PHP 8.4 deprecation notice.
* Uninstalling with data removal also deletes giveaways in the trash, auto-drafts and temporary data.

= 2.0.2 =
* At most one e-mail (confirmation or resume link) per participant every 10 minutes, however often the sign-up form is sent.
* HTML built by the admin screens, the promotion widget and the rules dialog is escaped with wp_kses() when printed.

= 2.0.1 =
* Admin screens: display parameters (giveaway, search, page, messages) are only read with a valid nonce, and the giveaway selector only lists giveaways the user can edit.

= 2.0.0 =
* The plugin is renamed Concourio (formerly MD Concours). Giveaways, participants, settings, widgets and shortcodes of MD Concours are taken over automatically; MD Concours is deactivated when Concourio is activated.
* The widget's REST routes only answer for published giveaways.
* Shorter (contest, e-mail) index, for older MySQL setups.
* Translations come from translate.wordpress.org.

= 1.8.0 =
* Optional draw exclusions: participants who came from a giveaway listing site and/or whose connection is outside the giveaway countries. Set per giveaway, adjustable at draw time; the {exclusions} rules tag adds the matching clause.

= 1.7.0 =
* Participant origin: the site visitors came from (or the utm_source of a tracked link) is recorded at sign-up and shown in a new column, in the participant details, in the CSV export and in a per-origin table.
* Giveaway listing sites are highlighted in red (keywords set in Settings, "concours, reflexemedia" by default).
* Loyalty signs: other giveaways entered, comments on the site, newsletter subscriber before the giveaway (Brevo), invited by a participant.

= 1.6.1 =
* Participants page: style of the "required" tag in the statistics and participant details.

= 1.6.0 =
* Participants page: statistics per action (participants who did it, percentage, entries earned) and global indicators.
* Click a participant to see everything they did; a summary shows on hover.
* Code prefixed `MD_Concours_` / `md_concours_` (hooks renamed from `mdc_*`), all SQL queries prepared. Saved data is unchanged.

= 1.5.0 =
* Winners: response deadline (days or hours) and optional politeness clause, with the {reply_delay} and {politeness} tags in the rules.

= 1.4.0 =
* Promotion card (block, widget, shortcode) with live countdown, in banner and card layouts.

= 1.3.0 =
* Translation ready. English source strings, French translation included. Widget and e-mails follow the page language.

= 1.2.0 =
* Country restriction with a non-blocking warning, and the guessed country in the admin.

= 1.1.0 =
* Rules in a dialog, as a PDF or as a link, with a template. RafflePress takeover. Manual draw: suggest, accept or refuse, or pick a winner.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 2.0.0 =
MD Concours is now Concourio. Install Concourio and activate it: your MD Concours data is taken over and MD Concours is deactivated. You can then delete MD Concours.

= 1.5.0 =
New winner settings (response deadline, politeness clause). Re-insert the rules template to use the new tags.
