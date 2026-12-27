# Changelog

All notable changes to Concourio (named MD Concours before 2.0).

## 2.0.3
- CSV export: `fputcsv()` is called with an explicit, empty escape character (PHP 8.4 deprecation notice).
- Uninstall with data removal: giveaways in the trash, auto-drafts and `concourio_*` transients are deleted too.

## 2.0.2
- At most one e-mail (confirmation or resume link) per participant every 10 minutes.
- Late escaping: HTML built by the admin screens is printed through `wp_kses()` with `Concourio_Admin::allowed_html()`, the promotion widget through `Concourio_Promo::allowed_html()`, widget wrappers and the rules template through `wp_kses_post()`.
- Migration: the country database is also moved when `uploads/concourio/` already exists without it.

## 2.0.1
- Admin screens: display parameters (giveaway, search, page, messages) are only read with a valid nonce (`concourio_view`); the giveaway selector on the Participants page only lists giveaways the user can edit.

## 2.0.0
- Renamed **Concourio** (slug `concourio`, text domain `concourio`). Classes `Concourio_*`, constants `CONCOURIO_*`, hooks `concourio_*`, shortcodes `[concourio]` / `[concourio_promo]`, block `concourio/promo`, REST namespace `concourio/v1`, stored data `concourio_*` / `_concourio_*`.
- Automatic migration from MD Concours: tables, giveaways (post type), meta, options, widgets, shortcodes and blocks in the content, geolocation database; MD Concours is deactivated on activation. `MD_CONCOURS_…` / `MDC_…` API key constants still work.
- Widget REST routes only answer for published giveaways (or for users who can edit them).
- (contest, e-mail) index limited to 150 characters of the e-mail (767-byte limit of older MySQL); the schema version is only saved once the tables exist. Database version 4.
- Translations: no more `load_plugin_textdomain()`; `.po`/`.mo` files kept in the repository but not shipped.
- Readme: accurate description of external services and of the country warning.

## 1.8.0
- Optional draw exclusions (giveaway listing sites, connection outside the giveaway countries), set per giveaway and adjustable at draw time. `{exclusions}` rules tag, added to the rules template.

## 1.7.0
- Participant origin recorded at sign-up (first external site, or `utm_source`), shown in an Origin column, in the details, the CSV export and a per-origin table.
- Giveaway listing sites in red, keywords set in Settings → Giveaway sites (`concours, reflexemedia` by default).
- Loyalty signs: other giveaways entered, comments on the site, Brevo subscriber before the giveaway, invited by a participant.
- Database version 3 (new `origin` column, added automatically).

## 1.6.1
- Participants page: style of the "required" tag in the statistics and participant details.
- WordPress.org images (icon, banner, screenshots) in `.wordpress-org/`.

## 1.6.0
- Participants page: statistics per action (participants who did it, percentage, entries earned) and global indicators (confirmed e-mails, newsletter, referrals, average entries).
- Click a participant (name or number of entries) to see everything they did; a summary shows on hover.
- WordPress.org readiness: classes and constants renamed `MD_Concours_*` / `MD_CONCOURS_*`, hooks renamed `md_concours_*` (previously `mdc_*`), all SQL queries prepared (`%i` for table names). Saved data (options, tables, meta) is unchanged.
- `wp-config.php` constants are now `MD_CONCOURS_BREVO_API_KEY` and `MD_CONCOURS_MAILCHIMP_API_KEY`; the old `MDC_…` names still work.

## 1.5.0
- Winners: response deadline (days or hours) and optional politeness clause, shown in the rules with the `{reply_delay}` / `{politeness}` tags (`{delai_reponse}` / `{politesse}` in French).

## 1.4.0
- Promotion card: `md-concours/promo` block, *MD Concours – giveaway promotion* widget and `[md_concours_promo]` shortcode. Banner (home page) and card (sidebar) layouts, live countdown, automatic mode.

## 1.3.x
- 1.3.0: translation ready (English source strings, French translation). Widget, error messages and e-mails follow the language of the page.
- 1.3.1: saved API keys shown masked (last 5 characters); "Clear the log" button.
- 1.3.2 – 1.3.5: new widget design (featured image under the title, chips, stat cards), advent calendar "doors", mobile tweaks.

## 1.2.0
- Country restriction: non-blocking warning for visitors who seem to be abroad, guessed country stored and shown in the admin and CSV export. Country from CDN headers or a local DB-IP Lite database.

## 1.1.0
- Rules shown in a dialog, as a PDF or as a link, with a template and tags.
- RafflePress takeover (shortcode and block).
- Manual draw: suggest, accept or refuse; pick a winner by e-mail.

## 1.0.0
- First release: classic giveaways and advent calendar, 21 bonus actions, Brevo and Mailchimp, anti-cheating, CSV export.
