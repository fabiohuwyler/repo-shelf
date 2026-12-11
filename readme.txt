=== Repo Shelf ===
Contributors: fabiohuwyler
Tags: github, repositories, portfolio, block, developer
Requires at least: 6.4
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show GitHub repositories as native blocks that follow your theme. No iframes, no external scripts, no tracking.

== Description ==

Repo Shelf adds a "GitHub Repositories" block that shows repository cards rendered as plain HTML on your own server, so they pick up your theme's fonts, heading styles, link colors and spacing.

* **Two modes:** all public repositories of a user or organization, or a hand-picked list in your own order.
* **Follows your design:** borders and tints are derived from the current text color, so cards fit light and dark color schemes automatically. Color, typography, spacing and border controls work like any core block.
* **Three styles:** Outlined, Filled and Plain list.
* **Choose what to show:** description, topics, language, stars, forks, last update and website link.
* **Fast and resilient:** responses are cached on your server. If GitHub is unreachable, the last good data is shown.
* **Visitors' browsers never contact GitHub:** no iframes, no third-party scripts, no cookies.
* **Classic themes:** use the shortcode `[repo_shelf user="octocat" limit="6"]` or `[repo_shelf repos="WordPress/gutenberg, octocat/Hello-World"]`.

= Shortcode options =

`user`, `repos`, `limit` (default 6), `sort` (updated, stars, name), `columns` (1–6), `forks`, `archived`, `description`, `topics`, `language`, `stars`, `forks_count`, `updated`, `owner` (yes/no), `heading_level` (2–6), `style` (outlined, filled, plain).

= Developer filters =

* `repo_shelf_repo` – change a repository's data before rendering.
* `repo_shelf_card_html` – change a card's markup.
* `repo_shelf_language_colors` – change or remove the language color dots.

== External services ==

This plugin connects to the GitHub REST API (api.github.com), operated by GitHub, Inc., to fetch public information about the repositories you choose to display (name, description, language, star and fork counts, topics, license and dates).

Requests are made from your web server, only when a page containing the block or shortcode is rendered and the cache has expired, or when you preview the block in the editor. The request contains the user, organization or repository names you entered and your site's address in the User-Agent header. If you add a GitHub access token, it is sent with these requests for authentication. No data about your visitors is sent.

* GitHub Terms of Service: https://docs.github.com/en/site-policy/github-terms/github-terms-of-service
* GitHub Privacy Statement: https://docs.github.com/en/site-policy/privacy-policies/github-general-privacy-statement

== Installation ==

1. Upload the plugin and activate it.
2. Add the "GitHub Repositories" block to a page and enter a user name or repositories.
3. Optional: under Settings → Repo Shelf, add a fine-grained GitHub token with read-only access to public repositories to raise the rate limit from 60 to 5,000 requests per hour.

== Frequently Asked Questions ==

= Do I need a GitHub token? =

No. Responses are cached (60 minutes by default), so the anonymous limit of 60 requests per hour is enough for most sites. Add a token if you show many separate repositories or use a short cache time.

= Can it show private repositories? =

No. Repo Shelf is meant for public repositories only.

= Where should I store the token? =

Preferably in wp-config.php: `define( 'REPO_SHELF_GITHUB_TOKEN', 'github_pat_…' );`. It then never touches the database.

== Changelog ==

= 0.1.0 =
* First release.
