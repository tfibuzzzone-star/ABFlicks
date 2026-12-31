<?php
defined( 'ABSPATH' ) || exit;

function tfbz_ott_backfill_values( WP_Post $post ): array {
	$id = $post->ID;
	return array(
		'external' => tfbz_catalog_external_id( $id ),
		'audience' => get_post_meta( $id, '_tfbz_tmdb_audience', true ),
		'ott' => get_post_meta( $id, tfbz_ott_storage_key(), true ),
		'slug' => $post->post_name,
		'seasons' => (string) get_post_meta( $id, 'tfbz_season_count', true ),
		'trailer' => (string) get_post_meta( $id, '_tfbz_official_tmdb_trailer', true ),
	);
}

function tfbz_ott_backfill_apply( array $plan ): array {
	$applied = $failed = array();
	foreach ( $plan['changes'] as $change ) {
		$id = (int) $change['id'];
		$kind = $plan['kind'];
		$external = (int) $change['tmdb_id'];
		$old = $change['old'];
		$next = $change['new'];
		$result = tfbz_catalog_lock( tfbz_catalog_identity_key( $kind, $external ), static function () use ( $id, $kind, $external, $old, $next ) {
			$post = get_post( $id );
			if ( ! $post || $post->post_password || 'tfbz_movie' !== $post->post_type || 'publish' !== $post->post_status ||
				$kind !== tfbz_catalog_kind( $id ) ) {
				return new WP_Error( 'catalog_ott_conflict' );
			}
			$current = tfbz_ott_backfill_values( $post );
			// Permit a replay after a part-completed apply, but never overwrite a subsequent edit.
			foreach ( $old as $field => $value ) {
				if ( ! array_key_exists( $field, $current ) || ( $current[ $field ] !== $value && $current[ $field ] !== $next[ $field ] ) ) {
					return new WP_Error( 'catalog_ott_conflict' );
				}
			}
			if ( $current['external'] !== $next['external'] ) {
				$owner = tfbz_catalog_find( $kind, $external );
				if ( $owner && $owner !== $id ) {
					return new WP_Error( is_wp_error( $owner ) ? $owner->get_error_code() : 'catalog_identity_conflict' );
				}
				$key = tfbz_catalog_id_key( $kind );
				if ( ! add_post_meta( $id, $key, $external, true ) || $external !== tfbz_catalog_external_id( $id ) ) {
					return new WP_Error( 'catalog_identity_write_failed' );
				}
			}
			if ( $current['audience'] !== $next['audience'] ) {
				update_post_meta( $id, '_tfbz_tmdb_audience', $next['audience'], $current['audience'] );
			}
			if ( $current['ott'] !== $next['ott'] && is_wp_error( tfbz_ott_write( $id, $next['ott'] ) ) ) {
				return new WP_Error( 'catalog_ott_write_failed' );
			}
			if ( '' === $post->post_name && $next['slug'] ) {
				$updated = wp_update_post( array( 'ID' => $id, 'post_name' => $next['slug'] ), true );
				if ( is_wp_error( $updated ) || ! $updated || get_post( $id )->post_name !== $next['slug'] ) {
					return new WP_Error( 'catalog_ott_permalink_write_failed' );
				}
			}
			tfbz_catalog_fill( $id, 'tfbz_season_count', $next['seasons'] );
			tfbz_catalog_fill( $id, '_tfbz_official_tmdb_trailer', $next['trailer'] );
			return tfbz_ott_backfill_values( get_post( $id ) ) === $next ? true : new WP_Error( 'catalog_ott_readback_failed' );
		} );
		if ( is_wp_error( $result ) ) {
			$failed[ $id ] = $result->get_error_code();
		} else {
			$applied[] = $id;
		}
	}
	return array( 'applied_ids' => $applied, 'failed_ids' => $failed );
}

function tfbz_ott_backfill_plan( string $kind, int $page, int $limit = 50, array $ids = array() ): array {
	$media = 'tv' === $kind ? array( 'key' => 'media_type', 'value' => 'tv' ) : array(
		'relation' => 'OR',
		array( 'key' => 'media_type', 'value' => 'tv', 'compare' => '!=' ),
		array( 'key' => 'media_type', 'compare' => 'NOT EXISTS' ),
	);
	$query = array(
		'post_type' => 'tfbz_movie', 'post_status' => 'publish', 'has_password' => false,
		'numberposts' => $limit, 'offset' => ( $page - 1 ) * $limit, 'orderby' => 'ID', 'order' => 'ASC', 'meta_query' => array( $media ),
	);
	if ( $ids ) {
		$query['post__in'] = $ids;
		$query['offset'] = 0;
	}
	$posts = get_posts( $query );
	$changes = $failures = $unmapped = $availability = $source_errors = $theatrical = array();
	foreach ( $posts as $post ) {
		$id = $post->ID;
		$external = tfbz_catalog_external_id( $id );
		$inferred = ! $external;
		if ( $inferred ) {
			preg_match( '/\s+\((\d{4})\)$/u', $post->post_title, $suffix );
			$year = (int) ( substr( tfbz_catalog_value( $id, 'release_date' ), 0, 4 ) ?: ( $suffix[1] ?? 0 ) );
			$title = preg_replace( '/\s+\(\d{4}\)$/u', '', $post->post_title );
			$local = $year ? tfbz_catalog_find( $kind, 0, $title, $year ) : 0;
			if ( $local !== $id ) {
				$unmapped[] = $id;
				$source_errors[$id] = is_wp_error( $local ) ? $local->get_error_code() : 'catalog_identity_year_unverified';
				continue;
			}
			$external = tfbz_catalog_tmdb_find( $kind, $title, $year, tfbz_catalog_language_code( $id ) );
			if ( is_wp_error( $external ) ) {
				if ( 'catalog_tmdb_no_match' === $external->get_error_code() && tfbz_release_listing_date( $id ) ) {
					$theatrical[$id] = tfbz_release_listing_date( $id );
					continue;
				}
				$unmapped[] = $id;
				$source_errors[$id] = $external->get_error_code();
				continue;
			}
			$owner = tfbz_catalog_find( $kind, $external );
			if ( $owner && $owner !== $id ) {
				$unmapped[] = $id;
				$source_errors[$id] = is_wp_error( $owner ) ? $owner->get_error_code() : 'catalog_identity_conflict';
				continue;
			}
		}
		$fields = 'watch/providers,videos' . ( 'movie' === $kind ? ',release_dates' : '' );
		$data = tfbz_catalog_tmdb( "$kind/$external", array( 'append_to_response' => $fields, 'language' => 'en-US' ) );
		if ( is_wp_error( $data ) || (int) ( $data['id'] ?? 0 ) !== $external || ! empty( $data['adult'] ) ) {
			$failures[] = $id;
			continue;
		}
		$ott = tfbz_ott_tmdb_observation( $kind, $data );
		if ( null === $ott ) {
			$failures[] = $id;
			continue;
		}
		$availability[$id] = $ott['ott_platforms'];
		$old = $next = tfbz_ott_backfill_values( $post );
		$next['external'] = $external;
		$next['audience'] = tfbz_tmdb_audience_observation( $data ) ?? $old['audience'];
		if ( $ott['ott_platforms'] || is_array( $old['ott'] ) || ! tfbz_ott_legacy_platforms( $id ) ) {
			$next['ott'] = $ott + array( 'checked_on' => tfbz_discovery_day() );
		}
		if ( 'tv' === $kind ) {
			if ( ! $old['slug'] ) {
				$next['slug'] = wp_unique_post_slug( 'tmdb-tv-' . $external, $id, 'publish', 'tfbz_movie', 0 );
			}
			if ( ! $old['seasons'] && ! empty( $data['number_of_seasons'] ) ) {
				$next['seasons'] = (string) (int) $data['number_of_seasons'];
			}
		}
		$next['trailer'] = $old['trailer'] ?: tfbz_catalog_official_trailer( $data );
		if ( $old !== $next ) {
			$changes[] = array(
				'id' => $id, 'tmdb_id' => $external, 'source' => "https://www.themoviedb.org/$kind/$external/watch?locale=IN",
				'old' => $old, 'new' => $next,
			);
		}
	}
	return array(
		'version' => 1, 'site' => home_url( '/' ), 'kind' => $kind, 'page' => $page,
		'scanned' => count( $posts ), 'changes' => $changes, 'failed_ids' => $failures,
		'unmapped_ids' => $unmapped, 'missing_ids' => array_values( array_diff( $ids, wp_list_pluck( $posts, 'ID' ) ) ),
		'verified_platforms' => $availability, 'source_errors' => $source_errors, 'theatrical_only' => $theatrical,
	);
}
