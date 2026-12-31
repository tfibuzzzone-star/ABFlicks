<?php
defined( 'ABSPATH' ) || exit;

function tfbz_editorial_setting( string $name, string $default = '' ): string {
	$value = get_option( $name, '' );
	if ( is_string( $value ) && '' !== $value ) {
		return $value;
	}
	$value = defined( $name ) ? constant( $name ) : '';
	return is_string( $value ) && '' !== $value ? $value : $default;
}

function tfbz_editorial_token_digest(): string {
	$stored = get_option( 'tfbz_news_cron_token_digest', '' );
	if ( is_string( $stored ) && preg_match( '/^[a-f0-9]{64}$/D', $stored ) ) {
		return $stored;
	}
	$token = defined( 'TFBZ_NEWS_CRON_TOKEN' ) ? TFBZ_NEWS_CRON_TOKEN : '';
	return is_string( $token ) && strlen( $token ) >= 32 ? hash( 'sha256', $token ) : '';
}

function tfbz_editorial_schedule_authorized( string $token ): bool {
	$digest = tfbz_editorial_token_digest();
	return '' !== $digest && strlen( $token ) >= 32 && strlen( $token ) <= 256 &&
		hash_equals( $digest, hash( 'sha256', $token ) );
}

function tfbz_editorial_setting_errors( array $submitted ): array {
	$errors = array();
	foreach ( array( 'TFBZ_EDITORIAL_OPENAI_KEY', 'TFBZ_EDITORIAL_GEMINI_KEY', 'TFBZ_EDITORIAL_GROQ_KEY', 'TFBZ_TMDB_API_KEY', 'TFBZ_YOUTUBE_DATA_API_KEY', 'TFBZ_NEWS_CRON_TOKEN' ) as $key ) {
		$value = $submitted[ $key ] ?? '';
		if ( ! is_string( $value ) || ( '' !== $value && ! preg_match( '/^[A-Za-z0-9._~-]{20,512}$/D', $value ) ) ||
			( 'TFBZ_NEWS_CRON_TOKEN' === $key && '' !== $value && ( strlen( $value ) < 32 || strlen( $value ) > 256 ) ) ) {
			$errors[] = 'Review the ' . $key . ' field.';
		}
	}
	$provider = $submitted['ai_provider'] ?? '';
	if ( ! is_string( $provider ) || ! isset( tfbz_editorial_providers()[ $provider ] ) ) {
		$errors[] = 'Select a supported AI provider.';
	}
	$model = $submitted['TFBZ_EDITORIAL_OPENAI_MODEL'] ?? '';
	if ( ! is_string( $model ) || ( '' !== $model && ! preg_match( '/^[A-Za-z0-9][A-Za-z0-9._:-]{1,127}$/D', $model ) ) ) {
		$errors[] = 'Enter a valid OpenAI model ID.';
	}
	$url = $submitted['TFBZ_EDITORIAL_VERIFIED_BRIEFS_FEED'] ?? '';
	if ( ! is_string( $url ) || ( '' !== $url && ( strlen( $url ) > 2048 || ! tfbz_editorial_url( $url ) || ! wp_http_validate_url( $url ) ) ) ) {
		$errors[] = 'Enter a public HTTPS verified briefs feed URL.';
	}
	return $errors;
}

function tfbz_newsroom_save_settings( array $submitted ) {
	$errors = tfbz_editorial_setting_errors( $submitted );
	if ( $errors ) {
		return new WP_Error( 'newsroom_settings_invalid', implode( ' ', $errors ) );
	}
	$input = $submitted['official_sources'] ?? '';
	if ( ! is_string( $input ) ) {
		return new WP_Error( 'news_source_format', 'The channel list must be text.' );
	}
	$topics = $submitted['discovery_topics'] ?? null;
	if ( null !== $topics && ( ! is_string( $topics ) || strlen( $topics ) > 4000 ) ) {
		return new WP_Error( 'newsroom_discovery_invalid', 'Enter discovery topics as short lines of text.' );
	}
	$sources = tfbz_newsroom_prepare_channel_settings( $input, $submitted['TFBZ_YOUTUBE_DATA_API_KEY'] ?? null );
	if ( is_wp_error( $sources ) ) {
		return $sources;
	}

	foreach ( array( 'TFBZ_EDITORIAL_OPENAI_KEY', 'TFBZ_EDITORIAL_GEMINI_KEY', 'TFBZ_EDITORIAL_GROQ_KEY', 'TFBZ_TMDB_API_KEY', 'TFBZ_YOUTUBE_DATA_API_KEY', 'TFBZ_NEWS_CRON_TOKEN' ) as $key ) {
		$option = 'TFBZ_NEWS_CRON_TOKEN' === $key ? 'tfbz_news_cron_token_digest' : $key;
		if ( '' !== ( $submitted[ $key ] ?? '' ) ) {
			$value = 'TFBZ_NEWS_CRON_TOKEN' === $key ? hash( 'sha256', $submitted[ $key ] ) : $submitted[ $key ];
			update_option( $option, $value, false );
		} elseif ( ! empty( $submitted['clear'][ $key ] ) ) {
			delete_option( $option );
		}
	}
	foreach ( array( 'TFBZ_EDITORIAL_OPENAI_MODEL', 'TFBZ_EDITORIAL_VERIFIED_BRIEFS_FEED' ) as $key ) {
		if ( '' === ( $submitted[ $key ] ?? '' ) ) {
			delete_option( $key );
		} else {
			update_option( $key, $submitted[ $key ], false );
		}
	}
	if ( null !== $topics ) {
		update_option( TFBZ_NEWSROOM_TOPICS, implode( "\n", tfbz_newsroom_discovery_topics( $topics ) ), false );
	}
	update_option( TFBZ_NEWSROOM_CHANNEL_APPROVALS, $sources['approvals'], false );
	update_option( TFBZ_OFFICIAL_NEWS_SOURCES, $sources['lines'], false );
	update_option( TFBZ_OFFICIAL_NEWS_ENABLED, ! empty( $submitted['enabled'] ), false );
	update_option( 'tfbz_editorial_provider', $submitted['ai_provider'], false );
	return true;
}

add_action( 'admin_post_tfbz_newsroom_save', static function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Administrator access required.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'tfbz_newsroom_save' );
	$result = tfbz_newsroom_save_settings( wp_unslash( $_POST ) );
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ), 'Newsroom settings were not saved', array( 'back_link' => true, 'response' => 400 ) );
	}
	tfbz_official_news_schedule();
	tfbz_editorial_settings_redirect();
} );

add_action( 'wp_ajax_tfbz_newsroom_resolve_channel', static function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => 'Administrator access required.' ), 403 );
	}
	check_ajax_referer( 'tfbz_newsroom_resolve_channel', 'nonce' );
	$input = isset( $_POST['channel'] ) && is_string( $_POST['channel'] ) ? wp_unslash( $_POST['channel'] ) : '';
	$resolved = tfbz_newsroom_resolve_channel( $input );
	if ( is_wp_error( $resolved ) ) {
		wp_send_json_error( array( 'message' => $resolved->get_error_message() ), 422 );
	}
	wp_send_json_success( $resolved );
} );

function tfbz_editorial_settings_redirect(): void {
	wp_safe_redirect( admin_url( 'options-general.php?page=tfbz-official-news&updated=1' ) );
	exit;
}

function tfbz_editorial_secret_field( string $field, string $label, bool $configured ): void {
	printf( '<tr><th scope="row"><label for="%1$s">%2$s</label></th><td><input type="password" id="%1$s" name="%1$s" class="regular-text" autocomplete="new-password" placeholder="%3$s"><p class="description">Leave blank to keep the saved value.</p><label><input type="checkbox" name="clear[%1$s]" value="1"> Clear the saved value</label></td></tr>',
		esc_attr( $field ), esc_html( $label ), esc_attr( $configured ? 'Configured' : 'Enter a value' ) );
}

function tfbz_editorial_display_time( $timestamp ): string {
	$unix = is_int( $timestamp ) ? $timestamp : strtotime( (string) $timestamp );
	return $unix ? wp_date( 'j M Y, H:i T', $unix ) : 'No run recorded';
}

function tfbz_newsroom_ai_status( string $status ): string {
	$messages = array(
		'editorial_generation_unconfigured' => 'The selected AI provider has no saved key.',
		'editorial_provider_invalid_key' => 'The provider rejected the saved key or its access.',
		'editorial_provider_daily_quota' => 'The provider reported a quota or billing limit.',
		'editorial_provider_rate_limited' => 'The provider rate-limited the request (HTTP 429).',
		'editorial_provider_truncated' => 'The provider returned an incomplete response.',
		'editorial_provider_failed' => 'The provider request failed.',
		'editorial_provider_incomplete' => 'The provider did not return complete JSON.',
		'editorial_template_working_title' => 'Template used for an unverified working title.',
		'editorial_template_low_context' => 'Template used for a low-context review draft.',
		'editorial_template_catalog' => 'Template used for verified catalog data.',
		'editorial_template_selected' => 'Smart Template Mode is selected.',
	);
	return $messages[ $status ] ?? 'The provider did not return the expected result.';
}

add_action( 'admin_enqueue_scripts', static function ( string $hook ) {
	if ( 'settings_page_tfbz-official-news' !== $hook ) {
		return;
	}
	wp_enqueue_style( 'tfbz-newsroom', plugins_url( 'assets/newsroom.css', __FILE__ ), array(), '2.7.0' );
	wp_enqueue_script( 'tfbz-newsroom-connections', plugins_url( 'assets/connection-test.js', __FILE__ ), array(), '2.7.0', true );
	wp_enqueue_script( 'tfbz-newsroom-channel-settings', plugins_url( 'assets/channel-settings.js', __FILE__ ), array(), '2.7.0', true );
} );

add_action( 'wp_enqueue_scripts', static function () {
	if ( is_singular( 'post' ) && in_array( get_post_meta( get_queried_object_id(), '_tfbz_editorial_generation', true ),
		array( 'template', 'template_fallback' ), true ) ) {
		wp_enqueue_style( 'tfbz-newsroom', plugins_url( 'assets/newsroom.css', __FILE__ ), array(), '2.7.0' );
	}
} );

add_action( 'wp_ajax_tfbz_newsroom_test_connections', static function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array(), 403 );
	}
	check_ajax_referer( 'tfbz_newsroom_test_connections', 'nonce' );
	$provider = tfbz_editorial_provider();
	$ai = array( 'ok' => true, 'message' => 'Smart Template Mode is ready. No AI key is used.' );
	if ( 'template' !== $provider ) {
		$diagnostics = null;
		$probe = tfbz_editorial_model( 'Return only a JSON object with the boolean property ok set to true.', array( 'test' => true ), true, null, $diagnostics );
		$success = is_string( $probe ) && array( 'ok' => true ) === json_decode( $probe, true );
		$ai = array( 'ok' => $success, 'message' => $success ? ( $diagnostics['model'] ?? tfbz_editorial_provider_model( $provider ) ) . ' responded successfully.'
			: tfbz_newsroom_ai_status( is_wp_error( $probe ) ? $probe->get_error_code() : '' ) );
	}
	$tmdb = function_exists( 'tfbz_catalog_tmdb' ) ? tfbz_catalog_tmdb( 'configuration' ) : new WP_Error( 'catalog_tmdb_unconfigured' );
	$tmdb_ok = is_array( $tmdb ) && ! empty( $tmdb['images']['secure_base_url'] );
	$tmdb_message = 'TMDB reached successfully.';
	if ( ! $tmdb_ok ) {
		$tmdb_message = is_wp_error( $tmdb ) && 'catalog_tmdb_unconfigured' === $tmdb->get_error_code()
			? 'The Central Catalog TMDB connection is unavailable or has no saved key.' : 'TMDB did not confirm the saved connection.';
	}
	wp_send_json_success( array( 'ai' => $ai, 'tmdb' => array( 'ok' => $tmdb_ok, 'message' => $tmdb_message ) ) );
} );

function tfbz_official_news_admin() {
	$last = (array) get_option( 'tfbz_newsroom_last_scheduled', get_option( TFBZ_OFFICIAL_NEWS_LOG, array() ) );
	$outcome = (array) get_option( 'tfbz_newsroom_last_outcome', array() );
	$manual = (array) get_option( 'tfbz_newsroom_last_manual', array() );
	$preview = (array) get_option( 'tfbz_official_news_preview', array() );
	$retry_key = 'tfbz_newsroom_retry_' . get_current_user_id();
	$retry = get_transient( $retry_key );
	if ( $retry ) {
		delete_transient( $retry_key );
	}
	$enabled = (bool) get_option( TFBZ_OFFICIAL_NEWS_ENABLED );
	$model = (string) get_option( 'TFBZ_EDITORIAL_OPENAI_MODEL', '' );
	$provider = tfbz_editorial_provider();
	$feed = (string) get_option( 'TFBZ_EDITORIAL_VERIFIED_BRIEFS_FEED', '' );
	$config_feeds = function_exists( 'tfbz_catalog_config' ) ? (array) ( tfbz_catalog_config()['second_hand']['feeds'] ?? array() ) : array();
	?>
	<div class="wrap">
		<h1>TFIBuzzZone Newsroom</h1>
		<h2>Automation status</h2>
		<dl>
			<dt><strong>Last scheduled run</strong></dt>
			<dd><?php echo esc_html( tfbz_editorial_display_time( $last['checked_at'] ?? '' ) ); ?> · <?php echo esc_html( $last['status'] ?? 'Waiting' ); ?></dd>
			<dt><strong>Latest publication or abort</strong></dt>
			<dd><?php echo esc_html( $outcome['status'] ?? 'Waiting' ); ?> · <?php echo esc_html( tfbz_editorial_display_time( $outcome['checked_at'] ?? '' ) ); ?></dd>
			<dt><strong>Next WordPress backup run</strong></dt>
			<dd><?php echo esc_html( tfbz_editorial_display_time( wp_next_scheduled( TFBZ_OFFICIAL_NEWS_HOOK ) ?: '' ) ); ?></dd>
		</dl>
		<p>Active generation <strong><?php echo esc_html( 'template' === tfbz_editorial_generation_mode() ? tfbz_editorial_providers()['template'] : tfbz_editorial_providers()[ $provider ] ); ?></strong>. Configured briefs feeds <?php echo esc_html( (string) count( tfbz_editorial_feed_sources() ) ); ?>.</p>
		<?php if ( isset( $_GET['updated'] ) ) : ?><div class="notice notice-success is-dismissible"><p>Newsroom updated.</p></div><?php endif; ?>
		<h2>Connections and publishing</h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="tfbz_newsroom_save">
			<?php wp_nonce_field( 'tfbz_newsroom_save' ); ?>
			<table class="form-table" role="presentation">
				<?php
				tfbz_editorial_secret_field( 'TFBZ_EDITORIAL_GEMINI_KEY', 'Google Gemini API key', '' !== tfbz_editorial_provider_key( 'gemini' ) );
				tfbz_editorial_secret_field( 'TFBZ_EDITORIAL_GROQ_KEY', 'Groq API key', '' !== tfbz_editorial_provider_key( 'groq' ) );
				tfbz_editorial_secret_field( 'TFBZ_EDITORIAL_OPENAI_KEY', 'OpenAI API key', '' !== tfbz_editorial_setting( 'TFBZ_EDITORIAL_OPENAI_KEY' ) );
				tfbz_editorial_secret_field( 'TFBZ_TMDB_API_KEY', 'TMDB API key or read token', '' !== tfbz_editorial_setting( 'TFBZ_TMDB_API_KEY' ) ||
					( defined( 'TFBZ_TMDB_CONNECTION_OPTION' ) && (bool) get_option( TFBZ_TMDB_CONNECTION_OPTION ) ) );
				tfbz_editorial_secret_field( 'TFBZ_YOUTUBE_DATA_API_KEY', 'YouTube Data API key (optional)', '' !== tfbz_editorial_setting( 'TFBZ_YOUTUBE_DATA_API_KEY' ) );
				tfbz_editorial_secret_field( 'TFBZ_NEWS_CRON_TOKEN', 'GitHub Actions scheduler token', '' !== tfbz_editorial_token_digest() );
				?>
				<tr><th scope="row"><label for="tfbz-ai-provider">AI Provider</label></th><td>
					<select id="tfbz-ai-provider" name="ai_provider">
						<?php foreach ( tfbz_editorial_providers() as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $provider, $value ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description">Smart Template Mode uses no AI API. Gemini and Groq use your account's available quota, with no automatic switch to a paid provider. Verify your account billing before connecting a key.</p>
				</td></tr>
				<tr><th scope="row"><label for="TFBZ_EDITORIAL_OPENAI_MODEL">OpenAI model</label></th><td><input class="regular-text" id="TFBZ_EDITORIAL_OPENAI_MODEL" name="TFBZ_EDITORIAL_OPENAI_MODEL" type="text" placeholder="<?php echo esc_attr( tfbz_editorial_setting( 'TFBZ_EDITORIAL_OPENAI_MODEL', 'gpt-4o-mini' ) ); ?>" value="<?php echo esc_attr( $model ); ?>"></td></tr>
				<tr><th scope="row"><label for="TFBZ_EDITORIAL_VERIFIED_BRIEFS_FEED">Verified briefs feed</label></th><td><input class="regular-text" id="TFBZ_EDITORIAL_VERIFIED_BRIEFS_FEED" name="TFBZ_EDITORIAL_VERIFIED_BRIEFS_FEED" type="url" value="<?php echo esc_attr( $feed ); ?>"><p class="description"><?php echo esc_html( (string) count( $config_feeds ) ); ?> additional RSS or JSON feed entries in central source configuration. This field also accepts a verified RSS feed.</p></td></tr>
				<tr><th scope="row"><label for="tfbz-discovery-topics">Discovery Topics &amp; Keywords</label></th><td>
					<textarea id="tfbz-discovery-topics" name="discovery_topics" rows="5" class="large-text"><?php echo esc_textarea( (string) get_option( TFBZ_NEWSROOM_TOPICS, tfbz_newsroom_default_topics() ) ); ?></textarea>
					<p class="description">Enter one Google News search per line, up to 12. Eligible RSS leads can publish after Gemini verifies the facts, the article exceeds 250 words, and a featured image is available. The TMDB Telugu radar also tracks popular and upcoming films.</p>
				</td></tr>
				<tr><th scope="row"><label for="tfbz-official-news-sources">Official studio channels (optional priority list)</label></th><td>
					<textarea id="tfbz-official-news-sources" name="official_sources" rows="6" class="large-text code" aria-describedby="tfbz-channel-help"
						data-endpoint="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
						data-nonce="<?php echo esc_attr( wp_create_nonce( 'tfbz_newsroom_resolve_channel' ) ); ?>"><?php echo esc_textarea( (string) get_option( TFBZ_OFFICIAL_NEWS_SOURCES, tfbz_official_news_default_sources() ) ); ?></textarea>
					<p id="tfbz-channel-help" class="description">Paste complete channel lines or use the available preset. A YouTube Data API key resolves additional handles or channel URLs into <code>channel ID | @handle | studio name</code> and approve them as newsroom sources.</p>
					<button type="button" id="tfbz-load-channel-preset" class="button"
						data-lines="<?php echo esc_attr( wp_json_encode( tfbz_newsroom_channel_presets() ) ); ?>">Load Available TFI Studios &amp; Music Labels</button>
					<p class="description">The preset has <?php echo esc_html( (string) count( tfbz_newsroom_channel_presets() ) ); ?> complete entries. Saving preset rows requires no YouTube page lookup.</p>
					<p id="tfbz-channel-status" role="status" aria-live="polite"></p>
				</td></tr>
				<tr><th scope="row">Connection check</th><td>
					<button type="button" id="tfbz-test-connections" class="button"
						data-endpoint="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
						data-nonce="<?php echo esc_attr( wp_create_nonce( 'tfbz_newsroom_test_connections' ) ); ?>">Test API Connections</button>
					<p class="description">Tests the saved settings. Save changes before testing a new provider or key.</p>
					<p>AI <span class="tfbz-connection-badge" data-service="ai" role="status">Not tested</span>
						TMDB <span class="tfbz-connection-badge" data-service="tmdb" role="status">Not tested</span></p>
				</td></tr>
				<tr><th scope="row">Publishing</th><td><label><input type="checkbox" name="enabled" value="1" <?php checked( $enabled ); ?>> Automatically publish verified news</label></td></tr>
			</table>
			<?php submit_button( 'Save Newsroom Settings' ); ?>
		</form>
		<h2>Manual check</h2>
		<p>A dry run checks eligible sources and previews results without creating posts or uploading media.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="tfbz_newsroom_run">
			<?php wp_nonce_field( 'tfbz_newsroom_run' ); ?>
			<label><input type="checkbox" name="publish" value="1" <?php disabled( ! $enabled ); ?>> Publish approved stories on this run</label>
			<?php submit_button( 'Run Editorial Sync Now', 'secondary' ); ?>
		</form>
		<?php if ( $manual ) : ?>
			<h3>Latest manual run</h3>
			<p><?php echo esc_html( $manual['status'] ?? 'Complete' ); ?> · <?php echo esc_html( tfbz_editorial_display_time( $manual['checked_at'] ?? '' ) ); ?></p>
			<?php if ( $retry ) : ?>
				<p><strong><?php echo esc_html( $retry['video_id'] . ' · ' . $retry['status'] ); ?></strong>
					<?php if ( ! empty( $retry['id'] ) ) : ?>
						<a href="<?php echo esc_url( get_edit_post_link( (int) $retry['id'], 'raw' ) ); ?>">Open article</a>
					<?php endif; ?>
				</p>
			<?php endif; ?>
			<table class="widefat striped"><thead><tr><th>Video or brief</th><th>Result</th><th>Actions</th></tr></thead><tbody>
			<?php foreach ( array_merge( $manual['results'] ?? array(), $manual['second_hand']['results'] ?? array(), $manual['discovery']['results'] ?? array() ) as $result ) : ?>
				<tr><td><?php echo esc_html( $result['video_title'] ?? $result['title'] ?? $result['event_id'] ?? $result['studio'] ?? '' ); ?>
					<?php if ( in_array( $result['source_tier'] ?? '', array( 'primary', 'secondary' ), true ) ) : ?>
						<span class="tfbz-connection-badge"><?php echo 'primary' === $result['source_tier'] ? '1st-Hand Official' : '2nd-Hand RSS'; ?></span>
					<?php endif; ?>
					</td><td><?php echo esc_html( $result['status'] ?? '' ); ?>
						<?php if ( isset( $result['lead_count'] ) ) : ?>
							<br><small><?php echo esc_html( (string) $result['lead_count'] ); ?> leads returned</small>
						<?php endif; ?>
						<?php if ( ! empty( $result['planned_status'] ) && 'saved_as_draft_low_context' === $result['planned_status'] ) : ?>
							<br><small>Low context. This item would be saved as a draft.</small>
						<?php endif; ?>
						<?php if ( isset( $result['body_words'] ) ) : ?>
							<br><small><?php echo esc_html( (string) $result['body_words'] ); ?> words</small>
						<?php endif; ?>
						<?php if ( ! empty( $result['context_warning'] ) ) : ?>
							<br><small><?php echo esc_html( $result['context_warning'] ); ?></small>
						<?php endif; ?>
						<?php if ( ! empty( $result['artwork_warning'] ) ) : ?>
							<br><small>Artwork: <?php echo esc_html( $result['artwork_warning'] ); ?></small>
						<?php endif; ?>
						<?php if ( ! empty( $result['fallback_reason'] ) ) : ?>
							<br><small><?php echo esc_html( tfbz_newsroom_ai_status( $result['fallback_reason'] ) ); ?></small>
						<?php endif; ?>
						<?php foreach ( $result['ai_diagnostics'] ?? array() as $stage => $diagnostics ) : ?>
							<?php if ( ! empty( $diagnostics['model'] ) ) : ?>
								<br><small><?php echo esc_html( ucfirst( $stage ) . ' · ' . $diagnostics['model'] ); ?></small>
							<?php endif; ?>
							<?php foreach ( $diagnostics['attempts'] ?? array() as $attempt ) : ?>
								<br><small><?php echo esc_html( ucfirst( $stage ) . ' · ' . $attempt['model'] . ' · '
									. ( isset( $attempt['http_status'] ) ? 'HTTP ' . $attempt['http_status'] . ' · ' : '' )
									. ( ( $attempt['message'] ?? '' ) ?: tfbz_newsroom_ai_status( $attempt['error'] ) )
									. ( ! empty( $attempt['cached'] ) ? ' (cached)' : '' ) ); ?></small>
							<?php endforeach; ?>
						<?php endforeach; ?>
					</td><td>
					<?php if ( 'published' === ( $result['status'] ?? '' ) && ! empty( $result['url'] ) ) : ?>
						<a href="<?php echo esc_url( $result['url'] ); ?>">View published article</a>
					<?php elseif ( ! empty( $result['id'] ) && current_user_can( 'edit_post', (int) $result['id'] ) ) : ?>
						<a href="<?php echo esc_url( get_edit_post_link( (int) $result['id'], 'raw' ) ); ?>">Edit draft</a>
					<?php elseif ( ! empty( $result['video_id'] ) && 'already_covered' !== ( $result['status'] ?? '' ) ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="tfbz_newsroom_retry">
							<input type="hidden" name="video_id" value="<?php echo esc_attr( $result['video_id'] ); ?>">
							<?php wp_nonce_field( 'tfbz_newsroom_retry_' . $result['video_id'] ); ?>
							<button type="submit" class="button" name="retry_mode" value="draft">Draft Now</button>
							<?php if ( $enabled && current_user_can( 'publish_posts' ) ) : ?>
								<button type="submit" class="button" name="retry_mode" value="publish">Force Publish</button>
							<?php endif; ?>
						</form>
					<?php elseif ( ! empty( $result['url'] ) && 'secondary' === ( $result['source_tier'] ?? '' ) ) : ?>
						<a href="<?php echo esc_url( $result['url'] ); ?>" target="_blank" rel="noopener">Open source brief</a>
					<?php endif; ?>
					</td></tr>
			<?php endforeach; ?>
			</tbody></table>
			<p>Force Publish retries the upload even if it is older than 48 hours. Source, Telugu title, publication and duplicate checks still apply.</p>
		<?php endif; ?>
		<?php if ( $preview ) : ?>
			<details><summary>Latest dry-run report</summary><pre><?php echo esc_html( wp_json_encode( $preview, JSON_PRETTY_PRINT ) ); ?></pre></details>
		<?php endif; ?>
	</div>
	<?php
}
