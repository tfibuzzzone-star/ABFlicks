<?php

defined( 'ABSPATH' ) || exit;

function tfbz_home_poster_jobs( ?array $job = null ): array {
	static $jobs = array();
	if ( $job ) {
		$jobs[ $job['key'] ] = $job;
	}
	return $jobs;
}

function tfbz_home_poster_widths( int $width, bool $backdrop ): array {
	$targets = $backdrop ? array( 384, 768, 1024 ) : array( 192, 344, 512 );
	return array_values( array_unique( array_map( static fn( int $target ): int => min( $target, $width ), $targets ) ) );
}

function tfbz_home_cached_posters( array $image ): array {
	$upload = wp_get_upload_dir();
	$key = hash( 'sha256', $image['url'] . ':' . $image['width'] . ':' . $image['height'] );
	$widths = tfbz_home_poster_widths( $image['width'], $image['backdrop'] );
	$candidates = array();
	foreach ( $widths as $width ) {
		$relative = "tfbz-home-posters/$key-$width.webp";
		if ( is_readable( $upload['basedir'] . '/' . $relative ) ) {
			$candidates[ $width ] = $upload['baseurl'] . '/' . $relative;
		}
	}
	if ( count( $candidates ) < count( $widths ) && ! get_transient( 'tfbz_home_resize_' . $key ) ) {
		tfbz_home_poster_jobs( array(
			'key' => $key, 'url' => $image['url'], 'attachment' => $image['attachment'],
			'widths' => array_values( array_diff( $widths, array_keys( $candidates ) ) ),
		) );
	}
	return $candidates;
}

function tfbz_home_schedule_posters(): void {
	$jobs = tfbz_home_poster_jobs();
	ksort( $jobs, SORT_STRING );
	foreach ( array_chunk( array_values( $jobs ), 6 ) as $index => $batch ) {
		$args = array( $batch );
		if ( ! wp_next_scheduled( 'tfbz_home_resize_posters', $args ) ) {
			wp_schedule_single_event( time() + 5 + 4 * $index, 'tfbz_home_resize_posters', $args );
		}
	}
}

function tfbz_home_resize_posters( array $jobs ): void {
	if ( ! function_exists( 'imagewebp' ) ) {
		return;
	}
	$upload = wp_get_upload_dir();
	$destination = $upload['basedir'] . '/tfbz-home-posters';
	if ( ! wp_mkdir_p( $destination ) ) {
		return;
	}
	foreach ( $jobs as $job ) {
		$url = tfbz_home_image_url( $job['url'] );
		if ( ! $url || ! preg_match( '/^[a-f0-9]{64}$/D', $job['key'] ) ) {
			continue;
		}
		$widths = array_filter( $job['widths'], static fn( int $width ): bool =>
			! is_readable( "$destination/{$job['key']}-$width.webp" )
		);
		if ( ! $widths ) {
			continue;
		}
		// Throttle failed downloads. The existing verified image remains available.
		set_transient( 'tfbz_home_resize_' . $job['key'], true, HOUR_IN_SECONDS );
		$local = $job['attachment'] ? get_attached_file( $job['attachment'], true ) : '';
		if ( ! $local || ! is_readable( $local ) || $url !== wp_get_attachment_url( $job['attachment'] ) ) {
			$path = wp_parse_url( $url, PHP_URL_PATH );
			$host = wp_parse_url( $url, PHP_URL_HOST );
			$local = $host === wp_parse_url( $upload['baseurl'], PHP_URL_HOST ) && str_starts_with( $path, '/wp-content/uploads/' )
				? $upload['basedir'] . substr( rawurldecode( $path ), strlen( '/wp-content/uploads' ) )
				: '';
		}
		if ( $local && is_readable( $local ) ) {
			$bytes = file_get_contents( $local, false, null, 0, 4194305 );
		} else {
			$response = wp_safe_remote_get( $url, array( 'timeout' => 4, 'redirection' => 0, 'limit_response_size' => 4194305 ) );
			if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
				continue;
			}
			$bytes = wp_remote_retrieve_body( $response );
		}
		$size = $bytes && strlen( $bytes ) <= 4194304 ? @getimagesizefromstring( $bytes ) : false;
		if ( ! $size || $size[0] * $size[1] > 12000000 || ! ( $original = @imagecreatefromstring( $bytes ) ) ) {
			continue;
		}
		foreach ( $widths as $width ) {
			if ( $width < 64 || $width > $size[0] ) {
				continue;
			}
			$image = $width === $size[0] ? $original : imagescale( $original, $width, -1, IMG_BILINEAR_FIXED );
			if ( ! $image || ! ( $staging = tempnam( $destination, '.tfbz-' ) ) ) {
				continue;
			}
			if ( imagewebp( $image, $staging, 86 ) && filesize( $staging ) > 0 ) {
				chmod( $staging, 0644 );
				rename( $staging, "$destination/{$job['key']}-$width.webp" );
			}
			if ( is_file( $staging ) ) {
				unlink( $staging );
			}
		}
	}
}
