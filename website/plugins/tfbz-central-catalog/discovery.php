<?php
defined( 'ABSPATH' ) || exit;

function tfbz_discovery_platforms(): array {
	return array(
		'jiohotstar' => array( 'JioHotstar', 'JH', array( 'hotstar.com', 'jiostar.com' ) ),
		'netflix' => array( 'Netflix', 'N', array( 'netflix.com' ) ),
		'prime-video' => array( 'Prime Video', 'PV', array( 'primevideo.com' ) ),
		'aha' => array( 'Aha', 'a', array( 'aha.video' ) ),
		'zee5' => array( 'Zee5', 'Z5', array( 'zee5.com' ) ),
		'sun-nxt' => array( 'Sun NXT', 'S', array( 'sunnxt.com' ) ),
		'sonyliv' => array( 'SonyLIV', 'LIV', array( 'sonyliv.com' ) ),
		'etv-win' => array( 'ETV Win', 'WIN', array( 'etvwin.com' ) ),
	);
}

function tfbz_discovery_valid_score( $value, int $scale = 5 ): ?float {
	if ( is_string( $value ) && preg_match( '~^([\d.]+)\s*/\s*(5|10|100)$~D', trim( $value ), $match ) ) {
		$value = $match[1];
		$scale = (int) $match[2];
	}
	return is_numeric( $value ) && $value >= 0 && $value <= $scale ? 5 * (float) $value / $scale : null;
}

/** Use the same source and verification rules as the central critic rollup. */
function tfbz_discovery_review_rows( array $title_ids ): array {
	$groups = array();
	$legacy = array();
	$sources = tfbz_catalog_config()['approved_critic_score_sources'] ?? array();
	if ( ! $title_ids || ! tfbz_catalog_module( 'critic_ratings' ) ) {
		return $groups;
	}
	$reviews = get_posts( array(
		'post_type' => 'tfbz_critic_review', 'post_status' => 'publish', 'has_password' => false,
		'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC',
		'meta_query' => array( array( 'key' => 'tfbz_review_movie_id', 'value' => $title_ids, 'compare' => 'IN', 'type' => 'UNSIGNED' ) ),
	) );
	foreach ( $reviews as $review ) {
		$id = $review->ID;
		$score = tfbz_discovery_valid_score( get_post_meta( $id, 'tfbz_review_score_5', true ) );
		$source = (string) get_post_meta( $id, 'tfbz_review_source_url', true );
		$title = (int) get_post_meta( $id, 'tfbz_review_movie_id', true );
		if ( $title && ! $sources ) {
			$legacy[ $title ] = true;
		}
		if ( null === $score || 'verified' !== get_post_meta( $id, 'tfbz_review_status', true ) || ! tfbz_catalog_approved_url( $source, $sources ) ) {
			continue;
		}
		$date = tfbz_ott_date( (string) get_post_meta( $id, 'tfbz_review_date', true ) );
		$groups[ $title ][ preg_replace( '/[?#].*$/', '', $source ) ] = array(
			'label' => get_the_title( $id ), 'source' => $source, 'score' => $score, 'date' => $date ?: get_post_time( 'Y-m-d', true, $review ),
		);
	}
	foreach ( array_keys( $legacy ) as $id ) {
		$groups[ $id ] = tfbz_discovery_published_reviews( $id );
	}
	return $groups;
}

/** The live Critic Meter owns eligibility when the central source register is not configured. */
function tfbz_discovery_published_reviews( int $id ): array {
	if ( ! shortcode_exists( 'tfbz_live_critics' ) || ! class_exists( 'DOMDocument' ) ) {
		return array();
	}
	$html = do_shortcode( '[tfbz_live_critics movie="' . $id . '"]' );
	$document = new DOMDocument();
	if ( ! $html || ! @$document->loadHTML( '<meta charset="utf-8">' . $html, LIBXML_NONET ) ) {
		return array();
	}
	$xpath = new DOMXPath( $document );
	$meter = $xpath->query( '//section[contains(concat(" ",normalize-space(@class)," ")," tfbz-meter-critic ")]' )->item( 0 );
	if ( ! $meter || ! preg_match( '/\b([1-9]\d*) verified reviews?\b/i', $meter->textContent, $count ) ) {
		return array();
	}
	$rows = array();
	foreach ( $xpath->query( './ul/li', $meter ) as $item ) {
		$label = $xpath->query( './a', $item )->item( 0 );
		$value = $xpath->query( './strong', $item )->item( 0 );
		$link = $label ? $label->getAttribute( 'href' ) : '';
		$score = $value ? tfbz_discovery_valid_score( $value->textContent ) : null;
		if ( null === $score || ! tfbz_catalog_host( $link ) ) {
			continue;
		}
		preg_match( '/\b(\d{4}-\d{2}-\d{2})\b/', $item->textContent, $date );
		$rows[ preg_replace( '/[?#].*$/', '', $link ) ] = array(
			'label' => $label->textContent, 'source' => $link, 'score' => $score, 'date' => tfbz_ott_date( $date[1] ?? '' ),
		);
	}
	return $rows;
}

function tfbz_discovery_ratings( int $id, array $reviews ): array {
	$count = count( $reviews );
	$critic = tfbz_discovery_valid_score( tfbz_catalog_value( $id, 'tfi_critic_rating' ), 10 );
	if ( $count >= 1 ) {
		$critic = array_sum( array_column( $reviews, 'score' ) ) / $count;
	}
	$votes = (int) get_post_meta( $id, 'tfbz_audience_votes', true );
	$votes = max( 0, $votes );
	$fan = $votes >= 10 ? tfbz_discovery_valid_score( get_post_meta( $id, 'tfbz_audience_rating', true ) ) : null;
	$tmdb = get_post_meta( $id, '_tfbz_tmdb_audience', true );
	// A legacy score was only written by the importer when TMDB reported votes.
	$community = is_array( $tmdb )
		? ( $tmdb['votes'] > 0 ? tfbz_discovery_valid_score( $tmdb['score'], 10 ) : null )
		: tfbz_discovery_valid_score( tfbz_catalog_value( $id, 'tmdb_rating' ), 10 );
	$dates = array_filter( array_column( $reviews, 'date' ) );
	return array(
		'critic' => null === $critic ? null : round( $critic, 2 ), 'critic_count' => $count,
		'fan' => $fan, 'fan_votes' => $votes,
		'community' => null !== $community && $community > 0 ? round( $community, 2 ) : null,
		'community_votes' => is_array( $tmdb ) ? max( 0, (int) $tmdb['votes'] ) : 0,
		'reviewed' => $dates ? max( $dates ) : '',
	);
}

function tfbz_discovery_status( array $ott, string $release, string $status, string $today, bool $listed = false ): array {
	$statuses = array();
	if ( $ott['ott_platforms'] && ( ! $ott['ott_release_date'] || $ott['ott_release_date'] <= $today ) ) {
		$statuses[] = 'streaming';
	}
	$recent_listing = $listed && $release && $release >= gmdate( 'Y-m-d', strtotime( $today . ' -29 days UTC' ) );
	if ( 'movie' === $ott['media_type'] && ( $recent_listing || in_array( sanitize_title( $status ), array( 'now-playing', 'in-cinemas', 'in-theatres', 'in-theaters' ), true ) ) &&
		( ! $release || $release <= $today ) ) {
		$statuses[] = 'in-cinemas';
	}
	if ( $release > $today || ( ! $release && in_array( sanitize_title( $status ), array( 'upcoming', 'coming-soon' ), true ) ) ) {
		$statuses[] = 'coming-soon';
	}
	return $statuses;
}

function tfbz_discovery_top( array $rows ): array {
	$eligible = array();
	$sum = $count = 0;
	foreach ( $rows as $row ) {
		$critics = null !== $row['critic'] && $row['critic_count'] >= 1 ? $row['critic_count'] : 0;
		$fans = null !== $row['fan'] && $row['fan_votes'] >= 10 ? $row['fan_votes'] : 0;
		$n = $critics + $fans;
		$s = $critics * ( $row['critic'] ?? 0 ) + $fans * ( $row['fan'] ?? 0 );
		$rank_source = 'local';
		if ( ! $n ) {
			if ( null === ( $row['community'] ?? null ) ) {
				continue;
			}
			// Keep external votes separate. Cap their influence in the mixed leaderboard.
			$n = max( 1, min( 100, $row['community_votes'] ) );
			$s = $n * $row['community'];
			$rank_source = 'tmdb';
		}
		$sum += $s;
		$count += $n;
		$eligible[] = $row + array( 'weight' => $n, 'weighted_sum' => $s, 'rank_source' => $rank_source );
	}
	if ( ! $count ) {
		return array();
	}
	$prior = $sum / $count;
	foreach ( $eligible as &$row ) {
		$row['weighted_score'] = ( $row['weighted_sum'] + 100 * $prior ) / ( $row['weight'] + 100 );
		unset( $row['weighted_sum'] );
	}
	unset( $row );
	usort( $eligible, static function ( $a, $b ) {
		return $b['weighted_score'] <=> $a['weighted_score'] ?: $b['weight'] <=> $a['weight'] ?: $a['id'] <=> $b['id'];
	} );
	return array_map( static function ( $row, $index ) {
		$row['rank'] = $index + 1;
		$row['weighted_score'] = round( $row['weighted_score'], 2 );
		unset( $row['weight'] );
		return $row;
	}, array_slice( $eligible, 0, 250 ), range( 0, min( count( $eligible ), 250 ) - 1 ) );
}

/** Releases already confirmed in the production listings and title dossiers on 2026-12-08. */
function tfbz_release_listing_date( int $id ): string {
	return array(
		2371 => '2026-12-04', 2372 => '2026-12-04', 9152 => '2026-12-04',
		9153 => '2026-12-04', 9150 => '2026-12-04', 1365 => '2026-11-27',
		5139 => '2026-11-27', 5138 => '2026-11-27', 134 => '2026-11-20',
		5137 => '2026-11-20', 5136 => '2026-11-19', 9247 => '2026-12-11',
		9249 => '2026-12-11', 4455 => '2027-01-12', 2374 => '2027-01-13',
		2375 => '2026-12-24',
	)[ $id ] ?? '';
}

function tfbz_discovery_day(): string {
	return ( new DateTimeImmutable( 'now', new DateTimeZone( 'Asia/Kolkata' ) ) )->format( 'Y-m-d' );
}

function tfbz_discovery_catalogue( string $view, int $genre = 0 ): array {
	$query = array(
		'post_type' => 'tfbz_movie', 'post_status' => 'publish', 'has_password' => false,
		'numberposts' => -1, 'fields' => 'ids', 'no_found_rows' => true,
	);
	if ( $genre ) {
		$query['tax_query'] = array( array( 'taxonomy' => 'tfbz_film_genre', 'field' => 'term_id', 'terms' => $genre ) );
	}
	$ids = get_posts( $query );
	if ( ! $ids ) {
		return array();
	}
	update_meta_cache( 'post', $ids );
	$reviews = tfbz_discovery_review_rows( $ids );
	$today = tfbz_discovery_day();
	$rows = array();
	foreach ( $ids as $id ) {
		$rating = tfbz_discovery_ratings( $id, $reviews[ $id ] ?? array() );
		if ( 'ratings' === $view && null === $rating['critic'] && null === $rating['fan'] && null === $rating['community'] ) {
			continue;
		}
		$listed = tfbz_release_listing_date( $id );
		$release = tfbz_ott_date( (string) get_post_meta( $id, 'tfbz_release_date', true ) ) ?: $listed;
		$ott = tfbz_ott_record( $id );
		$statuses = tfbz_discovery_status( $ott, $release, (string) get_post_meta( $id, 'tfbz_release_status', true ), $today, (bool) $listed );
		$rows[] = array( 'id' => $id, 'release' => $release, 'statuses' => $statuses ) + $ott + $rating;
	}
	if ( 'top-250' === $view ) {
		return tfbz_discovery_top( $rows );
	}
	usort( $rows, static function ( $a, $b ) {
		return strcmp( $b['release'], $a['release'] ) ?: $b['id'] <=> $a['id'];
	} );
	return $rows;
}

function tfbz_discovery_cards( array $rows ): array {
	if ( ! $rows ) {
		return $rows;
	}
	_prime_post_caches( array_column( $rows, 'id' ), true, true );
	foreach ( $rows as &$row ) {
		$id = $row['id'];
		$poster = tfbz_catalog_local_image( $id, 'poster_attachment_id' );
		$row += array(
			'title' => get_the_title( $id ), 'link' => tfbz_discovery_title_url( $id ),
			'poster' => $poster ? wp_get_attachment_image_url( $poster, 'medium_large' ) : '',
			'languages' => tfbz_discovery_languages( $id ),
		);
	}
	unset( $row );
	return $rows;
}

function tfbz_discovery_languages( int $id ): array {
	$names = array( 'te' => 'Telugu', 'ta' => 'Tamil', 'ml' => 'Malayalam', 'kn' => 'Kannada', 'hi' => 'Hindi',
		'en' => 'English', 'bn' => 'Bengali', 'mr' => 'Marathi', 'pa' => 'Punjabi' );
	$code = tfbz_catalog_value( $id, 'original_language' );
	return tfbz_ott_terms( $id, 'tfbz_film_language' ) ?: ( $code ? array( $names[ $code ] ?? $code ) : array() );
}

function tfbz_discovery_title_url( int $id ): string {
	$post = get_post( $id );
	return $post && $post->post_name ? (string) get_permalink( $id ) : (string) add_query_arg( array( 'post_type' => 'tfbz_movie', 'p' => $id ), home_url( '/' ) );
}

function tfbz_discovery_term( string $slug ) {
	return $slug ? get_term_by( 'slug', $slug, 'tfbz_film_genre' ) : false;
}

add_action( 'rest_api_init', static function () {
	register_rest_route( 'tfbz-catalog/v1', '/discovery/(?P<view>ratings|top-250|genre)', array(
		'methods' => WP_REST_Server::READABLE, 'permission_callback' => '__return_true',
		'args' => array(
			'genre' => array( 'type' => 'string', 'default' => '' ),
			'page' => array( 'type' => 'integer', 'minimum' => 1, 'default' => 1 ),
			'per_page' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 100 ),
		),
		'callback' => static function ( $request ) {
			$view = $request['view'];
			$genre = 'genre' === $view ? tfbz_discovery_term( $request['genre'] ) : false;
			if ( 'genre' === $view && ! $genre ) {
				return new WP_Error( 'catalog_genre_not_found', 'Genre not found.', array( 'status' => 404 ) );
			}
			$rows = tfbz_discovery_catalogue( $view, $genre ? (int) $genre->term_id : 0 );
			$size = (int) $request['per_page'];
			$response = rest_ensure_response( tfbz_discovery_cards( array_slice( $rows, ( (int) $request['page'] - 1 ) * $size, $size ) ) );
			$response->header( 'X-WP-Total', count( $rows ) );
			$response->header( 'X-WP-TotalPages', (int) ceil( count( $rows ) / $size ) );
			return $response;
		},
	) );
} );

add_action( 'rest_api_init', static function () {
	register_rest_route( 'tfbz-catalog/v1', '/title-links', array(
		'methods' => WP_REST_Server::READABLE, 'permission_callback' => '__return_true',
		'args' => array( 'title' => array( 'type' => 'array', 'items' => array( 'type' => 'string', 'maxLength' => 240 ), 'minItems' => 1, 'maxItems' => 50, 'required' => true ) ),
		'callback' => static function ( $request ) {
			$wanted = array_fill_keys( array_map( 'tfbz_catalog_title_key', $request['title'] ), true );
			$matches = array();
			$posts = get_posts( array(
				'post_type' => 'tfbz_movie', 'post_status' => 'publish', 'has_password' => false,
				'numberposts' => -1, 'update_post_meta_cache' => false, 'update_post_term_cache' => false,
			) );
			foreach ( $posts as $post ) {
				$key = tfbz_catalog_title_key( $post->post_title );
				if ( isset( $wanted[ $key ] ) ) {
					preg_match( '/\((\d{4})\)$/u', $post->post_title, $suffix );
					$year = (int) ( substr( tfbz_catalog_value( $post->ID, 'release_date' ), 0, 4 ) ?: ( $suffix[1] ?? 0 ) );
					$matches[ $key ][] = array( 'year' => $year, 'link' => tfbz_discovery_title_url( $post->ID ) );
				}
			}
			$links = array();
			foreach ( $request['title'] as $title ) {
				$links_for_title = $matches[ tfbz_catalog_title_key( $title ) ] ?? array();
				if ( preg_match( '/\((\d{4})\)$/u', $title, $suffix ) ) {
					$year = (int) $suffix[1];
					$links_for_title = array_values( array_filter( $links_for_title, static function ( $candidate ) use ( $year ) {
						return $year === $candidate['year'];
					} ) );
				}
				if ( 1 === count( $links_for_title ) ) {
					$links[] = array( 'title' => $title, 'link' => $links_for_title[0]['link'] );
				}
			}
			return rest_ensure_response( $links );
		},
	) );
} );
