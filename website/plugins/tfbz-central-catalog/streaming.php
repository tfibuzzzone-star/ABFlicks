<?php
defined( 'ABSPATH' ) || exit;

/** Canonical provider slugs shared by the sync, REST feed and Streaming UI. */
function tfbz_ott_platform_key( string $name ): string {
	$key = preg_replace( '/[^a-z0-9]/', '', strtolower( $name ) );
	return array(
		'netflix' => 'netflix', 'amazonprimevideo' => 'prime-video', 'primevideo' => 'prime-video',
		'jiohotstar' => 'jiohotstar', 'hotstar' => 'jiohotstar', 'disneyhotstar' => 'jiohotstar',
		'disneyplushotstar' => 'jiohotstar', 'jiocinema' => 'jiohotstar',
		'aha' => 'aha', 'zee5' => 'zee5', 'sunnxt' => 'sun-nxt', 'sonyliv' => 'sonyliv', 'etvwin' => 'etv-win',
	)[ $key ] ?? '';
}

function tfbz_ott_legacy_platforms( int $id ): array {
	$names = preg_split( '/[,;|]+/', (string) get_post_meta( $id, 'ott_platform', true ), -1, PREG_SPLIT_NO_EMPTY );
	return array_values( array_unique( array_filter( array_map( 'tfbz_ott_platform_key', $names ) ) ) );
}

function tfbz_ott_date( string $value ): string {
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $match ) ) {
		return '';
	}
	return checkdate( (int) $match[2], (int) $match[3], (int) $match[1] ) ? $value : '';
}

/** TMDB reports availability separately from a premiere date. Rental and purchase listings are excluded. */
function tfbz_ott_tmdb_observation( string $kind, array $data ): ?array {
	if ( ! isset( $data['watch/providers']['results'] ) || ! is_array( $data['watch/providers']['results'] ) ) {
		return null; // An incomplete response cannot replace a previous observation.
	}
	$indian = (array) ( $data['watch/providers']['results']['IN'] ?? array() );
	$providers = array();
	foreach ( array( 'flatrate', 'free', 'ads' ) as $access ) {
		foreach ( (array) ( $indian[ $access ] ?? array() ) as $service ) {
			$key = tfbz_ott_platform_key( (string) ( $service['provider_name'] ?? '' ) );
			if ( $key ) {
				$providers[ $key ] = true;
			}
		}
	}

	$primary = '';
	$date = '';
	if ( 'tv' === $kind ) {
		$network = $data['networks'][0] ?? array();
		$primary = tfbz_ott_platform_key( (string) ( $network['name'] ?? '' ) );
		// A global network listing alone is insufficient evidence of Indian availability.
		if ( ! $providers && $primary && ( 'IN' === ( $network['origin_country'] ?? '' ) ||
			( in_array( $primary, array( 'jiohotstar', 'aha', 'zee5', 'sun-nxt', 'sonyliv', 'etv-win' ), true ) &&
				in_array( 'IN', (array) ( $data['origin_country'] ?? array() ), true ) ) ) ) {
			$providers[ $primary ] = true;
		}
		$date = tfbz_ott_date( (string) ( $data['first_air_date'] ?? '' ) );
	} else {
		$dates = array();
		foreach ( (array) ( $data['release_dates']['results'] ?? array() ) as $country ) {
			if ( 'IN' !== ( $country['iso_3166_1'] ?? '' ) ) {
				continue;
			}
			foreach ( (array) ( $country['release_dates'] ?? array() ) as $release ) {
				$day = tfbz_ott_date( substr( (string) ( $release['release_date'] ?? '' ), 0, 10 ) );
				if ( 4 === (int) ( $release['type'] ?? 0 ) && $day ) {
					$dates[ $day ] = true;
				}
			}
		}
		// Multiple digital dates can represent different releases and cannot identify a single premiere.
		$date = 1 === count( $dates ) ? array_key_first( $dates ) : '';
	}
	return array(
		'ott_platforms' => array_keys( $providers ),
		'ott_release_date' => $date,
		'ott_original' => 'tv' === $kind && isset( $providers[ $primary ] ),
	);
}

function tfbz_ott_storage_key(): string {
	return '_tfbz_ott_in';
}

/** Store the three derived fields together. Existing editorial OTT fields stay intact. */
function tfbz_ott_write( int $id, array $observation ) {
	$key = tfbz_ott_storage_key();
	$before = get_post_meta( $id, $key, true );
	if ( $before === $observation ) {
		return true;
	}
	update_post_meta( $id, $key, $observation, $before );
	return get_post_meta( $id, $key, true ) === $observation ? true : new WP_Error( 'catalog_ott_write_failed' );
}

function tfbz_ott_record( int $id ): array {
	$kind = tfbz_catalog_kind( $id );
	$observation = get_post_meta( $id, tfbz_ott_storage_key(), true );
	$editorial_platforms = (array) get_post_meta( $id, 'ott_platforms', true );
	$editorial_platforms = array_values( array_unique( array_filter( array_map( 'tfbz_ott_platform_key', array_filter( $editorial_platforms, 'is_string' ) ) ) ) );
	$platforms = $editorial_platforms ?: ( is_array( $observation ) ? $observation['ott_platforms'] : tfbz_ott_legacy_platforms( $id ) );
	$editorial_date = tfbz_ott_date( (string) get_post_meta( $id, 'ott_release_date', true ) );
	$date = $editorial_date ?: ( $observation['ott_release_date'] ?? '' );
	if ( ! $date && 'tv' === $kind ) {
		$date = tfbz_ott_date( (string) get_post_meta( $id, 'tfbz_release_date', true ) );
	}
	return array(
		'media_type' => $kind, 'ott_platforms' => $platforms, 'ott_release_date' => $date,
		'ott_original' => 'tv' === $kind && ! empty( $observation['ott_original'] ),
	);
}

function tfbz_ott_terms( int $id, string $taxonomy ): array {
	$terms = get_the_terms( $id, $taxonomy );
	return is_array( $terms ) ? array_values( wp_list_pluck( $terms, 'name' ) ) : array();
}

function tfbz_ott_feed( WP_REST_Request $request ) {
	$ids = get_posts( array(
		'post_type' => 'tfbz_movie', 'post_status' => 'publish', 'has_password' => false,
		'numberposts' => -1, 'no_found_rows' => true, 'fields' => 'ids', 'ignore_sticky_posts' => true,
		'meta_query' => array( 'relation' => 'OR',
			array( 'key' => tfbz_ott_storage_key(), 'compare' => 'EXISTS' ),
			array( 'key' => 'ott_platforms', 'compare' => 'EXISTS' ),
			array( 'key' => 'ott_platform', 'value' => '', 'compare' => '!=' ),
		),
	) );
	update_meta_cache( 'post', $ids );
	$today = ( new DateTimeImmutable( 'now', new DateTimeZone( 'Asia/Kolkata' ) ) )->format( 'Y-m-d' );
	$rows = array();
	foreach ( $ids as $id ) {
		$row = tfbz_ott_record( (int) $id );
		if ( $row['ott_platforms'] && ( ! $row['ott_release_date'] || $row['ott_release_date'] <= $today ) ) {
			$rows[] = array( 'id' => (int) $id ) + $row;
		}
	}
	usort( $rows, static function ( $a, $b ) {
		return strcmp( $b['ott_release_date'], $a['ott_release_date'] ) ?: $b['id'] <=> $a['id'];
	} );
	$per_page = (int) $request['per_page'];
	$page = (int) $request['page'];
	$page_rows = array_slice( $rows, ( $page - 1 ) * $per_page, $per_page );
	_prime_post_caches( array_column( $page_rows, 'id' ) );
	foreach ( $page_rows as &$row ) {
		$id = $row['id'];
		$poster = tfbz_catalog_local_image( $id, 'poster_attachment_id' );
		$row += array(
			'title' => get_the_title( $id ), 'link' => tfbz_discovery_title_url( $id ),
			'tmdb_id' => tfbz_catalog_external_id( $id ) ?: null,
			'poster' => $poster ? wp_get_attachment_image_url( $poster, 'medium_large' ) : '',
			'languages' => tfbz_ott_terms( $id, 'tfbz_film_language' ),
			'genres' => tfbz_ott_terms( $id, 'tfbz_film_genre' ),
			'original_language' => tfbz_catalog_value( $id, 'original_language' ),
			'critic' => tfbz_discovery_valid_score( tfbz_catalog_value( $id, 'tfi_critic_rating' ), 10 ),
		);
	}
	unset( $row );
	$response = rest_ensure_response( $page_rows );
	$response->header( 'X-WP-Total', count( $rows ) );
	$response->header( 'X-WP-TotalPages', (int) ceil( count( $rows ) / $per_page ) );
	return $response;
}

add_action( 'rest_api_init', static function () {
	register_rest_route( 'tfbz-catalog/v1', '/ott-catalog', array(
		'methods' => WP_REST_Server::READABLE, 'permission_callback' => '__return_true', 'callback' => 'tfbz_ott_feed',
		'args' => array(
			'page' => array( 'type' => 'integer', 'minimum' => 1, 'default' => 1 ),
			'per_page' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 100 ),
		),
	) );
} );
