<?php

defined( 'ABSPATH' ) || exit;

/**
 * Compose the current homepage from its existing, already-rendered content.
 */
function tfbz_home_refine_sections( Dom\HTMLDocument $document, Dom\Element $root, array $watch_sections, ?Dom\Element $stars, ?Dom\Element $watchlist ): void {
	$root->setAttribute( 'data-tfbz-refined', '' );
	$views = array(
		'ott' => array( $watch_sections[1], 'dh-s1-ott', 'OTT', '/streaming-now/', 'Browse All OTT' ),
		'upcoming' => array( $watch_sections[2], 'dh-s3', 'Upcoming', '/coming-soon/', 'Browse All Upcoming' ),
		'cinemas' => array( $watch_sections[0], 'dh-s1', 'In cinemas', '/in-cinemas/', 'Browse All In Cinemas' ),
		'critics' => array( $root->querySelector( '#dh-picks' ), 'dh-spk', 'Critic Ratings', '/reviews/', 'See All Ratings' ),
		'essential' => array( $root->querySelector( 'section[aria-labelledby="dh-s2"]' ), 'dh-s2', 'Telugu Cinema', '/movies/', 'Browse All Movies' ),
		'collections' => array( $root->querySelector( '#dh-colh' ), 'dh-collection-title', 'Collections', '/movies/', 'See All Movies' ),
		'years' => array( $root->querySelector( '.dh-years' ), 'dh-sy', 'Browse by Year', '/movies/', 'Browse All Movies' ),
		'stars' => array( $stars, 'dh-sst', 'Telugu Stars', '/people/', 'See All People' ),
		'stories' => array( $document->getElementById( 'tfbz-latest-stories' ), 'tfbz-stories-heading', 'Latest Stories', '/blog/', 'See All Stories' ),
	);
	$hero = $root->querySelector( '.dh-carw' );
	if ( $hero ) {
		$hero->setAttribute( 'data-tfbz-section', 'hero' );
		tfbz_home_refine_hero( $document, $hero );
	}
	$anchor = $root->querySelector( '.dh-carousel-tools' ) ?? $root->firstElementChild;
	foreach ( $views as $name => [ $section, $heading_id, $label, $url, $action ] ) {
		if ( ! $section ) {
			continue;
		}
		if ( 'collections' === $name && ( $rail = $root->querySelector( '.dh-brands' ) ) ) {
			$group = $document->createElement( 'section' );
			$group->append( $section, $rail );
			$section = $group;
		}
		$section->setAttribute( 'data-tfbz-section', $name );
		$section->setAttribute( 'aria-labelledby', $heading_id );
		foreach ( $section->querySelectorAll( '.tfbz-poster-shelf .dh-cap' ) as $caption ) {
			if ( $caption->querySelector( '.dh-card-title' ) ) {
				continue;
			}
			$title = $document->createElement( 'span' );
			$title->classList->add( 'dh-card-title' );
			foreach ( iterator_to_array( $caption->childNodes ) as $node ) {
				if ( $node instanceof Dom\Text ) {
					$title->append( $node );
				}
			}
			if ( trim( $title->textContent ) !== '' ) {
				tfbz_home_refine_title_words( $document, $title );
				$caption->prepend( $title );
				$caption->setAttribute( 'data-standard-title', '1' );
			}
		}
		foreach ( $section->querySelectorAll( '.tfbz-poster-shelf .dh-pt' ) as $title ) {
			tfbz_home_refine_title_words( $document, $title );
		}
		$anchor->after( $section );
		$anchor = $section;
		$heading = $section->querySelector( '#' . $heading_id ) ?? $section->querySelector( 'h2' );
		if ( ! $heading ) {
			continue;
		}
		$heading->setAttribute( 'id', $heading_id );
		$heading->textContent = $label;
		$header = $heading->parentElement;
		if ( $section === $header ) {
			$header = $document->createElement( 'div' );
			$heading->before( $header );
			$header->append( $heading );
		}
		$header->classList->add( 'tfbz-section-heading' );
		if ( $rail = $section->querySelector( '.tfbz-poster-shelf' ) ) {
			$empty = $document->createElement( 'p' );
			$empty->classList->add( 'tfbz-rail-empty' );
			$empty->textContent = 'No titles to show right now.';
			$rail->after( $empty );
		}
		$link = $header->querySelector( 'a[href]' ) ?? $document->createElement( 'a' );
		if ( ! $link->hasAttribute( 'href' ) ) {
			$link->setAttribute( 'href', home_url( $url ) );
			$header->append( $link );
		}
		$link->classList->add( 'tfbz-section-link' );
		$link->setAttribute( 'aria-label', $action );
		$link->textContent = 'Browse All →';
		if ( 'ott' === $name ) {
			$context = $section->querySelector( '.dh-watchnote' ) ?? $document->createElement( 'p' );
			$context->setAttribute( 'id', 'tfbz-ott-context' );
			$context->classList->add( 'screen-reader-text' );
			$context->textContent = 'India · Last 30 Days';
			$header->after( $context );
			$section->setAttribute( 'aria-describedby', 'tfbz-ott-context' );
			tfbz_home_refine_providers( $document, $section );
		}
		if ( 'cinemas' === $name ) {
			$toolbar = $document->createElement( 'div' );
			$toolbar->classList->add( 'tfbz-cinema-toolbar' );
			$header->after( $toolbar );
			tfbz_home_city_control( $document, $toolbar );
			foreach ( $section->querySelectorAll( '.tfbz-release-grid :is(.dh-trailer-play, .dh-wl)' ) as $action ) {
				$action->remove();
			}
		}
		if ( 'stars' === $name ) {
			foreach ( $section->querySelectorAll( '.dh-star:not(:has(img[src]))' ) as $star ) {
				$star->remove();
			}
		}
	}
	tfbz_home_preload_first_shelf( $root );
	if ( $watchlist ) {
		$root->append( $watchlist );
	}
}

function tfbz_home_preload_first_shelf( Dom\Element $root ): void {
	$first = $root->querySelector( '[data-tfbz-section] .tfbz-poster-shelf .tfbz-art-clip img' );
	$rail = $first?->closest( '.tfbz-poster-shelf' );
	if ( ! $rail ) {
		return;
	}
	$preloads = array();
	foreach ( $rail->querySelectorAll( '.tfbz-art-clip img' ) as $index => $image ) {
		if ( $index >= 7 ) {
			break;
		}
		$image->setAttribute( 'data-tfbz-first-shelf', '' );
		$preload = array( 'href' => $image->getAttribute( 'src' ), 'as' => 'image', 'fetchpriority' => 'high' );
		if ( $image->hasAttribute( 'srcset' ) ) {
			$preload['imagesrcset'] = $image->getAttribute( 'srcset' );
			$preload['imagesizes'] = $image->getAttribute( 'sizes' );
		}
		if ( $index < 3 ) {
			$image->setAttribute( 'loading', 'eager' );
			$image->setAttribute( 'fetchpriority', 'high' );
		} else {
			$preload['media'] = '(min-width: ' . ( $index < 5 ? 768 : ( 5 === $index ? 1200 : 1600 ) ) . 'px)';
		}
		$preloads[] = $preload;
	}
	add_filter( 'wp_preload_resources', static fn( array $resources ): array => array_merge( $resources, $preloads ) );
}

function tfbz_home_refine_title_words( Dom\HTMLDocument $document, Dom\Element $title ): void {
	$words = preg_split( '/(\s+)/u', trim( $title->textContent ), -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY );
	if ( ! $words ) {
		return;
	}
	$title->replaceChildren();
	foreach ( $words as $word ) {
		if ( trim( $word ) === '' ) {
			$title->append( $document->createTextNode( ' ' ) );
			continue;
		}
		$span = $document->createElement( 'span' );
		$span->classList->add( 'tfbz-title-word' );
		$span->textContent = $word;
		$title->append( $span );
	}
}

function tfbz_home_refine_hero( Dom\HTMLDocument $document, Dom\Element $hero ): void {
	foreach ( $hero->querySelectorAll( '.dh-hero' ) as $slide ) {
		$actions = $slide->querySelector( '.dh-acts' );
		if ( ! $actions ) {
			continue;
		}
		$primary = $actions->querySelector( 'a.dh-b:not(.dh-b2)' );
		$trailer = $actions->querySelector( 'a[data-dh-video]' );
		if ( $primary ) {
			$primary->textContent = 'View movie';
		}
		if ( $trailer ) {
			$trailer->textContent = 'Trailer';
		}
		foreach ( $actions->querySelectorAll( 'a' ) as $action ) {
			if ( $action !== $primary && $action !== $trailer ) {
				$action->remove();
			}
		}
		$save = $document->createElement( 'button' );
		$save->setAttribute( 'type', 'button' );
		$save->setAttribute( 'class', 'dh-hwl' );
		$save->setAttribute( 'aria-pressed', 'false' );
		$save->textContent = 'Save';
		$actions->append( $save );
		$meta = $slide->querySelector( '.dh-k' );
		if ( $meta ) {
			if ( preg_match( '~-(20\d\d)$~', $slide->getAttribute( 'data-movie-slug' ) ?? '', $year ) ) {
				$meta->textContent = preg_replace( '~^In the spotlight(?=\s*·)~', $year[1], trim( $meta->textContent ) );
			}
			$actions->before( $meta );
		}
	}
}

function tfbz_home_refine_providers( Dom\HTMLDocument $document, Dom\Element $section ): void {
	$names = array(
		'netflix.com' => array( 'Netflix', 'netflix' ), 'primevideo.com' => array( 'Prime Video', 'primevideo' ),
		'hotstar.com' => array( 'JioHotstar', 'hotstar' ), 'sunnxt.com' => array( 'Sun NXT', 'sunnxt' ),
		'etvwin.com' => array( 'ETV Win', 'etvwin' ), 'airtelxstream.in' => array( 'ETV Win via Airtel', 'etvwin' ),
		'zee5.com' => array( 'ZEE5', 'zee5' ), 'sonyliv.com' => array( 'SonyLIV', 'sonyliv' ), 'aha.video' => array( 'aha', 'aha' ),
		'mxplayer.in' => array( 'Amazon MX Player', '' ), 'amazon.in' => array( 'Amazon MX Player', '' ),
	);
	foreach ( $section->querySelectorAll( '.tfbz-ott-provider, a.dh-watchcta' ) as $link ) {
		$host = preg_replace( '~^www\.~', '', (string) wp_parse_url( $link->getAttribute( 'href' ), PHP_URL_HOST ) );
		[ $label, $icon ] = $names[ $host ] ?? array( 'Streaming provider', '' );
		$link->setAttribute( 'aria-label', $link->getAttribute( 'aria-label' ) ?: $label );
		$link->removeAttribute( 'title' );
		$link->setAttribute( 'class', 'tfbz-ott-provider tfbz-home-platform' );
		$mark = $document->createElement( 'span' );
		$mark->setAttribute( 'aria-hidden', 'true' );
		$mark->classList->add( 'tfbz-provider-icon' );
		if ( $icon ) {
			$mark->classList->add( 'tfbz-provider-icon-' . $icon );
		}
		$link->replaceChildren( $mark );
	}
}

function tfbz_home_city_control( Dom\HTMLDocument $document, Dom\Element $toolbar ): void {
	$control = tfbz_home_fragment( '<label class="tfbz-city-control"><span class="screen-reader-text">Cinema city</span>
		<select aria-label="Cinema city"><option value="hyderabad">Hyderabad</option>
		<option value="bengaluru">Bengaluru</option><option value="chennai">Chennai</option>
		<option value="vijayawada">Vijayawada</option></select></label>' );
	$toolbar->append( $document->importNode( $control->body->firstElementChild, true ) );
}
