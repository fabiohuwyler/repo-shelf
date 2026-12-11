<?php
/**
 * Settings → Repo Shelf.
 *
 * @package RepoShelf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register options.
 */
function repo_shelf_register_settings() {
	register_setting(
		'repo_shelf',
		'repo_shelf_token',
		array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'repo_shelf_sanitize_token',
		)
	);
	register_setting(
		'repo_shelf',
		'repo_shelf_cache_minutes',
		array(
			'type'              => 'integer',
			'default'           => 60,
			'sanitize_callback' => static function ( $value ) {
				return max( 5, min( 1440, absint( $value ) ) );
			},
		)
	);
}
add_action( 'admin_init', 'repo_shelf_register_settings' );

/**
 * Keep the saved token when the field is left blank; clear it with the checkbox.
 *
 * @param string $value Submitted value.
 * @return string
 */
function repo_shelf_sanitize_token( $value ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- options.php verifies the nonce.
	if ( ! empty( $_POST['repo_shelf_token_clear'] ) ) {
		Repo_Shelf_GitHub_Client::flush_cache();
		return '';
	}

	$value = trim( sanitize_text_field( (string) $value ) );
	if ( '' === $value ) {
		return (string) get_option( 'repo_shelf_token', '' );
	}

	Repo_Shelf_GitHub_Client::flush_cache();
	return $value;
}

/**
 * Add the page.
 */
function repo_shelf_admin_menu() {
	add_options_page(
		__( 'Repo Shelf', 'repo-shelf' ),
		__( 'Repo Shelf', 'repo-shelf' ),
		'manage_options',
		'repo-shelf',
		'repo_shelf_settings_page'
	);
}
add_action( 'admin_menu', 'repo_shelf_admin_menu' );

/**
 * "Settings" link on the Plugins screen.
 *
 * @param array $links Links.
 * @return array
 */
function repo_shelf_action_links( $links ) {
	array_unshift(
		$links,
		'<a href="' . esc_url( admin_url( 'options-general.php?page=repo-shelf' ) ) . '">' . esc_html__( 'Settings', 'repo-shelf' ) . '</a>'
	);
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( REPO_SHELF_FILE ), 'repo_shelf_action_links' );

/**
 * Handle "Clear cache".
 */
function repo_shelf_handle_clear_cache() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'repo-shelf' ) );
	}
	check_admin_referer( 'repo_shelf_clear_cache' );
	Repo_Shelf_GitHub_Client::flush_cache();
	wp_safe_redirect( add_query_arg( 'repo-shelf-cleared', '1', admin_url( 'options-general.php?page=repo-shelf' ) ) );
	exit;
}
add_action( 'admin_post_repo_shelf_clear_cache', 'repo_shelf_handle_clear_cache' );

/**
 * Render the page.
 */
function repo_shelf_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$has_constant = defined( 'REPO_SHELF_GITHUB_TOKEN' ) && REPO_SHELF_GITHUB_TOKEN;
	$has_option   = '' !== (string) get_option( 'repo_shelf_token', '' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Repo Shelf', 'repo-shelf' ); ?></h1>

		<?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only. ?>
		<?php if ( isset( $_GET['repo-shelf-cleared'] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Cache cleared. Repositories will be fetched fresh on the next page view.', 'repo-shelf' ); ?></p></div>
		<?php endif; ?>

		<p><?php esc_html_e( 'Repo Shelf works without any setup for public repositories. GitHub allows 60 requests per hour per server without a token; responses are cached, so most sites never get close.', 'repo-shelf' ); ?></p>

		<form method="post" action="options.php">
			<?php settings_fields( 'repo_shelf' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="repo_shelf_token"><?php esc_html_e( 'GitHub token (optional)', 'repo-shelf' ); ?></label></th>
					<td>
						<?php if ( $has_constant ) : ?>
							<p><?php esc_html_e( 'A token is set in wp-config.php (REPO_SHELF_GITHUB_TOKEN) and is used instead of this field.', 'repo-shelf' ); ?></p>
						<?php else : ?>
							<input type="password" id="repo_shelf_token" name="repo_shelf_token" class="regular-text" value="" autocomplete="off"
								placeholder="<?php echo $has_option ? esc_attr__( 'Saved. Leave blank to keep it.', 'repo-shelf' ) : 'github_pat_…'; ?>" />
							<?php if ( $has_option ) : ?>
								<p><label><input type="checkbox" name="repo_shelf_token_clear" value="1" /> <?php esc_html_e( 'Remove saved token', 'repo-shelf' ); ?></label></p>
							<?php endif; ?>
							<p class="description">
								<?php esc_html_e( 'Raises the limit to 5,000 requests per hour. Use a fine-grained token with "Public repositories (read-only)" access and no other permissions. For extra safety, define REPO_SHELF_GITHUB_TOKEN in wp-config.php instead of saving it here.', 'repo-shelf' ); ?>
							</p>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="repo_shelf_cache_minutes"><?php esc_html_e( 'Cache duration', 'repo-shelf' ); ?></label></th>
					<td>
						<input type="number" min="5" max="1440" step="5" id="repo_shelf_cache_minutes" name="repo_shelf_cache_minutes" class="small-text"
							value="<?php echo esc_attr( (string) get_option( 'repo_shelf_cache_minutes', 60 ) ); ?>" />
						<?php esc_html_e( 'minutes', 'repo-shelf' ); ?>
						<p class="description"><?php esc_html_e( 'If GitHub is unreachable, the last good data is shown for up to a week.', 'repo-shelf' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="repo_shelf_clear_cache" />
			<?php wp_nonce_field( 'repo_shelf_clear_cache' ); ?>
			<?php submit_button( __( 'Clear cache', 'repo-shelf' ), 'secondary', 'submit', false ); ?>
		</form>
	</div>
	<?php
}
