<?php
/**
 * Plugin Name: TFIBuzzZone Movie Reconciliation
 * Description: Reconciles verified Telugu TMDB matches in batches and renders the site's shared Kalki layout.
 * Version: 0.3.0
 * Requires PHP: 8.1
 */

defined( 'ABSPATH' ) || exit;

final class TFBZ_Movie_Reconciliation {
	const PAGE = 'tfbz-movie-reconciliation';
	const ID = '_tfbz_tmdb_movie_id';
	const DATA = '_tfbz_reconciled_movie_details';
	const PREVIEW = 'tfbz_reconcile_preview';
	const SITE_LAYOUT_PREVIEW = 'tfbz_catalog_layout_preview';
	const SITE_LAYOUT = 'tfbz_existing_catalog_kalki_layout';
	const BATCH_SIZE = 4;
	const QUEUE_BATCH_SIZE = 8;
	const QUEUE = 'tfbz_movie_reconciliation_queue';
	const JOB = 'tfbz_reconcile_movie_batch';
	const JOB_GROUP = 'tfbz-movie-reconciliation';

	public static function menu(): void {
		add_management_page( 'Movie Reconciliation', 'Movie Reconciliation', 'manage_options', self::PAGE, array( self::class, 'screen' ) );
	}

	private static function cache_key(): string {
		return self::PREVIEW . '_' . get_current_user_id();
	}

	public static function private_preview(): void {
		if ( ( isset( $_GET[ self::PREVIEW ] ) || isset( $_GET[ self::SITE_LAYOUT_PREVIEW ] ) ) && is_singular( 'tfbz_movie' ) &&
			current_user_can( 'edit_post', get_queried_object_id() ) ) {
			nocache_headers();
		}
	}

	public static function screen(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Movie reconciliation requires an administrator.' );
		}

		$year = min( 2026, max( 2015, (int) ( $_POST['year'] ?? 2026 ) ) );
		$page = min( 500, max( 1, (int) ( $_POST['batch_page'] ?? 1 ) ) );
		$offset = min( 16, max( 0, (int) ( $_POST['offset'] ?? 0 ) ) );
		$result = null;
		$action = is_string( $_POST['reconcile_action'] ?? null ) ? sanitize_key( $_POST['reconcile_action'] ) : '';
		if ( $action ) {
			check_admin_referer( self::PAGE );
			if ( 'preview' === $action ) {
				$result = self::preview( $year, $page, $offset );
			} elseif ( 'apply' === $action ) {
				$key = is_string( $_POST['batch_key'] ?? null ) ? sanitize_text_field( wp_unslash( $_POST['batch_key'] ) ) : '';
				$result = self::apply( $key );
			} elseif ( in_array( $action, array( 'start', 'resume', 'pause', 'rescan' ), true ) ) {
				$result = self::manage_queue( $action );
			} elseif ( in_array( $action, array( 'enable_layout', 'disable_layout' ), true ) ) {
				if ( 'enable_layout' === $action && ! self::reference_group() ) {
					$result = new WP_Error( 'layout', 'The shared Kalki layout is unavailable.' );
				} else {
					update_option( self::SITE_LAYOUT, 'enable_layout' === $action ? 'yes' : 'no', false );
					$result = array( 'messages' => array( 'Existing catalog layout setting saved.' ) );
				}
			}
		}

		echo '<div class="wrap"><h1>Movie Reconciliation</h1>';
		self::queue_screen();
		self::site_layout_screen();
		echo '<p>Review up to four Telugu TMDB results at a time. Preview checks the original film, release date and credits before it offers an existing movie for update.</p>';
		echo '<form method="post">';
		wp_nonce_field( self::PAGE );
		printf(
			'<label>Year <input name="year" type="number" min="2015" max="2026" value="%d"></label> <label>TMDB page <input name="batch_page" type="number" min="1" max="500" value="%d"></label> <label>Start row <select name="offset">',
			$year,
			$page
		);
		for ( $i = 0; $i < 20; $i += self::BATCH_SIZE ) {
			printf( '<option value="%d"%s>%d</option>', $i, selected( $offset, $i, false ), $i + 1 );
		}
		echo '</select></label> <button class="button" name="reconcile_action" value="preview">Preview batch</button></form>';

		if ( is_wp_error( $result ) ) {
			printf( '<p role="alert">%s</p>', esc_html( $result->get_error_message() ) );
		} elseif ( is_array( $result ) ) {
			foreach ( $result['messages'] as $message ) {
				printf( '<p role="status">%s</p>', esc_html( $message ) );
			}
			if ( ! empty( $result['key'] ) ) {
				echo '<form method="post">';
				wp_nonce_field( self::PAGE );
				printf( '<input type="hidden" name="batch_key" value="%s">', esc_attr( $result['key'] ) );
				echo '<table class="widefat striped"><thead><tr><th>Apply</th><th>TMDB title</th><th>Result</th></tr></thead><tbody>';
				foreach ( $result['rows'] as $row ) {
					$id = (int) ( $row['post_id'] ?? 0 );
					$preview = $id ? add_query_arg( self::PREVIEW, '1', get_permalink( $id ) ) : '';
					printf( '<tr><td>%s</td><td>%s</td><td>%s%s</td></tr>',
						$id ? sprintf( '<input type="checkbox" name="film[]" value="%d" aria-label="%s">', $id, esc_attr( $row['title'] ) ) : '',
						esc_html( $row['title'] ),
						esc_html( $row['message'] ),
						$preview ? sprintf( ' <a href="%s" target="_blank" rel="noopener">Private layout preview</a>', esc_url( $preview ) ) : ''
					);
				}
				echo '</tbody></table><p><button class="button button-primary" name="reconcile_action" value="apply">Apply selected verified updates</button></p></form>';
			}
		}
		echo '</div>';
	}

	private static function title_key( string $title ): string {
		$title = preg_replace( '/\s*\(\d{4}\)\s*$/u', '', wp_strip_all_tags( $title ) ) ?? '';
		$title = remove_accents( html_entity_decode( $title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		$title = function_exists( 'mb_strtolower' ) ? mb_strtolower( $title ) : strtolower( $title );
		return preg_replace( '/[^\p{L}\p{M}\p{N}]+/u', '', $title ) ?? '';
	}

	private static function text( $value ): string {
		return is_string( $value ) ? trim( sanitize_text_field( $value ) ) : '';
	}

	private static function preview( int $year, int $page, int $offset, bool $interactive = true ) {
		if ( $interactive ) {
			delete_transient( self::cache_key() );
		}
		if ( ! class_exists( 'TFBZ_TMDB_Backfill' ) || ! function_exists( 'tfbz_tmdb_request' ) || ! defined( 'TFBZ_TMDB_CONNECTION_OPTION' ) ) {
			return new WP_Error( 'dependencies', 'The installed TMDB connection and historical backfill plugins are required.' );
		}
		$clearance = defined( 'TFBZ_TMDB_BACKFILL_CLEARANCE' ) ? TFBZ_TMDB_BACKFILL_CLEARANCE : get_option( TFBZ_TMDB_Backfill::CLEARANCE_OPTION );
		if ( ! is_string( $clearance ) || '' === trim( $clearance ) ) {
			return new WP_Error( 'clearance', 'The historical backfill needs a recorded TMDB source clearance.' );
		}
		$token = get_option( TFBZ_TMDB_CONNECTION_OPTION );
		if ( ! is_string( $token ) || ! $token ) {
			return new WP_Error( 'connection', 'The WordPress TMDB connection has no saved credential.' );
		}
		$discover = tfbz_tmdb_request( $token, 'discover/movie', array(
			'primary_release_year' => $year, 'with_original_language' => 'te',
			'include_adult' => 'false', 'include_video' => 'false', 'language' => 'en-US',
			'sort_by' => 'primary_release_date.asc', 'page' => $page,
		) );
		if ( ! is_array( $discover ) || ! is_array( $discover['results'] ?? null ) || ! isset( $discover['total_pages'] ) ) {
			return new WP_Error( 'discover', 'TMDB did not return the selected batch.' );
		}
		if ( (int) $discover['total_pages'] > 500 ) {
			return new WP_Error( 'discover_limit', 'TMDB limits this query to 500 pages. This year needs a narrower date range.' );
		}

		$posts = get_posts( array(
			'post_type' => 'tfbz_movie', 'post_status' => array( 'publish', 'private', 'draft', 'pending', 'future' ),
			'numberposts' => -1, 'update_post_meta_cache' => true, 'update_post_term_cache' => true,
		) );
		$by_id = array();
		$by_title = array();
		$by_variant = array();
		foreach ( $posts as $post ) {
			$id = self::existing_id( $post->ID );
			if ( $id ) {
				$by_id[ $id ][] = $post;
			}
			$date = (string) get_post_meta( $post->ID, 'tfbz_release_date', true );
			if ( str_starts_with( $date, $year . '-' ) || str_ends_with( $post->post_name, '-' . $year ) ||
				str_ends_with( trim( $post->post_title ), '(' . $year . ')' ) || has_term( (string) $year, 'tfbz_film_year', $post ) ) {
				$by_title[ self::title_key( $post->post_title ) ][] = $post;
				$by_variant[ TFBZ_TMDB_Backfill::title_key( $post->post_title ) ][] = $post;
			}
		}

		$rows = array();
		$approved = array();
		foreach ( array_slice( $discover['results'], $offset, $interactive ? self::BATCH_SIZE : self::QUEUE_BATCH_SIZE ) as $raw ) {
			$parsed = TFBZ_TMDB_Backfill::normalize_rows( array( $raw ), $year );
			if ( ! $parsed ) {
				$rows[] = array( 'title' => self::text( $raw['title'] ?? '' ), 'message' => 'Skipped invalid or out-of-scope result.' );
				continue;
			}
			$movie = $parsed[0];
			$id_matches = $by_id[ $movie['id'] ] ?? array();
			$candidates = array();
			foreach ( array( $movie['title'], $movie['original'] ) as $title ) {
				foreach ( $by_title[ self::title_key( $title ) ] ?? array() as $post ) {
					$candidates[ $post->ID ] = $post;
				}
			}
			$variant = ! $candidates && ! $id_matches;
			if ( $variant ) {
				foreach ( array_filter( array( $movie['title'], $movie['original'] ) ) as $title ) {
					foreach ( $by_variant[ TFBZ_TMDB_Backfill::title_key( $title ) ] ?? array() as $post ) {
						$candidates[ $post->ID ] = $post;
					}
				}
			}
			$matches = $id_matches ?: array_values( $candidates );
			if ( 1 !== count( $matches ) || ! current_user_can( 'edit_post', $matches[0]->ID ) ) {
				$rows[] = array( 'title' => $movie['title'], 'message' => 'No unique editable catalog record. Left for review.' );
				continue;
			}
			$post = $matches[0];
			if ( isset( $approved[ $post->ID ] ) || ( self::existing_id( $post->ID ) && self::existing_id( $post->ID ) !== $movie['id'] ) ) {
				$rows[] = array( 'title' => $movie['title'], 'message' => 'A different TMDB identity is already linked. Left for review.' );
				continue;
			}
			$stored = get_post_meta( $post->ID, self::DATA, true );
			if ( ! $interactive && is_array( $stored ) && (int) ( $stored['tmdb_id'] ?? 0 ) === $movie['id'] ) {
				$rows[] = array( 'title' => $movie['title'], 'message' => 'Already completed.', 'complete' => true );
				continue;
			}
			$template_slug = get_page_template_slug( $post->ID );
			if ( ! $interactive && $template_slug && ! self::is_kalki_template( $template_slug ) && ! self::film_specific_template( $template_slug ) ) {
				$rows[] = array( 'title' => $movie['title'], 'message' => 'Existing film-specific template needs review (' . $template_slug . ').' );
				continue;
			}
			$details = tfbz_tmdb_request( $token, 'movie/' . $movie['id'], array( 'language' => 'en-US', 'append_to_response' => 'credits,videos,release_dates,external_ids' ) );
			if ( ! is_array( $details ) || $movie['id'] !== ( $details['id'] ?? 0 ) || 'te' !== ( $details['original_language'] ?? '' ) ) {
				if ( ! $interactive ) {
					return new WP_Error( 'detail', 'Could not verify TMDB details for ' . $movie['title'] . '. The batch will retry.' );
				}
				$rows[] = array( 'title' => $movie['title'], 'message' => 'TMDB details could not be verified. No changes.' );
				continue;
			}
			$evidence = $id_matches ? 'Existing TMDB ID' : self::match_evidence( $post->ID, $movie['date'], $details );
			if ( ! $evidence ) {
				$rows[] = array( 'title' => $movie['title'], 'message' => 'Title and year match only. No exact release date or matching credits.' );
				continue;
			}
			if ( $variant ) {
				$evidence = str_replace( 'Exact title', 'Title spelling variant', $evidence );
			}
			$details = self::movie_data( $post, $movie, $details );
			$approved[ $post->ID ] = array( 'revision' => self::revision( $post->ID ), 'data' => $details );
			$rows[] = array( 'title' => $movie['title'], 'message' => $evidence . ' verified for ' . get_the_title( $post ) . '.', 'post_id' => $post->ID );
		}

		if ( ! $interactive ) {
			return array(
				'rows' => $rows,
				'approved' => $approved,
				'more_rows' => $offset + self::QUEUE_BATCH_SIZE < count( $discover['results'] ),
				'pages' => max( 1, min( 500, (int) ( $discover['total_pages'] ?? 1 ) ) ),
			);
		}

		$key = wp_generate_uuid4();
		if ( ! set_transient( self::cache_key(), array( 'key' => $key, 'approved' => $approved ), 20 * MINUTE_IN_SECONDS ) ) {
			return new WP_Error( 'preview', 'WordPress could not store the private batch preview.' );
		}
		return array( 'messages' => array( count( $approved ) . ' existing records eligible for review.' ), 'rows' => $rows, 'key' => $key );
	}

	private static function existing_id( int $post_id ): int {
		$id = (int) get_post_meta( $post_id, self::ID, true );
		if ( $id ) {
			return $id;
		}
		$source = (string) get_post_meta( $post_id, 'tfbz_source_url', true );
		preg_match( '~^https?://(?:www\.)?themoviedb\.org/movie/(\d+)(?:[^0-9]|$)~i', $source, $match );
		return (int) ( $match[1] ?? 0 );
	}

	private static function match_evidence( int $id, string $date, array $detail ): string {
		$existing_date = get_post_meta( $id, 'tfbz_release_date', true );
		if ( $existing_date === $date ) {
			return 'Exact title and release date';
		}
		if ( $existing_date ) {
			foreach ( $detail['release_dates']['results'] ?? array() as $region ) {
				if ( 'IN' !== ( $region['iso_3166_1'] ?? '' ) ) {
					continue;
				}
				foreach ( $region['release_dates'] ?? array() as $entry ) {
					if ( $existing_date === substr( (string) ( $entry['release_date'] ?? '' ), 0, 10 ) ) {
						return 'Exact title and Indian release date';
					}
				}
			}
		}
		$trailer_url = (string) get_post_meta( $id, 'tfbz_trailer_url', true );
		$trailer = self::youtube_id( $trailer_url );
		if ( $trailer ) {
			foreach ( $detail['videos']['results'] ?? array() as $entry ) {
				if ( 'YouTube' === ( $entry['site'] ?? '' ) && ! empty( $entry['official'] ) && $trailer === ( $entry['key'] ?? '' ) ) {
					return 'Exact title, year and official video';
				}
			}
		}
		$source = (string) get_post_meta( $id, 'tfbz_source_url', true );
		if ( preg_match( '~^https?://(?:www\.)?imdb\.com/title/(tt\d+)(?:/|$|\?)~i', $source, $imdb ) &&
			$imdb[1] === ( $detail['external_ids']['imdb_id'] ?? '' ) ) {
			return 'Exact title, year and IMDb ID';
		}
		$directors = wp_get_post_terms( $id, 'tfbz_film_director', array( 'fields' => 'names' ) );
		$actors = wp_get_post_terms( $id, 'tfbz_film_actor', array( 'fields' => 'names' ) );
		$prior = self::template_film_data( get_page_template_slug( $id ) ?: '' );
		$known_directors = array_map( array( self::class, 'title_key' ), array_merge( is_array( $directors ) ? $directors : array(), $prior['directors'] ?? array() ) );
		$known_actors = array_map( array( self::class, 'title_key' ), array_merge( is_array( $actors ) ? $actors : array(), $prior['actors'] ?? array() ) );
		foreach ( $detail['credits']['crew'] ?? array() as $person ) {
			if ( 'Director' === ( $person['job'] ?? '' ) && ! empty( $person['name'] ) &&
				in_array( self::title_key( $person['name'] ), $known_directors, true ) ) {
				return 'Exact title, year and director';
			}
		}
		$source_actors = array();
		foreach ( array_slice( $detail['credits']['cast'] ?? array(), 0, 24 ) as $person ) {
			if ( ! empty( $person['name'] ) ) {
				$source_actors[] = self::title_key( $person['name'] );
			}
		}
		return count( array_unique( array_intersect( $source_actors, $known_actors ) ) ) >= 2 ? 'Exact title, year and two or more cast credits' : '';
	}

	private static function youtube_id( string $url ): string {
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) ) {
			return '';
		}
		$host = strtolower( $parts['host'] ?? '' );
		$path = $parts['path'] ?? '';
		$key = '';
		if ( 'youtu.be' === $host ) {
			$key = trim( $path, '/' );
		} elseif ( in_array( $host, array( 'youtube.com', 'www.youtube.com', 'm.youtube.com', 'www.youtube-nocookie.com' ), true ) ) {
			parse_str( $parts['query'] ?? '', $query );
			$key = $query['v'] ?? '';
			if ( ! $key && preg_match( '~^/(?:embed|shorts)/([A-Za-z0-9_-]{11})/?$~D', $path, $match ) ) {
				$key = $match[1];
			}
		}
		return is_string( $key ) && preg_match( '/^[A-Za-z0-9_-]{11}$/D', $key ) ? $key : '';
	}

	private static function is_kalki_template( string $slug ): bool {
		$template = get_block_template( get_stylesheet() . '//' . $slug, 'wp_template' );
		return $template && str_contains( $template->content, 'Where to Watch' ) &&
			str_contains( $template->content, 'Ratings & Critic Meter' ) &&
			str_contains( $template->content, 'More Like This' );
	}

	private static function film_specific_template( string $slug ): bool {
		return 0 === strpos( $slug, 'tfbz-kalki-' ) && ! self::is_kalki_template( $slug );
	}

	private static function template_film_data( string $slug ): array {
		if ( ! class_exists( 'DOMDocument' ) || ! self::film_specific_template( $slug ) ) {
			return array();
		}
		$template = get_block_template( get_stylesheet() . '//' . $slug, 'wp_template' );
		if ( ! $template ) {
			return array();
		}
		$doc = new DOMDocument();
		if ( ! @$doc->loadHTML( '<?xml encoding="UTF-8">' . $template->content, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING ) ) {
			return array();
		}
		$xpath = new DOMXPath( $doc );
		$poster = esc_url_raw( $xpath->evaluate( 'string(//*[contains(concat(" ", normalize-space(@class), " "), " hero-poster ")]//img[1]/@src)' ), array( 'https', 'http' ) );
		$overview = self::text( $xpath->evaluate( 'string(//*[@id="overview"]//p[1])' ) );
		$streaming = self::text( $xpath->evaluate( 'string(//*[@id="where-to-watch"]//p[1])' ) );
		$links = array();
		foreach ( $xpath->query( '//*[@id="film-sources" or @id="where-to-watch" or @id="box-office" or @id="ratings"]//a[@href]' ) as $link ) {
			$url = esc_url_raw( $link->getAttribute( 'href' ), array( 'https', 'http' ) );
			if ( preg_match( '~^https?://~i', $url ) ) {
				$links[ $url ] = array( self::text( $link->textContent ) ?: 'Film source', $url );
			}
		}
		$actors = array();
		$directors = array();
		foreach ( $xpath->query( '//*[@id="cast"]//*[contains(concat(" ", normalize-space(@class), " "), " catalog-credits ")]/li' ) as $entry ) {
			$name = self::text( $xpath->evaluate( 'string(text()[1])', $entry ) );
			$role = self::text( $xpath->evaluate( 'string(.//small[1])', $entry ) );
			if ( $name && 'Director' === $role ) {
				$directors[] = $name;
			} elseif ( $name && 'Cast' === $role ) {
				$actors[] = $name;
			}
		}
		return array(
			'poster' => $poster,
			'synopsis' => stripos( $overview, 'pending' ) === false ? $overview : '',
			'streaming' => stripos( $streaming, 'pending' ) === false ? $streaming : '',
			'sources' => array_values( $links ),
			'actors' => $actors,
			'directors' => $directors,
		);
	}

	private static function movie_data( WP_Post $post, array $movie, array $details ): array {
		$id = $post->ID;
		$date = (string) get_post_meta( $id, 'tfbz_release_date', true );
		$parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', $date );
		$date = $parsed && $parsed->format( 'Y-m-d' ) === $date ? $date : $movie['date'];
		$source = 'https://www.themoviedb.org/movie/' . $movie['id'];
		$film_url = get_permalink( $id );
		$prior = self::template_film_data( get_page_template_slug( $id ) ?: '' );
		$poster = ( $prior['poster'] ?? '' ) ?: ( get_the_post_thumbnail_url( $id, 'large' ) ?: '' );
		$runtime = max( 0, (int) get_post_meta( $id, 'tfbz_runtime', true ) ) ?: max( 0, (int) ( $details['runtime'] ?? 0 ) );
		$trailer_url = (string) get_post_meta( $id, 'tfbz_trailer_url', true );
		$trailer_id = '';
		foreach ( $details['videos']['results'] ?? array() as $video ) {
			if ( 'YouTube' === ( $video['site'] ?? '' ) && 'Trailer' === ( $video['type'] ?? '' ) &&
				! empty( $video['official'] ) && preg_match( '/^[A-Za-z0-9_-]{11}$/D', $video['key'] ?? '' ) ) {
				$trailer_id = $video['key'];
				break;
			}
		}
		$cast = array();
		$director = '';
		foreach ( array_slice( $details['credits']['cast'] ?? array(), 0, 30 ) as $person ) {
			$name = self::text( $person['name'] ?? '' );
			if ( $name ) {
				$cast[] = array( 'name' => $name, 'role' => self::text( $person['character'] ?? '' ) ?: 'Cast' );
			}
		}
		$crew_jobs = array( 'Director', 'Screenplay', 'Writer', 'Producer', 'Original Music Composer', 'Director of Photography', 'Editor' );
		foreach ( $details['credits']['crew'] ?? array() as $person ) {
			$name = self::text( $person['name'] ?? '' );
			$role = self::text( $person['job'] ?? '' );
			if ( $name && in_array( $role, $crew_jobs, true ) ) {
				$cast[] = array( 'name' => $name, 'role' => $role );
				if ( 'Director' === $role && ! $director ) {
					$director = $name;
				}
			}
		}
		return array(
			'id' => $id, 'tmdb_id' => $movie['id'], 'slug' => $post->post_name,
			'title' => preg_replace( '/\s*\(\d{4}\)\s*$/u', '', get_the_title( $post ) ),
			'source' => $film_url, 'editorial' => '', 'poster' => $poster, 'backdrop' => $poster,
			'release' => $date, 'tmdb_release' => $movie['date'], 'language' => 'Telugu', 'director' => $director,
			'runtime' => $runtime ? (string) $runtime : '',
			'certificate' => (string) get_post_meta( $id, 'tfbz_age_rating', true ),
			'genres' => array_values( array_filter( array_map( static fn( $genre ) => self::text( $genre['name'] ?? '' ), $details['genres'] ?? array() ) ) ),
			'synopsis' => ( $prior['synopsis'] ?? '' ) ?: ( self::text( $post->post_excerpt ) ?: self::text( $details['overview'] ?? '' ) ),
			'ott' => ( $prior['streaming'] ?? '' ) ?: (string) get_post_meta( $id, 'tfbz_ott_status', true ), 'ottLabel' => '',
			'trailerUrl' => $trailer_url ?: ( $trailer_id ? 'https://www.youtube.com/watch?v=' . $trailer_id : '' ),
			'trailerId' => $trailer_url ? '' : $trailer_id,
			'cast' => $cast, 'reviews' => array(), 'providers' => array(), 'related' => array(),
			'upcoming' => $date > wp_date( 'Y-m-d' ),
			'detailSources' => array_merge( $prior['sources'] ?? array(), array( array( 'Film data provided by TMDB', $source ) ) ),
		);
	}

	private static function revision( int $id ): string {
		$post = get_post( $id );
		return hash( 'sha256', serialize( array(
			$post->post_modified_gmt, $post->post_title, $post->post_content, $post->post_excerpt,
			$post->post_name, $post->post_status, get_post_meta( $id ),
		) ) );
	}

	private static function apply( string $key ) {
		$preview = get_transient( self::cache_key() );
		$ids = array_map( 'absint', (array) ( $_POST['film'] ?? array() ) );
		if ( ! is_array( $preview ) || ! $key || ! hash_equals( $preview['key'], $key ) || ! $ids ) {
			return new WP_Error( 'preview', 'Preview the batch again and select the verified updates to apply.' );
		}
		$result = self::save_batch( array_intersect_key( $preview['approved'], array_flip( $ids ) ) );
		if ( ! is_wp_error( $result ) ) {
			delete_transient( self::cache_key() );
		}
		return $result;
	}

	private static function save_batch( array $records ) {
		$lock = 'tfbz_movie_reconciliation_running';
		if ( ! add_option( $lock, '1', '', false ) ) {
			return new WP_Error( 'busy', 'Another movie reconciliation is running.' );
		}
		$messages = array();
		$updated = array();
		try {
			foreach ( $records as $id => $item ) {
				if ( ! $item || ! current_user_can( 'edit_post', $id ) || ! get_post( $id ) ||
					! hash_equals( $item['revision'], self::revision( $id ) ) ) {
					$messages[] = sprintf( 'Movie %d has changed or cannot be edited. Preview it again.', $id );
					continue;
				}
				$data = $item['data'];
				$existing = get_post_meta( $id, self::DATA, true );
				$old_id = (int) get_post_meta( $id, self::ID, true );
				if ( $existing !== $data && ! update_post_meta( $id, self::DATA, wp_slash( $data ) ) ) {
					$messages[] = sprintf( 'WordPress could not save movie %d.', $id );
					continue;
				}
				if ( $old_id !== $data['tmdb_id'] && ! update_post_meta( $id, self::ID, $data['tmdb_id'] ) ) {
					if ( $existing ) {
						update_post_meta( $id, self::DATA, wp_slash( $existing ) );
					} else {
						delete_post_meta( $id, self::DATA );
					}
					$messages[] = sprintf( 'WordPress could not link the TMDB ID for movie %d.', $id );
					continue;
				}
				clean_post_cache( $id );
				$updated[ $id ] = $data['tmdb_id'];
				$messages[] = sprintf( '%s is linked to TMDB #%d.', $data['title'], $data['tmdb_id'] );
			}
		} finally {
			delete_option( $lock );
		}
		return array( 'messages' => $messages, 'updated' => $updated );
	}

	private static function queue_screen(): void {
		$queue = get_option( self::QUEUE, array() );
		echo '<h2>Catalog rollout</h2><p>Process the approved Telugu TMDB range in small batches. Only verified matches are applied. Ambiguous matches are reported for review.</p>';
		if ( $queue ) {
			printf( '<p role="status">%s — %d examined, %d updated, %d already completed, %d need review. Next batch: %d page %d row %d.</p>',
				esc_html( ucfirst( $queue['status'] ) ), $queue['examined'], $queue['updated'], $queue['complete'],
				count( $queue['review'] ), $queue['year'], $queue['page'], $queue['offset'] + 1
			);
			if ( ! empty( $queue['message'] ) ) {
				printf( '<p>%s</p>', esc_html( $queue['message'] ) );
			}
			if ( $queue['review'] ) {
				echo '<details><summary>Movies requiring review</summary><ul>';
				foreach ( $queue['review'] as $issue ) {
					printf( '<li>%s</li>', esc_html( $issue ) );
				}
				echo '</ul></details>';
			}
		}
		echo '<form method="post">';
		wp_nonce_field( self::PAGE );
		if ( 'running' === ( $queue['status'] ?? '' ) ) {
			echo '<button class="button" name="reconcile_action" value="pause">Pause rollout</button>';
		} elseif ( 'paused' === ( $queue['status'] ?? '' ) ) {
			echo '<button class="button" name="reconcile_action" value="resume">Resume rollout</button>';
		} elseif ( 'complete' === ( $queue['status'] ?? '' ) && $queue['review'] ) {
			echo '<button class="button" name="reconcile_action" value="rescan">Recheck unresolved movies</button>';
		} elseif ( ! $queue ) {
			echo '<button class="button" name="reconcile_action" value="start">Start catalog rollout</button>';
		}
		echo '</form>';
	}

	private static function site_layout_screen(): void {
		$enabled = 'yes' === get_option( self::SITE_LAYOUT );
		echo '<h2>Shared layout for existing catalog pages</h2>';
		echo '<p>Use the layout on existing movie pages even when the TMDB identity is under review or outside the approved import range. This uses the data already saved in WordPress.</p>';
		printf( '<p role="status">Existing catalog layout: %s.</p>', $enabled ? 'enabled' : 'off' );
		echo '<form method="post">';
		wp_nonce_field( self::PAGE );
		printf( '<button class="button" name="reconcile_action" value="%s">%s</button>',
			$enabled ? 'disable_layout' : 'enable_layout',
			$enabled ? 'Restore prior layouts on unmatched records' : 'Enable Kalki layout across existing movie pages'
		);
		echo '</form>';
	}

	private static function manage_queue( string $action ) {
		if ( ! function_exists( 'as_schedule_single_action' ) ) {
			return new WP_Error( 'scheduler', 'The WordPress Action Scheduler is unavailable.' );
		}
		if ( 'pause' !== $action && ! self::reference_group() ) {
			return new WP_Error( 'layout', 'The shared Kalki layout could not be identified. No rollout was started.' );
		}
		$lock = 'tfbz_movie_reconciliation_queue_lock';
		if ( ! add_option( $lock, '1', '', false ) ) {
			return new WP_Error( 'busy', 'A batch is finishing. Try again shortly.' );
		}
		try {
			$queue = get_option( self::QUEUE, array() );
			if ( ( 'start' === $action && ! $queue ) || ( 'rescan' === $action && 'complete' === ( $queue['status'] ?? '' ) ) ) {
				$queue = array(
					'id' => wp_generate_uuid4(), 'user' => get_current_user_id(), 'status' => 'running',
					'step' => 0, 'year' => 2026, 'page' => 1, 'offset' => 0, 'examined' => 0,
					'updated' => 0, 'complete' => 0, 'review' => array(), 'attempts' => 0, 'message' => '',
				);
			} elseif ( 'pause' === $action && 'running' === ( $queue['status'] ?? '' ) ) {
				$queue['status'] = 'paused';
			} elseif ( 'resume' === $action && 'paused' === ( $queue['status'] ?? '' ) ) {
				$queue['status'] = 'running';
				$queue['user'] = get_current_user_id();
				$queue['attempts'] = 0;
				$queue['message'] = '';
				++$queue['step'];
			} else {
				return new WP_Error( 'state', 'The rollout is already in a different state.' );
			}
			update_option( self::QUEUE, $queue, false );
			if ( 'running' === $queue['status'] ) {
				self::schedule( $queue );
			}
			return array( 'messages' => array( 'Rollout status saved.' ) );
		} finally {
			delete_option( $lock );
		}
	}

	private static function schedule( array $queue, int $delay = 0 ): void {
		$args = array( $queue['id'], $queue['step'] );
		// An action can schedule its successor while it is still marked in progress.
		// The stored run ID and step keep repeated deliveries from writing twice.
		if ( ! as_schedule_single_action( time() + $delay, self::JOB, $args, self::JOB_GROUP, false ) ) {
			if ( function_exists( 'as_has_scheduled_action' ) && as_has_scheduled_action( self::JOB, $args, self::JOB_GROUP ) ) {
				return;
			}
			$queue['status'] = 'paused';
			$queue['message'] = 'WordPress could not schedule the next batch.';
			update_option( self::QUEUE, $queue, false );
		}
	}

	public static function run_queue( string $run, int $step ): void {
		$queue = get_option( self::QUEUE, array() );
		if ( 'running' !== ( $queue['status'] ?? '' ) || $run !== $queue['id'] || $step !== $queue['step'] ) {
			return;
		}
		$lock = 'tfbz_movie_reconciliation_queue_lock';
		if ( ! add_option( $lock, '1', '', false ) ) {
			as_schedule_single_action( time() + 30, self::JOB, array( $run, $step ), self::JOB_GROUP );
			return;
		}
		$previous_user = get_current_user_id();
		try {
			$queue = get_option( self::QUEUE, array() );
			if ( 'running' !== ( $queue['status'] ?? '' ) || $run !== $queue['id'] || $step !== $queue['step'] ) {
				return;
			}
			wp_set_current_user( $queue['user'] );
			if ( ! current_user_can( 'manage_options' ) ) {
				$queue['status'] = 'paused';
				$queue['message'] = 'The initiating account no longer has permission.';
				update_option( self::QUEUE, $queue, false );
				return;
			}
			if ( ! self::reference_group() ) {
				$queue['status'] = 'paused';
				$queue['message'] = 'The shared Kalki layout changed. Review the template before resuming.';
				update_option( self::QUEUE, $queue, false );
				return;
			}
			$result = self::preview( $queue['year'], $queue['page'], $queue['offset'], false );
			$saved = is_wp_error( $result ) ? $result : self::save_batch( $result['approved'] );
			++$queue['step'];
			if ( is_wp_error( $saved ) ) {
				++$queue['attempts'];
				$queue['message'] = $saved->get_error_message();
				if ( $queue['attempts'] >= 3 ) {
					$queue['status'] = 'paused';
				}
			} else {
				$queue['attempts'] = 0;
				$queue['message'] = '';
				foreach ( $result['rows'] as $row ) {
					++$queue['examined'];
					if ( ! empty( $row['complete'] ) ) {
						++$queue['complete'];
					} elseif ( isset( $row['post_id'], $saved['updated'][ $row['post_id'] ] ) ) {
						++$queue['updated'];
					} else {
						$queue['review'][] = $row['title'] . ' (' . $queue['year'] . '): ' .
							( isset( $row['post_id'] ) ? 'The record changed or could not be saved.' : $row['message'] );
					}
				}
				if ( $result['more_rows'] ) {
					$queue['offset'] += self::QUEUE_BATCH_SIZE;
				} else {
					$queue['offset'] = 0;
					++$queue['page'];
					if ( $queue['page'] > $result['pages'] ) {
						$queue['page'] = 1;
						if ( 2015 === $queue['year'] ) {
							$queue['status'] = 'complete';
						} else {
							--$queue['year'];
						}
					}
				}
			}
			update_option( self::QUEUE, $queue, false );
			if ( 'running' === $queue['status'] ) {
				self::schedule( $queue, $queue['attempts'] ? 60 : 0 );
			}
		} finally {
			wp_set_current_user( $previous_user );
			delete_option( $lock );
		}
	}

	public static function render( string $html, array $block ): string {
		if ( ! is_singular( 'tfbz_movie' ) || 'main' !== ( $block['attrs']['tagName'] ?? '' ) ) {
			return $html;
		}
		$id = get_queried_object_id();
		if ( ! in_array( 'dz-film', explode( ' ', $block['attrs']['className'] ?? '' ), true ) &&
			( ! str_contains( $html, 'id="film-sources"' ) || ! self::film_specific_template( get_page_template_slug( $id ) ?: '' ) ) ) {
			return $html;
		}
		$data = get_post_meta( $id, self::DATA, true );
		if ( isset( $_GET[ self::PREVIEW ] ) && current_user_can( 'edit_post', $id ) ) {
			$preview = get_transient( self::cache_key() );
			$data = $preview['approved'][ $id ]['data'] ?? $data;
		}
		if ( ! is_array( $data ) &&
			( 'yes' === get_option( self::SITE_LAYOUT ) ||
				( isset( $_GET[ self::SITE_LAYOUT_PREVIEW ] ) && current_user_can( 'edit_post', $id ) ) ) ) {
			$data = self::existing_movie_data( $id );
		}
		if ( ! is_array( $data ) || $id !== ( $data['id'] ?? 0 ) ) {
			return $html;
		}
		$group = self::reference_group();
		if ( ! $group ) {
			return $html;
		}
		$existing_art = esc_url_raw( (string) get_post_meta( $id, 'tfbz_poster_url', true ), array( 'https', 'http' ) );
		if ( $existing_art && empty( $data['poster'] ) ) {
			$data['poster'] = $existing_art;
			$data['backdrop'] = ( $data['backdrop'] ?? '' ) ?: $existing_art;
		}
		$data['cast'] = self::preserve_linked_credits( $id, is_array( $data['cast'] ?? null ) ? $data['cast'] : array() );
		$data['reviews'] = self::reviews( $id );
		$json = wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
		$slug = wp_json_encode( get_post_field( 'post_name', $id ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
		$marker = 'function readCatalogFilm(slug) {';
		if ( ! $json || ! $slug ) {
			return $html;
		}
		foreach ( $group['innerBlocks'] as &$child ) {
			if ( 'core/html' !== $child['blockName'] || 1 !== substr_count( $child['innerHTML'], $marker ) ) {
				continue;
			}
			$insert = 'catalogFilms[' . $slug . '] = ' . $json . ';' . "\n" . $marker;
			$child['innerHTML'] = str_replace( $marker, $insert, $child['innerHTML'] );
			$child['innerContent'] = array_map( static fn( $part ) => is_string( $part ) ? str_replace( $marker, $insert, $part ) : $part, $child['innerContent'] );
			unset( $child );
			return render_block( $group );
		}
		unset( $child );
		return $html;
	}

	private static function preserve_linked_credits( int $id, array $cast ): array {
		$saved = get_post_meta( $id, 'tfbz_credits', true );
		$credits = is_string( $saved ) && $saved ? json_decode( $saved, true ) : $saved;
		if ( ! is_array( $credits ) || ! $credits ) {
			return $cast;
		}
		$profiles = array();
		$additional = array();
		foreach ( $credits as $credit ) {
			$person = (int) ( $credit['person_id'] ?? 0 );
			$role = self::text( $credit['role'] ?? '' );
			if ( ! $person || ! $role || 'tfbz_person' !== get_post_type( $person ) || 'publish' !== get_post_status( $person ) ) {
				continue;
			}
			$name = get_the_title( $person );
			$key = self::title_key( $name );
			$profile = array( 'name' => $name, 'role' => $role, 'url' => get_permalink( $person ) );
			$photo = get_the_post_thumbnail_url( $person, 'thumbnail' );
			if ( $photo ) {
				$profile['image'] = $photo;
			}
			$profiles[ $key ] = array_diff_key( $profile, array( 'name' => true, 'role' => true ) );
			$additional[ $key ][ self::title_key( $role ) ] = $profile;
		}
		foreach ( $cast as &$credit ) {
			$key = self::title_key( $credit['name'] );
			if ( isset( $profiles[ $key ] ) ) {
				$credit += $profiles[ $key ];
				$role = self::title_key( $credit['role'] );
				unset( $additional[ $key ][ $role ] );
				if ( ! preg_match( '/director|screenwrit|producer|music|cinematog|editing|editor|writer/i', $credit['role'] ) ) {
					unset( $additional[ $key ]['cast'], $additional[ $key ]['leadactor'] );
				}
			}
		}
		unset( $credit );
		foreach ( $additional as $roles ) {
			foreach ( $roles as $profile ) {
				$cast[] = $profile;
			}
		}
		return $cast;
	}

	private static function existing_movie_data( int $id ): array {
		$post = get_post( $id );
		if ( ! $post ) {
			return array();
		}
		$prior = self::template_film_data( get_page_template_slug( $id ) ?: '' );
		$poster = ( $prior['poster'] ?? '' ) ?: ( get_the_post_thumbnail_url( $id, 'large' ) ?: '' );
		$source = esc_url_raw( (string) get_post_meta( $id, 'tfbz_source_url', true ), array( 'https', 'http' ) );
		$links = $prior['sources'] ?? array();
		if ( $source ) {
			$links[] = array( 'Catalog source', $source );
		}
		$source_id = self::existing_id( $id );
		if ( $source_id ) {
			$links[] = array( 'Film data provided by TMDB', 'https://www.themoviedb.org/movie/' . $source_id );
		}
		$date = (string) get_post_meta( $id, 'tfbz_release_date', true );
		$parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', $date );
		$date = $parsed && $parsed->format( 'Y-m-d' ) === $date ? $date : '';
		$year = preg_match( '/\((\d{4})\)\s*$/', $post->post_title, $parts ) ? $parts[1] : '';
		$language = (string) get_post_meta( $id, 'tfbz_original_language', true );
		$languages = wp_get_post_terms( $id, 'tfbz_film_language', array( 'fields' => 'names' ) );
		$genres = wp_get_post_terms( $id, 'tfbz_film_genre', array( 'fields' => 'names' ) );
		$directors = wp_get_post_terms( $id, 'tfbz_film_director', array( 'fields' => 'names' ) );
		$actors = wp_get_post_terms( $id, 'tfbz_film_actor', array( 'fields' => 'names' ) );
		$directors = array_unique( array_merge( $prior['directors'] ?? array(), is_array( $directors ) ? $directors : array() ) );
		$actors = array_unique( array_merge( $prior['actors'] ?? array(), is_array( $actors ) ? $actors : array() ) );
		$cast = array();
		foreach ( array( 'Cast' => $actors, 'Director' => $directors ) as $role => $names ) {
			foreach ( $names as $name ) {
				$cast[] = array( 'name' => $name, 'role' => $role );
			}
		}
		$runtime = max( 0, (int) get_post_meta( $id, 'tfbz_runtime', true ) );
		$trailer = (string) get_post_meta( $id, 'tfbz_trailer_url', true );
		$overview = ( $prior['synopsis'] ?? '' ) ?: self::text( wp_strip_all_tags( $post->post_excerpt ) );
		if ( ! $overview && preg_match( '/<p\b[^>]*>(.*?)<\/p>/is', $post->post_content, $matches ) ) {
			$paragraph = self::text( wp_strip_all_tags( $matches[1] ) );
			if ( stripos( $paragraph, 'Film data provided by TMDB' ) !== 0 ) {
				$overview = $paragraph;
			}
		}
		return array(
			'id' => $id, 'slug' => $post->post_name, 'title' => preg_replace( '/\s*\(\d{4}\)\s*$/u', '', get_the_title( $post ) ),
			'source' => get_permalink( $id ), 'editorial' => '', 'poster' => $poster, 'backdrop' => $poster,
			'release' => $date, 'labelYear' => $year, 'language' => $language ?: implode( ', ', is_array( $languages ) ? $languages : array() ),
			'director' => implode( ', ', $directors ), 'runtime' => $runtime ? (string) $runtime : '',
			'certificate' => (string) get_post_meta( $id, 'tfbz_age_rating', true ), 'genres' => is_array( $genres ) ? $genres : array(),
			'synopsis' => $overview, 'ott' => ( $prior['streaming'] ?? '' ) ?: (string) get_post_meta( $id, 'tfbz_ott_status', true ), 'ottLabel' => '',
			'trailerUrl' => $trailer, 'trailerId' => self::youtube_id( $trailer ),
			'cast' => $cast, 'reviews' => array(), 'providers' => array(), 'related' => array(),
			'upcoming' => ( $date && $date > wp_date( 'Y-m-d' ) ) || 'upcoming' === get_post_meta( $id, 'tfbz_release_status', true ),
			'detailSources' => $links,
		);
	}

	private static function reference_group(): ?array {
		$template = get_block_template( get_stylesheet() . '//tfbz-kalki-catalog-detail', 'wp_template' );
		if ( ! $template ) {
			return null;
		}
		foreach ( parse_blocks( $template->content ) as $candidate ) {
			if ( 'core/group' !== $candidate['blockName'] || ! str_contains( $candidate['innerHTML'], 'wp-block-post-content' ) ) {
				continue;
			}
			foreach ( $candidate['innerBlocks'] as $child ) {
				if ( 'core/html' === $child['blockName'] && 1 === substr_count( $child['innerHTML'], 'function readCatalogFilm(slug) {' ) ) {
					return $candidate;
				}
			}
		}
		return null;
	}

	private static function reviews( int $id ): array {
		$ids = get_posts( array(
			'post_type' => 'tfbz_critic_review', 'post_status' => 'publish', 'numberposts' => 100, 'fields' => 'ids',
			'meta_query' => array(
				array( 'key' => 'tfbz_review_movie_id', 'value' => $id, 'type' => 'NUMERIC' ),
				array( 'key' => 'tfbz_review_status', 'value' => 'verified' ),
			),
		) );
		$reviews = array();
		foreach ( $ids as $review_id ) {
			$score = get_post_meta( $review_id, 'tfbz_review_score_5', true );
			$url = esc_url_raw( (string) get_post_meta( $review_id, 'tfbz_review_source_url', true ), array( 'https', 'http' ) );
			$publisher = (string) get_post_meta( $review_id, 'tfbz_review_publisher', true );
			if ( ! is_numeric( $score ) || $score < 0 || $score > 5 || ! preg_match( '~^https?://~i', $url ) ) {
				continue;
			}
			$key = self::title_key( $publisher ) ?: (string) wp_parse_url( $url, PHP_URL_HOST );
			$reviews[ $key ] = array( 'kind' => 'verified-critic', 'rating' => (float) $score, 'scale' => 5, 'label' => $publisher ?: 'Verified critic review', 'url' => $url );
		}
		return array_values( $reviews );
	}
}

add_action( 'admin_menu', array( TFBZ_Movie_Reconciliation::class, 'menu' ) );
add_action( 'template_redirect', array( TFBZ_Movie_Reconciliation::class, 'private_preview' ) );
add_action( TFBZ_Movie_Reconciliation::JOB, array( TFBZ_Movie_Reconciliation::class, 'run_queue' ), 10, 2 );
add_filter( 'render_block_core/group', array( TFBZ_Movie_Reconciliation::class, 'render' ), 30, 2 );
