<?php
defined( 'ABSPATH' ) || exit;

const TFBZ_NEWSROOM_CHANNEL_APPROVALS = 'tfbz_newsroom_channel_approvals';

function tfbz_newsroom_channel_presets(): array {
	// The first two IDs ship in the existing newsroom defaults. The remaining
	// IDs were supplied by the site owner and still undergo feed identity checks.
	return array(
		'UCKZSn5C-RzrLjuWJF8wWiDw | @mythrimoviemakers | Mythri Movie Makers',
		'UCiJfiEg1FImWsVuEu0L8X6Q | @geethaarts | Geetha Arts',
		'UCNApqoVYJbYSrni4YsbXzyQ | @adityamusic | Aditya Music',
		'UCn4rEMqKtwBQ6-oEwbd4PcA | @tseriestelugu | T-Series Telugu',
		'UCTNtRdBAiZtHP9w7JinzfUg | @sonymusicsouthofficial | Sony Music South',
	);
}

function tfbz_newsroom_channel_locator( string $input ): ?string {
	$input = trim( $input );
	if ( preg_match( '/^@[a-z0-9._-]{3,30}$/iD', $input ) ) {
		return strtolower( $input );
	}
	if ( preg_match( '/^UC[A-Za-z0-9_-]{22}$/D', $input ) ) {
		return $input;
	}
	$url = wp_parse_url( $input );
	if ( ! is_array( $url ) || 'https' !== strtolower( $url['scheme'] ?? '' ) ||
		! in_array( strtolower( $url['host'] ?? '' ), array( 'youtube.com', 'www.youtube.com', 'm.youtube.com', 'music.youtube.com' ), true ) ||
		isset( $url['user'] ) || isset( $url['pass'] ) || isset( $url['port'] ) ) {
		return null;
	}
	$path = $url['path'] ?? '';
	if ( preg_match( '~^/(@[a-z0-9._-]{3,30})(?:/(?:featured|videos|shorts|streams|playlists|community|about))?/?$~iD', $path, $match ) ) {
		return strtolower( $match[1] );
	}
	return preg_match( '~^/channel/(UC[A-Za-z0-9_-]{22})(?:/(?:featured|videos|shorts|streams|playlists|community|about))?/?$~D', $path, $match )
		? $match[1] : null;
}

function tfbz_newsroom_resolve_channel( string $locator, float $timeout = 6.0, ?string $key_override = null ) {
	$locator = tfbz_newsroom_channel_locator( $locator );
	if ( null === $locator ) {
		return new WP_Error( 'news_channel_locator', 'Enter a YouTube @handle or a full channel URL.' );
	}
	$key = 'tfbz_yt_data_channel_' . hash( 'sha256', $locator );
	$cached = get_transient( $key );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	if ( $timeout < 0.5 ) {
		return new WP_Error( 'news_channel_resolution_timeout', 'Channel resolution ran out of time. Save again to continue from the cached channels.' );
	}
	foreach ( tfbz_newsroom_channel_presets() as $line ) {
		list( $id, $handle, $name ) = explode( ' | ', $line );
		if ( $locator === $id || $locator === $handle ) {
			return array( 'id' => $id, 'handle' => $handle, 'name' => $name );
		}
	}
	$api_key = $key_override ?: tfbz_editorial_setting( 'TFBZ_YOUTUBE_DATA_API_KEY' );
	if ( '' === $api_key ) {
		return new WP_Error( 'news_channel_api_unconfigured', 'For a channel outside the preset, enter its complete channel line or save a YouTube Data API key.' );
	}
	$args = array( 'part' => 'snippet', 'maxResults' => 2 );
	$args[ '@' === $locator[0] ? 'forHandle' : 'id' ] = $locator;
	$response = wp_safe_remote_get( 'https://www.googleapis.com/youtube/v3/channels?' . http_build_query( $args, '', '&', PHP_QUERY_RFC3986 ), array(
		'timeout' => $timeout, 'redirection' => 0, 'limit_response_size' => 65536,
		'headers' => array( 'Accept' => 'application/json', 'X-Goog-Api-Key' => $api_key ),
	) );
	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'news_channel_request', 'YouTube Data API could not be reached. Try again.' );
	}
	$status = wp_remote_retrieve_response_code( $response );
	if ( 200 !== $status ) {
		return new WP_Error( 'news_channel_http', sprintf( 'YouTube Data API returned HTTP %d. Check the saved key or its quota.', $status ) );
	}
	$json = json_decode( wp_remote_retrieve_body( $response ), true );
	$items = $json['items'] ?? array();
	$item = $items[0] ?? array();
	$id = $item['id'] ?? '';
	$handle = strtolower( $item['snippet']['customUrl'] ?? '' );
	$name = trim( str_replace( '|', '–', sanitize_text_field( $item['snippet']['title'] ?? '' ) ) );
	if ( 1 !== count( $items ) || ! preg_match( '/^UC[A-Za-z0-9_-]{22}$/D', $id ) || ! preg_match( '/^@[a-z0-9._-]{3,30}$/D', $handle ) ||
		'' === $name || ( '@' === $locator[0] ? $handle !== $locator : $id !== $locator ) ) {
		return new WP_Error( 'news_channel_identity', 'YouTube Data API could not confirm the requested channel, handle and name.' );
	}
	$channel = array( 'id' => $id, 'handle' => $handle, 'name' => $name );
	foreach ( array_unique( array( $locator, $channel['id'], $channel['handle'] ) ) as $identity ) {
		set_transient( 'tfbz_yt_data_channel_' . hash( 'sha256', $identity ), $channel, 7 * DAY_IN_SECONDS );
	}
	return $channel;
}

function tfbz_newsroom_prepare_channel_settings( string $input, ?string $key_override = null ) {
	$lines = preg_split( '/\R/u', trim( $input ) );
	if ( false === $lines || strlen( $input ) > 12000 || count( $lines ) > 50 ) {
		return new WP_Error( 'news_channel_list_length', 'Enter up to 50 channel lines.' );
	}
	$manual = array();
	$entries = array();
	foreach ( $lines as $index => $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		if ( false !== strpos( $line, '|' ) ) {
			$parsed = tfbz_official_news_parse_sources( $line );
			if ( is_wp_error( $parsed ) ) {
				return new WP_Error( 'news_source_format', sprintf( 'Check the channel ID, @handle and studio name on line %d.', $index + 1 ) );
			}
			$id = array_key_first( $parsed );
			$channel = $parsed[ $id ] + array( 'id' => $id );
			$manual[ $id ] = $channel;
			$manual[ $channel['handle'] ] = $channel;
			$entries[ $index ] = $channel;
		} else {
			$locator = tfbz_newsroom_channel_locator( $line );
			if ( ! $locator ) {
				return new WP_Error( 'news_channel_locator', sprintf( 'Line %d needs a YouTube @handle or a full channel URL, such as https://www.youtube.com/@adityamusic.', $index + 1 ) );
			}
			$entries[ $index ] = $locator;
		}
	}

	$normalized = array();
	$seen = array();
	$deadline = microtime( true ) + 15.0;
	foreach ( $entries as $index => $entry ) {
		$channel = $entry;
		if ( is_string( $entry ) ) {
			if ( isset( $seen[ $entry ] ) ) {
				continue;
			}
			$remaining = $deadline - microtime( true );
			$channel = $manual[ $entry ] ?? tfbz_newsroom_resolve_channel( $entry, max( 0.0, min( 6.0, $remaining ) ), $key_override );
			if ( is_wp_error( $channel ) ) {
				return new WP_Error( $channel->get_error_code(), sprintf( 'Line %d (%s). %s', $index + 1, $entry, $channel->get_error_message() ) );
			}
		}
		if ( isset( $seen[ $channel['id'] ] ) || isset( $seen[ $channel['handle'] ] ) ) {
			if ( ( $seen[ $channel['id'] ] ?? null ) !== $channel['handle'] || ( $seen[ $channel['handle'] ] ?? null ) !== $channel['id'] ) {
				return new WP_Error( 'news_source_duplicate', sprintf( 'Line %d conflicts with another channel ID or handle.', $index + 1 ) );
			}
			continue;
		}
		$seen[ $channel['id'] ] = $channel['handle'];
		$seen[ $channel['handle'] ] = $channel['id'];
		$normalized[ $channel['id'] ] = $channel;
	}
	return array(
		'lines' => implode( "\n", array_map( static function ( array $channel ): string {
			return implode( ' | ', array( $channel['id'], $channel['handle'], $channel['name'] ) );
		}, $normalized ) ),
		'approvals' => array_column( $normalized, 'handle', 'id' ),
	);
}
