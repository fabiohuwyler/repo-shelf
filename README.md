# Repo Shelf

A WordPress plugin that shows GitHub repositories as native blocks that follow your theme's design. No iframes, no external scripts, no tracking.

- **Two modes:** all public repositories of a user or organization, or a hand-picked list in your own order.
- **Follows your theme:** fonts, heading styles, link colors and spacing come from your theme; borders and tints are derived from the text color, so light and dark schemes just work.
- **Three styles:** Outlined, Filled, Plain list. Plus the usual color, typography, spacing and border controls.
- **Server-side and cached:** data is fetched by your server and cached (60 min default). If GitHub is unreachable, the last good data is shown. Visitors' browsers never contact GitHub.
- **Classic themes:** `[repo_shelf user="octocat" limit="6" sort="stars"]` or `[repo_shelf repos="WordPress/gutenberg, octocat/Hello-World"]`.

## Installation

Download the repository as a ZIP (or a release), upload it under **Plugins → Add New → Upload Plugin**, activate, and add the **GitHub Repositories** block.

No build step: the editor script is plain JavaScript.

## GitHub token (optional)

Without a token, GitHub allows 60 API requests per hour per server, which is usually enough thanks to caching. To raise it to 5,000, create a fine-grained token with read-only access to public repositories and either add it under **Settings → Repo Shelf** or, preferably, in `wp-config.php`:

```php
define( 'REPO_SHELF_GITHUB_TOKEN', 'github_pat_…' );
```

## Filters

- `repo_shelf_repo`: change a repository's data before rendering
- `repo_shelf_card_html`: change a card's markup
- `repo_shelf_language_colors`: change or remove the language color dots

## License

GPL-2.0-or-later
