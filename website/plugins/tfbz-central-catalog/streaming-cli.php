<?php
defined( 'ABSPATH' ) || exit;

/**
 * Generate a read-only OTT backfill plan, or replay a reviewed plan.
 *
 * ## OPTIONS
 *
 * [--kind=<kind>]
 * : tv (default) or movie.
 *
 * [--page=<page>]
 * : Batch number, starting at 1, with 50 titles per batch.
 *
 * [--apply=<plan>]
 * : Path to a reviewed plan generated for this WordPress site.
 */
function tfbz_ott_backfill( $args, $options ): void {
	if ( isset( $options['apply'] ) ) {
		$file = $options['apply'];
		$plan = is_string( $file ) && is_readable( $file ) ? json_decode( file_get_contents( $file ), true ) : null;
		if ( ! is_array( $plan ) || 1 !== ( $plan['version'] ?? 0 ) || home_url( '/' ) !== ( $plan['site'] ?? '' ) ||
			! in_array( $plan['kind'] ?? '', array( 'tv', 'movie' ), true ) || ! is_array( $plan['changes'] ?? null ) ||
			! empty( $plan['failed_ids'] ) ) {
			WP_CLI::error( 'Use a complete, reviewed plan generated for this WordPress site.' );
		}
		foreach ( $plan['changes'] as $change ) {
			$fields = array( 'ott', 'slug', 'seasons', 'trailer' );
			if ( empty( $change['id'] ) || empty( $change['tmdb_id'] ) || ! is_array( $change['old'] ?? null ) ||
				! is_array( $change['new'] ?? null ) || array_keys( $change['old'] ) !== $fields || array_keys( $change['new'] ) !== $fields ||
				( $change['new']['ott'] !== $change['old']['ott'] && ! is_array( $change['new']['ott'] ) ) ||
				( $change['old']['slug'] && $change['new']['slug'] !== $change['old']['slug'] ) ) {
				WP_CLI::error( 'The reviewed plan contains an invalid change.' );
			}
		}
		$result = tfbz_ott_backfill_apply( $plan );
		WP_CLI::line( wp_json_encode( $result, JSON_PRETTY_PRINT ) );
		if ( $result['failed_ids'] ) {
			WP_CLI::error( 'Some records conflicted or could not be verified after applying.' );
		}
		return;
	}
	$kind = $options['kind'] ?? 'tv';
	$page = max( 1, (int) ( $options['page'] ?? 1 ) );
	if ( ! in_array( $kind, array( 'tv', 'movie' ), true ) ) {
		WP_CLI::error( 'Choose tv or movie for --kind.' );
	}
	$plan = tfbz_ott_backfill_plan( $kind, $page );
	WP_CLI::line( wp_json_encode( $plan, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
	if ( $plan['failed_ids'] ) {
		WP_CLI::error( 'Some titles could not be verified. No changes were written.' );
	}
}

WP_CLI::add_command( 'tfbz-catalog ott-backfill', 'tfbz_ott_backfill' );
