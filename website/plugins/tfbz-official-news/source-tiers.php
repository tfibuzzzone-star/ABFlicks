<?php
defined( 'ABSPATH' ) || exit;

function tfbz_newsroom_source_tier( array $brief ): string {
	return ! empty( $brief['is_second_hand'] ) ? 'secondary' : 'primary';
}

function tfbz_newsroom_google_host( string $host ): bool {
	return (bool) preg_match( '/(?:^|\.)google\.(?:com|co\.[a-z]{2}|com\.[a-z]{2}|[a-z]{2})$/iD', rtrim( $host, '.' ) );
}

function tfbz_newsroom_clean_article_url( string $url ): string {
	$url = trim( html_entity_decode( $url, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	if ( strlen( $url ) > 2048 || ! tfbz_editorial_url( $url ) ) {
		return '';
	}
	$parts = wp_parse_url( $url );
	if ( isset( $parts['port'] ) || false !== strpos( $url, '\\' ) ) {
		return '';
	}
	if ( tfbz_newsroom_google_host( $parts['host'] ) ) {
		parse_str( $parts['query'] ?? '', $params );
		$destination = $params['url'] ?? $params['q'] ?? '';
		if ( ! is_string( $destination ) || ! tfbz_editorial_url( $destination ) ||
			tfbz_newsroom_google_host( (string) wp_parse_url( $destination, PHP_URL_HOST ) ) ) {
			return '';
		}
		return tfbz_newsroom_clean_article_url( $destination );
	}
	$query = array_filter( explode( '&', $parts['query'] ?? '' ), static function ( string $item ): bool {
		$key = strtolower( rawurldecode( explode( '=', $item, 2 )[0] ) );
		return $item !== '' && 0 !== strpos( $key, 'utm_' ) && ! in_array( $key, array( 'gclid', 'fbclid', 'mc_eid', 'mc_cid' ), true );
	} );
	return 'https://' . strtolower( $parts['host'] ) . ( $parts['path'] ?? '/' ) . ( $query ? '?' . implode( '&', $query ) : '' );
}

function tfbz_newsroom_page_title( string $html ): string {
	if ( ! preg_match( '~<title\b[^>]*>(.{1,2048}?)</title\s*>~is', $html, $match ) ) {
		return '';
	}
	$title = tfbz_editorial_evidence_text( $match[1] );
	return strlen( $title ) <= 512 ? $title : '';
}

function tfbz_newsroom_fill_reference_titles( array $sources, TFBZ_Newsroom_Batch $batch ): array {
	$lookups = 0;
	foreach ( $sources as &$source ) {
		$url = tfbz_newsroom_clean_article_url( $source['url'] );
		if ( ! $url || ! empty( $source['title'] ) ) {
			continue;
		}
		$key = 'tfbz_news_title_' . hash( 'sha256', $url );
		$title = get_transient( $key );
		if ( false === $title && $lookups < 2 && $batch->remaining() >= 10 ) {
			++$lookups;
			$response = wp_safe_remote_get( $url, array( 'timeout' => 2, 'redirection' => 0, 'limit_response_size' => 128 * 1024 ) );
			if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
				$title = tfbz_newsroom_page_title( wp_remote_retrieve_body( $response ) );
				set_transient( $key, $title, 2 * DAY_IN_SECONDS );
			}
		}
		if ( is_string( $title ) && $title ) {
			$source['title'] = $title;
		}
	}
	unset( $source );
	return $sources;
}

function tfbz_newsroom_secondary_references( array $brief ): array {
	if ( 'secondary' !== tfbz_newsroom_source_tier( $brief ) ) {
		return array();
	}
	$refs = array();
	foreach ( array_merge( $brief['sources'], $brief['corroboration'] ?? array() ) as $source ) {
		$url = tfbz_newsroom_clean_article_url( $source['url'] );
		$publisher = tfbz_editorial_evidence_text( $source['name'] );
		if ( $url && $publisher ) {
			$title = ( $source['title'] ?? '' ) ?: ( isset( $source['quote'] ) ? 'Corroborating statement' : 'Original report' );
			$refs[ $url ] = array( 'title' => tfbz_editorial_evidence_text( $title ) ?: 'Original report', 'publisher' => $publisher, 'url' => $url );
		}
	}
	return array_values( $refs );
}

function tfbz_newsroom_reference_drawer( array $refs ): string {
	$html = '<details class="tfibz-source-drawer" style="margin-top:28px;padding:12px 16px;border:1px solid #e2e8f0;border-radius:8px;background:#f8fafc;">'
		. '<summary style="cursor:pointer;font-weight:600;color:#475569;">Sources &amp; Reference Briefs</summary>'
		. '<ul style="margin:10px 0 0 18px;font-size:0.9em;color:#64748b;">';
	foreach ( $refs as $ref ) {
		$html .= '<li>' . esc_html( $ref['publisher'] ) . ' — <a href="' . esc_url( $ref['url'] )
			. '" target="_blank" rel="nofollow noopener">' . esc_html( $ref['title'] ) . '</a></li>';
	}
	return $html . '</ul></details>';
}

function tfbz_newsroom_outlet_pattern( array $brief ): string {
	$labels = array( 'Google News' );
	$feeds = function_exists( 'tfbz_catalog_config' ) ? (array) ( tfbz_catalog_config()['second_hand']['approved_sources'] ?? array() ) : array();
	foreach ( $feeds as $feed ) {
		$labels[] = $feed['name'] ?? '';
		$labels[] = $feed['host'] ?? '';
	}
	if ( 'secondary' === tfbz_newsroom_source_tier( $brief ) ) {
		// Original publishers and verification references are kept out of the
		// prose. Official studio videos remain attributable on primary stories.
		foreach ( array_merge( $brief['sources'], $brief['verification_sources'] ?? array() ) as $source ) {
			if ( ! is_array( $source ) || ! is_string( $source['url'] ?? null ) ) {
				continue;
			}
			$host = preg_replace( '/^www\./i', '', (string) wp_parse_url( $source['url'], PHP_URL_HOST ) );
			$labels[] = $source['name'] ?? '';
			$labels[] = $host;
			$labels[] = explode( '.', $host )[0];
		}
	}
	$labels = array_unique( array_filter( $labels, static function ( $label ): bool {
		return is_string( $label ) && strlen( tfbz_editorial_fold( $label ) ) >= 3;
	} ) );
	usort( $labels, static function ( string $a, string $b ): int { return strlen( $b ) <=> strlen( $a ); } );
	$patterns = array_map( static function ( string $label ): string {
		$terms = preg_split( '/[^\p{L}\p{N}\p{M}]+/u', trim( $label ), -1, PREG_SPLIT_NO_EMPTY ) ?: array();
		return implode( '[^\p{L}\p{N}\p{M}]*', array_map( static function ( string $term ): string { return preg_quote( $term, '~' ); }, $terms ) );
	}, $labels );
	return '~(?<![\p{L}\p{N}\p{M}])(?:' . implode( '|', $patterns ) . ')(?![\p{L}\p{N}\p{M}])~iu';
}

function tfbz_newsroom_clean_article( array $article, array $brief ) {
	$outlets = tfbz_newsroom_outlet_pattern( $brief );
	$attribution = '/\b(?:according to|as (?:first )?reported by|as per (?:a |the )?report|per (?:a |the )?report)\b/iu';
	$url = '~(?:https?://|www\.|news\.google\.)[^\s<>"“”]+~iu';
	$clean = static function ( string $input ) use ( $outlets, $attribution, $url ): string {
		$text = tfbz_editorial_evidence_text( $input );
		$text = preg_replace( $url, '', $text ) ?? '';
		$sentences = preg_split( '/(?<=[.!?।])\s+/u', $text ) ?: array();
		$kept = array();
		foreach ( $sentences as $sentence ) {
			$sentence = preg_replace( '/^\s*(?:according to|as (?:first )?reported by|as per)\s+[^,;]{1,110}[,;]\s*/iu', '', trim( $sentence ) ) ?? '';
			if ( '' === $sentence || preg_match( $outlets, $sentence ) || preg_match( $attribution, $sentence ) ) {
				continue;
			}
			$kept[] = ucfirst( trim( $sentence ) );
		}
		return implode( ' ', $kept );
	};
	$dirty = static function ( string $input ) use ( $outlets, $attribution, $url ): bool {
		$text = tfbz_editorial_evidence_text( $input );
		return 1 === preg_match( $outlets, $text ) || 1 === preg_match( $attribution, $text ) || 1 === preg_match( $url, $text );
	};

	$body = preg_replace( '~</?a\b[^>]*>~i', '', $article['article_body_html'] );
	$body = preg_replace_callback( '~(<(p|li|h[2-4]|blockquote)\b[^>]*>)(.*?)(</\2>)~is', static function ( array $match ) use ( $dirty, $clean ): string {
		if ( ! $dirty( $match[3] ) ) {
			return $match[0];
		}
		$text = $clean( $match[3] );
		return $text ? $match[1] . esc_html( $text ) . $match[4] : '';
	}, $body ?? '' );
	if ( ! $body || $dirty( $body ) || '' === tfbz_editorial_evidence_text( $body ) ||
		$dirty( $article['headline'] ) || $dirty( $article['subheadline'] ) ) {
		return new WP_Error( 'editorial_source_in_copy' );
	}
	$article['article_body_html'] = $body;
	return $article;
}
