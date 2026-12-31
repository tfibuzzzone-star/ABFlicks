<?php

defined( 'ABSPATH' ) || exit;

function tfbz_home_place_sections( string $html ): string {
	if ( ! tfbz_home_is_front() || ! str_contains( $html, 'tfbz-home-upgrade' ) ) {
		return $html;
	}
	$document = tfbz_home_fragment( $html );
	$root = $document->getElementById( 'tfbzdh' );
	$search = $root?->querySelector( '#dh-msearch' );
	$nav = $document->getElementById( 'dh-mega' );
	$stars = $document->getElementById( 'dh-stars' );
	$watchlist = $document->getElementById( 'dh-mywl' );
	foreach ( $stars?->querySelectorAll( 'img[src]' ) ?? array() as $portrait ) {
		$src = $portrait->getAttribute( 'src' );
		if ( preg_match( '~^https://i[0-3]\.wp\.com/~', $src ) &&
			( $asset = tfbz_home_image( $src, 'medium' ) ) ) {
			$portrait->setAttribute( 'src', $asset['url'] );
			$portrait->removeAttribute( 'srcset' );
			$portrait->setAttribute( 'data-tfbz-original', '' );
		}
	}
	$sections = array();
	foreach ( array( 'dh-s1', 'dh-s1-ott', 'dh-s3' ) as $id ) {
		$sections[] = $root?->querySelector( 'section[aria-labelledby="' . $id . '"]' );
	}
	if ( tfbz_home_separate_shelves() ) {
		$premium = $document->getElementById( 'tfbz-premium-nav' );
		if ( ! $premium || in_array( null, $sections, true ) ) {
			return $html;
		}
		// Keep the dedicated production navigation sticky over the full-bleed hero.
		$stage = $document->createElement( 'div' );
		$stage->classList->add( 'tfbz-home-primary' );
		$premium->removeAttribute( 'hidden' );
		$premium->before( $stage );
		$stage->append( $premium, $root );
		$anchor = $root->querySelector( '.dh-carousel-tools' ) ?? $root->firstElementChild;
		tfbz_home_render_critics( $document, $root, $anchor );
		tfbz_home_refine_sections( $document, $root, $sections, $stars, $watchlist );
	} else {
		if ( ! $search || ! $nav || ! $watchlist || in_array( null, $sections, true ) ) {
			return $html;
		}

		$search->before( $nav );
		$tabs = $document->importNode( tfbz_home_fragment( tfbz_home_watch_tabs() )->body->firstElementChild, true );
		$search->after( $tabs );
		$sections[] = $watchlist;
		$anchor = $tabs;
		foreach ( $sections as $index => $section ) {
			$id = $section->getAttribute( 'id' ) ?: 'dh-panel-' . $index;
			$section->setAttribute( 'id', $id );
			$section->setAttribute( 'role', 'tabpanel' );
			$section->setAttribute( 'aria-labelledby', 'dh-tab-' . $index );
			$section->classList->add( 'dh-tabbed' );
			if ( $index ) {
				$section->setAttribute( 'hidden', '' );
			}
			$anchor->after( $section );
			$anchor = $section;
		}
		$root->querySelector( '.dh-years' )?->after( $stars ?? '' );
		tfbz_home_render_critics( $document, $root, $anchor );
	}
	tfbz_home_collect_styles( $document );
	return tfbz_home_fragment_html( $document );
}

function tfbz_home_collect_styles( Dom\HTMLDocument $document ): void {
	if ( did_action( 'wp_head' ) ) {
		return;
	}
	$styles = array();
	foreach ( $document->querySelectorAll( 'style' ) as $style ) {
		$styles[] = $style->textContent;
		$style->remove();
	}
	if ( $styles ) {
		wp_add_inline_style( 'tfbz-home-legacy', implode( "\n", $styles ) );
	}
}

function tfbz_home_render_header( string $html, array $block ): string {
	if ( tfbz_home_is_front() && 'header' === ( $block['attrs']['slug'] ?? '' ) &&
		str_contains( $html, 'tfbz-site-header' ) && ! did_action( 'wp_head' ) ) {
		$document = tfbz_home_fragment( $html );
		tfbz_home_collect_styles( $document );
		return tfbz_home_fragment_html( $document );
	}
	return $html;
}

function tfbz_home_watch_tabs(): string {
	$tabs = array();
	foreach ( array( 'Cinemas', 'Streaming', 'Upcoming', 'My list' ) as $index => $label ) {
		$tabs[] = sprintf(
			'<button type="button" role="tab" id="dh-tab-%1$d" aria-controls="%2$s" aria-selected="%3$s" tabindex="%4$d">%5$s</button>',
			$index, 3 === $index ? 'dh-mywl' : 'dh-panel-' . $index, $index ? 'false' : 'true', $index ? -1 : 0, $label
		);
	}
	$genres = array();
	foreach ( array( 'Action', 'Drama', 'Comedy', 'Romance', 'Thriller', 'Fantasy', 'Crime', 'Sports' ) as $genre ) {
		$genres[] = '<a href="/movie-genre/' . strtolower( $genre ) . '/">' . $genre . '</a>';
	}
	return '<div id="dh-tabs"><div role="tablist" aria-label="What to watch">' . implode( '', $tabs ) . '</div>
		<a class="dh-browse-all" href="/in-cinemas/">Browse all in cinemas →</a>
		<div class="dh-chips"><select aria-label="Sort titles"><option value="date">Sort: Date</option><option value="az">Sort: A–Z</option></select>
		<details><summary>Genre</summary><div class="dh-gpanel">' . implode( '', $genres ) . '</div></details>
		<a class="dh-chip" href="#dh-sy">Year</a><a class="dh-chip" href="/movie-language/telugu/">Telugu</a>
		<a class="dh-chip" href="/coming-soon/">Release calendar</a></div>
		<div class="dh-plat" aria-label="Filter by service"></div><p class="dh-count" aria-live="polite" hidden></p></div>';
}

function tfbz_home_render_critics( Dom\HTMLDocument $document, Dom\Element $root, Dom\Element $anchor ): void {
	$scores = array();
	$cards = array();
	foreach ( $root->querySelectorAll( '[data-tfbz-movie]' ) as $card ) {
		$slug = $card->getAttribute( 'data-tfbz-movie' );
		$cards[ $slug ] ??= $card;
	}
	foreach ( $document->querySelectorAll( '#dh-score-srcs .dh-score-src' ) as $record ) {
		$slug = $record->getAttribute( 'data-slug' );
		if ( ! isset( $cards[ $slug ] ) ) {
			continue;
		}
		$meter = $record->querySelector( '.tfbz-meter-critic' );
		$number = trim( $meter?->querySelector( 'p strong' )?->textContent ?? '' );
		if ( ! preg_match( '~^(\d+(?:\.\d+)?)\s*/\s*(10|5)$~', $number, $score ) ) {
			continue;
		}
		$count = 0;
		foreach ( $meter->querySelectorAll( 'p' ) as $paragraph ) {
			if ( preg_match( '~^\s*(\d+)\s+verified reviews?~i', $paragraph->textContent, $reviews ) ) {
				$count = (int) $reviews[1];
				break;
			}
		}
		$value = (float) $score[1] / ( '10' === $score[2] ? 2 : 1 );
		if ( $count >= 5 && $value >= 0 && $value <= 5 ) {
			$scores[ $slug ] = array( 'count' => $count, 'value' => $value );
		}
	}
	foreach ( $root->querySelectorAll( '.dh-row' ) as $row ) {
		if ( tfbz_home_separate_shelves() &&
			$row->closest( '.tfbz-ott-shelf, .tfbz-upcoming-shelf, [aria-labelledby="dh-s2"]' ) ) {
			continue;
		}
		$show_legend = $row->classList->contains( 'po' ) && $row->firstElementChild;
		foreach ( $row->querySelectorAll( '[data-tfbz-movie]' ) as $card ) {
			if ( isset( $scores[ $card->getAttribute( 'data-tfbz-movie' ) ] ) ) {
				$show_legend = true;
				break;
			}
		}
		if ( $show_legend ) {
			$note = $document->createElement( 'p' );
			$note->classList->add( 'dh-rating-legend' );
			$note->textContent = 'Critic ratings · out of 5';
			$row->before( $note );
		}
	}
	if ( ! $scores ) {
		return;
	}
	uasort( $scores, static fn( array $a, array $b ): int => $b['value'] <=> $a['value'] );
	$fragment = tfbz_home_fragment( '<section id="dh-picks" class="dh-sec" aria-labelledby="dh-spk">
		<div class="dh-watchheading"><h2 id="dh-spk" class="dh-sh">Critic ratings</h2><a href="/reviews/">See all ratings →</a></div>
		<div class="dh-prow tfbz-poster-shelf" role="group" aria-label="Critic ratings"></div></section>' );
	$shelf = $document->importNode( $fragment->body->firstElementChild, true );
	$rail = $shelf->querySelector( '.dh-prow' );
	foreach ( $scores as $slug => $score ) {
		$card = $cards[ $slug ];
		$caption = $card->querySelector( '.dh-cap' );
		$title = trim( $caption?->firstChild?->textContent ?? '' );
		$number = number_format( $score['value'], 2, '.', '' );
		$badge = tfbz_home_fragment( '<span class="dh-rating-unified" data-critic-value="' . $number .
			'" aria-label="Critic rating ' . $number . ' out of 5, ' . $score['count'] . ' verified reviews">' .
			'<span class="tfbz-critic-rating-line">★ ' . $number . '/5 · ' .
			$score['count'] . ' critics</span></span>' );
		$link = $document->createElement( 'a' );
		$link->setAttribute( 'href', home_url( '/movies/' . rawurlencode( $slug ) . '/' ) );
		$link->setAttribute( 'class', 'dh-pick tfbz-poster-card' );
		$link->setAttribute( 'data-tfbz-lit', $card->getAttribute( 'data-tfbz-lit' ) );
		if ( $card->hasAttribute( 'style' ) ) {
			$link->setAttribute( 'style', $card->getAttribute( 'style' ) );
		}
		$art = $document->createElement( 'span' );
		$art->setAttribute( 'class', 'dh-pimg tfbz-depth-art' );
		foreach ( $card->querySelector( '.tfbz-depth-art' )->childNodes as $layer ) {
			$art->append( $layer->cloneNode( true ) );
		}
		$heading = $document->createElement( 'span' );
		$heading->setAttribute( 'class', 'dh-pt' );
		$heading->textContent = $title;
		$link->append( $art, $heading, $document->importNode( $badge->body->firstElementChild, true ) );
		$rail->append( $link );
	}
	$anchor->after( $shelf );
}
