<?php

defined( 'ABSPATH' ) || exit;

/**
 * A safe artwork URL pointing to an existing site upload/CDN path or catalog image.
 * Photon URLs are mapped back to the site's media library when possible.
 */
function tfbz_home_image_url( string $value ): string {
	if ( str_starts_with( $value, '/wp-content/uploads/' ) ) {
		$value = home_url( $value );
	}
	$url = esc_url_raw( $value, array( 'https', 'http' ) );
	$parts = wp_parse_url( $url );
	if ( empty( $parts['host'] ) || empty( $parts['path'] ) || isset( $parts['user'] ) ) {
		return '';
	}
	$upload_host = wp_parse_url( wp_get_upload_dir()['baseurl'], PHP_URL_HOST );
	$home_host = wp_parse_url( home_url(), PHP_URL_HOST );
	$home_port = wp_parse_url( home_url(), PHP_URL_PORT );
	if ( isset( $parts['port'] ) && ( $parts['host'] !== $home_host || $parts['port'] !== $home_port ) ) {
		return '';
	}
	$host = strtolower( $parts['host'] );
	$path = rawurldecode( $parts['path'] );
	if ( preg_match( '~(?:^|/)\.{1,2}(?:/|$)|[\\\\\x00-\x1f]~', $path ) ||
		! preg_match( '~\.(?:jpe?g|png|webp|avif|gif)$~i', $path ) ) {
		return '';
	}
	if ( 'image.tmdb.org' === $host && ! isset( $parts['port'] ) && preg_match( '~^/t/p/(?:original|w\d+)/[a-z0-9._-]+$~i', $path ) ) {
		return set_url_scheme( $url, 'https' );
	}
	if ( 'cdn.district.in' === $host && ! isset( $parts['port'] ) &&
		str_starts_with( $path, '/movies-assets/images/cinema/' ) ) {
		return set_url_scheme( $url, 'https' );
	}
	if ( in_array( $host, array( $home_host, $upload_host ), true ) && str_starts_with( $path, '/wp-content/uploads/' ) ) {
		return $url;
	}
	if ( preg_match( '~^i[0-3]\.wp\.com$~', $host ) &&
		preg_match( '~^/([^/]+)/wp-content/uploads/~', $path, $match ) &&
		in_array( $match[1], array( $upload_host, $home_host, 'tfibuzzzone.com' ), true ) ) {
		return set_url_scheme( $url, 'https' );
	}
	return '';
}

function tfbz_home_attachment_id( string $url ): int {
	static $ids = array();
	$parts = wp_parse_url( $url );
	if ( ! str_contains( $parts['path'] ?? '', '/wp-content/uploads/' ) ) {
		return 0;
	}
	$path = strstr( $parts['path'], '/wp-content/uploads/' );
	if ( ! isset( $ids[ $path ] ) ) {
		$base = wp_get_upload_dir()['baseurl'];
		$original = substr( $path, strlen( '/wp-content/uploads' ) );
		$ids[ $path ] = attachment_url_to_postid( $base . $original );
		if ( ! $ids[ $path ] ) {
			$full = preg_replace( '~-[0-9]+x[0-9]+(?=\.[^.]+$)~', '', $original );
			if ( $full !== $original ) {
				$ids[ $path ] = attachment_url_to_postid( $base . $full );
			}
		}
	}
	return $ids[ $path ];
}

function tfbz_home_rgb( $value ): string {
	return is_string( $value ) && preg_match( '/^\d{1,3}, \d{1,3}, \d{1,3}$/D', $value ) &&
		max( array_map( 'intval', explode( ', ', $value ) ) ) <= 255 ? $value : '';
}

function tfbz_home_image_cache_key( string $url ): string {
	return 'tfbz_home_image_v2_' . md5( $url );
}

function tfbz_home_image_jobs( ?array $job = null ): array {
	static $jobs = array();
	if ( $job ) {
		$key = $job['id'] . ':' . $job['url'];
		$jobs[ $key ] = $job;
	}
	return $jobs;
}

/**
 * Resolve a candidate without remote I/O. Registered raster attachments have
 * authoritative dimensions. Unregistered URLs need a server-verified image first.
 */
function tfbz_home_image( $candidate, string $size, string $shape = '' ): ?array {
	if ( is_array( $candidate ) ) {
		$candidate = $candidate['id'] ?? $candidate['attachment_id'] ?? $candidate['url'] ?? $candidate['file_path'] ?? '';
	}
	if ( is_string( $candidate ) && preg_match( '~^/[a-z0-9._-]+\.(?:jpe?g|png|webp)$~i', $candidate ) ) {
		$candidate = 'https://image.tmdb.org/t/p/' . ( 'large' === $size ? 'w1280' : 'w500' ) . $candidate;
	}
	$id = is_numeric( $candidate ) ? absint( $candidate ) : 0;
	$url = is_string( $candidate ) ? tfbz_home_image_url( $candidate ) : '';
	$id = $id ?: ( $url ? tfbz_home_attachment_id( $url ) : 0 );
	if ( $id && wp_attachment_is_image( $id ) ) {
		$original = wp_get_attachment_image_src( $id, 'full' );
		$direct = tfbz_home_image_url( (string) wp_get_attachment_url( $id ) );
		if ( preg_match( '~^i[0-3]\.wp\.com$~', (string) wp_parse_url( $direct, PHP_URL_HOST ) ) ) {
			$file = get_post_meta( $id, '_wp_attached_file', true );
			$direct = is_string( $file ) && $file && ! str_starts_with( $file, '/' )
				? tfbz_home_image_url( trailingslashit( wp_get_upload_dir()['baseurl'] ) . $file )
				: '';
		}
		if ( $original && $direct ) {
			$proxy = preg_match( '~^i[0-3]\.wp\.com$~', (string) wp_parse_url( $url, PHP_URL_HOST ) );
			$url = ! $url || $proxy ? $direct : $url;
			$dimensions = array( (int) $original[1], (int) $original[2] );
			$source = $direct;
		}
	}
	if ( preg_match( '~^i[0-3]\.wp\.com$~', (string) wp_parse_url( $url, PHP_URL_HOST ) ) ) {
		return null;
	}
	if ( ! $url ) {
		return null;
	}
	$source = $source ?? $url;
	$cache = get_transient( tfbz_home_image_cache_key( $source ) );
	if ( ! isset( $dimensions ) ) {
		if ( false === $cache ) {
			tfbz_home_image_jobs( array( 'id' => 0, 'attachment' => 0, 'url' => $source ) );
		}
		$dimensions = is_array( $cache ) ? ( $cache['dimensions'] ?? array() ) : array();
	}
	if ( count( $dimensions ) !== 2 || min( $dimensions ) < 64 ) {
		return null;
	}
	$ratio = $dimensions[0] / $dimensions[1];
	if ( ( 'poster' === $shape && abs( $ratio - 2 / 3 ) > 0.09 ) ||
		( 'backdrop' === $shape && abs( $ratio - 16 / 9 ) > 0.23 ) ) {
		return null;
	}
	return array(
		'url' => $url, 'source' => $source, 'attachment' => $id, 'size' => $size,
		'width' => $dimensions[0], 'height' => $dimensions[1],
		'backdrop' => $ratio >= 1.35, 'rgb' => tfbz_home_rgb( $cache['rgb'] ?? '' ),
	);
}

function tfbz_home_select_image( int $id, string $existing = '', string $size = 'medium_large', bool $hero = false ): ?array {
	if ( $existing && ( $editorial = tfbz_home_image( $existing, $size, $hero ? 'backdrop' : '' ) ) ) {
		return $editorial;
	}
	$meta = $id ? get_post_meta( $id ) : array();
	$get = static fn( string $key ) => maybe_unserialize( $meta[ $key ][0] ?? '' );
	$posters = $get( 'tfbz_posters' ) ?: $get( 'posters' );
	if ( is_string( $posters ) && '' !== $posters ) {
		$posters = json_decode( $posters, true );
	}
	$language = $get( 'tfbz_poster_language' ) ?: $get( 'poster_language' );
	$poster = array();
	foreach ( is_array( $posters ) ? $posters : array() as $item ) {
		if ( is_array( $item ) && in_array( $item['iso_639_1'] ?? $item['language'] ?? null, array( 'te', 'en', null ), true ) ) {
			$poster[] = $item;
		}
	}
	if ( in_array( $language, array( 'te', 'en', '' ), true ) ) {
		array_push( $poster, $get( 'poster_attachment_id' ), $get( 'tfbz_poster_url' ), $get( 'poster_path' ) );
	}
	if ( ! $language || in_array( $language, array( 'te', 'en' ), true ) || $existing !== $get( 'tfbz_poster_url' ) ) {
		$poster[] = $existing;
	}
	$backdrop = array( $get( 'backdrop_attachment_id' ), $get( 'tfbz_backdrop_url' ), $get( 'backdrop_url' ), $get( 'backdrop_path' ), $existing );
	$secondary = array( $get( '_thumbnail_id' ), $get( 'tfbz_secondary_poster_url' ), $get( 'secondary_poster_url' ) );
	// Some original editorial cards carry a non-standard vertical poster crop.
	if ( preg_match( '~poster[^/]*\.(?:jpe?g|png|webp|avif)(?:[?#]|$)~i', $existing ) &&
		in_array( $existing, $poster, true ) && ( $editorial = tfbz_home_image( $existing, $size ) ) &&
		! $editorial['backdrop'] ) {
		$secondary[] = $existing;
	}
	$tiers = $hero ? array( 'backdrop' => $backdrop ) : array(
		'poster' => $poster, '' => $secondary, 'backdrop' => $backdrop,
	);
	foreach ( $tiers as $shape => $candidates ) {
		foreach ( $candidates as $candidate ) {
			if ( $candidate && ( $image = tfbz_home_image( $candidate, $size, $shape ) ) ) {
				return $image;
			}
		}
	}
	return null;
}

/**
 * Use real, uncropped attachment derivatives, or TMDB's supported widths.
 * Keep the verified editorial URL available for an error recovery.
 */
function tfbz_home_poster_candidates( array $image ): array {
	$limit = $image['backdrop'] ? 1280 : 768;
	$candidates = array();
	if ( $image['attachment'] && $image['url'] === $image['source'] ) {
		$metadata = wp_get_attachment_metadata( $image['attachment'] );
		$full_file = get_attached_file( $image['attachment'] );
		$ratio = $image['width'] / $image['height'];
		foreach ( $metadata['sizes'] ?? array() as $size ) {
			$filename = $size['file'] ?? '';
			$width = (int) ( $size['width'] ?? 0 );
			$height = (int) ( $size['height'] ?? 0 );
			if ( $width < 120 || $width > $limit || ! $height || abs( $width / $height - $ratio ) > .025 ||
				! $filename || wp_basename( $filename ) !== $filename ) {
				continue;
			}
			$url = tfbz_home_image_url( dirname( $image['source'] ) . '/' . rawurlencode( $filename ) );
			if ( ! $url ) {
				continue;
			}
			if ( ( $full_file && is_readable( dirname( $full_file ) . '/' . $filename ) ) ||
				! empty( get_transient( tfbz_home_image_cache_key( $url ) )['dimensions'] ) ) {
				$candidates[ $width ] = $url;
			}
		}
	} elseif ( preg_match( '~^https://image\.tmdb\.org/t/p/(?:original|w\d+)/([^/?]+)$~', $image['url'], $match ) ) {
		$widths = $image['backdrop'] ? array( 300, 780, 1280 ) : array( 154, 185, 342, 500, 780 );
		foreach ( $widths as $width ) {
			if ( $width <= $image['width'] ) {
				$candidates[ $width ] = 'https://image.tmdb.org/t/p/w' . $width . '/' . $match[1];
			}
		}
	}
	if ( ! $candidates ) {
		$candidates = tfbz_home_cached_posters( $image );
	}
	ksort( $candidates, SORT_NUMERIC );
	return $candidates;
}

function tfbz_home_glow( int $id, array $image ): string {
	static $primary = array();
	$key = md5( $image['source'] );
	if ( $id ) {
		$primary[ $id ] ??= $key;
		$id = $primary[ $id ] === $key ? $id : 0;
	}
	$rgb = $id ? tfbz_home_rgb( get_post_meta( $id, '_tfbz_glow_rgb', true ) ) : '';
	$cached = $id ? get_post_meta( $id, '_tfbz_glow_image', true ) : array();
	if ( $rgb && ( ! $cached || ( ( $cached['key'] ?? '' ) === $key && ( $cached['rgb'] ?? '' ) === $rgb ) ) ) {
		return $rgb;
	}
	if ( $image['rgb'] && ! $id ) {
		return $image['rgb'];
	}
	$checked = get_transient( tfbz_home_image_cache_key( $image['source'] ) );
	if ( false === $checked || ( $id && $image['rgb'] ) ) {
		tfbz_home_image_jobs( array( 'id' => $id, 'attachment' => $image['attachment'], 'url' => $image['source'] ) );
	}
	return $image['rgb'] ?: ( false !== $checked ? '245, 197, 24' : '' );
}

function tfbz_home_schedule_images(): void {
	$jobs = tfbz_home_image_jobs();
	foreach ( $jobs as $job ) {
		$url_only = '0:' . $job['url'];
		if ( $job['id'] && isset( $jobs[ $url_only ] ) ) {
			unset( $jobs[ $url_only ] );
		}
	}
	foreach ( array_chunk( array_values( $jobs ), 8 ) as $offset => $batch ) {
		$args = array( $batch );
		if ( ! wp_next_scheduled( 'tfbz_home_sample_images', $args ) ) {
			wp_schedule_single_event( time() + 10 + $offset * 15, 'tfbz_home_sample_images', $args );
		}
	}
}

function tfbz_home_sample_images( array $jobs ): void {
	foreach ( $jobs as $job ) {
		$key = tfbz_home_image_cache_key( $job['url'] );
		$data = get_transient( $key );
		if ( false === $data ) {
			$data = tfbz_home_sample_image( $job['url'], (int) $job['attachment'] );
			set_transient( $key, $data, empty( $data['dimensions'] ) ? HOUR_IN_SECONDS : 30 * DAY_IN_SECONDS );
		}
		$rgb = tfbz_home_rgb( $data['rgb'] ?? '' ) ?: '245, 197, 24';
		if ( $job['id'] ) {
			update_post_meta( $job['id'], '_tfbz_glow_image', array( 'key' => md5( $job['url'] ), 'rgb' => $rgb ) );
			update_post_meta( $job['id'], '_tfbz_glow_rgb', $rgb );
		}
	}
}

function tfbz_home_sample_image( string $source, int $attachment ): array {
	$url = tfbz_home_image_url( $source );
	if ( ! $url ) {
		return array();
	}
	$bytes = '';
	if ( $attachment && ( $file = get_attached_file( $attachment ) ) ) {
		$metadata = wp_get_attachment_metadata( $attachment );
		$local_files = array();
		foreach ( array( 'thumbnail', 'medium', 'medium_large', 'large' ) as $size_name ) {
			if ( ! empty( $metadata['sizes'][ $size_name ]['file'] ) ) {
				$local_files[] = dirname( $file ) . '/' . wp_basename( $metadata['sizes'][ $size_name ]['file'] );
			}
		}
		$local_files[] = $file;
		foreach ( array_unique( $local_files ) as $local_file ) {
			if ( ! is_readable( $local_file ) || filesize( $local_file ) > 4194304 ) {
				continue;
			}
			$dimensions = @getimagesize( $local_file );
			if ( $dimensions && min( $dimensions[0], $dimensions[1] ) >= 64 &&
				$dimensions[0] * $dimensions[1] <= 12000000 ) {
				$bytes = (string) file_get_contents( $local_file );
				break;
			}
		}
	}
	if ( ! $bytes ) {

		$response = wp_safe_remote_get( $url, array( 'timeout' => 3, 'redirection' => 0, 'limit_response_size' => 1048576 ) );
		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return array();
		}
		$bytes = wp_remote_retrieve_body( $response );
	}
	$size = @getimagesizefromstring( $bytes );
	if ( ! $size || min( $size[0], $size[1] ) < 64 || $size[0] * $size[1] > 12000000 ) {
		return array();
	}
	$rgb = '';
	if ( function_exists( 'imagecreatefromstring' ) && ( $image = @imagecreatefromstring( $bytes ) ) ) {
		$sample = imagecreatetruecolor( 4, 4 );
		imagealphablending( $sample, false );
		imagecopyresampled( $sample, $image, 0, 0, 0, 0, 4, 4, imagesx( $image ), imagesy( $image ) );
		$rgb = tfbz_home_sample_rgb( static function ( int $x, int $y ) use ( $sample ): array {
			$pixel = imagecolorat( $sample, $x, $y );
			return array( ( $pixel >> 16 ) & 255, ( $pixel >> 8 ) & 255, $pixel & 255, 127 - ( ( $pixel >> 24 ) & 127 ) );
		} );
	} elseif ( class_exists( Imagick::class ) ) {
		try {
			$image = new Imagick();
			$image->readImageBlob( $bytes );
			$image->setIteratorIndex( 0 );
			$image->transformImageColorspace( Imagick::COLORSPACE_SRGB );
			$image->resizeImage( 4, 4, Imagick::FILTER_BOX, 1 );
			$rgb = tfbz_home_sample_rgb( static function ( int $x, int $y ) use ( $image ): array {
				$pixel = $image->getImagePixelColor( $x, $y )->getColor();
				return array( $pixel['r'], $pixel['g'], $pixel['b'], $pixel['a'] ? 127 : 0 );
			} );
		} catch ( ImagickException $error ) {
			// WordPress can still use the validated asset and browser color fallback.
		}
	}
	return array( 'dimensions' => array( $size[0], $size[1] ), 'rgb' => $rgb );
}

function tfbz_home_sample_rgb( callable $pixel_at ): string {
	$bins = array();
	for ( $y = 0; $y < 4; ++$y ) {
		for ( $x = 0; $x < 4; ++$x ) {
			[ $r, $g, $b, $alpha ] = $pixel_at( $x, $y );
			if ( $alpha < 32 ) {
				continue;
			}
			$max = max( $r, $g, $b );
			$min = min( $r, $g, $b );
			$weight = 1 + 2 * ( $max - $min ) / 255;
			if ( $max < 30 || $min > 225 ) {
				$weight *= 0.3;
			}
			$key = ( $r >> 6 ) . ( $g >> 6 ) . ( $b >> 6 );
			$bin = $bins[ $key ] ?? array( 0, 0, 0, 0 );
			$bins[ $key ] = array( $bin[0] + $weight, $bin[1] + $r * $weight, $bin[2] + $g * $weight, $bin[3] + $b * $weight );
		}
	}
	usort( $bins, static fn( array $a, array $b ): int => $b[0] <=> $a[0] );
	return $bins ? sprintf( '%d, %d, %d', round( $bins[0][1] / $bins[0][0] ), round( $bins[0][2] / $bins[0][0] ), round( $bins[0][3] / $bins[0][0] ) ) : '';
}
