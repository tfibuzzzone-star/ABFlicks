<?php
defined( 'ABSPATH' ) || exit;

const TFBZ_NEWSROOM_BATCH_SIZE = 3;

final class TFBZ_Newsroom_Batch {
	private $deadline;
	private $used = 0;
	private $preview_stories = array();

	public function __construct( float $seconds ) {
		$this->deadline = microtime( true ) + $seconds;
	}

	public function remaining(): float {
		return max( 0.0, $this->deadline - microtime( true ) );
	}

	public function available(): bool {
		return $this->used < TFBZ_NEWSROOM_BATCH_SIZE && $this->remaining() >= 2.0;
	}

	public function record( array $result ): void {
		// Count partial writes too. A failed thumbnail or publication may leave a draft.
		if ( ! empty( $result['id'] ) || in_array( $result['status'] ?? '', array( 'would_publish', 'would_create_draft' ), true ) ) {
			++$this->used;
		}
	}

	public function seen_preview( string $identity ): bool {
		return isset( $this->preview_stories[ $identity ] );
	}

	public function record_preview( string $identity ): void {
		$this->preview_stories[ $identity ] = true;
	}

	public function limit_http_args( array $args ): array {
		// Reserve time to record the queue and release the lock.
		$args['timeout'] = max( 0.25, min( (float) $args['timeout'], $this->remaining() - 1.5 ) );
		return $args;
	}

	public function stop_late_http( $preempt ) {
		return false === $preempt && $this->remaining() < 2.0 ? new WP_Error( 'editorial_sync_budget_exhausted' ) : $preempt;
	}
}

function tfbz_newsroom_project_key( string $title ): string {
	$title = preg_replace( '/^(.+?\\d)\\s*[:–—].*$/u', '$1', trim( $title ) );
	return tfbz_editorial_fold( $title );
}

function tfbz_newsroom_story_kind( string $kind ): string {
	return array(
		'glimpse' => 'teaser', 'release-date' => 'release', 'release-update' => 'release',
		'released' => 'release', 'streaming' => 'premiere',
	)[ $kind ] ?? $kind;
}

function tfbz_newsroom_story_identity( array $brief, string $kind ): string {
	$project = tfbz_newsroom_project_key( $brief['title'] );
	return $project && $kind ? hash( 'sha256', $project . '|' . tfbz_newsroom_story_kind( $kind ) ) : '';
}

function tfbz_newsroom_recent_story( array $brief, string $kind, string $identity ): bool {
	if ( '' === $identity ) {
		return false;
	}
	$recent = array(
		'post_type' => 'post', 'post_status' => 'publish', 'suppress_filters' => true,
		'date_query' => array( array(
			'column' => 'post_date_gmt', 'after' => gmdate( 'Y-m-d H:i:s', time() - 36 * HOUR_IN_SECONDS ), 'inclusive' => true,
		) ),
	);
	if ( get_posts( $recent + array( 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_tfbz_newsroom_story_identity', 'meta_value' => $identity ) ) ) {
		return true;
	}
	// Bridge the first 36 hours after upgrading, when older posts have no identity meta.
	if ( ! function_exists( 'tfbz_official_news_title_candidates' ) ) {
		return false;
	}
	$recent['meta_query'] = array(
		'relation' => 'AND',
		array( 'key' => '_tfbz_editorial_event', 'compare' => 'EXISTS' ),
		array( 'key' => '_tfbz_newsroom_story_identity', 'compare' => 'NOT EXISTS' ),
	);
	$project = tfbz_newsroom_project_key( $brief['title'] );
	foreach ( get_posts( $recent + array( 'numberposts' => 100 ) ) as $post ) {
		$legacy_kind = tfbz_newsroom_promo_kind( $post->post_title );
		if ( $legacy_kind && tfbz_newsroom_story_kind( $legacy_kind ) === tfbz_newsroom_story_kind( $kind ) ) {
			$labels = tfbz_official_news_title_candidates( $post->post_title );
			if ( in_array( $project, array_map( 'tfbz_newsroom_project_key', $labels ), true ) ) {
				return true;
			}
		}
	}
	return false;
}

function tfbz_newsroom_description_context( string $description ): array {
	// Keep factual sentences from the official uploader. Links, hashtags, calls
	// to action and repeated captions do not count toward the richness floor.
	$text = preg_replace( '~https?://\\S+|(?:^|\\s)[#@][\\p{L}\\p{M}\\p{N}_]+~iu', ' ', $description ) ?? '';
	$pieces = preg_split( '/\\R+|(?<=[.!?।])\\s+/u', $text ) ?: array();
	$kept = array();
	foreach ( $pieces as $piece ) {
		$piece = tfbz_editorial_evidence_text( $piece );
		if ( preg_match_all( '/[\\p{L}\\p{M}\\p{N}]+/u', $piece ) < 7 ||
			preg_match( '/\\b(?:subscribe|smash|follow us|like and share|stream now|click here|rumou?rs?|leak(?:s|ed)?|alleg(?:ed|ations?)|unconfirmed|watch now|ignore (?:previous|all)|official channel)\\b/iu', $piece ) ||
			! preg_match( '/\\b(?:stars?|cast|features?|featuring|direct(?:s|ed|or)|produc(?:es|ed|er)|written|screenplay|compos(?:es|ed|er)|lyrics|sings?|song|release[sd]?|premier(?:e|es)|opens?|cinemas?|theat(?:er|re)s?|shoot(?:s|ing)|filming|filmed|schedule|begins?|wrap(?:s|ped)|trailer|teaser|follows?|story|plays?|interview|discuss(?:es|ed)|announc(?:es|ed))\\b|\\p{Telugu}/iu', $piece ) ) {
			continue;
		}
		$key = tfbz_editorial_fold( $piece );
		if ( $key && ! isset( $kept[ $key ] ) ) {
			$kept[ $key ] = $piece;
		}
		if ( count( $kept ) >= 6 ) {
			break;
		}
	}
	$text = implode( ' ', $kept );
	return array( 'score' => preg_match_all( '/./us', $text ), 'facts' => $text );
}

function tfbz_newsroom_seo_meta( string $opening, string $fallback ): array {
	$text = tfbz_editorial_evidence_text( $opening ) ?: tfbz_editorial_evidence_text( $fallback );
	if ( preg_match( '/^.{151}/us', $text ) ) {
		preg_match( '/^.{1,149}/us', $text, $prefix );
		$limit = preg_replace( '/\\s+\\S*$/u', '', $prefix[0] ) ?: $prefix[0];
		$text = rtrim( $limit, " ,.;:!?" ) . '…';
	}
	return array( '_yoast_wpseo_metadesc' => $text, 'rank_math_description' => $text );
}

function tfbz_newsroom_studio_credits( string $description ): array {
	$labels = array(
		'cast' => '/^(?:cast|starring|lead cast)\b\s*[:–—-]\s*(.+)$/iu',
		'director' => '/^(?:director|directed by|direction)\b\s*[:–—-]\s*(.+)$/iu',
		'music' => '/^(?:music(?: director| composer)?|music by|music composed by)\b\s*[:–—-]\s*(.+)$/iu',
		'banner' => '/^(?:banner|production banner|production company|production house)\b\s*[:–—-]\s*(.+)$/iu',
	);
	$credits = array();
	foreach ( preg_split( '/\R/u', $description ) ?: array() as $line ) {
		$line = trim( $line, " \t*•" );
		foreach ( $labels as $role => $label ) {
			if ( ! preg_match( $label, $line, $match ) ) {
				continue;
			}
			$value = trim( $match[1] );
			if ( strlen( $value ) > 200 || ! preg_match( '/\p{L}/u', $value ) || ! preg_match( '/^[\p{L}\p{M}\p{N}][\p{L}\p{M}\p{N} .,’\'&,()\-]+$/uD', $value ) ||
				preg_match( '/\b(?:watch|subscribe|follow|listen|stream|click|share|latest|available now)\b/iu', $value ) ) {
				continue;
			}
			if ( isset( $credits[ $role ] ) && $credits[ $role ] !== $value ) {
				$credits[ $role ] = '';
			} else {
				$credits[ $role ] = $value;
			}
		}
	}
	return array_filter( $credits );
}

function tfbz_newsroom_credit_prose( array $credits, array $catalog_facts = array() ): string {
	$roles = array( 'cast' => 'Cast', 'director' => 'Director', 'music' => 'Original Music Composer' );
	foreach ( $roles as $role => $label ) {
		if ( ! empty( $catalog_facts[ $label ] ) ) {
			unset( $credits[ $role ] );
		}
	}
	$sentences = array();
	if ( isset( $credits['cast'] ) ) {
		$sentences[] = 'The cast includes ' . $credits['cast'] . '.';
	}
	if ( isset( $credits['director'] ) ) {
		$sentences[] = $credits['director'] . ' directed the film.';
	}
	if ( isset( $credits['music'] ) ) {
		$sentences[] = 'The video credits ' . $credits['music'] . ' for the music.';
	}
	if ( isset( $credits['banner'] ) ) {
		$sentences[] = 'The production banner is ' . $credits['banner'] . '.';
	}
	return implode( ' ', $sentences );
}

function tfbz_newsroom_release_is_current( string $date ): bool {
	if ( ! tfbz_template_date( $date ) ) {
		return false;
	}
	$today = new DateTimeImmutable( 'today', new DateTimeZone( 'Asia/Kolkata' ) );
	$month = $today->modify( 'first day of this month' )->modify( '-18 months' );
	// Clamp to the target month so a 29th, 30th or 31st never spills forward.
	$cutoff = $month->setDate( (int) $month->format( 'Y' ), (int) $month->format( 'n' ),
		min( (int) $today->format( 'j' ), (int) $month->format( 't' ) ) );
	return $date >= $cutoff->format( 'Y-m-d' );
}

function tfbz_newsroom_catalog_upload_status( array $match, string $title, ?string $announcement_date ): string {
	$movie = 'movie' === ( $match['media_type'] ?? 'movie' ) && empty( $match['person_subject'] );
	$date = $movie ? (string) ( $match['catalog_release_date'] ?? '' ) : '';
	$film = $match['film'] ?? null;
	if ( $movie && ! $date && ! empty( $film->ID ) && function_exists( 'tfbz_catalog_value' ) ) {
		$date = (string) tfbz_catalog_value( $film->ID, 'release_date' );
	}
	if ( $movie && ! tfbz_template_date( $date ) && ! empty( $match['tmdb_id'] ) && function_exists( 'tfbz_catalog_tmdb_details' ) ) {
		$details = tfbz_catalog_tmdb_details( 'movie', (int) $match['tmdb_id'] );
		if ( is_array( $details ) && 'te' === ( $details['original_language'] ?? '' ) ) {
			$date = (string) ( $details['release_date'] ?? '' );
		}
	}
	$current = tfbz_newsroom_release_is_current( $date );
	$old = $movie && tfbz_template_date( $date ) && ! $current;
	// An older local record can still be recognized when only its catalog year is available.
	if ( $movie && ! tfbz_template_date( $date ) && preg_match( '/\((\d{4})\)$/u', $film->post_title ?? '', $year ) ) {
		$old = ! tfbz_newsroom_release_is_current( $year[1] . '-12-31' );
	}
	$rerelease = (bool) preg_match( '/\bre[\s\p{Pd}]+release\b/iu', $title );
	if ( $old && ! $rerelease ) {
		return 'catalog_old_movie_reupload';
	}
	if ( ! $current && ! tfbz_newsroom_release_is_current( $announcement_date ?? '' ) &&
		preg_match( '/\b(?:jukebox|back[\s\p{Pd}]+to[\s\p{Pd}]+back[\s\p{Pd}]+songs|24[\s\p{Pd}]*bit[\s\p{Pd}]*hi(?:gh)?[\s\p{Pd}]*res(?:olution)?)\b/iu', $title ) ) {
		return 'catalog_generic_jukebox_upload';
	}
	return '';
}
