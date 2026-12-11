<?php
/**
 * Minimal, cached GitHub REST client.
 *
 * @package RepoShelf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Fetches public repository data from api.github.com and caches it.
 *
 * Each response is kept twice: a fresh copy for the configured cache time,
 * and a stale copy for a week that is served if GitHub is unreachable or
 * the rate limit is hit, so a page never breaks because of the API.
 */
class Repo_Shelf_GitHub_Client {

	const API        = 'https://api.github.com';
	const STALE_TTL  = WEEK_IN_SECONDS;
	const MAX_PAGES  = 3; // 3 x 100 repos is plenty for a portfolio.
	const USER_REGEX = '/^[A-Za-z0-9](?:[A-Za-z0-9-]{0,38})$/';
	const REPO_REGEX = '/^[A-Za-z0-9_.-]{1,100}$/';

	/**
	 * All public repos owned by a user or organization.
	 *
	 * @param string $user GitHub login.
	 * @return array|WP_Error List of normalized repos.
	 */
	public static function get_user_repos( $user ) {
		$user = self::clean_user( $user );
		if ( ! $user ) {
			return new WP_Error( 'repo_shelf_bad_user', __( 'Please enter a valid GitHub user or organization name.', 'repo-shelf' ) );
		}

		$all = array();
		for ( $page = 1; $page <= self::MAX_PAGES; $page++ ) {
			$data = self::request(
				'/users/' . rawurlencode( $user ) . '/repos',
				array(
					'type'     => 'owner',
					'sort'     => 'pushed',
					'per_page' => 100,
					'page'     => $page,
				)
			);

			if ( is_wp_error( $data ) ) {
				if ( 1 === $page ) {
					return $data;
				}
				break;
			}

			foreach ( (array) $data as $repo ) {
				$all[] = self::normalize( $repo );
			}

			if ( count( (array) $data ) < 100 ) {
				break;
			}
		}

		return $all;
	}

	/**
	 * A specific list of repos, in the given order.
	 *
	 * @param string[] $full_names "owner/name" strings.
	 * @return array|WP_Error
	 */
	public static function get_repos( array $full_names ) {
		$repos  = array();
		$errors = array();

		foreach ( $full_names as $full_name ) {
			$parts = self::parse_repo( $full_name );
			if ( ! $parts ) {
				/* translators: %s: what the user typed */
				$errors[] = sprintf( __( '"%s" is not a valid repository (use owner/name).', 'repo-shelf' ), $full_name );
				continue;
			}

			$data = self::request( '/repos/' . rawurlencode( $parts[0] ) . '/' . rawurlencode( $parts[1] ) );
			if ( is_wp_error( $data ) ) {
				$errors[] = $parts[0] . '/' . $parts[1] . ': ' . $data->get_error_message();
				continue;
			}

			$repos[] = self::normalize( $data );
		}

		if ( empty( $repos ) && $errors ) {
			return new WP_Error( 'repo_shelf_no_repos', implode( ' ', $errors ) );
		}

		return $repos;
	}

	/**
	 * Accepts "owner/name", "https://github.com/owner/name" or "github.com/owner/name.git".
	 *
	 * @param string $input Raw input.
	 * @return array|false [ owner, name ] or false.
	 */
	public static function parse_repo( $input ) {
		$input = trim( (string) $input );
		$input = preg_replace( '#^(https?://)?(www\.)?github\.com/#i', '', $input );
		$input = preg_replace( '#(\.git)?/?$#', '', $input );
		$parts = explode( '/', $input );

		if ( count( $parts ) < 2 ) {
			return false;
		}

		$owner = self::clean_user( $parts[0] );
		$name  = $parts[1];

		if ( ! $owner || ! preg_match( self::REPO_REGEX, $name ) ) {
			return false;
		}

		return array( $owner, $name );
	}

	/**
	 * Validate a login, also accepting a profile URL or "@name".
	 *
	 * @param string $user Raw input.
	 * @return string Empty if invalid.
	 */
	public static function clean_user( $user ) {
		$user = trim( (string) $user );
		$user = preg_replace( '#^(https?://)?(www\.)?github\.com/#i', '', $user );
		$user = trim( ltrim( $user, '@' ), '/' );

		return preg_match( self::USER_REGEX, $user ) ? $user : '';
	}

	/**
	 * Token from wp-config constant (preferred) or the settings page.
	 *
	 * @return string
	 */
	public static function token() {
		if ( defined( 'REPO_SHELF_GITHUB_TOKEN' ) && REPO_SHELF_GITHUB_TOKEN ) {
			return (string) REPO_SHELF_GITHUB_TOKEN;
		}
		return (string) get_option( 'repo_shelf_token', '' );
	}

	/**
	 * Cache lifetime in seconds.
	 *
	 * @return int
	 */
	public static function cache_ttl() {
		$minutes = (int) get_option( 'repo_shelf_cache_minutes', 60 );
		return max( 5, $minutes ) * MINUTE_IN_SECONDS;
	}

	/**
	 * Bumping this number invalidates every cached response at once.
	 *
	 * @return int
	 */
	public static function cache_version() {
		return (int) get_option( 'repo_shelf_cache_version', 1 );
	}

	/**
	 * Invalidate all cached responses.
	 */
	public static function flush_cache() {
		update_option( 'repo_shelf_cache_version', self::cache_version() + 1, false );
	}

	/**
	 * Cached GET request.
	 *
	 * @param string $path  API path.
	 * @param array  $query Query args.
	 * @return array|WP_Error Decoded JSON.
	 */
	private static function request( $path, array $query = array() ) {
		$url       = add_query_arg( $query, self::API . $path );
		$hash      = md5( $url . '|' . self::cache_version() );
		$fresh_key = 'repo_shelf_f_' . $hash;
		$stale_key = 'repo_shelf_s_' . $hash;

		$error_key = 'repo_shelf_e_' . $hash;

		$cached = get_transient( $fresh_key );
		if ( false !== $cached ) {
			return $cached;
		}

		// Recent failure: don't ask GitHub again on every page view.
		$recent_error = get_transient( $error_key );
		if ( is_array( $recent_error ) ) {
			return new WP_Error( $recent_error[0], $recent_error[1] );
		}

		$headers = array(
			'Accept'               => 'application/vnd.github+json',
			'X-GitHub-Api-Version' => '2022-11-28',
		);
		$token   = self::token();
		if ( $token ) {
			$headers['Authorization'] = 'Bearer ' . $token;
		}

		$response = wp_remote_get(
			$url,
			array(
				'headers'    => $headers,
				'timeout'    => 8,
				'user-agent' => 'Repo-Shelf/' . REPO_SHELF_VERSION . '; ' . home_url( '/' ),
			)
		);

		$error = null;
		$code  = 0;
		if ( is_wp_error( $response ) ) {
			$error = $response;
		} else {
			$code = (int) wp_remote_retrieve_response_code( $response );
			if ( 200 !== $code ) {
				$error = self::error_for( $code, $response );
			}
		}

		if ( $error ) {
			$stale = get_transient( $stale_key );
			if ( false !== $stale ) {
				// Serve old data and don't hammer the API: retry in 5 minutes.
				set_transient( $fresh_key, $stale, 5 * MINUTE_IN_SECONDS );
				return $stale;
			}
			set_transient( $error_key, array( $error->get_error_code(), $error->get_error_message() ), 2 * MINUTE_IN_SECONDS );
			return $error;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) ) {
			return new WP_Error( 'repo_shelf_bad_json', __( 'GitHub returned an unexpected response.', 'repo-shelf' ) );
		}

		// Keep only what we render, so the cache stays small.
		$slim = isset( $data['full_name'] ) ? self::slim( $data ) : array_map( array( __CLASS__, 'slim' ), $data );

		set_transient( $fresh_key, $slim, self::cache_ttl() );
		set_transient( $stale_key, $slim, self::STALE_TTL );

		return $slim;
	}

	/**
	 * Readable error for an HTTP status.
	 *
	 * @param int   $code     HTTP status.
	 * @param array $response Raw response.
	 * @return WP_Error
	 */
	private static function error_for( $code, $response ) {
		if ( 404 === $code ) {
			return new WP_Error( 'repo_shelf_not_found', __( 'Not found on GitHub (private or misspelled?).', 'repo-shelf' ) );
		}
		if ( 401 === $code ) {
			return new WP_Error( 'repo_shelf_auth', __( 'GitHub rejected the access token. Check it under Settings → Repo Shelf.', 'repo-shelf' ) );
		}
		if ( 403 === $code || 429 === $code ) {
			$remaining = wp_remote_retrieve_header( $response, 'x-ratelimit-remaining' );
			if ( '0' === (string) $remaining || 429 === $code ) {
				return new WP_Error( 'repo_shelf_rate_limit', __( 'GitHub rate limit reached. Add a token under Settings → Repo Shelf to raise it.', 'repo-shelf' ) );
			}
		}
		/* translators: %d: HTTP status code */
		return new WP_Error( 'repo_shelf_http', sprintf( __( 'GitHub request failed (HTTP %d).', 'repo-shelf' ), $code ) );
	}

	/**
	 * Strip a raw API repo down to the fields we use.
	 *
	 * @param array $r Raw repo.
	 * @return array
	 */
	private static function slim( $r ) {
		if ( ! is_array( $r ) ) {
			return array();
		}
		return array(
			'name'        => isset( $r['name'] ) ? (string) $r['name'] : '',
			'full_name'   => isset( $r['full_name'] ) ? (string) $r['full_name'] : '',
			'owner'       => isset( $r['owner']['login'] ) ? (string) $r['owner']['login'] : '',
			'html_url'    => isset( $r['html_url'] ) ? (string) $r['html_url'] : '',
			'homepage'    => isset( $r['homepage'] ) ? (string) $r['homepage'] : '',
			'description' => isset( $r['description'] ) ? (string) $r['description'] : '',
			'language'    => isset( $r['language'] ) ? (string) $r['language'] : '',
			'stars'       => isset( $r['stargazers_count'] ) ? (int) $r['stargazers_count'] : 0,
			'forks'       => isset( $r['forks_count'] ) ? (int) $r['forks_count'] : 0,
			'topics'      => isset( $r['topics'] ) && is_array( $r['topics'] ) ? array_values( $r['topics'] ) : array(),
			'is_fork'     => ! empty( $r['fork'] ),
			'archived'    => ! empty( $r['archived'] ),
			'license'     => isset( $r['license']['spdx_id'] ) && 'NOASSERTION' !== $r['license']['spdx_id'] ? (string) $r['license']['spdx_id'] : '',
			'pushed_at'   => isset( $r['pushed_at'] ) ? (string) $r['pushed_at'] : '',
			'updated_at'  => isset( $r['updated_at'] ) ? (string) $r['updated_at'] : '',
		);
	}

	/**
	 * Cached data is already slim; this is a hook point for filtering.
	 *
	 * @param array $repo Slim repo.
	 * @return array
	 */
	private static function normalize( $repo ) {
		/**
		 * Filter a single repository before it is rendered.
		 *
		 * @param array $repo Normalized repository data.
		 */
		return apply_filters( 'repo_shelf_repo', $repo );
	}
}
