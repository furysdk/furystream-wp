<?php
/**
 * Admin page, settings, test connection, run now.
 *
 * @package FuryStream
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'furystream_admin_menu' );
add_action( 'admin_init', 'furystream_register_settings' );
add_action( 'admin_enqueue_scripts', 'furystream_admin_assets' );
add_action( 'wp_ajax_furystream_test', 'furystream_ajax_test' );
add_action( 'admin_post_furystream_run_now', 'furystream_handle_run_now' );
add_filter( 'plugin_action_links_' . plugin_basename( FURYSTREAM_FILE ), 'furystream_action_links' );

/**
 * @param array<int,string> $links Links.
 * @return array<int,string>
 */
function furystream_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=furystream' ) ) . '">' . esc_html__( 'Settings', 'furystream' ) . '</a>' );
	return $links;
}

function furystream_admin_menu() {
	add_menu_page( 'FuryStream', 'FuryStream', 'manage_options', 'furystream', 'furystream_render_page', 'dashicons-video-alt3', 81 );
}

function furystream_register_settings() {
	register_setting(
		'furystream',
		FURYSTREAM_OPT_SETTINGS,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'furystream_sanitize_settings',
			'default'           => furystream_default_settings(),
		)
	);
	register_setting(
		'furystream',
		FURYSTREAM_OPT_KEY,
		array(
			'type'              => 'string',
			'sanitize_callback' => 'furystream_sanitize_key_option',
			'default'           => '',
		)
	);
}

/**
 * Blank keeps the old key. A tick on "remove" clears it.
 *
 * @param mixed $input Submitted value.
 * @return string
 */
function furystream_sanitize_key_option( $input ) {
	$old = furystream_get_key();
	if ( ! current_user_can( 'manage_options' ) ) {
		return $old;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- options.php verified the settings nonce.
	if ( ! empty( $_POST['furystream_remove_key'] ) ) {
		delete_transient( FURYSTREAM_TRANSIENT_WIDGET );
		return '';
	}
	$new = is_string( $input ) ? trim( sanitize_text_field( $input ) ) : '';
	if ( '' === $new ) {
		return $old;
	}
	if ( ! furystream_is_valid_key( $new ) ) {
		add_settings_error( 'furystream', 'furystream_bad_key', __( 'That does not look like a FuryStream API key (it starts with fsk_). The old key was kept.', 'furystream' ) );
		return $old;
	}
	delete_transient( FURYSTREAM_TRANSIENT_WIDGET );
	return $new;
}

/**
 * @param mixed $in Submitted settings.
 * @return array<string,mixed>
 */
function furystream_sanitize_settings( $in ) {
	$in  = is_array( $in ) ? $in : array();
	$def = furystream_default_settings();
	if ( ! current_user_can( 'manage_options' ) ) {
		return furystream_get_settings();
	}
	$cat    = isset( $in['category'] ) ? absint( $in['category'] ) : 0;
	$author = isset( $in['author'] ) ? absint( $in['author'] ) : 0;
	return array(
		'autopost_enabled'         => empty( $in['autopost_enabled'] ) ? 0 : 1,
		'autopost_import_existing' => empty( $in['autopost_import_existing'] ) ? 0 : 1,
		'category'                 => ( $cat && term_exists( $cat, 'category' ) ) ? $cat : 0,
		'author'                   => ( $author && get_userdata( $author ) ) ? $author : 0,
		'post_status'              => isset( $in['post_status'] ) && 'publish' === $in['post_status'] ? 'publish' : 'draft',
		'max_per_run'              => isset( $in['max_per_run'] ) ? max( 1, min( 20, absint( $in['max_per_run'] ) ) ) : $def['max_per_run'],
		'template'                 => isset( $in['template'] ) && '' !== trim( (string) $in['template'] ) ? wp_kses_post( (string) $in['template'] ) : $def['template'],
	);
}

/**
 * @param string $hook Admin page hook.
 */
function furystream_admin_assets( $hook ) {
	if ( 'toplevel_page_furystream' !== $hook ) {
		return;
	}
	wp_enqueue_script( 'furystream-admin', FURYSTREAM_URL . 'assets/admin.js', array(), FURYSTREAM_VERSION, true );
	wp_localize_script(
		'furystream-admin',
		'furystreamAdmin',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'furystream_test' ),
			'testing' => __( 'Testing...', 'furystream' ),
			'failed'  => __( 'The test could not run.', 'furystream' ),
		)
	);
}

function furystream_ajax_test() {
	check_ajax_referer( 'furystream_test' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Not allowed.', 'furystream' ) ), 403 );
	}
	$me = Furystream_API::me();
	if ( is_wp_error( $me ) && 'furystream_http_403' === $me->get_error_code() ) {
		// The key may lack account:read. If it can list files, the connection works.
		$list = Furystream_API::files( array( 'limit' => 1 ) );
		if ( ! is_wp_error( $list ) ) {
			wp_send_json_success( array( 'message' => __( 'Connected. Add the account:read scope to the key to see the account name.', 'furystream' ) ) );
		}
	}
	if ( is_wp_error( $me ) ) {
		wp_send_json_error( array( 'message' => $me->get_error_message() ) );
	}
	$src  = isset( $me['data'] ) && is_array( $me['data'] ) ? $me['data'] : $me;
	$name = '';
	foreach ( array( 'name', 'username', 'email' ) as $k ) {
		if ( isset( $src[ $k ] ) && is_string( $src[ $k ] ) && '' !== $src[ $k ] ) {
			$name = sanitize_text_field( $src[ $k ] );
			break;
		}
	}
	$msg = '' !== $name
		/* translators: %s: account name */
		? sprintf( __( 'Connected as %s.', 'furystream' ), $name )
		: __( 'Connected.', 'furystream' );
	wp_send_json_success( array( 'message' => $msg ) );
}

function furystream_handle_run_now() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'furystream' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'furystream_run_now' );
	furystream_autopost_run();
	wp_safe_redirect( add_query_arg( 'furystream_ran', '1', admin_url( 'admin.php?page=furystream' ) ) );
	exit;
}

function furystream_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'furystream' ), '', array( 'response' => 403 ) );
	}
	$s     = furystream_get_settings();
	$key   = furystream_get_key();
	$state = get_option( FURYSTREAM_OPT_STATE, array() );
	$state = is_array( $state ) ? $state : array();
	$next  = wp_next_scheduled( FURYSTREAM_CRON_HOOK );
	$o     = FURYSTREAM_OPT_SETTINGS;
	?>
	<div class="wrap">
		<h1>FuryStream</h1>
		<?php settings_errors( 'furystream' ); ?>
		<?php if ( isset( $_GET['furystream_ran'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice <?php echo ! empty( $state['last_ok'] ) ? 'notice-success' : 'notice-error'; ?> is-dismissible"><p><?php echo esc_html( isset( $state['last_message'] ) ? $state['last_message'] : '' ); ?></p></div>
		<?php endif; ?>

		<p><?php esc_html_e( 'Embedding works without any API key. Use [fs:FILEID] or [fs id="FILEID"] in a post, or add the FuryStream block. The key is only needed to pick videos, auto-post and see stats.', 'furystream' ); ?></p>

		<form method="post" action="options.php">
			<?php settings_fields( 'furystream' ); ?>

			<h2><?php esc_html_e( 'API key (optional)', 'furystream' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="furystream_api_key"><?php esc_html_e( 'API key', 'furystream' ); ?></label></th>
					<td>
						<input type="password" id="furystream_api_key" name="<?php echo esc_attr( FURYSTREAM_OPT_KEY ); ?>" value="" class="regular-text" autocomplete="new-password" placeholder="<?php echo esc_attr( $key ? furystream_mask_key( $key ) : 'fsk_...' ); ?>" />
						<p class="description">
							<?php echo $key ? esc_html__( 'A key is saved. Leave this blank to keep it, or paste a new one to replace it.', 'furystream' ) : esc_html__( 'Read-only key from your FuryStream account.', 'furystream' ); ?>
						</p>
						<?php if ( $key ) : ?>
							<label><input type="checkbox" name="furystream_remove_key" value="1" /> <?php esc_html_e( 'Remove the saved key', 'furystream' ); ?></label><br />
						<?php endif; ?>
						<button type="button" class="button" id="furystream-test" <?php disabled( ! $key ); ?>><?php esc_html_e( 'Test connection', 'furystream' ); ?></button>
						<span id="furystream-test-result" style="margin-left:8px"></span>
						<?php if ( ! $key ) : ?>
							<p class="description"><?php esc_html_e( 'Save a key first, then test it.', 'furystream' ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Auto-post', 'furystream' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable', 'furystream' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $o ); ?>[autopost_enabled]" value="1" <?php checked( $s['autopost_enabled'], 1 ); ?> /> <?php esc_html_e( 'Check for new ready videos every 15 minutes and create posts', 'furystream' ); ?></label>
						<p class="description"><?php esc_html_e( 'Needs an API key. Off by default.', 'furystream' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Existing videos', 'furystream' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $o ); ?>[autopost_import_existing]" value="1" <?php checked( $s['autopost_import_existing'], 1 ); ?> /> <?php esc_html_e( 'Also import existing videos', 'furystream' ); ?></label>
						<p class="description"><?php esc_html_e( 'Only matters before the first run. By default your current videos are only noted, and only videos added later become posts.', 'furystream' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="fs_category"><?php esc_html_e( 'Category', 'furystream' ); ?></label></th>
					<td>
						<?php
						wp_dropdown_categories(
							array(
								'name'             => $o . '[category]',
								'id'               => 'fs_category',
								'selected'         => (int) $s['category'],
								'hide_empty'       => 0,
								'show_option_none' => __( 'Default category', 'furystream' ),
								'option_none_value' => '0',
							)
						);
						?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="fs_author"><?php esc_html_e( 'Author', 'furystream' ); ?></label></th>
					<td>
						<?php
						wp_dropdown_users(
							array(
								'name'             => $o . '[author]',
								'id'               => 'fs_author',
								'selected'         => (int) $s['author'],
								'who'              => 'authors',
								'show_option_none' => __( 'First administrator', 'furystream' ),
								'option_none_value' => '0',
							)
						);
						?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="fs_status"><?php esc_html_e( 'Post status', 'furystream' ); ?></label></th>
					<td>
						<select id="fs_status" name="<?php echo esc_attr( $o ); ?>[post_status]">
							<option value="draft" <?php selected( $s['post_status'], 'draft' ); ?>><?php esc_html_e( 'Draft', 'furystream' ); ?></option>
							<option value="publish" <?php selected( $s['post_status'], 'publish' ); ?>><?php esc_html_e( 'Publish', 'furystream' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="fs_max"><?php esc_html_e( 'Max posts per run', 'furystream' ); ?></label></th>
					<td><input type="number" id="fs_max" min="1" max="20" name="<?php echo esc_attr( $o ); ?>[max_per_run]" value="<?php echo esc_attr( (int) $s['max_per_run'] ); ?>" class="small-text" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="fs_template"><?php esc_html_e( 'Post template', 'furystream' ); ?></label></th>
					<td>
						<textarea id="fs_template" name="<?php echo esc_attr( $o ); ?>[template]" rows="6" class="large-text code"><?php echo esc_textarea( $s['template'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Tokens: {title} {description} {embed} {thumbnail}', 'furystream' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<h2><?php esc_html_e( 'Auto-post status', 'furystream' ); ?></h2>
		<p>
			<?php
			if ( ! empty( $state['last_run'] ) ) {
				/* translators: 1: date, 2: result message */
				printf( esc_html__( 'Last run: %1$s. %2$s', 'furystream' ), esc_html( wp_date( 'Y-m-d H:i', (int) $state['last_run'] ) ), esc_html( isset( $state['last_message'] ) ? $state['last_message'] : '' ) );
			} else {
				esc_html_e( 'Has not run yet.', 'furystream' );
			}
			?>
			<br />
			<?php
			if ( $next ) {
				/* translators: %s: date */
				printf( esc_html__( 'Next run: %s', 'furystream' ), esc_html( wp_date( 'Y-m-d H:i', $next ) ) );
			}
			?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="furystream_run_now" />
			<?php wp_nonce_field( 'furystream_run_now' ); ?>
			<?php submit_button( __( 'Run now', 'furystream' ), 'secondary', 'submit', false, $key ? array() : array( 'disabled' => 'disabled' ) ); ?>
		</form>
	</div>
	<?php
}
