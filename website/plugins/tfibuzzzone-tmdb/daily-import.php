<?php

defined( 'ABSPATH' ) || exit;

const TFBZ_TMDB_DAILY_HOOK = 'tfbz_tmdb_daily_upcoming_import';
const TFBZ_TMDB_DAILY_SNAPSHOT = 'tfbz_tmdb_daily_upcoming_snapshot';
const TFBZ_TMDB_DAILY_RESULT = 'tfbz_tmdb_daily_upcoming_result';
const TFBZ_TMDB_DAILY_LOCK = 'tfbz_tmdb_daily_upcoming_lock';

add_action( TFBZ_TMDB_DAILY_HOOK, 'tfbz_tmdb_run_daily_import' );
add_action( 'admin_post_tfbz_tmdb_daily_import', 'tfbz_tmdb_handle_daily_import' );
register_deactivation_hook( __DIR__ . '/tfibuzzzone-tmdb.php', 'tfbz_tmdb_clear_import_schedule' );

function tfbz_tmdb_clear_import_schedule(): void {
	wp_clear_scheduled_hook( TFBZ_TMDB_DAILY_HOOK );
}

function tfbz_tmdb_handle_daily_import(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'You cannot manage this import.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'tfbz_tmdb_daily_import' );

	$operation = $_POST['operation'] ?? '';
	$status = 'missing_token';
	if ( 'disable' === $operation ) {
		$cleared = wp_clear_scheduled_hook( TFBZ_TMDB_DAILY_HOOK, array(), true );
		$status = is_wp_error( $cleared ) ? 'schedule_error' : 'disabled';
	} elseif ( get_option( TFBZ_TMDB_CONNECTION_OPTION, '' ) ) {
		if ( 'enable' === $operation ) {
			$next = new DateTimeImmutable( 'today 08:30', new DateTimeZone( 'Asia/Singapore' ) );
			if ( $next->getTimestamp() <= time() ) {
				$next = $next->modify( '+1 day' );
			}
			$scheduled = wp_next_scheduled( TFBZ_TMDB_DAILY_HOOK )
				|| true === wp_schedule_event( $next->getTimestamp(), 'daily', TFBZ_TMDB_DAILY_HOOK, array(), true );
			$status = $scheduled ? 'enabled' : 'schedule_error';
		} elseif ( 'run' === $operation ) {
			$status = tfbz_tmdb_run_daily_import();
		}
	}
	wp_safe_redirect(
		add_query_arg( array( 'page' => TFBZ_TMDB_CONNECTION_PAGE, 'daily_status' => $status ), admin_url( 'tools.php' ) )
	);
	exit;
}

function tfbz_tmdb_collect_upcoming( string $token, string $start, string $end ): array|string {
	$rows = array();
	$checked = array();
	$pages = 1;
	$deadline = microtime( true ) + 42;
	for ( $page = 1; $page <= $pages; $page++ ) {
		$discovery = tfbz_tmdb_discover_upcoming( $token, $start, $end, $page );
		if ( is_string( $discovery ) ) {
			return $discovery;
		}
		$pages = $discovery['total_pages'] ?? null;
		if ( ! is_int( $pages ) || $pages < 0 || ( $pages < $page && $discovery['results'] ) ) {
			return 'request_failed';
		}
		if ( $pages > 3 ) {
			return 'coverage_limit';
		}
		foreach ( $discovery['results'] as $film ) {
			if ( ! is_array( $film ) || ! is_int( $film['id'] ?? null ) ) {
				return 'request_failed';
			}
			if ( isset( $checked[ $film['id'] ] ) ) {
				continue;
			}
			if ( microtime( true ) >= $deadline ) {
				return 'time_limit';
			}
			$checked[ $film['id'] ] = true;
			$row = tfbz_tmdb_indian_release( $token, $film, $start, $end );
			if ( is_string( $row ) ) {
				return $row;
			}
			if ( is_array( $row ) ) {
				$rows[ $row['id'] ] = $row;
			}
		}
	}
	ksort( $rows );
	return $rows;
}

function tfbz_tmdb_upcoming_changes( array $snapshot, array $rows ): array {
	$changes = array();
	foreach ( $rows as $id => $row ) {
		$old_date = $snapshot[ $id ]['date'] ?? '';
		if ( $old_date !== $row['date'] ) {
			$changes[] = $row + array( 'previous_date' => $old_date );
		}
	}
	return $changes;
}

function tfbz_tmdb_create_review_draft( array $changes ): int {
	if ( ! post_type_exists( 'tfbz_source_batch' ) ) {
		return 0;
	}
	$fingerprint = hash( 'sha256', (string) wp_json_encode( $changes ) );
	$existing = get_posts(
		array(
			'post_type' => 'tfbz_source_batch',
			'post_status' => array( 'draft', 'pending', 'private', 'publish', 'trash' ),
			'fields' => 'ids',
			'numberposts' => 1,
			'meta_key' => '_tfbz_tmdb_changes_hash',
			'meta_value' => $fingerprint,
		)
	);
	if ( $existing ) {
		return (int) $existing[0];
	}

	$content = '<!-- wp:paragraph --><p>TMDB-listed Telugu films and Indian theatrical dates checked on '
		. esc_html( wp_date( 'j F Y', null, new DateTimeZone( 'Asia/Kolkata' ) ) )
		. '. Verify release dates with official announcements before publication.</p><!-- /wp:paragraph -->';
	foreach ( $changes as $movie ) {
		$label = $movie['previous_date']
			? 'Date changed from ' . $movie['previous_date'] . ' to ' . $movie['date']
			: 'New listing for ' . $movie['date'];
		$content .= "\n\n" . '<!-- wp:paragraph --><p><a href="'
			. esc_url( 'https://www.themoviedb.org/movie/' . $movie['id'] )
			. '">' . esc_html( $movie['title'] ) . '</a> · ' . esc_html( $label ) . '</p><!-- /wp:paragraph -->';
	}
	$post = wp_insert_post(
		wp_slash(
			array(
				'post_type' => 'tfbz_source_batch',
				'post_status' => 'draft',
				'post_title' => 'TMDB · Upcoming Telugu films · ' . wp_date( 'j F Y', null, new DateTimeZone( 'Asia/Kolkata' ) ),
				'post_content' => $content,
				'meta_input' => array( '_tfbz_tmdb_changes_hash' => $fingerprint ),
			)
		),
		true
	);
	return is_wp_error( $post ) ? 0 : (int) $post;
}

function tfbz_tmdb_run_daily_import(): string {
	global $wpdb;
	$lock = wp_json_encode( array( 'expires' => time() + 300, 'owner' => wp_generate_uuid4() ) );
	$previous = get_option( TFBZ_TMDB_DAILY_LOCK, '' );
	if ( $previous && (int) ( json_decode( $previous, true )['expires'] ?? 0 ) < time() ) {
		// Clear only the expired value observed by this request.
		$wpdb->delete( $wpdb->options, array( 'option_name' => TFBZ_TMDB_DAILY_LOCK, 'option_value' => $previous ) );
		wp_cache_delete( TFBZ_TMDB_DAILY_LOCK, 'options' );
	}
	if ( ! add_option( TFBZ_TMDB_DAILY_LOCK, $lock, '', false ) ) {
		return 'busy';
	}
	try {
		$result = tfbz_tmdb_check_daily_changes();
		$result['time'] = time();
		update_option( TFBZ_TMDB_DAILY_RESULT, $result, false );
		return $result['status'];
	} finally {
		$wpdb->delete( $wpdb->options, array( 'option_name' => TFBZ_TMDB_DAILY_LOCK, 'option_value' => $lock ) );
		wp_cache_delete( TFBZ_TMDB_DAILY_LOCK, 'options' );
	}
}

function tfbz_tmdb_check_daily_changes(): array {
	$token = get_option( TFBZ_TMDB_CONNECTION_OPTION, '' );
	if ( ! is_string( $token ) || '' === $token ) {
		return array( 'status' => 'missing_token' );
	}
	$today = new DateTimeImmutable( 'today', new DateTimeZone( 'Asia/Kolkata' ) );
	$rows = tfbz_tmdb_collect_upcoming( $token, $today->format( 'Y-m-d' ), $today->modify( '+90 days' )->format( 'Y-m-d' ) );
	if ( is_string( $rows ) ) {
		return array( 'status' => $rows );
	}

	$snapshot = (array) get_option( TFBZ_TMDB_DAILY_SNAPSHOT, array() );
	$changes = tfbz_tmdb_upcoming_changes( $snapshot, $rows );
	$draft = $changes ? tfbz_tmdb_create_review_draft( $changes ) : 0;
	if ( $changes && ! $draft ) {
		return array( 'status' => 'draft_failed' );
	}
	$cutoff = $today->modify( '-180 days' )->format( 'Y-m-d' );
	$next = array_filter( array_replace( $snapshot, $rows ), static fn( $movie ) => $movie['date'] >= $cutoff );
	if ( $next !== $snapshot && ! update_option( TFBZ_TMDB_DAILY_SNAPSHOT, $next, false )
		&& get_option( TFBZ_TMDB_DAILY_SNAPSHOT, array() ) !== $next ) {
		return array( 'status' => 'snapshot_failed', 'draft' => $draft );
	}
	return array( 'status' => $draft ? 'draft_saved' : 'no_changes', 'draft' => $draft, 'count' => count( $changes ) );
}

function tfbz_tmdb_render_daily_import( bool $has_token ): void {
	$messages = array(
		'enabled' => 'Daily check scheduled.',
		'disabled' => 'Daily check disabled.',
		'schedule_error' => 'WordPress could not change the schedule.',
		'missing_token' => 'Save a TMDB token before running the import.',
		'invalid_input' => 'The saved TMDB token is invalid.',
		'busy' => 'Another check is in progress.',
		'draft_saved' => 'A private draft was saved for editorial review.',
		'no_changes' => 'Check completed. No new listings or date changes.',
		'request_failed' => 'TMDB did not return a complete result. Saved dates were kept.',
		'rejected' => 'TMDB rejected the saved token.',
		'rate_limited' => 'TMDB rate limited the check. Saved dates were kept.',
		'coverage_limit' => 'The check reached its page limit. Saved dates were kept.',
		'time_limit' => 'The check took too long. Saved dates were kept.',
		'draft_failed' => 'WordPress could not create the review draft.',
		'snapshot_failed' => 'WordPress could not save the date history.',
	);
	$next = wp_next_scheduled( TFBZ_TMDB_DAILY_HOOK );
	$result = (array) get_option( TFBZ_TMDB_DAILY_RESULT, array() );
	$status = $_GET['daily_status'] ?? '';
	$timezone = new DateTimeZone( 'Asia/Singapore' );
	?>
	<h2>Daily Upcoming Movies check</h2>
	<p>Checks the next 90 days for Telugu films with Indian theatrical dates. Changes go to an editorial draft.</p>
	<p><?php echo $next ? esc_html( 'Next scheduled check: ' . wp_date( 'j M Y, g:i a T', $next, $timezone ) ) : 'Daily check is disabled.'; ?></p>
	<?php if ( is_string( $status ) && isset( $messages[ $status ] ) ) : ?>
		<p role="status"><?php echo esc_html( $messages[ $status ] ); ?></p>
	<?php endif; ?>
	<?php if ( isset( $result['time'], $messages[ $result['status'] ] ) ) : ?>
		<p><?php echo esc_html( 'Last run: ' . wp_date( 'j M Y, g:i a T', $result['time'], $timezone ) . ' — ' . $messages[ $result['status'] ] ); ?></p>
		<?php if ( ! empty( $result['draft'] ) && ( $draft_link = get_edit_post_link( $result['draft'], 'raw' ) ) ) : ?>
			<p><a href="<?php echo esc_url( $draft_link ); ?>">Open the last review draft</a></p>
		<?php endif; ?>
	<?php endif; ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="tfbz_tmdb_daily_import">
		<?php wp_nonce_field( 'tfbz_tmdb_daily_import' ); ?>
		<?php if ( $next ) : ?>
			<button class="button" type="submit" name="operation" value="disable">Disable daily check</button>
		<?php elseif ( $has_token ) : ?>
			<button class="button button-primary" type="submit" name="operation" value="enable">Enable daily check</button>
		<?php endif; ?>
		<?php if ( $has_token ) : ?>
			<button class="button" type="submit" name="operation" value="run">Run Upcoming Movies check now</button>
		<?php endif; ?>
	</form>
	<?php
}
