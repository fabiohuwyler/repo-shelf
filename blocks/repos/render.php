<?php
/**
 * Server render for repo-shelf/repos.
 *
 * @package RepoShelf
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (unused).
 * @var WP_Block $block      Block instance.
 */

defined( 'ABSPATH' ) || exit;

$repo_shelf_inner = repo_shelf_render_list( $attributes );

if ( '' === $repo_shelf_inner ) {
	return;
}

$repo_shelf_columns = isset( $attributes['columns'] ) ? max( 1, min( 6, (int) $attributes['columns'] ) ) : 3;
$repo_shelf_style   = '--repo-shelf-columns:' . $repo_shelf_columns . ';';

// Block gap from the Dimensions panel becomes the gap between cards.
if ( ! empty( $attributes['style']['spacing']['blockGap'] ) && is_string( $attributes['style']['spacing']['blockGap'] ) ) {
	$repo_shelf_gap = $attributes['style']['spacing']['blockGap'];
	if ( 0 === strpos( $repo_shelf_gap, 'var:preset|spacing|' ) ) {
		$repo_shelf_gap = 'var(--wp--preset--spacing--' . sanitize_key( substr( $repo_shelf_gap, 19 ) ) . ')';
	}
	if ( preg_match( '/^[a-zA-Z0-9.%(),\s-]+$/', $repo_shelf_gap ) ) {
		$repo_shelf_style .= '--repo-shelf-gap:' . $repo_shelf_gap . ';';
	}
}

printf(
	'<div %1$s>%2$s</div>',
	get_block_wrapper_attributes( array( 'style' => $repo_shelf_style ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by core.
	$repo_shelf_inner // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while building.
);
