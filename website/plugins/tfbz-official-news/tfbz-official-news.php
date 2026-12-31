<?php
/**
 * Plugin Name: TFIBuzzZone Official News
 * Description: Verifies official Telugu cinema announcements and generates editorial drafts from WordPress cron.
 * Version: 2.7.0
 * Requires PHP: 7.4
 */

defined( 'ABSPATH' ) || exit;

const TFBZ_OFFICIAL_NEWS_HOOK = 'tfbz_official_news_hourly';
const TFBZ_OFFICIAL_NEWS_INTERVAL = 30 * 60;
const TFBZ_OFFICIAL_NEWS_ENABLED = 'tfbz_official_news_enabled';
const TFBZ_OFFICIAL_NEWS_LOG = 'tfbz_official_news_log';
const TFBZ_OFFICIAL_NEWS_SOURCES = 'tfbz_official_news_sources';

require_once __DIR__ . '/editorial.php';
require_once __DIR__ . '/safeguards.php';
require_once __DIR__ . '/channels.php';
require_once __DIR__ . '/artwork.php';
require_once __DIR__ . '/drafts.php';
require_once __DIR__ . '/second-hand.php';
require_once __DIR__ . '/source-tiers.php';
require_once __DIR__ . '/discovery.php';
require_once __DIR__ . '/rss-drafting.php';
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/scheduler.php';
require_once __DIR__ . '/templates.php';
require_once __DIR__ . '/smart-templates.php';
require_once __DIR__ . '/catalog-events.php';

add_action( 'admin_menu', static function () {
	add_options_page( 'TFIBuzzZone Newsroom', 'TFIBuzzZone Newsroom', 'manage_options', 'tfbz-official-news', 'tfbz_official_news_admin' );
} );

function tfbz_official_news_default_sources(): string {
	if ( function_exists( 'tfbz_catalog_config' ) ) {
		$lines = array();
		foreach ( tfbz_catalog_config()['first_hand'] ?? array() as $source ) {
			if ( ! empty( $source['auto_publish'] ) && isset( $source['channel_id'], $source['handle'], $source['name'] ) ) {
				$lines[] = implode( ' | ', array( $source['channel_id'], $source['handle'], $source['name'] ) );
			}
		}
		return implode( "\n", $lines );
	}
	return "UCKZSn5C-RzrLjuWJF8wWiDw | @mythrimoviemakers | Mythri Movie Makers\n"
		. "UCiJfiEg1FImWsVuEu0L8X6Q | @geethaarts | Geetha Arts";
}

function tfbz_official_news_parse_sources( string $input ) {
	$channels = array();
	$handles = array();
	foreach ( preg_split( '/\R/u', $input ) ?: array() as $index => $line ) {
		if ( '' === trim( $line ) ) {
			continue;
		}
		$parts = array_map( 'trim', explode( '|', $line ) );
		if ( 3 !== count( $parts ) ) {
			return new WP_Error( 'news_source_format', sprintf( 'Source line %d needs a channel ID, @handle and studio name.', $index + 1 ) );
		}
		list( $channel_id, $handle, $name ) = $parts;
		$handle = strtolower( $handle );
		$name = sanitize_text_field( $name );
		if ( ! preg_match( '/^UC[A-Za-z0-9_-]{22}$/D', $channel_id ) || ! preg_match( '/^@[a-z0-9._-]{3,30}$/D', $handle ) || '' === $name ) {
			return new WP_Error( 'news_source_format', sprintf( 'Check the channel ID, @handle and studio name on source line %d.', $index + 1 ) );
		}
		if ( isset( $channels[ $channel_id ] ) || isset( $handles[ $handle ] ) ) {
			return new WP_Error( 'news_source_duplicate', sprintf( 'Source line %d repeats a channel ID or handle.', $index + 1 ) );
		}
		$channels[ $channel_id ] = array( 'name' => $name, 'handle' => $handle );
		$handles[ $handle ] = true;
	}
	return $channels;
}

function tfbz_official_news_sanitize_sources( $input ): string {
	$channels = is_string( $input ) ? tfbz_official_news_parse_sources( $input ) : new WP_Error( 'news_source_format', 'The source list must be text.' );
	if ( is_wp_error( $channels ) ) {
		add_settings_error( TFBZ_OFFICIAL_NEWS_SOURCES, $channels->get_error_code(), $channels->get_error_message() );
		return (string) get_option( TFBZ_OFFICIAL_NEWS_SOURCES, tfbz_official_news_default_sources() );
	}
	$lines = array();
	foreach ( $channels as $channel_id => $source ) {
		$lines[] = implode( ' | ', array( $channel_id, $source['handle'], $source['name'] ) );
	}
	return implode( "\n", $lines );
}

function tfbz_official_news_channels(): array {
	$defaults = tfbz_official_news_default_sources();
	$channels = tfbz_official_news_parse_sources( (string) get_option( TFBZ_OFFICIAL_NEWS_SOURCES, $defaults ) );
	if ( is_wp_error( $channels ) || ! function_exists( 'tfbz_catalog_config' ) ) {
		return is_wp_error( $channels ) ? array() : $channels;
	}
	$central = tfbz_official_news_parse_sources( $defaults );
	$approved = (array) get_option( TFBZ_NEWSROOM_CHANNEL_APPROVALS, array() );
	$central = is_wp_error( $central ) ? array() : $central;
	return array_filter( $channels, static function ( array $source, string $id ) use ( $central, $approved ): bool {
		return ( $central[ $id ]['handle'] ?? null ) === $source['handle'] ||
			( $approved[ $id ] ?? null ) === $source['handle'];
	}, ARRAY_FILTER_USE_BOTH );
}

function tfbz_official_news_get( $url ) {
	$result = wp_safe_remote_get( $url, array( 'timeout' => 6, 'redirection' => 0, 'limit_response_size' => 1024 * 512 ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	$status = wp_remote_retrieve_response_code( $result );
	return 200 === $status ? wp_remote_retrieve_body( $result ) : new WP_Error( 'source_http_' . $status );
}

function tfbz_official_news_entries( $body, $channel_id ) {
	if ( ! function_exists( 'simplexml_load_string' ) || false !== stripos( $body, '<!DOCTYPE' ) ) {
		return new WP_Error( 'unsupported_feed' );
	}
	$feed = simplexml_load_string( $body, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING );
	$atom = 'http://www.w3.org/2005/Atom';
	$yt = 'http://www.youtube.com/xml/schemas/2015';
	if ( false === $feed || 'feed' !== $feed->getName() ) {
		return new WP_Error( 'unverified_channel_feed' );
	}
	$feed_channel = (string) ( $feed->children( $yt )->channelId ?? '' );
	// Some channel feeds omit the UC prefix at the feed level. Keep exact entry
	// channel and oEmbed verification before a video can qualify.
	if ( ! in_array( $feed_channel, array( $channel_id, substr( $channel_id, 2 ) ), true ) ) {
		return new WP_Error( 'unverified_channel_feed' );
	}
	$entries = array();
	foreach ( $feed->children( $atom )->entry as $entry ) {
		$data = $entry->children( $yt );
		if ( $channel_id !== (string) $data->channelId ) {
			continue;
		}
		$entries[] = array(
			'id'        => (string) $data->videoId,
			'channel'   => (string) $data->channelId,
			'title'     => (string) $entry->title,
			'published' => (string) $entry->published,
			'description' => sanitize_textarea_field( substr( (string) ( $entry->children( 'http://search.yahoo.com/mrss/' )->group->description ?? '' ), 0, 6000 ) ),
		);
	}
	return $entries;
}

function tfbz_official_news_subject( $title ) {
	$parts = preg_split( '/\s*[|｜]\s*/u', trim( $title ), 2 );
	$heading = $parts[0] ?? '';
	if ( preg_match( '/\b(?:rumou?rs?|leak(?:ed)?|alleg(?:ed|ations?)|controversy|exposed|arrest(?:ed)?|affair|divorce|reaction|breakdown|launch event|promo|fan\s*made|concept)\b/iu', $title ) ) {
		return null;
	}
	if ( preg_match( '/^(.+?)\s*(?:[–—:\-]\s*)?\s+(?:Official\s+Theatrical\s+Release\s+Date\s*[:–—-]\s*|In\s+(?:Theatres|Theaters|Cinemas)\s+(?:On|From)\s+)(\d{4}-\d{2}-\d{2}|\d{1,2}(?:st|nd|rd|th)?\s+[A-Za-z]+\s+\d{4}|[A-Za-z]+\s+\d{1,2}(?:st|nd|rd|th)?,?\s+\d{4})$/iu', $heading, $matches ) ) {
		$date = tfbz_official_news_release_date( $matches[2] );
		return $date ? array( 'film' => trim( $matches[1], " -\t" ), 'type' => 'release-date', 'release_date' => $date ) : null;
	}
	if ( ! preg_match( '/^(.+?)\s*(?:[–—:\-]\s*)?\s+Official\s+(?:(?:Telugu|Theatrical)\s+)?(Trailer|Teaser|Glimpse)(?:\s*\(Telugu\))?$/iu', $heading, $matches ) ) {
		return null;
	}
	return array( 'film' => trim( $matches[1], " -\t" ), 'type' => strtolower( $matches[2] ) );
}

function tfbz_official_news_release_date( $value ) {
	$value = preg_replace( '/(?<=\d)(?:st|nd|rd|th)\b|,/i', '', $value );
	$value = preg_replace( '/\s+/', ' ', $value );
	$zone = new DateTimeZone( 'Asia/Kolkata' );
	foreach ( array( 'Y-m-d', 'j F Y', 'j M Y', 'F j Y', 'M j Y' ) as $format ) {
		$date = DateTimeImmutable::createFromFormat( '!' . $format, $value, $zone );
		$errors = DateTimeImmutable::getLastErrors();
		if ( $date && ( false === $errors || ( 0 === $errors['warning_count'] && 0 === $errors['error_count'] ) ) ) {
			return $date->format( 'Y-m-d' );
		}
	}
	return null;
}

function tfbz_official_news_film( $title ) {
	if ( function_exists( 'tfbz_catalog_find' ) ) {
		$id = tfbz_catalog_find( 'movie', 0, $title );
		return ! is_wp_error( $id ) && $id && 'publish' === get_post_status( $id ) && has_term( 'telugu', 'tfbz_film_language', $id )
			? get_post( $id ) : null;
	}
	$films = get_posts( array(
		'post_type' => 'tfbz_movie',
		'post_status' => 'publish',
		'numberposts' => 30,
		// Include any matching language so an ambiguous title cannot be assigned to Telugu.
		's' => $title,
		'search_columns' => array( 'post_title' ),
		'suppress_filters' => true,
	) );
	if ( 30 === count( $films ) ) {
		return null;
	}
	$fold = static function ( $value ) {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $value, 'UTF-8' ) : strtolower( $value );
	};
	$films = array_values( array_filter( $films, static function ( $film ) use ( $title, $fold ) {
		$film_title = preg_replace( '/\s+\(\d{4}\)$/u', '', $film->post_title );
		return $fold( $film_title ) === $fold( $title );
	} ) );
	if ( 1 !== count( $films ) || ! has_term( 'telugu', 'tfbz_film_language', $films[0] ) ) {
		return null;
	}
	return $films[0];
}

function tfbz_newsroom_video_title_parts( string $title ): array {
	$parts = preg_split( '/\s*[|｜]\s*|\s+[–—-]\s+/u', trim( $title ) ) ?: array();
	$segments = array();
	$promo = '(?:official|telugu|theatrical|re[\s\p{Pd}]+release|teaser|trailer|glimpse|lyrical|lyric video|video song|full songs jukebox|back to back songs|audio jukebox|jukebox|24[\s\p{Pd}]*bit[\s\p{Pd}]*hi(?:gh)?[\s\p{Pd}]*res(?:olution)?|song|music video|promo|first look|poster|pre[ -]?release|success meet|announcement|ott|release|interview|update|(?:4|8)k|(?:1080|720)p)';
	foreach ( $parts as $part ) {
		$part = trim( $part );
		$name = preg_replace( '/^(?:' . $promo . '\b[\s—–:\-]*)+|\s+' . $promo . '\b.*$/iu', '', $part );
		$name = trim( (string) $name, " #-\t" );
		if ( $name && preg_match_all( '/./us', $name ) <= 110 ) {
			$segments[] = array( 'name' => $name, 'track' => (bool) preg_match( '/\b(?:video song|lyric(?:al)?(?: video| song)?|song|music video)\b/iu', $part ) );
		}
	}
	return $segments;
}

function tfbz_official_news_title_candidates( string $title ): array {
	return array_values( array_unique( array_merge( array_column( tfbz_newsroom_video_title_parts( $title ), 'name' ), array( trim( $title ) ) ) ) );
}

function tfbz_newsroom_tmdb_title( string $media, string $candidate ) {
	if ( 'movie' !== $media || ! function_exists( 'tfbz_catalog_tmdb' ) ) {
		return tfbz_catalog_tmdb_find( $media, $candidate, 0 );
	}
	$year = 0;
	if ( preg_match( '/^(.+?)\s+(?:\(((?:19|20)\d{2})\)|((?:19|20)\d{2}))$/u', $candidate, $dated ) ) {
		$year = (int) ( $dated[2] ?: $dated[3] );
		$candidate = $dated[1];
	}
	// A numbered promo may use the short title while TMDB includes a subtitle.
	$numbered = (bool) preg_match( '/[\p{L}][\p{L}\s]*[0-9]+$/u', $candidate );
	$query = $numbered ? preg_replace( '/(?<=\p{L})(?=[0-9]+$)/u', ' ', $candidate ) : $candidate;
	$args = array( 'query' => $query, 'language' => 'en-US', 'include_adult' => 'false' );
	if ( $year ) {
		$args['primary_release_year'] = $year;
	}
	$data = tfbz_catalog_tmdb( 'search/movie', $args );
	if ( ! is_array( $data ) ) {
		return is_wp_error( $data ) ? $data : new WP_Error( 'catalog_tmdb_unavailable' );
	}
	if ( (int) ( $data['total_pages'] ?? 0 ) > 1 ) {
		return new WP_Error( 'catalog_tmdb_ambiguous' );
	}
	$exact = $roots = array();
	$other = false;
	$wanted = tfbz_editorial_fold( $candidate );
	foreach ( $data['results'] ?? array() as $item ) {
		$id = (int) ( $item['id'] ?? 0 );
		if ( $id < 1 || ! empty( $item['adult'] ) || ( $year && (int) substr( $item['release_date'] ?? '', 0, 4 ) !== $year ) ) {
			continue;
		}
		foreach ( array_filter( array( $item['title'] ?? '', $item['original_title'] ?? '' ) ) as $title ) {
			$root = $numbered ? preg_split( '/\s*[:–—]\s*/u', $title, 2 )[0] : $title;
			if ( $wanted !== tfbz_editorial_fold( $root ) && $wanted !== tfbz_editorial_fold( $title ) ) {
				continue;
			}
			if ( isset( $item['original_language'] ) && 'te' !== $item['original_language'] ) {
				$other = true;
			} elseif ( $wanted === tfbz_editorial_fold( $title ) ) {
				$exact[ $id ] = true;
			} else {
				$roots[ $id ] = true;
			}
		}
	}
	$ids = $exact ?: $roots;
	return 1 === count( $ids ) ? (int) array_key_first( $ids ) : new WP_Error( $ids ? 'catalog_tmdb_ambiguous' : ( $other ? 'catalog_tmdb_non_telugu' : 'catalog_tmdb_no_match' ) );
}

function tfbz_newsroom_music_movie( array $candidates ) {
	// Resolve each film candidate completely before considering the next artist
	// segment. An actor with the same name as a local film should not win over
	// the first explicitly listed film merely because the actor is local.
	foreach ( array_slice( $candidates, 0, 3 ) as $candidate ) {
		$film = tfbz_official_news_film( $candidate );
		if ( $film ) {
			$language = function_exists( 'tfbz_catalog_value' ) ? tfbz_catalog_value( $film->ID, 'original_language' ) : '';
			if ( $language && 'te' !== $language ) {
				return new WP_Error( 'telugu_title_conflicting_or_ambiguous' );
			}
			$id = function_exists( 'tfbz_catalog_value' ) ? (int) tfbz_catalog_value( $film->ID, 'tmdb_id' ) : 0;
			return array( 'film' => $film, 'catalog_title' => $candidate, 'tmdb_id' => $id,
				'subject_key' => $id ? "tmdb-movie-$id" : (string) $film->ID );
		}
		if ( ! function_exists( 'tfbz_catalog_tmdb_find' ) ) {
			continue;
		}
		if ( function_exists( 'tfbz_catalog_find' ) ) {
			$local = tfbz_catalog_find( 'movie', 0, $candidate );
			if ( is_wp_error( $local ) || $local ) {
				// An unresolved local collision or another language is not a working Telugu title.
				return new WP_Error( 'telugu_title_conflicting_or_ambiguous' );
			}
		}
		$match = tfbz_newsroom_tmdb_title( 'movie', $candidate );
		if ( is_wp_error( $match ) ) {
			if ( 'catalog_tmdb_no_match' === $match->get_error_code() ) {
				continue;
			}
			return $match;
		}
		if ( is_int( $match ) && $match > 0 ) {
			$data = tfbz_catalog_tmdb_details( 'movie', $match );
			if ( ! is_array( $data ) || 'te' !== ( $data['original_language'] ?? '' ) ) {
				return new WP_Error( 'telugu_title_conflicting_or_ambiguous' );
			}
			return array( 'film' => null, 'catalog_title' => $data['title'] ?? $candidate, 'tmdb_id' => $match,
				'media_type' => 'movie', 'subject_key' => "tmdb-movie-$match", 'catalog_release_date' => $data['release_date'] ?? '' );
		}
	}
	return array();
}

function tfbz_newsroom_title_from_person( string $title, string $description, string $kind ): array {
	if ( ! function_exists( 'tfbz_catalog_tmdb_find' ) ) {
		return array();
	}
	$person_pattern = '[\p{Lu}][\p{L}\p{M}.’-]*(?:[ \t]+[\p{Lu}][\p{L}\p{M}.’-]*){1,3}';
	if ( ! preg_match( '/\b(?i:starring|featuring|interview with|directed by|music by)\s+(' . $person_pattern . ')(?=[ \t]*(?:[|,–—:]|$))/u', $title, $name )
		&& ( 'event' !== $kind || ! preg_match( '/^(' . $person_pattern . ')\s+(?i:interview|speaks)\b/u', $title, $name ) ) ) {
		return array();
	}
	$id = tfbz_catalog_tmdb_find( 'person', $name[1], 0 );
	$person = is_int( $id ) && $id > 0 ? tfbz_catalog_tmdb_details( 'person', $id ) : null;
	if ( ! is_array( $person ) ) {
		return array();
	}
	$matches = array();
	$has_telugu_credit = false;
	$words = $title . ' ' . substr( $description, 0, 1500 );
	$credits = array_merge( $person['combined_credits']['cast'] ?? array(), $person['combined_credits']['crew'] ?? array() );
	foreach ( $credits as $credit ) {
		$film = $credit['title'] ?? $credit['name'] ?? '';
		$id = (int) ( $credit['id'] ?? 0 );
		$media = $credit['media_type'] ?? '';
		if ( ! $id || ! in_array( $media, array( 'movie', 'tv' ), true ) || 'te' !== ( $credit['original_language'] ?? '' ) ) {
			continue;
		}
		$has_telugu_credit = true;
		if ( preg_match_all( '/./us', $film ) >= 4 && tfbz_template_has_title( $words, $film ) ) {
			$matches[ $media . '-' . $id ] = array( $film, $id, $media );
		}
	}
	if ( 1 === count( $matches ) ) {
		list( $film, $id, $media ) = reset( $matches );
		$detail = tfbz_catalog_tmdb_details( $media, $id );
		if ( is_array( $detail ) && 'te' === ( $detail['original_language'] ?? '' ) ) {
			return array( 'film' => null, 'catalog_title' => $film, 'tmdb_id' => $id, 'media_type' => $media, 'subject_key' => "tmdb-$media-$id", 'catalog_release_date' => $detail['release_date'] ?? '' );
		}
	}
	if ( $has_telugu_credit && 'event' === $kind && tfbz_newsroom_promo_kind( $title ) ) {
		// Verify the person's connection without picking a film out of their credits.
		return array( 'film' => null, 'catalog_title' => $name[1], 'tmdb_id' => 0, 'media_type' => 'movie',
			'subject_key' => 'person-' . (int) ( $person['id'] ?? 0 ), 'studio_only' => true, 'person_subject' => true );
	}
	return array();
}

function tfbz_official_news_verify( $entry, $channel_id, $channel, bool $allow_older = false ) {
	$start = strtotime( $entry['published'] );
	if ( $channel_id !== $entry['channel'] || ! preg_match( '/^[A-Za-z0-9_-]{11}$/D', $entry['id'] ) ) {
		return new WP_Error( 'channel_or_video_identity_unverified' );
	}
	if ( false === $start || $start > time() ) {
		return new WP_Error( 'upload_timestamp_unverified' );
	}
	if ( ! $allow_older && $start < time() - 2 * DAY_IN_SECONDS ) {
		return new WP_Error( 'upload_older_than_48_hours' );
	}
	$raw_title = $entry['title'];
	if ( preg_match( '/\b(?:rumou?rs?|leak(?:s|ed)?|alleg(?:ed|ations?)|controversy|exposed|arrest(?:ed)?|affair|divorce|reaction|fan\s*made|concept)\b/iu', $raw_title ) ) {
		return new WP_Error( 'unsupported_news_claim' );
	}
	$subject = tfbz_official_news_subject( $raw_title );
	// A different explicitly labelled version is not evidence of a Telugu upload.
	if ( preg_match( '/\b(?:Hindi|Tamil|Kannada|Malayalam)\s+(?:trailer|teaser|glimpse|lyrical|promo)\b|\((?:Hindi|Tamil|Kannada|Malayalam)\)/iu', $raw_title )
		&& ! preg_match( '/\bTelugu\b/iu', $raw_title ) ) {
		return new WP_Error( 'non_telugu_video_version' );
	}
	$release_date = $subject['release_date'] ?? null;
	$today = wp_date( 'Y-m-d', time(), new DateTimeZone( 'Asia/Kolkata' ) );
	if ( $release_date && $release_date < $today ) {
		return new WP_Error( 'past_release_date' );
	}
	$kind = $subject['type'] ?? ( tfbz_newsroom_promo_kind( $raw_title ) ?: tfbz_newsroom_promo_kind( $entry['description'] ?? '' ) );

	$url = 'https://www.youtube.com/watch?v=' . $entry['id'];
	$response = tfbz_official_news_get( add_query_arg( 'url', $url, 'https://www.youtube.com/oembed' ) );
	$video = is_wp_error( $response ) ? null : json_decode( $response, true );
	$author = tfbz_newsroom_channel_locator( $video['author_url'] ?? '' );
	$embedded = preg_match( '~https://(?:www\.)?youtube(?:-nocookie)?\.com/embed/' . preg_quote( $entry['id'], '~' ) . '[?"]~', $video['html'] ?? '' );
	if ( 'video' !== ( $video['type'] ?? '' ) || $entry['title'] !== ( $video['title'] ?? '' )
		|| ! in_array( $author, array( $channel['handle'], $channel_id ), true )
		|| ! $embedded ) {
		return new WP_Error( 'official_video_not_verified' );
	}

	$parts = tfbz_newsroom_video_title_parts( $raw_title );
	$track_parts = 'song' === $kind ? array_values( array_filter( $parts, static function ( array $part ): bool {
		return $part['track'];
	} ) ) : array();
	$ranked_music = count( $parts ) > 1 && (bool) $track_parts;
	$track = $ranked_music ? $track_parts[0]['name'] : '';
	$candidates = isset( $subject['film'] ) ? array( ltrim( $subject['film'], '# ' ) ) : tfbz_official_news_title_candidates( $raw_title );
	if ( $ranked_music ) {
		$candidates = array_column( array_filter( $parts, static function ( array $part ): bool {
			return ! $part['track'] && ! preg_match( '/^(?:studio|music|official)$|^(?:cast|starring|director|directed by|composer|music by)\s*:/iu', $part['name'] );
		} ), 'name' );
	}
	$studio_key = tfbz_editorial_fold( $channel['name'] );
	$candidates = array_values( array_unique( array_filter( $candidates, static function ( string $candidate ) use ( $studio_key ): bool {
		return '' !== $candidate && tfbz_editorial_fold( $candidate ) !== $studio_key;
	} ) ) );
	$resolved_music = $ranked_music ? tfbz_newsroom_music_movie( $candidates ) : array();
	if ( is_wp_error( $resolved_music ) ) {
		return $resolved_music;
	}
	$matches = $resolved_music ? array( $resolved_music ) : array();
	$has_catalog = function_exists( 'tfbz_catalog_find' );
	$media_types = $has_catalog && ! $release_date ? array( 'movie', 'tv' ) : array( 'movie' );
	$remote = array();
	$contradicted = false;
	foreach ( $ranked_music ? array() : $candidates as $candidate ) {
		foreach ( $media_types as $media ) {
			if ( ! $has_catalog ) {
				$film = tfbz_official_news_film( $candidate );
				if ( $film ) {
					$matches[ $film->ID ] = array( 'film' => $film, 'catalog_title' => $candidate, 'tmdb_id' => 0, 'subject_key' => (string) $film->ID );
				}
				continue;
			}
			$local = tfbz_catalog_find( $media, 0, $candidate );
			if ( 0 === $local && preg_match_all( '/./us', $candidate ) <= 110 ) {
				$remote[ $candidate ][] = $media;
			} elseif ( is_wp_error( $local ) ) {
				$contradicted = true;
			} elseif ( is_int( $local ) && $local > 0 ) {
				$language = tfbz_catalog_value( $local, 'original_language' );
				if ( 'publish' === get_post_status( $local ) && ( 'te' === $language || ( ! $language && has_term( 'telugu', 'tfbz_film_language', $local ) ) ) ) {
					$external = (int) tfbz_catalog_value( $local, 'tmdb_id' );
					$matches[ $local ] = array( 'film' => get_post( $local ), 'catalog_title' => $candidate,
						'tmdb_id' => $external, 'media_type' => $media, 'subject_key' => $external ? "tmdb-$media-$external" : (string) $local );
				} else {
					$contradicted = true;
				}
			}
		}
	}
	if ( ! $matches && $has_catalog ) {
		// Limit remote searches and leave locally ambiguous identities for review.
		foreach ( array_slice( $remote, 0, 3, true ) as $candidate => $types ) {
			foreach ( $types as $media ) {
				$match = tfbz_newsroom_tmdb_title( $media, (string) $candidate );
				if ( is_wp_error( $match ) && in_array( $match->get_error_code(), array( 'catalog_tmdb_ambiguous', 'catalog_tmdb_non_telugu' ), true ) ) {
					$contradicted = true;
				}
				if ( ! is_int( $match ) || $match < 1 ) {
					continue;
				}
				$data = tfbz_catalog_tmdb_details( $media, $match );
				if ( is_array( $data ) && 'te' === ( $data['original_language'] ?? '' ) ) {
					$key = "tmdb-$media-$match";
					$canonical = $data['title'] ?? $data['name'] ?? $candidate;
					$matches[ $key ] = array( 'film' => null, 'catalog_title' => $canonical, 'tmdb_id' => $match, 'media_type' => $media, 'subject_key' => $key, 'catalog_release_date' => $data['release_date'] ?? '' );
				} elseif ( is_array( $data ) ) {
					$contradicted = true;
				}
			}
		}
	}
	if ( ! $matches && $kind && ! $contradicted ) {
		$from_person = tfbz_newsroom_title_from_person( $raw_title, $entry['description'] ?? '', $kind );
		if ( $from_person ) {
			$matches[] = $from_person;
		}
	}
	$promo_in_title = tfbz_newsroom_promo_kind( $raw_title );
	$working = false;
	if ( ! $matches && ! $contradicted && $promo_in_title ) {
		// The verified studio is the source for its own teaser or update. Preserve
		// the published label and avoid assigning another project's catalog data.
		$working_title = $candidates[0] ?? '';
		if ( $working_title && tfbz_editorial_fold( $working_title ) !== tfbz_editorial_fold( $raw_title ) ) {
			$working = true;
			$matches[] = array( 'film' => null, 'catalog_title' => $working_title, 'tmdb_id' => 0,
				'media_type' => 'movie', 'subject_key' => 'working-' . hash( 'sha256', tfbz_editorial_fold( $working_title ) ) );
		}
	}
	if ( 1 !== count( $matches ) ) {
		$archive = ! $matches ? tfbz_newsroom_catalog_upload_status( array(), $raw_title, $release_date ) : '';
		if ( $archive ) {
			return new WP_Error( $archive );
		}
		return new WP_Error( $matches || $contradicted ? 'telugu_title_conflicting_or_ambiguous' : ( $kind ? 'promo_detected_telugu_title_unverified' : 'no_promo_or_known_title' ) );
	}
	$matched = reset( $matches );
	$archive = tfbz_newsroom_catalog_upload_status( $matched, $raw_title, $release_date );
	if ( $archive ) {
		return new WP_Error( $archive );
	}
	if ( ! $subject && tfbz_editorial_fold( $raw_title ) === tfbz_editorial_fold( $matched['catalog_title'] ) ) {
		$kind = tfbz_newsroom_promo_kind( $entry['description'] ?? '' );
	}
	return $matched + array(
		'video' => $entry['id'], 'upload_title' => $raw_title, 'working_title' => $working,
		'description' => $entry['description'] ?? '',
		'song_title' => tfbz_editorial_fold( $track ) === tfbz_editorial_fold( $matched['catalog_title'] ) ? '' : $track,
		'type' => $kind ?: 'update', 'studio' => $channel['name'], 'date' => $start, 'url' => $url, 'release_date' => $release_date,
	);
}

function tfbz_official_news_brief( $fact ): array {
	$film = $fact['film'];
	$title = wp_strip_all_tags( preg_replace( '/\s+\(\d{4}\)$/u', '', $film->post_title ?? $fact['catalog_title'] ) );
	$evidence = sprintf( '%s posted the official %s for %s on %s.',
		$fact['studio'], tfbz_newsroom_kind_label( $fact['type'] ), $title, wp_date( 'j F Y', $fact['date'], new DateTimeZone( 'Asia/Kolkata' ) ) );
	if ( $fact['release_date'] ) {
		$evidence = sprintf( '%s announced on %s that %s is scheduled for a theatrical release on %s.',
			$fact['studio'], wp_date( 'j F Y', $fact['date'], new DateTimeZone( 'Asia/Kolkata' ) ), $title, $fact['release_date'] );
	}
	if ( ! empty( $fact['song_title'] ) ) {
		$evidence .= ' The song is titled ' . $fact['song_title'] . '.';
	} else {
		$evidence .= ' Official upload title: ' . $fact['upload_title'];
	}
	$brief = array(
		'event_id' => 'official-video-' . strtolower( $fact['video'] ) . '-' . substr( hash( 'sha256', $fact['video'] ), 0, 8 ),
		'title' => $title,
		'media_type' => $fact['media_type'] ?? 'movie',
		'category' => 'tv' === ( $fact['media_type'] ?? '' ) ? 'OTT & Web Series' : 'Telugu Cinema',
		'is_second_hand' => false,
		'newly_announced' => (bool) $fact['release_date'],
		'evidence' => $evidence,
		'video_id' => $fact['video'],
		'sources' => array( array( 'name' => $fact['studio'], 'url' => $fact['url'] ) ),
	);
	if ( ! empty( $fact['tmdb_id'] ) ) {
		$brief['tmdb_id'] = $fact['tmdb_id'];
	}
	if ( $film && preg_match( '/\((\d{4})\)$/u', $film->post_title, $year ) ) {
		$brief['year'] = (int) $year[1];
	}
	if ( $film && $brief['newly_announced'] ) {
		$credits = json_decode( (string) get_post_meta( $film->ID, 'tfbz_credits', true ), true );
		$leads = array();
		foreach ( is_array( $credits ) ? $credits : array() as $credit ) {
			if ( preg_match( '/^lead(?: actor| actress| cast)?$/i', $credit['role'] ?? '' ) && ! empty( $credit['person_id'] ) ) {
				$leads[] = (int) $credit['person_id'];
			}
		}
		$leads = array_values( array_unique( $leads ) );
		if ( 1 === count( $leads ) ) {
			$brief['lead_person_id'] = $leads[0];
		}
	}
	return $brief;
}

function tfbz_newsroom_review_upload( array $entry, int $author, int $category, TFBZ_Newsroom_Batch $batch ): array {
	$brief = array( 'event_id' => 'review-video-' . strtolower( $entry['id'] ), 'video_id' => $entry['id'] );
	if ( tfbz_editorial_existing_event( $brief ) ) {
		return array( 'status' => 'already_covered' );
	}
	$url = 'https://www.youtube.com/watch?v=' . $entry['id'];
	$content = '<p>Review required. Verify the Telugu title and every material claim before publishing.</p>'
		. '<p><a href="' . esc_url( $url ) . '">Official upload</a></p>';
	$id = wp_insert_post( wp_slash( array(
		'post_type' => 'post', 'post_status' => 'draft', 'post_author' => $author, 'post_category' => array( $category ),
		'post_title' => $entry['title'], 'post_content' => $content,
		'meta_input' => array( '_tfbz_editorial_event' => $brief['event_id'], '_tfbz_news_official_video' => $entry['id'],
			'_jetpack_dont_email_post_to_subs' => true, 'jetpack_publicize_feature_enabled' => false, '_wpas_skip_all' => true, '_tfibz_source_tier' => 'primary', '_tfibz_secondary_sources' => array() ) + tfbz_newsroom_seo_meta( $entry['title'], '' ),
	) ), true );
	if ( is_wp_error( $id ) || ! $id || 'draft' !== get_post_status( $id ) ) {
		return array( 'status' => 'editorial_draft_write_failed' );
	}
	$previous = get_current_user_id();
	try {
		wp_set_current_user( $author );
		$thumbnail = tfbz_newsroom_youtube_thumbnail( $entry['id'], $entry['title'], $batch );
		if ( is_wp_error( $thumbnail ) ) {
			return array( 'status' => 'review_draft_created', 'id' => $id, 'artwork_warning' => $thumbnail->get_error_code() );
		}
		if ( ! set_post_thumbnail( $id, $thumbnail ) && (int) get_post_thumbnail_id( $id ) !== $thumbnail ) {
			return array( 'status' => 'draft_featured_media_failed', 'id' => $id );
		}
		return array( 'status' => 'review_draft_created', 'id' => $id );
	} finally {
		wp_set_current_user( $previous );
	}
}

function tfbz_newsroom_studio_event( array $fact ): array {
	$upload = wp_date( 'Y-m-d', $fact['date'], new DateTimeZone( 'Asia/Kolkata' ) );
	return array(
		'verified_official' => true,
		'kind' => $fact['release_date'] ? 'release' : $fact['type'],
		'date' => $fact['release_date'] ?: $upload,
		'upload_date' => $upload, 'upload_title' => $fact['upload_title'], 'studio' => $fact['studio'],
		'working_title' => ! empty( $fact['working_title'] ),
		'studio_only' => ! empty( $fact['studio_only'] ), 'person_subject' => ! empty( $fact['person_subject'] ),
		'upload_description' => $fact['description'] ?? '', 'song_title' => $fact['song_title'] ?? '',
		'verified_tmdb_id' => (int) $fact['tmdb_id'],
	);
}

function tfbz_newsroom_video_result( array $entry, array $channels ): array {
	return array( 'studio' => $channels[ $entry['channel'] ]['name'], 'video_title' => $entry['title'],
		'video_id' => $entry['id'], 'source_tier' => 'primary', 'source' => 'https://www.youtube.com/watch?v=' . $entry['id'] );
}

function tfbz_newsroom_scan_queue( array $channels, TFBZ_Newsroom_Batch $batch, array $stored, string $target, array &$diagnostics ): array {
	$now = time();
	$queue = array_filter( $stored['entries'] ?? array(), static function ( array $entry ) use ( $channels, $now ): bool {
		return isset( $channels[ $entry['channel'] ] ) && $entry['queued_at'] >= $now - DAY_IN_SECONDS;
	} );
	$handled = array_filter( $stored['handled'] ?? array(), static function ( int $timestamp ) use ( $now ): bool {
		return $timestamp >= $now - 3 * DAY_IN_SECONDS;
	} );
	$ids = array_keys( $channels );
	$cursor = $ids ? (int) ( $stored['cursor'] ?? 0 ) % count( $ids ) : 0;
	$scan = array_merge( array_slice( $ids, $cursor ), array_slice( $ids, 0, $cursor ) );
	// Give an existing backlog room to run before scanning every configured channel.
	$scan_limit = $queue && ! $target ? min( 2, count( $scan ) ) : count( $scan );
	foreach ( array_slice( $scan, 0, $scan_limit ) as $channel_id ) {
		if ( $batch->remaining() < 7 ) {
			break;
		}
		$cursor = ( $cursor + 1 ) % count( $ids );
		$body = tfbz_official_news_get( add_query_arg( 'channel_id', $channel_id, 'https://www.youtube.com/feeds/videos.xml' ) );
		$entries = is_wp_error( $body ) ? $body : tfbz_official_news_entries( $body, $channel_id );
		if ( is_wp_error( $entries ) ) {
			$diagnostics[] = array( 'studio' => $channels[ $channel_id ]['name'], 'status' => $entries->get_error_code() );
			continue;
		}
		foreach ( $entries as $entry ) {
			$id = $entry['id'];
			if ( ! preg_match( '/^[A-Za-z0-9_-]{11}$/D', $id ) || ( $target !== $id && isset( $handled[ $id ] ) ) ) {
				continue;
			}
			$published = strtotime( $entry['published'] );
			if ( ! $published || $published > $now || ( $published < $now - 2 * DAY_IN_SECONDS && $target !== $id ) ) {
				if ( ! isset( $queue[ $id ] ) && count( $diagnostics ) < 35 ) {
					$diagnostics[] = tfbz_newsroom_video_result( $entry, $channels ) +
						array( 'status' => ! $published || $published > $now ? 'upload_timestamp_unverified' : 'upload_older_than_48_hours' );
				}
				continue;
			}
			$entry['queued_at'] = $queue[ $id ]['queued_at'] ?? $now;
			$queue[ $id ] = $entry;
		}
	}
	return array( 'entries' => array_slice( $queue, 0, 240, true ), 'handled' => $handled, 'cursor' => $cursor );
}

function tfbz_official_news_run( $preview, string $target = '', bool $draft = false, ?TFBZ_Newsroom_Batch $batch = null ) {
	$batch = $batch ?? new TFBZ_Newsroom_Batch( 25.0 );
	$report = array( 'checked_at' => gmdate( DATE_ATOM ), 'results' => array() );
	if ( function_exists( 'tfbz_catalog_module' ) && ! tfbz_catalog_module( 'news_feed' ) ) {
		return $report + array( 'status' => 'editorial_module_disabled' );
	}
	$discovery = $target ? array() : tfbz_newsroom_discover( $batch );
	$report['discovery'] = array_diff_key( $discovery, array( 'citations' => true, 'radar' => true ) );
	$category = get_category_by_slug( 'telugu' );
	if ( ! $category ) {
		return $report + array( 'status' => 'missing_telugu_news_category' );
	}
	$author = get_user_by( 'login', 'tfibuzzzone' );
	if ( ! $author || ! user_can( $author, 'edit_posts' ) ) {
		return $report + array( 'status' => 'missing_newsroom_author' );
	}
	$channels = tfbz_official_news_channels();
	$queue_option = 'tfbz_newsroom_pending_videos';
	$queue = tfbz_newsroom_scan_queue( $channels, $batch, (array) get_option( $queue_option, array() ), $target, $report['results'] );
	$entries = $queue['entries'];
	$dates = array();
	foreach ( $entries as $entry ) {
		$subject = tfbz_official_news_subject( $entry['title'] );
		if ( ! empty( $subject['release_date'] ) ) {
			$dates[ tfbz_newsroom_project_key( $subject['film'] ) ][ $subject['release_date'] ] = true;
		}
	}
	foreach ( $entries as $id => $entry ) {
		if ( $target && $target !== $id ) {
			continue;
		}
		$line = tfbz_newsroom_video_result( $entry, $channels );
		if ( ! $batch->available() ) {
			$report['results'][] = $line + array( 'status' => 'deferred_to_next_run' );
			continue;
		}
		$channel_id = $entry['channel'];
		$fact = tfbz_official_news_verify( $entry, $channel_id, $channels[ $channel_id ], true );
		if ( is_wp_error( $fact ) ) {
			$code = $fact->get_error_code();
			$result = array( 'status' => $code );
			if ( $target && $draft && in_array( $code, array( 'promo_detected_telugu_title_unverified', 'telugu_title_conflicting_or_ambiguous', 'no_promo_or_known_title' ), true ) ) {
				$result = tfbz_newsroom_review_upload( $entry, (int) $author->ID, (int) $category->term_id, $batch );
			}
		} elseif ( ! $batch->available() ) {
			$result = array( 'status' => 'deferred_to_next_run' );
		} else {
			$brief = tfbz_official_news_brief( $fact );
			$key = tfbz_newsroom_project_key( $brief['title'] );
			$result = $fact['release_date'] && count( $dates[ $key ] ?? array() ) > 1
				? array( 'status' => 'conflicting_release_dates' )
				: tfbz_editorial_run( $brief, (int) $author->ID, $preview, ! $draft, tfbz_newsroom_studio_event( $fact ), $batch );
			if ( $target && $draft && empty( $result['id'] ) && ! in_array( $result['status'], array( 'already_covered', 'duplicate_story_window', 'editorial_sync_budget_exhausted' ), true ) && $batch->available() ) {
				$result = tfbz_newsroom_review_upload( $entry, (int) $author->ID, (int) $category->term_id, $batch );
			}
		}
		$batch->record( $result );
		if ( empty( $result['id'] ) && ( $batch->remaining() < 2.0 || in_array( $result['status'], array( 'editorial_sync_budget_exhausted', 'deferred_to_next_run' ), true ) ) ) {
			$result = $target ? $result : array( 'status' => 'deferred_to_next_run' ) + $result;
		} elseif ( empty( $result['id'] ) && preg_match( '/^source_http_|^editorial_provider_|^(?:official_video_not_verified|http_request_failed)$/', $result['status'] ) ) {
			// Retry transient failures after the rest of the existing queue has had a turn.
			unset( $queue['entries'][ $id ] );
			$queue['entries'][ $id ] = $entry;
		} else {
			unset( $queue['entries'][ $id ] );
			$queue['handled'][ $id ] = time();
		}
		if ( $target ) {
			update_option( $queue_option, $queue, false );
			return $result;
		}
		$report['results'][] = $line + $result;
	}
	if ( $target ) {
		return array( 'status' => isset( $entries[ $target ] ) ? 'editorial_sync_budget_exhausted' : 'video_no_longer_in_configured_feed' );
	}
	if ( ! $preview ) {
		update_option( $queue_option, $queue, false );
	}
	$report['second_hand'] = $batch->available()
		? tfbz_editorial_run_second_hand_feed( (int) $author->ID, $preview, $batch, $discovery['citations'] ?? array() )
		: array( 'status' => 'deferred_to_next_run' );
	if ( ! $target ) {
		$report['discovery']['results'] = tfbz_newsroom_draft_discovery_results(
			$discovery['results'], $discovery['radar'], (int) $author->ID, $preview, $batch, $report['second_hand']['results'] ?? array()
		);
	}
	$report['queued_videos'] = count( $queue['entries'] );
	return $report;
}
