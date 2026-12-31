<?php
/**
 * Plugin Name: TFIBuzzZone TMDB Connection
 * Description: Verify and manage the server-side TMDB connection for TFIBuzzZone.
 * Version: 1.2.0
 * Requires PHP: 8.0
 */

defined( 'ABSPATH' ) || exit;

const TFBZ_TMDB_CONNECTION_OPTION = 'tfbz_tmdb_read_token';
const TFBZ_TMDB_CONNECTION_PAGE = 'tfbz-tmdb-connection';

require_once __DIR__ . '/daily-import.php';

add_action( 'admin_menu', 'tfbz_tmdb_add_connection_page' );
add_action( 'admin_post_tfbz_tmdb_connection', 'tfbz_tmdb_handle_connection' );
register_uninstall_hook( __FILE__, 'tfbz_tmdb_remove_connection' );

function tfbz_tmdb_add_connection_page(): void {
	add_management_page(
		'TFIBuzzZone TMDB',
		'TFIBuzzZone TMDB',
		'manage_options',
		TFBZ_TMDB_CONNECTION_PAGE,
		'tfbz_tmdb_render_connection_page'
	);
}

function tfbz_tmdb_handle_connection(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'You cannot manage this connection.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'tfbz_tmdb_connection' );

	$operation = $_POST['operation'] ?? '';
	$stored = get_option( TFBZ_TMDB_CONNECTION_OPTION, '' );
	$submitted = $_POST['read_token'] ?? '';
	$token = is_string( $submitted ) ? trim( wp_unslash( $submitted ) ) : '';
	$status = 'invalid_input';

	if ( 'remove' === $operation ) {
		tfbz_tmdb_remove_connection();
		$status = 'removed';
	} elseif ( 'test' === $operation ) {
		$status = tfbz_tmdb_verify_connection( is_string( $stored ) ? $stored : '' );
	} elseif ( 'connect' === $operation ) {
		$status = tfbz_tmdb_verify_connection( $token );
		if ( 'verified' === $status && $token !== $stored ) {
			update_option( TFBZ_TMDB_CONNECTION_OPTION, $token, false );
			if ( get_option( TFBZ_TMDB_CONNECTION_OPTION ) !== $token ) {
				$status = 'storage_error';
			}
		}
	}

	wp_safe_redirect(
		add_query_arg( array( 'page' => TFBZ_TMDB_CONNECTION_PAGE, 'status' => $status ), admin_url( 'tools.php' ) )
	);
	exit;
}

function tfbz_tmdb_verify_connection( string $token ): string {
	$result = tfbz_tmdb_request( $token, 'configuration' );
	if ( is_string( $result ) ) {
		return $result;
	}

	return is_string( $result['images']['secure_base_url'] ?? null ) ? 'verified' : 'request_failed';
}

function tfbz_tmdb_request( string $token, string $path, array $query = array() ): array|string {
	if ( ! preg_match( '#^[A-Za-z0-9._~+/=-]{32,4096}$#D', $token ) ) {
		return 'invalid_input';
	}

	$url = 'https://api.themoviedb.org/3/' . $path;
	if ( $query ) {
		$url .= '?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 );
	}
	$response = wp_remote_get(
		$url,
		array(
			'headers' => array( 'Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json' ),
			'timeout' => 5,
			'redirection' => 0,
			'limit_response_size' => 524288,
		)
	);
	if ( is_wp_error( $response ) ) {
		return 'request_failed';
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( 401 === $code || 403 === $code ) {
		return 'rejected';
	}
	if ( 429 === $code ) {
		return 'rate_limited';
	}

	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( 200 !== $code || ! is_array( $body ) ) {
		return 'request_failed';
	}

	return $body;
}

function tfbz_tmdb_discover_upcoming( string $token, string $start, string $end, int $page = 1 ): array|string {
	$result = tfbz_tmdb_request(
		$token,
		'discover/movie',
		array(
			'region' => 'IN',
			'with_original_language' => 'te',
			'with_release_type' => '2|3',
			'release_date.gte' => $start,
			'release_date.lte' => $end,
			'sort_by' => 'release_date.asc',
			'page' => $page,
		)
	);
	if ( is_string( $result ) ) {
		return $result;
	}

	return is_array( $result['results'] ?? null ) ? $result : 'request_failed';
}

function tfbz_tmdb_indian_release( string $token, array $film, string $start, string $end ): array|string|null {
	$id = $film['id'] ?? null;
	$title = $film['title'] ?? null;
	if ( ! is_int( $id ) || $id < 1 || ! is_string( $title ) || '' === trim( $title )
		|| 'te' !== ( $film['original_language'] ?? '' ) ) {
		return null;
	}
	$releases = tfbz_tmdb_request( $token, 'movie/' . $id . '/release_dates' );
	if ( is_string( $releases ) ) {
		return $releases;
	}
	if ( ! is_array( $releases['results'] ?? null ) ) {
		return 'request_failed';
	}

	$dates = array();
	foreach ( $releases['results'] as $country ) {
		if ( 'IN' !== ( $country['iso_3166_1'] ?? '' ) || ! is_array( $country['release_dates'] ?? null ) ) {
			continue;
		}
		foreach ( $country['release_dates'] as $release ) {
			$timestamp = $release['release_date'] ?? '';
			if ( ! is_string( $timestamp ) || ! in_array( $release['type'] ?? null, array( 2, 3 ), true ) ) {
				continue;
			}
			$date = substr( $timestamp, 0, 10 );
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $date ) && $date >= $start && $date <= $end ) {
				$dates[] = $date;
			}
		}
	}

	return $dates ? array( 'id' => $id, 'title' => trim( $title ), 'date' => min( $dates ) ) : null;
}

function tfbz_tmdb_upcoming_preview( string $token, string $start, string $end ): array|string {
	$discovery = tfbz_tmdb_discover_upcoming( $token, $start, $end );
	if ( is_string( $discovery ) ) {
		return $discovery;
	}

	$rows = array();
	$skipped = 0;
	foreach ( array_slice( $discovery['results'], 0, 6 ) as $film ) {
		if ( ! is_array( $film ) ) {
			continue;
		}
		$row = tfbz_tmdb_indian_release( $token, $film, $start, $end );
		if ( is_array( $row ) ) {
			$rows[ $row['id'] ] = $row;
		} elseif ( is_string( $row ) ) {
			if ( 'rate_limited' === $row || 'rejected' === $row ) {
				return $row;
			}
			$skipped++;
		}
	}
	usort( $rows, static fn( $left, $right ) => strcmp( $left['date'], $right['date'] ) );

	return array( 'rows' => array_slice( $rows, 0, 5 ), 'skipped' => $skipped );
}

function tfbz_tmdb_remove_connection(): void {
	delete_option( TFBZ_TMDB_CONNECTION_OPTION );
	tfbz_tmdb_clear_import_schedule();
}

function tfbz_tmdb_render_connection_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'You cannot manage this connection.', '', array( 'response' => 403 ) );
	}

	$status = $_GET['status'] ?? '';
	$messages = array(
		'verified' => 'WordPress successfully reached TMDB and verified the token.',
		'removed' => 'The saved token was removed from WordPress.',
		'invalid_input' => 'Enter the API Read Access Token from your TMDB API settings.',
		'rejected' => 'TMDB rejected the token. Check the token and your TMDB access.',
		'rate_limited' => 'TMDB is rate limiting requests. Try again later.',
		'request_failed' => 'WordPress could not verify the token with TMDB. Try again later.',
		'storage_error' => 'TMDB accepted the token, but WordPress could not save it.',
	);
	$has_token = (bool) get_option( TFBZ_TMDB_CONNECTION_OPTION, '' );
	$preview = null;
	if ( 'preview' === ( $_POST['tfbz_tmdb_preview'] ?? '' ) ) {
		check_admin_referer( 'tfbz_tmdb_preview' );
		$day = new DateTimeImmutable( 'today', new DateTimeZone( 'Asia/Kolkata' ) );
		$preview = tfbz_tmdb_upcoming_preview(
			(string) get_option( TFBZ_TMDB_CONNECTION_OPTION, '' ),
			$day->format( 'Y-m-d' ),
			$day->modify( '+90 days' )->format( 'Y-m-d' )
		);
	}
	?>
	<div class="wrap">
		<h1>TFIBuzzZone TMDB</h1>
		<p><?php echo $has_token ? 'A TMDB token is saved.' : 'Enter a TMDB token to connect WordPress.'; ?></p>
		<?php if ( is_string( $status ) && isset( $messages[ $status ] ) ) : ?>
			<div class="notice <?php echo in_array( $status, array( 'verified', 'removed' ), true ) ? 'notice-success' : 'notice-error'; ?>">
				<p><?php echo esc_html( $messages[ $status ] ); ?></p>
			</div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="tfbz_tmdb_connection">
			<?php wp_nonce_field( 'tfbz_tmdb_connection' ); ?>
			<label for="tfbz-tmdb-read-token">API Read Access Token</label>
			<p><input id="tfbz-tmdb-read-token" class="regular-text" type="password" name="read_token" autocomplete="off"></p>
			<p>
				<button class="button button-primary" type="submit" name="operation" value="connect">Test and save token</button>
				<?php if ( $has_token ) : ?>
					<button class="button" type="submit" name="operation" value="test">Test saved connection</button>
					<button class="button" type="submit" name="operation" value="remove">Remove saved token</button>
				<?php endif; ?>
			</p>
		</form>
		<?php tfbz_tmdb_render_daily_import( $has_token ); ?>
		<?php if ( $has_token ) : ?>
			<h2>Upcoming Telugu films preview</h2>
			<p>Check up to five titles with theatrical release dates listed for India by TMDB.</p>
			<form method="post" action="<?php echo esc_url( add_query_arg( 'page', TFBZ_TMDB_CONNECTION_PAGE, admin_url( 'tools.php' ) ) ); ?>">
				<?php wp_nonce_field( 'tfbz_tmdb_preview' ); ?>
				<button class="button" type="submit" name="tfbz_tmdb_preview" value="preview">Preview titles and Indian release dates</button>
			</form>
		<?php endif; ?>
		<?php if ( is_string( $preview ) ) : ?>
			<p role="status"><?php echo esc_html( $messages[ $preview ] ); ?></p>
		<?php elseif ( is_array( $preview ) ) : ?>
			<?php if ( $preview['skipped'] ) : ?>
				<p role="status"><?php echo esc_html( $preview['skipped'] . ' candidate release-date checks could not be completed.' ); ?></p>
			<?php endif; ?>
			<?php if ( $preview['rows'] ) : ?>
				<table class="widefat striped">
					<thead><tr><th>Film</th><th>Indian theatrical release date</th></tr></thead>
					<tbody>
					<?php foreach ( $preview['rows'] as $row ) : ?>
						<tr><td><a href="<?php echo esc_url( 'https://www.themoviedb.org/movie/' . $row['id'] ); ?>"><?php echo esc_html( $row['title'] ); ?></a></td>
							<td><?php echo esc_html( $row['date'] ); ?></td></tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php else : ?>
				<p role="status">No matching Indian theatrical dates were verified in this preview.</p>
			<?php endif; ?>
			<p>Source: TMDB. Preview data is shown for editorial review.</p>
		<?php endif; ?>
	</div>
	<?php
}
