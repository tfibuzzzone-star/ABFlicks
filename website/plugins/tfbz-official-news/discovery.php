<?php
defined( 'ABSPATH' ) || exit;

const TFBZ_NEWSROOM_TOPICS = 'tfbz_newsroom_discovery_topics';

function tfbz_newsroom_default_topics(): string {
	return "Telugu movie teaser trailer\nTelugu lyrical song video\nTelugu OTT release date\nTollywood box office\nTelugu film announcement";
}

function tfbz_newsroom_discovery_topics( string $value ): array {
	$seen = array();
	foreach ( preg_split( '/\R/u', $value ) ?: array() as $line ) {
		$query = sanitize_text_field( trim( $line ) );
		if ( $query && strlen( $query ) <= 180 ) {
			$seen[ tfbz_editorial_fold( $query ) ] = $query;
		}
	}
	return array_slice( array_values( $seen ), 0, 12 );
}

function tfbz_newsroom_google_rss_url( string $query ): string {
	return 'https://news.google.com/rss/search?' . http_build_query( array(
		'q' => $query . ' when:2d', 'hl' => 'en-IN', 'gl' => 'IN', 'ceid' => 'IN:en',
	), '', '&', PHP_QUERY_RFC3986 );
}

function tfbz_newsroom_tmdb_radar( ?TFBZ_Newsroom_Batch $batch = null ): array {
	$cached = get_transient( 'tfbz_newsroom_telugu_radar' );
	if ( is_array( $cached ) ) {
		$cached['status'] = 'tmdb_radar_cached';
		return $cached;
	}
	if ( ! function_exists( 'tfbz_catalog_tmdb' ) ) {
		return array( 'status' => 'tmdb_radar_unconfigured', 'movies' => array() );
	}

	$zone = new DateTimeZone( 'Asia/Kolkata' );
	$today = new DateTimeImmutable( 'today', $zone );
	$common = array( 'with_original_language' => 'te', 'include_adult' => 'false', 'language' => 'en-IN', 'region' => 'IN', 'page' => 1 );
	$queries = array(
		'popular' => $common + array( 'sort_by' => 'popularity.desc' ),
		'upcoming' => $common + array( 'sort_by' => 'primary_release_date.asc',
			'primary_release_date.gte' => $today->format( 'Y-m-d' ), 'primary_release_date.lte' => $today->modify( '+90 days' )->format( 'Y-m-d' ) ),
	);
	$groups = array();
	$skipped = array();
	$errors = 0;
	$timeout = static function ( array $args ): array {
		$args['timeout'] = min( 3.0, (float) ( $args['timeout'] ?? 3 ) );
		return $args;
	};
	add_filter( 'http_request_args', $timeout, 99 );
	try {
		foreach ( $queries as $group => $query ) {
			if ( $batch && $batch->remaining() < 2.5 ) {
				++$errors;
				$skipped[] = array( 'title' => 'TMDB radar ' . $group, 'status' => 'tmdb_radar_deferred_budget', 'source_tier' => 'primary' );
				continue;
			}
			$response = tfbz_catalog_tmdb( 'discover/movie', $query );
			if ( ! is_array( $response ) || ! is_array( $response['results'] ?? null ) ) {
				++$errors;
				$skipped[] = array( 'title' => 'TMDB radar ' . $group, 'status' => 'tmdb_radar_endpoint_unavailable', 'source_tier' => 'primary' );
				continue;
			}
			foreach ( $response['results'] as $movie ) {
				$id = (int) ( $movie['id'] ?? 0 );
				$title = sanitize_text_field( $movie['title'] ?? '' );
				$date = (string) ( $movie['release_date'] ?? '' );
				if ( ! $id || ! $title || 'te' !== ( $movie['original_language'] ?? '' ) || ! empty( $movie['adult'] ) ||
					( 'upcoming' === $group && ( ! tfbz_template_date( $date ) || $date < $query['primary_release_date.gte'] || $date > $query['primary_release_date.lte'] ) ) ) {
					$skipped[] = array( 'title' => $title ?: 'Unnamed TMDB result', 'status' => 'tmdb_radar_outside_scope', 'source_tier' => 'primary' );
					continue;
				}
				$groups[ $group ][ $id ] = array( 'id' => $id, 'title' => $title, 'release_date' => $date,
					'status' => 'tmdb_radar_' . $group, 'source_tier' => 'primary', 'source' => 'https://www.themoviedb.org/movie/' . $id );
			}
		}
	} finally {
		remove_filter( 'http_request_args', $timeout, 99 );
	}
	$popular = $groups['popular'] ?? array();
	$upcoming = $groups['upcoming'] ?? array();
	$movies = array_slice( $upcoming, 0, 7, true ) + array_slice( $popular, 0, 8, true ) + $upcoming + $popular;
	$tracked = array_slice( $movies, 0, 15, true );
	foreach ( array_diff_key( $movies, $tracked ) as $movie ) {
		$skipped[] = array_replace( $movie, array( 'status' => 'tmdb_radar_not_in_top_15' ) );
	}
	$radar = array( 'status' => $errors ? 'tmdb_radar_partial' : 'tmdb_radar_checked', 'movies' => array_values( $tracked ), 'skipped' => $skipped );
	if ( $errors < 2 ) {
		set_transient( 'tfbz_newsroom_telugu_radar', $radar, ( $errors ? 1 : 6 ) * HOUR_IN_SECONDS );
	}
	return $radar;
}

function tfbz_newsroom_rss_lead( string $title, string $publisher, string $url, string $published ): array {
	$title = tfbz_editorial_evidence_text( $title );
	$publisher = tfbz_editorial_evidence_text( $publisher );
	$time = strtotime( $published );
	if ( ! $title || ! $publisher || ! tfbz_editorial_url( $url ) || false === $time ||
		$time < time() - 2 * DAY_IN_SECONDS || $time > time() + 300 ) {
		return array();
	}
	$suffix = ' - ' . $publisher;
	if ( substr( $title, -strlen( $suffix ) ) === $suffix ) {
		$title = substr( $title, 0, -strlen( $suffix ) );
	}
	return array( 'title' => $title, 'publisher' => $publisher, 'source' => $url, 'url' => tfbz_newsroom_clean_article_url( $url ),
		'published' => gmdate( DATE_ATOM, $time ), 'source_tier' => 'secondary', 'status' => 'rss_lead_verification_required' );
}

function tfbz_newsroom_parse_google_rss( string $xml ): array {
	if ( ! function_exists( 'simplexml_load_string' ) || false !== stripos( $xml, '<!DOCTYPE' ) ) {
		return array( 'status' => 'google_rss_invalid', 'results' => array() );
	}
	$feed = simplexml_load_string( $xml, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING );
	if ( false === $feed || 'rss' !== $feed->getName() || ! isset( $feed->channel ) ) {
		return array( 'status' => 'google_rss_invalid', 'results' => array() );
	}
	$leads = array();
	foreach ( $feed->channel->item as $item ) {
		$lead = tfbz_newsroom_rss_lead( (string) $item->title, (string) $item->source, (string) $item->link, (string) $item->pubDate );
		if ( ! $lead ) {
			$date = strtotime( (string) $item->pubDate );
			$leads[] = array( 'title' => tfbz_editorial_evidence_text( (string) $item->title ) ?: 'Untitled RSS item',
				'source_tier' => 'secondary', 'status' => $date && $date < time() - 2 * DAY_IN_SECONDS ? 'rss_lead_outside_48_hours' : 'rss_lead_metadata_invalid' );
			continue;
		}
		$publisher_url = (string) ( $item->source['url'] ?? '' );
		$host = strtolower( (string) wp_parse_url( $publisher_url, PHP_URL_HOST ) );
		if ( ! $lead['url'] && $host && preg_match_all( '~href=["\']([^"\']+)["\']~i', (string) $item->description, $links ) ) {
			foreach ( $links[1] as $candidate ) {
				$clean = tfbz_newsroom_clean_article_url( $candidate );
				$target = strtolower( (string) wp_parse_url( $clean, PHP_URL_HOST ) );
				if ( $clean && preg_replace( '/^www\./', '', $host ) === preg_replace( '/^www\./', '', $target ) &&
					strlen( trim( (string) wp_parse_url( $clean, PHP_URL_PATH ), '/' ) ) > 2 ) {
					$lead['url'] = $clean;
					break;
				}
			}
		}
		$leads[] = $lead;
	}
	return array( 'status' => 'google_rss_checked', 'results' => array_values( $leads ) );
}

function tfbz_newsroom_google_lead_destination( array $lead ): string {
	if ( $lead['url'] ) {
		return $lead['url'];
	}
	$url = wp_parse_url( $lead['source'] );
	if ( 'news.google.com' !== strtolower( $url['host'] ?? '' ) || ! preg_match( '~^/(?:rss/)?articles/[A-Za-z0-9_-]+$~D', $url['path'] ?? '' ) ) {
		return '';
	}
	// Accept a normal public redirect. Never publish an opaque Google wrapper,
	// submit internal RPC calls, or fetch the external destination here.
	$response = wp_safe_remote_get( 'https://news.google.com' . $url['path'], array(
		'timeout' => 2, 'redirection' => 0, 'limit_response_size' => 16384,
	) );
	if ( is_wp_error( $response ) || ! in_array( wp_remote_retrieve_response_code( $response ), array( 301, 302, 303, 307, 308 ), true ) ) {
		return '';
	}
	return tfbz_newsroom_clean_article_url( (string) wp_remote_retrieve_header( $response, 'location' ) );
}

function tfbz_newsroom_discover( TFBZ_Newsroom_Batch $batch ): array {
	$cached = get_transient( 'tfbz_newsroom_discovery_citations' );
	$recent = array_filter( is_array( $cached ) ? $cached : array(), static function ( $lead ): bool {
		return is_array( $lead ) && strtotime( $lead['published'] ?? '' ) >= time() - 2 * DAY_IN_SECONDS;
	} );
	$stop_fetching = microtime( true ) + max( 0.0, min( 12.0, $batch->remaining() - 6.0 ) );
	$radar = tfbz_newsroom_tmdb_radar( $batch );
	$topics = tfbz_newsroom_discovery_topics( (string) get_option( TFBZ_NEWSROOM_TOPICS, tfbz_newsroom_default_topics() ) );
	$report = array( 'status' => 'discovery_checked', 'radar_status' => $radar['status'], 'radar' => $radar['movies'],
		'results' => array_merge( $radar['movies'], $radar['skipped'] ?? array() ), 'citations' => $recent );
	$report['results'][] = array( 'title' => 'TMDB Telugu Radar', 'status' => $radar['status'], 'source_tier' => 'primary' );
	if ( ! $topics ) {
		$report['results'][] = array( 'title' => 'Google News RSS', 'status' => 'google_rss_no_topics', 'source_tier' => 'secondary' );
		return $report;
	}
	$slot = intdiv( time(), TFBZ_OFFICIAL_NEWS_INTERVAL );
	$offset = $slot % count( $topics );
	$queries = array_merge( array_slice( $topics, $offset ), array_slice( $topics, 0, $offset ) );
	if ( $radar['movies'] ) {
		$movie = $radar['movies'][ $slot % count( $radar['movies'] ) ];
		$queries[] = '"' . str_replace( '"', '', $movie['title'] ) . '" Telugu film';
	}
	$redirects = 0;
	$seen = array();
	foreach ( array_unique( $queries ) as $query ) {
		$key = 'tfbz_rss_' . hash( 'sha256', $query );
		$feed = get_transient( $key );
		$check = array( 'title' => $query, 'source_tier' => 'secondary', 'cached' => is_array( $feed ) );
		if ( ! is_array( $feed ) ) {
			if ( $batch->remaining() < 4 || microtime( true ) >= $stop_fetching ) {
				$report['results'][] = $check + array( 'status' => 'google_rss_deferred_budget' );
				continue;
			}
			$response = wp_safe_remote_get( tfbz_newsroom_google_rss_url( $query ), array(
				'timeout' => 2, 'redirection' => 0, 'limit_response_size' => 1024 * 1024,
				'user-agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/131.0.0.0 Safari/537.36',
				'headers' => array( 'Accept' => 'application/rss+xml, application/xml;q=0.9' ),
			) );
			if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
				$status = is_wp_error( $response ) ? $response->get_error_code() : 'google_rss_http_' . wp_remote_retrieve_response_code( $response );
				$report['results'][] = $check + array( 'status' => $status );
				continue;
			}
			$feed = tfbz_newsroom_parse_google_rss( wp_remote_retrieve_body( $response ) );
			set_transient( $key, $feed, 15 * MINUTE_IN_SECONDS );
		}
		$report['results'][] = $check + array( 'status' => $feed['status'], 'lead_count' => count( $feed['results'] ) );
		foreach ( $feed['results'] as $lead ) {
			if ( 'rss_lead_verification_required' !== $lead['status'] ) {
				$report['results'][] = $lead + array( 'query' => $query );
				continue;
			}
			if ( ! $lead['url'] && $redirects < 2 && $batch->remaining() >= 12 && microtime( true ) < $stop_fetching ) {
				++$redirects;
				$lead['url'] = tfbz_newsroom_google_lead_destination( $lead );
			}
			$identity = $lead['url'] ?: $lead['source'];
			if ( isset( $seen[ $identity ] ) ) {
				$lead['status'] = 'duplicate_rss_lead';
			} elseif ( $lead['url'] ) {
				$report['citations'][ $lead['url'] ] = $lead;
			} else {
				$lead['status'] = 'rss_lead_clean_url_unresolved';
			}
			$seen[ $identity ] = true;
			$report['results'][] = $lead + array( 'query' => $query );
		}
	}
	if ( $report['citations'] !== $recent ) {
		uasort( $report['citations'], static function ( array $left, array $right ): int {
			return strcmp( $right['published'], $left['published'] );
		} );
		$report['citations'] = array_slice( $report['citations'], 0, 100, true );
		set_transient( 'tfbz_newsroom_discovery_citations', $report['citations'], 2 * DAY_IN_SECONDS );
	}
	return $report;
}
