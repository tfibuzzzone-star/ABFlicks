<?php
/**
 * Plugin Name: TFIBuzzZone TMDB Historical Backfill
 * Description: Preview historical Telugu movie batches and stage missing records as catalog drafts.
 * Version: 0.1.4
 * Requires PHP: 8.0
 */

defined( 'ABSPATH' ) || exit;

final class TFBZ_TMDB_Backfill {
	const PAGE = 'tfbz-tmdb-backfill';
	const FIRST_YEAR = 2026;
	const LAST_YEAR = 2015;
	const MAX_PAGE = 500;
	const ID_META = '_tfbz_tmdb_movie_id';
	const CLEARANCE_OPTION = 'tfbz_tmdb_backfill_clearance';

	public static function menu(): void {
		add_management_page( 'TMDB Historical Backfill', 'TMDB Historical Backfill', 'manage_options', self::PAGE, array( self::class, 'screen' ) );
	}

	public static function screen(): void {
		$type = get_post_type_object( 'tfbz_movie' );
		if ( ! current_user_can( 'manage_options' ) || ! $type || ! current_user_can( $type->cap->create_posts ) ) {
			wp_die( 'You need permission to create movie records.' );
		}

		echo '<div class="wrap"><h1>TMDB Historical Backfill</h1>';
		$reference = defined( 'TFBZ_TMDB_BACKFILL_CLEARANCE' ) ? TFBZ_TMDB_BACKFILL_CLEARANCE : get_option( self::CLEARANCE_OPTION, '' );
		if ( isset( $_POST['record_clearance'] ) ) {
			check_admin_referer( self::PAGE );
			$reference = isset( $_POST['clearance_reference'] ) && is_string( $_POST['clearance_reference'] )
				? sanitize_text_field( wp_unslash( $_POST['clearance_reference'] ) ) : '';
			if ( $reference ) {
				update_option( self::CLEARANCE_OPTION, $reference, false );
			}
		}
		if ( ! is_string( $reference ) || '' === trim( $reference ) ) {
			echo '<p>Record the Source Register reference for the TMDB access used by this importer.</p>';
			echo '<form method="post" action="' . esc_url( admin_url( 'tools.php?page=' . self::PAGE ) ) . '">';
			wp_nonce_field( self::PAGE );
			echo '<p><label>Source Register reference <input type="text" name="clearance_reference" class="regular-text" required></label></p>';
			submit_button( 'Record reference and enable draft importer', 'primary', 'record_clearance' );
			echo '</form></div>';
			return;
		}
		if ( ! function_exists( 'tfbz_tmdb_request' ) || ! defined( 'TFBZ_TMDB_CONNECTION_OPTION' ) ) {
			echo '<p>The TFIBuzzZone TMDB Connection plugin is required.</p></div>';
			return;
		}

		$year = isset( $_POST['year'] ) ? (int) $_POST['year'] : self::FIRST_YEAR;
		$page = isset( $_POST['batch_page'] ) ? (int) $_POST['batch_page'] : 1;
		$action = isset( $_POST['batch_action'] ) && is_string( $_POST['batch_action'] ) ? $_POST['batch_action'] : '';
		$batch = null;
		if ( in_array( $action, array( 'preview', 'stage', 'run' ), true ) ) {
			check_admin_referer( self::PAGE );
			if ( ! self::valid_batch( $year, $page ) ) {
				$batch = new WP_Error( 'batch', 'Choose a year from 2026 through 2015 and a page from 1 through 500.' );
			} elseif ( 'run' === $action ) {
				$batch = self::run( $year, $page );
				$year = $batch['year'];
				$page = $batch['page'];
			} elseif ( 'preview' === $action ) {
				$batch = self::preview( $year, $page );
			} else {
				$batch = self::stage( $year, $page );
			}
		}

		echo '<p>Telugu-original films by TMDB primary release year. One TMDB result page per preview.</p>';
		TFBZ_TMDB_Movie_Detail::controls();
		self::publication_screen( $type );
		if ( is_wp_error( $batch ) ) {
			echo '<p role="alert">' . esc_html( $batch->get_error_message() ) . '</p>';
		}
		self::form( 'preview', $year, $page, 'Preview batch' );
		if ( is_array( $batch ) ) {
			foreach ( $batch['messages'] as $message ) {
				echo '<p role="status">' . esc_html( $message ) . '</p>';
			}
			if ( 'preview' === $action && $batch['rows'] ) {
				echo '<table class="widefat striped"><thead><tr><th>Title</th><th>Release</th><th>Result</th></tr></thead><tbody>';
				foreach ( $batch['rows'] as $row ) {
					echo '<tr><td><a href="' . esc_url( self::source( $row['id'] ) ) . '">' . esc_html( $row['title'] ) . '</a></td><td>' .
						esc_html( $row['date'] ) . '</td><td>' . esc_html( $row['result'] ) . '</td></tr>';
				}
				echo '</tbody></table>';
				if ( $batch['ready'] ) {
					self::form( 'stage', $year, $page, 'Create drafts from this preview', $batch['key'] );
				}
			}
			if ( ! empty( $batch['retry'] ) ) {
				self::form( 'preview', $year, $page, 'Preview this page again' );
			} elseif ( $page < $batch['pages'] ) {
				self::form( 'preview', $year, $page + 1, 'Preview next page' );
				self::form( 'run', $year, $page + 1, 'Continue draft backfill' );
			} elseif ( $year > self::LAST_YEAR ) {
				self::form( 'preview', $year - 1, 1, 'Preview ' . ( $year - 1 ) );
				self::form( 'run', $year - 1, 1, 'Continue draft backfill' );
			}
		}
		echo '</div>';
	}

	public static function render_movie_source( string $html, array $block, WP_Block $instance ): string {
		if ( ! is_singular( 'tfbz_movie' ) || ! in_array( 'dz-syn', explode( ' ', $block['attrs']['className'] ?? '' ), true ) ) {
			return $html;
		}
		$post = (int) ( $instance->context['postId'] ?? 0 );
		$id = (int) get_post_meta( $post, self::ID_META, true );
		if ( $id < 1 || get_queried_object_id() !== $post ) {
			return $html;
		}
		$date = (string) get_post_meta( $post, 'tfbz_release_date', true );
		$release = DateTimeImmutable::createFromFormat( '!Y-m-d', $date );
		$details = $release && $release->format( 'Y-m-d' ) === $date
			? 'TMDB lists a release date of ' . $release->format( 'j F Y' ) . '. ' : '';
		return '<p class="tfbz-tmdb-movie-source">' . esc_html( $details ) . '<a href="' .
			esc_url( self::source( $id ) ) . '">View film source on TMDB</a></p>';
	}

	private static function publication_screen( WP_Post_Type $type ): void {
		if ( ! current_user_can( $type->cap->publish_posts ) ) {
			return;
		}
		echo '<h2>Publish reviewed movie drafts</h2>';
		echo '<p>Publish one year at a time. Only backfill drafts with valid TMDB IDs, matching source links and a Telugu release-year assignment are included.</p>';
		if ( isset( $_POST['publish_backfill_year'] ) ) {
			check_admin_referer( self::PAGE . '-publish' );
			$year = (int) ( $_POST['publish_year'] ?? 0 );
			$messages = self::valid_batch( $year, 1 ) ? self::publish_year( $year ) : array( 'Choose a year from 2026 through 2015.' );
			foreach ( $messages as $message ) {
				echo '<p class="tfbz-publish-result" role="status">' . esc_html( $message ) . '</p>';
			}
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'tools.php?page=' . self::PAGE ) ) . '">';
		wp_nonce_field( self::PAGE . '-publish' );
		echo '<label>Publication year <select name="publish_year">';
		for ( $year = self::FIRST_YEAR; $year >= self::LAST_YEAR; --$year ) {
			echo '<option value="' . esc_attr( (string) $year ) . '">' . esc_html( (string) $year ) . '</option>';
		}
		echo '</select></label> ';
		submit_button( 'Publish reviewed drafts for this year', 'secondary', 'publish_backfill_year', false );
		echo '</form>';
	}

	private static function publish_year( int $year ): array {
		$lock = 'tfbz_tmdb_backfill_running';
		if ( ! add_option( $lock, '1', '', false ) ) {
			return array( 'A backfill operation is already running.' );
		}
		try {
			$drafts = get_posts( array(
				'post_type' => 'tfbz_movie', 'post_status' => 'draft',
				'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC',
				'meta_key' => self::ID_META, 'suppress_filters' => true,
				'tax_query' => array(
					array( 'taxonomy' => 'tfbz_film_year', 'field' => 'slug', 'terms' => (string) $year ),
					array( 'taxonomy' => 'tfbz_film_language', 'field' => 'slug', 'terms' => 'telugu' ),
				),
			) );
			$published = self::catalog( $year, array( 'publish', 'future', 'private' ) );
			$messages = array();
			$count = 0;
			foreach ( $drafts as $draft ) {
				$id = (int) get_post_meta( $draft->ID, self::ID_META, true );
				$date = (string) get_post_meta( $draft->ID, 'tfbz_release_date', true );
				$source = get_post_meta( $draft->ID, 'tfbz_source_url', true );
				$release = DateTimeImmutable::createFromFormat( '!Y-m-d', $date );
				$row = array( 'id' => $id, 'title' => $draft->post_title, 'original' => '' );
				if ( $id < 1 || self::source( $id ) !== $source ||
					! $release || $release->format( 'Y-m-d' ) !== $date || (int) $release->format( 'Y' ) !== $year ||
					! current_user_can( 'edit_post', $draft->ID ) || self::match( $row, $published ) ) {
					$messages[] = sprintf( 'Draft %d needs manual review before publication.', $draft->ID );
					continue;
				}
				$result = wp_update_post( array( 'ID' => $draft->ID, 'post_status' => 'publish' ), true );
				if ( is_wp_error( $result ) || ! $result || 'publish' !== get_post_status( $draft->ID ) ) {
					$messages[] = sprintf( 'Draft %d could not be published.', $draft->ID );
					continue;
				}
				self::index( $published, $id, array( $draft->post_title ) );
				++$count;
			}
			array_unshift( $messages, sprintf( '%d: %d published, %d need review.', $year, $count, count( $messages ) ) );
			return $messages;
		} finally {
			delete_option( $lock );
		}
	}

	private static function form( string $action, int $year, int $page, string $label, string $key = '' ): void {
		echo '<form method="post" action="' . esc_url( admin_url( 'tools.php?page=' . self::PAGE ) ) . '" style="margin:1em 0">';
		wp_nonce_field( self::PAGE );
		if ( 'Preview batch' !== $label ) {
			echo '<input type="hidden" name="batch_action" value="' . esc_attr( $action ) . '">';
		}
		if ( 'Preview batch' === $label ) {
			echo '<label>Year <select name="year">';
			for ( $option = self::FIRST_YEAR; $option >= self::LAST_YEAR; --$option ) {
				echo '<option value="' . esc_attr( (string) $option ) . '"' . selected( $year, $option, false ) . '>' . esc_html( (string) $option ) . '</option>';
			}
			echo '</select></label> <label>Page <input type="number" name="batch_page" min="1" max="' . self::MAX_PAGE . '" value="' .
				esc_attr( (string) max( 1, min( self::MAX_PAGE, $page ) ) ) . '"></label> ';
		} else {
			printf( '<input type="hidden" name="year" value="%d"><input type="hidden" name="batch_page" value="%d">', $year, $page );
		}
		if ( $key ) {
			echo '<input type="hidden" name="preview_key" value="' . esc_attr( $key ) . '">';
		}
		if ( 'Preview batch' === $label ) {
			echo '<button class="button" name="batch_action" value="preview">Preview batch</button> ';
			echo '<button class="button" name="batch_action" value="run">Run draft backfill from this page</button>';
		} else {
			submit_button( $label, 'secondary', 'submit', false );
		}
		echo '</form>';
	}

	public static function valid_batch( int $year, int $page ): bool {
		return $year <= self::FIRST_YEAR && $year >= self::LAST_YEAR && $page >= 1 && $page <= self::MAX_PAGE;
	}

	public static function normalize_rows( array $results, int $year ): array {
		$rows = array();
		foreach ( $results as $item ) {
			if ( ! is_array( $item ) || ! is_int( $item['id'] ?? null ) || $item['id'] < 1 ||
				'te' !== ( $item['original_language'] ?? null ) || false !== ( $item['adult'] ?? null ) ) {
				continue;
			}
			$date = $item['release_date'] ?? '';
			$title = sanitize_text_field( is_string( $item['title'] ?? null ) ? $item['title'] : '' );
			if ( ! $title || ! is_string( $date ) || ! preg_match( '/^' . $year . '-(\d{2})-(\d{2})$/D', $date, $parts ) ||
				! checkdate( (int) $parts[1], (int) $parts[2], $year ) ) {
				continue;
			}
			$rows[ $item['id'] ] = array(
				'id' => $item['id'],
				'date' => $date,
				'title' => $title,
				'original' => sanitize_text_field( is_string( $item['original_title'] ?? null ) ? $item['original_title'] : '' ),
			);
		}
		return array_values( $rows );
	}

	private static function preview( int $year, int $page ) {
		$token = get_option( TFBZ_TMDB_CONNECTION_OPTION, '' );
		if ( ! is_string( $token ) || '' === $token ) {
			return new WP_Error( 'connection', 'Save and verify the TMDB connection before previewing a batch.' );
		}
		$result = tfbz_tmdb_request( $token, 'discover/movie', array(
			'primary_release_year' => $year,
			'with_original_language' => 'te',
			'include_adult' => 'false',
			'include_video' => 'false',
			'language' => 'en-US',
			'sort_by' => 'primary_release_date.asc',
			'page' => $page,
		) );
		if ( ! is_array( $result ) || ! is_array( $result['results'] ?? null ) || ! isset( $result['total_pages'] ) ) {
			return new WP_Error( 'tmdb', 'TMDB did not return a complete results page. Retry this batch.' );
		}
		$catalog = self::catalog( $year );
		$rows = self::normalize_rows( $result['results'], $year );
		$ready = array();
		foreach ( $rows as &$row ) {
			$reason = self::match( $row, $catalog );
			$row['result'] = $reason ?: 'Ready to create draft';
			if ( ! $reason ) {
				$ready[] = $row;
				self::index( $catalog, $row['id'], array( $row['title'], $row['original'] ) );
			}
		}
		unset( $row );
		$pages = max( 0, min( self::MAX_PAGE, (int) $result['total_pages'] ) );
		$key = wp_generate_uuid4();
		if ( ! set_transient( self::preview_name(), compact( 'key', 'year', 'page', 'ready', 'pages' ), 15 * MINUTE_IN_SECONDS ) ) {
			return new WP_Error( 'preview', 'The batch preview could not be saved. Retry before creating drafts.' );
		}
		$messages = array( sprintf( '%d rows ready, %d matched, %d skipped for invalid or repeated data.', count( $ready ), count( $rows ) - count( $ready ), count( $result['results'] ) - count( $rows ) ) );
		if ( (int) $result['total_pages'] > self::MAX_PAGE ) {
			$messages[] = 'TMDB capped this query at 500 pages. This year needs narrower date ranges for full coverage.';
		}
		return compact( 'rows', 'ready', 'key', 'pages', 'messages' );
	}

	/**
	 * Process a short sequence with a fresh duplicate check per TMDB page.
	 * Retry from the indicated page after a recoverable error.
	 */
	private static function run( int $year, int $page ): array {
		$messages = array();
		$started = microtime( true );
		$pages = $page;
		for ( $step = 0; $step < 6; ++$step ) {
			$preview = self::preview( $year, $page );
			if ( is_wp_error( $preview ) ) {
				$messages[] = sprintf( '%d page %d: %s', $year, $page, $preview->get_error_message() );
				return compact( 'year', 'page', 'pages', 'messages' ) + array( 'retry' => true );
			}
			$pages = $preview['pages'];
			$message = $preview['messages'][0];
			if ( $preview['ready'] ) {
				$report = self::stage( $year, $page, $preview['key'] );
				if ( is_wp_error( $report ) || ! empty( $report['retry'] ) ) {
					$messages[] = sprintf( '%d page %d: %s', $year, $page, is_wp_error( $report ) ? $report->get_error_message() : implode( ' ', $report['messages'] ) );
					return compact( 'year', 'page', 'pages', 'messages' ) + array( 'retry' => true );
				}
				$message .= ' ' . $report['messages'][0];
			}
			$messages[] = sprintf( '%d page %d: %s', $year, $page, $message );
			if ( count( $preview['messages'] ) > 1 || ( $year === self::LAST_YEAR && $page >= $pages ) ||
				5 === $step || microtime( true ) - $started > 15 ) {
				return compact( 'year', 'page', 'pages', 'messages' );
			}
			if ( $page < $pages ) {
				++$page;
			} else {
				--$year;
				$page = 1;
			}
		}
		return compact( 'year', 'page', 'pages', 'messages' );
	}

	private static function preview_name(): string {
		return 'tfbz_tmdb_backfill_' . get_current_user_id();
	}

	public static function title_key( string $title ): string {
		$title = preg_replace( '/\s*\(\d{4}\)\s*$/u', '', $title );
		$title = remove_accents( html_entity_decode( $title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		$title = function_exists( 'mb_strtolower' ) ? mb_strtolower( $title, 'UTF-8' ) : strtolower( $title );
		$key = preg_replace( '/[^\p{L}\p{M}\p{N}]+/u', '', $title ) ?? '';
		// Telugu titles often have alternate Latin spellings with doubled vowels.
		return preg_replace( '/([aeiou])\1+/', '$1', $key ) ?? $key;
	}

	private static function index( array &$catalog, int $id, array $titles ): void {
		if ( $id > 0 ) {
			$catalog['ids'][ $id ] = true;
		}
		foreach ( $titles as $title ) {
			$key = self::title_key( $title );
			if ( '' !== $key ) {
				$catalog['titles'][ $key ] = true;
			}
		}
	}

	public static function match( array $row, array $catalog ): string {
		if ( isset( $catalog['ids'][ $row['id'] ] ) ) {
			return 'TMDB ID already in catalog or batch';
		}
		foreach ( array( $row['title'], $row['original'] ) as $title ) {
			if ( isset( $catalog['titles'][ self::title_key( $title ) ] ) ) {
				return 'Same-year title match requires review';
			}
		}
		return '';
	}

	private static function catalog( int $year, ?array $statuses = null ): array {
		$posts = get_posts( array(
			'post_type' => 'tfbz_movie', 'post_status' => $statuses ?? array_values( get_post_stati() ),
			'numberposts' => -1, 'suppress_filters' => true,
			'update_post_meta_cache' => true, 'update_post_term_cache' => true,
		) );
		$catalog = array( 'ids' => array(), 'titles' => array() );
		foreach ( $posts as $post ) {
			$source = (string) get_post_meta( $post->ID, 'tfbz_source_url', true );
			preg_match( '~^https?://(?:www\.)?themoviedb\.org/movie/(\d+)(?:[^0-9]|$)~i', $source, $parts );
			$id = (int) get_post_meta( $post->ID, self::ID_META, true );
			self::index( $catalog, $id ?: (int) ( $parts[1] ?? 0 ), array() );
			$date = (string) get_post_meta( $post->ID, 'tfbz_release_date', true );
			if ( str_starts_with( $date, $year . '-' ) || str_ends_with( $post->post_name, '-' . $year ) ||
				str_ends_with( trim( $post->post_title ), '(' . $year . ')' ) || has_term( (string) $year, 'tfbz_film_year', $post ) ) {
				self::index( $catalog, 0, array( $post->post_title ) );
			}
		}
		return $catalog;
	}

	private static function source( int $id ): string {
		return 'https://www.themoviedb.org/movie/' . $id;
	}

	private static function stage( int $year, int $page, ?string $preview_key = null ) {
		$batch = get_transient( self::preview_name() );
		$key = $preview_key ?? ( isset( $_POST['preview_key'] ) && is_string( $_POST['preview_key'] ) ? sanitize_text_field( wp_unslash( $_POST['preview_key'] ) ) : '' );
		if ( ! is_array( $batch ) || ! hash_equals( $batch['key'], $key ) || $year !== $batch['year'] || $page !== $batch['page'] ) {
			return new WP_Error( 'preview', 'The preview expired or changed. Preview this batch again.' );
		}

		// Serialize importer runs using the unique option name. Other editors retain normal WordPress access.
		$lock = 'tfbz_tmdb_backfill_running';
		if ( ! add_option( $lock, '1', '', false ) ) {
			return new WP_Error( 'busy', 'A batch is already in progress. If a worker stopped unexpectedly, verify that it has exited before clearing the importer lock.' );
		}
		try {
			$year_term = get_term_by( 'slug', (string) $year, 'tfbz_film_year' );
			$language = get_term_by( 'slug', 'telugu', 'tfbz_film_language' );
			if ( ! $year_term || ! $language ||
				! current_user_can( get_taxonomy( 'tfbz_film_year' )->cap->assign_terms ) ||
				! current_user_can( get_taxonomy( 'tfbz_film_language' )->cap->assign_terms ) ) {
				return new WP_Error( 'taxonomy', 'The release year and Telugu terms must exist and be assignable.' );
			}

			delete_transient( self::preview_name() );
			$catalog = self::catalog( $year );
			$created = 0;
			$matched = 0;
			$errors = array();
			foreach ( $batch['ready'] as $row ) {
				if ( self::match( $row, $catalog ) ) {
					++$matched;
					continue;
				}
				$source = self::source( $row['id'] );
				$id = wp_insert_post( wp_slash( array(
					'post_type' => 'tfbz_movie',
					'post_status' => 'draft',
					'post_title' => $row['title'] . ' (' . $year . ')',
					'post_name' => sanitize_title( $row['title'] . '-' . $year ),
					'post_content' => '<!-- wp:paragraph --><p>Film data provided by <a href="' . esc_url( $source ) . '">TMDB</a>.</p><!-- /wp:paragraph -->',
					'meta_input' => array(
						self::ID_META => $row['id'],
						'tfbz_source_url' => $source,
						'tfbz_release_date' => $row['date'],
						'tfbz_original_language' => 'Telugu',
					),
				) ), true );
				if ( is_wp_error( $id ) || ! $id ) {
					$errors[] = 'Could not create ' . $row['title'] . '.';
					continue;
				}
				self::index( $catalog, $row['id'], array( $row['title'], $row['original'] ) );
				$year_result = wp_set_object_terms( $id, (int) $year_term->term_id, 'tfbz_film_year' );
				$language_result = wp_set_object_terms( $id, (int) $language->term_id, 'tfbz_film_language' );
				if ( is_wp_error( $year_result ) || is_wp_error( $language_result ) ) {
					$errors[] = 'Draft ' . $id . ' needs manual year or language assignment.';
					continue;
				}
				++$created;
			}
			$messages = array_merge( array( sprintf( '%d drafts created, %d existing matches skipped, %d errors.', $created, $matched, count( $errors ) ) ), $errors );
			if ( $errors ) {
				$messages[] = 'Resolve the listed errors, then preview the current batch again.';
				return array( 'pages' => $batch['pages'], 'messages' => $messages, 'retry' => true );
			}
			return array( 'pages' => $batch['pages'], 'messages' => $messages );
		} finally {
			delete_option( $lock );
		}
	}
}

require_once __DIR__ . '/movie-detail.php';

add_action( 'admin_menu', array( TFBZ_TMDB_Backfill::class, 'menu' ) );
add_filter( 'render_block_core/post-excerpt', array( TFBZ_TMDB_Backfill::class, 'render_movie_source' ), 10, 3 );
