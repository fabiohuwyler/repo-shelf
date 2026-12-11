<?php
/**
 * Shared markup for the block and the shortcode.
 *
 * @package RepoShelf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default attribute values (mirrors block.json).
 *
 * @return array
 */
function repo_shelf_defaults() {
	return array(
		'source'          => 'user',
		'user'            => '',
		'repos'           => '',
		'limit'           => 6,
		'sort'            => 'updated',
		'columns'         => 3,
		'includeForks'    => false,
		'includeArchived' => false,
		'showDescription' => true,
		'showTopics'      => true,
		'showLanguage'    => true,
		'showStars'       => true,
		'showForks'       => true,
		'showUpdated'     => true,
		'showOwner'       => false,
		'showHomepage'    => true,
		'headingLevel'    => 3,
	);
}

/**
 * Fetch, filter and sort repos for the given attributes.
 *
 * @param array $a Attributes.
 * @return array|WP_Error
 */
function repo_shelf_get_repos( array $a ) {
	if ( 'repos' === $a['source'] ) {
		$names = array_filter( array_map( 'trim', preg_split( '/[\s,]+/', (string) $a['repos'] ) ) );
		if ( empty( $names ) ) {
			return new WP_Error( 'repo_shelf_empty', __( 'Add one or more repositories (owner/name).', 'repo-shelf' ) );
		}
		// Hand-picked lists keep the order they were typed in.
		return Repo_Shelf_GitHub_Client::get_repos( array_slice( array_unique( $names ), 0, 30 ) );
	}

	if ( '' === trim( (string) $a['user'] ) ) {
		return new WP_Error( 'repo_shelf_empty', __( 'Enter a GitHub user or organization name.', 'repo-shelf' ) );
	}

	$repos = Repo_Shelf_GitHub_Client::get_user_repos( $a['user'] );
	if ( is_wp_error( $repos ) ) {
		return $repos;
	}

	$repos = array_values(
		array_filter(
			$repos,
			static function ( $r ) use ( $a ) {
				if ( ! $a['includeForks'] && ! empty( $r['is_fork'] ) ) {
					return false;
				}
				if ( ! $a['includeArchived'] && ! empty( $r['archived'] ) ) {
					return false;
				}
				return true;
			}
		)
	);

	switch ( $a['sort'] ) {
		case 'stars':
			usort(
				$repos,
				static function ( $x, $y ) {
					return $y['stars'] <=> $x['stars'] ?: strcasecmp( $x['name'], $y['name'] );
				}
			);
			break;
		case 'name':
			usort(
				$repos,
				static function ( $x, $y ) {
					return strcasecmp( $x['name'], $y['name'] );
				}
			);
			break;
		case 'created':
		case 'updated':
		default:
			usort(
				$repos,
				static function ( $x, $y ) {
					return strcmp( $y['pushed_at'], $x['pushed_at'] );
				}
			);
	}

	$limit = (int) $a['limit'];
	if ( $limit > 0 ) {
		$repos = array_slice( $repos, 0, $limit );
	}

	return $repos;
}

/**
 * Whether the current request is the editor preview.
 *
 * @return bool
 */
function repo_shelf_is_editor_preview() {
	return defined( 'REST_REQUEST' ) && REST_REQUEST;
}

/**
 * Render the inner list (without wrapper).
 *
 * @param array $attributes Attributes.
 * @return string HTML, or '' when there's nothing to show to visitors.
 */
function repo_shelf_render_list( array $attributes ) {
	$a     = wp_parse_args( $attributes, repo_shelf_defaults() );
	$repos = repo_shelf_get_repos( $a );

	if ( is_wp_error( $repos ) || empty( $repos ) ) {
		// Visitors never see errors; editors do.
		if ( repo_shelf_is_editor_preview() || current_user_can( 'edit_posts' ) ) {
			$message = is_wp_error( $repos ) ? $repos->get_error_message() : __( 'No repositories match these settings.', 'repo-shelf' );
			return '<p class="repo-shelf__notice">' . esc_html( $message ) . '</p>';
		}
		return '';
	}

	$level = max( 2, min( 6, (int) $a['headingLevel'] ) );
	$items = '';

	foreach ( $repos as $repo ) {
		$items .= repo_shelf_render_card( $repo, $a, $level );
	}

	return '<ul class="repo-shelf__list" role="list">' . $items . '</ul>';
}

/**
 * One repository card.
 *
 * @param array $r     Repo.
 * @param array $a     Attributes.
 * @param int   $level Heading level.
 * @return string
 */
function repo_shelf_render_card( array $r, array $a, $level ) {
	$title = $a['showOwner'] ? $r['full_name'] : $r['name'];

	$html  = '<li class="repo-shelf__card' . ( $r['archived'] ? ' is-archived' : '' ) . '">';
	$html .= sprintf(
		'<h%1$d class="repo-shelf__title"><a class="repo-shelf__link" href="%2$s">%3$s</a></h%1$d>',
		$level,
		esc_url( $r['html_url'] ),
		esc_html( $title )
	);

	if ( $r['archived'] ) {
		$html .= '<span class="repo-shelf__badge">' . esc_html__( 'Archived', 'repo-shelf' ) . '</span>';
	}

	if ( $a['showDescription'] && '' !== $r['description'] ) {
		$html .= '<p class="repo-shelf__description">' . esc_html( $r['description'] ) . '</p>';
	}

	if ( $a['showTopics'] && ! empty( $r['topics'] ) ) {
		$html .= '<ul class="repo-shelf__topics" role="list">';
		foreach ( array_slice( $r['topics'], 0, 6 ) as $topic ) {
			$html .= '<li class="repo-shelf__topic">' . esc_html( $topic ) . '</li>';
		}
		$html .= '</ul>';
	}

	$meta = array();

	if ( $a['showLanguage'] && '' !== $r['language'] ) {
		$color  = repo_shelf_language_color( $r['language'] );
		$meta[] = sprintf(
			'<span class="repo-shelf__language"><span class="repo-shelf__dot" aria-hidden="true"%s></span>%s</span>',
			$color ? ' style="--repo-shelf-lang:' . esc_attr( $color ) . '"' : '',
			esc_html( $r['language'] )
		);
	}

	if ( $a['showStars'] ) {
		$meta[] = sprintf(
			'<span class="repo-shelf__stars">%s<span class="screen-reader-text">%s</span>%s</span>',
			repo_shelf_icon( 'star' ),
			esc_html__( 'Stars:', 'repo-shelf' ),
			esc_html( repo_shelf_short_number( $r['stars'] ) )
		);
	}

	if ( $a['showForks'] ) {
		$meta[] = sprintf(
			'<span class="repo-shelf__forks">%s<span class="screen-reader-text">%s</span>%s</span>',
			repo_shelf_icon( 'fork' ),
			esc_html__( 'Forks:', 'repo-shelf' ),
			esc_html( repo_shelf_short_number( $r['forks'] ) )
		);
	}

	if ( $a['showUpdated'] && '' !== $r['pushed_at'] ) {
		$time = strtotime( $r['pushed_at'] );
		if ( $time ) {
			$meta[] = sprintf(
				'<span class="repo-shelf__updated">%s <time datetime="%s">%s</time></span>',
				esc_html__( 'Updated', 'repo-shelf' ),
				esc_attr( gmdate( 'c', $time ) ),
				/* translators: %s: human-readable time difference, e.g. "3 days" */
				esc_html( sprintf( __( '%s ago', 'repo-shelf' ), human_time_diff( $time ) ) )
			);
		}
	}

	if ( ! empty( $a['showHomepage'] ) && '' !== $r['homepage'] && wp_http_validate_url( $r['homepage'] ) ) {
		$meta[] = sprintf(
			'<a class="repo-shelf__homepage" href="%s">%s</a>',
			esc_url( $r['homepage'] ),
			esc_html__( 'Website', 'repo-shelf' )
		);
	}

	if ( $meta ) {
		$html .= '<p class="repo-shelf__meta">' . implode( '', $meta ) . '</p>';
	}

	$html .= '</li>';

	/**
	 * Filter the markup of one repository card.
	 *
	 * @param string $html Card HTML.
	 * @param array  $r    Repository data.
	 * @param array  $a    Block attributes.
	 */
	return apply_filters( 'repo_shelf_card_html', $html, $r, $a );
}

/**
 * 1234 → 1.2k.
 *
 * @param int $n Number.
 * @return string
 */
function repo_shelf_short_number( $n ) {
	$n = (int) $n;
	if ( $n >= 1000000 ) {
		return number_format_i18n( $n / 1000000, 1 ) . 'M';
	}
	if ( $n >= 1000 ) {
		return number_format_i18n( $n / 1000, $n >= 10000 ? 0 : 1 ) . 'k';
	}
	return number_format_i18n( $n );
}

/**
 * Inline SVG icons that take the current text color.
 *
 * @param string $name Icon name.
 * @return string
 */
function repo_shelf_icon( $name ) {
	$paths = array(
		'star' => 'M8 .25a.75.75 0 0 1 .673.418l1.882 3.815 4.21.612a.75.75 0 0 1 .416 1.279l-3.046 2.97.719 4.192a.75.75 0 0 1-1.088.791L8 12.347l-3.766 1.98a.75.75 0 0 1-1.088-.79l.72-4.194L.818 6.374a.75.75 0 0 1 .416-1.28l4.21-.611L7.327.668A.75.75 0 0 1 8 .25Z',
		'fork' => 'M5 5.372v.878c0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75v-.878a2.25 2.25 0 1 1 1.5 0v.878a2.25 2.25 0 0 1-2.25 2.25h-1.5v2.128a2.251 2.251 0 1 1-1.5 0V8.5h-1.5A2.25 2.25 0 0 1 3.5 6.25v-.878a2.25 2.25 0 1 1 1.5 0ZM5 3.25a.75.75 0 1 0-1.5 0 .75.75 0 0 0 1.5 0Zm6.75.75a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Zm-3 8.75a.75.75 0 1 0-1.5 0 .75.75 0 0 0 1.5 0Z',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="repo-shelf__icon" viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false"><path fill="currentColor" d="' . $paths[ $name ] . '"/></svg>';
}

/**
 * Small color dots for common languages. Anything else uses currentColor.
 *
 * @param string $language Language name.
 * @return string Hex color or ''.
 */
function repo_shelf_language_color( $language ) {
	$colors = array(
		'JavaScript' => '#f1e05a',
		'TypeScript' => '#3178c6',
		'PHP'        => '#4f5d95',
		'Python'     => '#3572a5',
		'Ruby'       => '#701516',
		'Go'         => '#00add8',
		'Rust'       => '#dea584',
		'Java'       => '#b07219',
		'Kotlin'     => '#a97bff',
		'Swift'      => '#f05138',
		'C'          => '#555555',
		'C++'        => '#f34b7d',
		'C#'         => '#178600',
		'HTML'       => '#e34c26',
		'CSS'        => '#663399',
		'SCSS'       => '#c6538c',
		'Shell'      => '#89e051',
		'Vue'        => '#41b883',
		'Svelte'     => '#ff3e00',
		'Dart'       => '#00b4ab',
		'Lua'        => '#000080',
		'Elixir'     => '#6e4a7e',
		'Haskell'    => '#5e5086',
		'Jupyter Notebook' => '#da5b0b',
		'Dockerfile' => '#384d54',
		'MDX'        => '#fcb32c',
		'Astro'      => '#ff5a03',
		'Nix'        => '#7e7eff',
	);

	/**
	 * Filter the language → color map. Return an empty array to make every dot use the text color.
	 *
	 * @param array $colors Map of language name to CSS color.
	 */
	$colors = apply_filters( 'repo_shelf_language_colors', $colors );

	return isset( $colors[ $language ] ) ? $colors[ $language ] : '';
}
