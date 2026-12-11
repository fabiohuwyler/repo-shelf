<?php
/**
 * Plugin Name:       Repo Shelf
 * Description:       Show GitHub repositories, picked one by one or all public repos of a user or organization, as native blocks that follow your theme's design. No iframes, no external scripts.
 * Version:           0.1.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Fabio Huwyler
 * Author URI:        https://fabiohuwyler.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       repo-shelf
 *
 * @package RepoShelf
 */

defined( 'ABSPATH' ) || exit;

define( 'REPO_SHELF_VERSION', '0.1.0' );
define( 'REPO_SHELF_DIR', plugin_dir_path( __FILE__ ) );
define( 'REPO_SHELF_FILE', __FILE__ );

require_once REPO_SHELF_DIR . 'includes/class-github-client.php';
require_once REPO_SHELF_DIR . 'includes/render.php';
require_once REPO_SHELF_DIR . 'includes/settings.php';

/**
 * Register the block and its style variations.
 */
function repo_shelf_register_block() {
	register_block_type( REPO_SHELF_DIR . 'blocks/repos' );

	register_block_style(
		'repo-shelf/repos',
		array(
			'name'       => 'outlined',
			'label'      => __( 'Outlined', 'repo-shelf' ),
			'is_default' => true,
		)
	);
	register_block_style(
		'repo-shelf/repos',
		array(
			'name'  => 'filled',
			'label' => __( 'Filled', 'repo-shelf' ),
		)
	);
	register_block_style(
		'repo-shelf/repos',
		array(
			'name'  => 'plain',
			'label' => __( 'Plain list', 'repo-shelf' ),
		)
	);
}
add_action( 'init', 'repo_shelf_register_block' );

/**
 * Shortcode for classic themes and page builders.
 *
 * [repo_shelf user="fabiohuwyler" limit="6" sort="stars"]
 * [repo_shelf repos="WordPress/gutenberg, fabiohuwyler/benchnote"]
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function repo_shelf_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'user'          => '',
			'repos'         => '',
			'limit'         => 6,
			'sort'          => 'updated',
			'columns'       => 3,
			'forks'         => 'no',
			'archived'      => 'no',
			'description'   => 'yes',
			'topics'        => 'yes',
			'language'      => 'yes',
			'stars'         => 'yes',
			'forks_count'   => 'yes',
			'updated'       => 'yes',
			'owner'         => 'no',
			'heading_level' => 3,
			'style'         => 'outlined',
		),
		$atts,
		'repo_shelf'
	);

	$yes = static function ( $value ) {
		return in_array( strtolower( (string) $value ), array( 'yes', 'true', '1', 'on' ), true );
	};

	$attributes = array(
		'source'          => '' !== trim( $atts['repos'] ) ? 'repos' : 'user',
		'user'            => $atts['user'],
		'repos'           => $atts['repos'],
		'limit'           => (int) $atts['limit'],
		'sort'            => $atts['sort'],
		'columns'         => (int) $atts['columns'],
		'includeForks'    => $yes( $atts['forks'] ),
		'includeArchived' => $yes( $atts['archived'] ),
		'showDescription' => $yes( $atts['description'] ),
		'showTopics'      => $yes( $atts['topics'] ),
		'showLanguage'    => $yes( $atts['language'] ),
		'showStars'       => $yes( $atts['stars'] ),
		'showForks'       => $yes( $atts['forks_count'] ),
		'showUpdated'     => $yes( $atts['updated'] ),
		'showOwner'       => $yes( $atts['owner'] ),
		'headingLevel'    => (int) $atts['heading_level'],
	);

	wp_enqueue_style( 'repo-shelf-repos-style' );

	$style = sanitize_html_class( $atts['style'] );
	$inner = repo_shelf_render_list( $attributes );

	if ( '' === $inner ) {
		return '';
	}

	return sprintf(
		'<div class="wp-block-repo-shelf-repos is-style-%1$s" style="--repo-shelf-columns:%2$d">%3$s</div>',
		esc_attr( $style ),
		max( 1, min( 6, (int) $attributes['columns'] ) ),
		$inner
	);
}
add_shortcode( 'repo_shelf', 'repo_shelf_shortcode' );
