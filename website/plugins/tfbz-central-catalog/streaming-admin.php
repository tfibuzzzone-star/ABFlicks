<?php
defined( 'ABSPATH' ) || exit;

function tfbz_ott_admin_plan_key(): string {
	return 'tfbz_ott_plan_' . get_current_user_id();
}

add_action( 'admin_post_tfbz_ott_plan', static function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'You cannot plan a catalogue backfill.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'tfbz_ott_plan' );
	$page = max( 1, absint( $_POST['batch'] ?? 1 ) );
	$raw_ids = sanitize_text_field( wp_unslash( $_POST['title_ids'] ?? '' ) );
	$ids = array_values( array_unique( array_filter( array_map( 'absint', preg_split( '/[,\s]+/', $raw_ids ) ) ) ) );
	$kind = 'movie' === ( $_POST['kind'] ?? '' ) ? 'movie' : 'tv';
	if ( count( $ids ) > 10 || ( $raw_ids && ! $ids ) || ( 'movie' === $kind && ! $ids ) ) {
		wp_die( 'Enter up to 10 valid title IDs for a targeted movie backfill.', '', array( 'response' => 400 ) );
	}
	$plan = tfbz_ott_backfill_plan( $kind, $page, 10, $ids );
	set_transient( tfbz_ott_admin_plan_key(), $plan, HOUR_IN_SECONDS );
	wp_safe_redirect( admin_url( 'tools.php?page=tfbz-ott-backfill' ) );
	exit;
} );

add_action( 'admin_post_tfbz_ott_apply', static function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'You cannot apply a catalogue backfill.', '', array( 'response' => 403 ) );
	}
	$key = tfbz_ott_admin_plan_key();
	$plan = get_transient( $key );
	if ( ! is_array( $plan ) || empty( $plan['changes'] ) ||
		! empty( $plan['result'] ) || home_url( '/' ) !== $plan['site'] || ! in_array( $plan['kind'], array( 'movie', 'tv' ), true ) ) {
		wp_die( 'Generate a new availability backfill plan before applying it.', '', array( 'response' => 409 ) );
	}
	check_admin_referer( 'tfbz_ott_apply_' . hash( 'sha256', wp_json_encode( $plan ) ) );
	foreach ( $plan['changes'] as $change ) {
		if ( ! current_user_can( 'edit_post', $change['id'] ) ) {
			wp_die( 'Your account cannot edit every title in this plan.', '', array( 'response' => 403 ) );
		}
	}
	$result = tfbz_catalog_lock( 'ott-admin-backfill:' . get_current_user_id(), static function () use ( $key, $plan ) {
		if ( get_transient( $key ) !== $plan ) {
			return new WP_Error( 'catalog_ott_plan_changed' );
		}
		$plan['result'] = tfbz_ott_backfill_apply( $plan );
		set_transient( $key, $plan, HOUR_IN_SECONDS );
		return true;
	} );
	if ( is_wp_error( $result ) ) {
		wp_die( 'A TV backfill is already running or the plan changed. Refresh and review the current result.', '', array( 'response' => 409 ) );
	}
	wp_safe_redirect( admin_url( 'tools.php?page=tfbz-ott-backfill' ) );
	exit;
} );

add_action( 'admin_menu', static function () {
	add_management_page( 'OTT Series Backfill', 'OTT Series Backfill', 'manage_options', 'tfbz-ott-backfill', static function () {
		$plan = get_transient( tfbz_ott_admin_plan_key() );
		?>
		<div class="wrap">
			<h1>OTT Series Backfill</h1>
			<p>Check Indian streaming providers and title metadata for published titles. Each batch checks up to 10 titles.</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="tfbz_ott_plan">
				<?php wp_nonce_field( 'tfbz_ott_plan' ); ?>
				<p><label>Format <select name="kind"><option value="tv">Series</option><option value="movie">Movies</option></select></label></p>
				<p><label>Title IDs <input type="text" name="title_ids" placeholder="Comma-separated IDs"></label></p>
				<label>Series batch <input type="number" name="batch" min="1" value="<?php echo esc_attr( $plan['page'] ?? 1 ); ?>"></label>
				<?php submit_button( 'Generate read-only plan', 'secondary', 'submit', false ); ?>
			</form>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="tfbz_catalog_flush_object_cache">
				<?php wp_nonce_field( 'tfbz_catalog_flush_object_cache' ); ?>
				<?php submit_button( 'Flush WordPress object cache', 'secondary' ); ?>
			</form>
			<?php if ( isset( $_GET['object-cache'] ) && 'flushed' === $_GET['object-cache'] ) : ?>
				<p role="status">WordPress object cache flushed.</p>
			<?php endif; ?>
			<?php if ( is_array( $plan ) ) : ?>
				<h2>Backfill plan</h2>
				<p><?php echo esc_html( sprintf( '%1$d titles scanned, %2$d planned changes, %3$d source failures.', $plan['scanned'], count( $plan['changes'] ), count( $plan['failed_ids'] ) ) ); ?></p>
				<?php if ( isset( $plan['result'] ) ) : ?>
					<p role="status"><?php echo esc_html( sprintf( '%1$d titles applied and verified, %2$d failed.', count( $plan['result']['applied_ids'] ), count( $plan['result']['failed_ids'] ) ) ); ?></p>
				<?php elseif ( $plan['changes'] ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="tfbz_ott_apply">
						<?php
						wp_nonce_field( 'tfbz_ott_apply_' . hash( 'sha256', wp_json_encode( $plan ) ) );
						submit_button( 'Apply reviewed batch', 'primary', 'submit', false );
						?>
					</form>
				<?php endif; ?>
				<pre id="tfbz-ott-plan"><?php echo esc_html( wp_json_encode( $plan, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ); ?></pre>
			<?php endif; ?>
		</div>
		<?php
	} );
} );


add_action( 'admin_post_tfbz_catalog_flush_object_cache', static function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Insufficient permissions.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'tfbz_catalog_flush_object_cache' );
	$ok = wp_cache_flush();
	wp_safe_redirect( add_query_arg( 'object-cache', $ok ? 'flushed' : 'failed', admin_url( 'tools.php?page=tfbz-ott-backfill' ) ) );
	exit;
} );
