<?php

defined( 'ABSPATH' ) || exit;

function tfbz_home_fragment( string $html ): Dom\HTMLDocument {
	return Dom\HTMLDocument::createFromString(
		'<!doctype html><meta charset="utf-8"><body>' . $html,
		LIBXML_NOERROR | LIBXML_COMPACT
	);
}

function tfbz_home_fragment_html( Dom\HTMLDocument $document ): string {
	$html = '';
	foreach ( $document->body->childNodes as $node ) {
		$html .= $document->saveHtml( $node );
	}
	return $html;
}

function tfbz_home_movie( Dom\Element $card ): ?WP_Post {
	static $titles = array();
	$link = $card->querySelector( 'a[href^="/movies/"]' );
	$href = $link ? $link->getAttribute( 'href' ) : '';
	$slug = $card->getAttribute( 'data-movie-slug' );
	if ( ! $slug && preg_match( '~^/movies/([^/?#]+)/?(?:[?#].*)?$~', $href, $match ) ) {
		$slug = rawurldecode( $match[1] );
	}
	if ( $slug ) {
		$post = get_page_by_path( $slug, OBJECT, 'tfbz_movie' );
		if ( $post && 'publish' === $post->post_status ) {
			return $post;
		}
	}
	$caption = $card->querySelector( '.dh-cap, .dh-h, .dh-h2' );
	if ( ! $caption ) {
		return null;
	}
	$title = trim( $caption->firstChild?->textContent ?? '' );
	if ( '' === $title ) {
		return null;
	}
	if ( ! array_key_exists( $title, $titles ) ) {
		$matches = get_posts( array(
			'post_type' => 'tfbz_movie', 'post_status' => 'publish', 'title' => $title, 'numberposts' => 2,
		) );
		$date = $card->getAttribute( 'data-release' ) ?: ( $card->getAttribute( 'data-watch-date' ) ?? '' );
		if ( ! $matches && preg_match( '/^\d{4}/', $date, $year ) ) {
			$matches = get_posts( array(
				'post_type' => 'tfbz_movie', 'post_status' => 'publish', 'title' => "$title ({$year[0]})", 'numberposts' => 2,
			) );
		}
		$titles[ $title ] = 1 === count( $matches ) ? $matches[0] : null;
	}
	return $titles[ $title ];
}

function tfbz_home_set_glow( Dom\Element $element, int $id, array $image ): void {
	$rgb = tfbz_home_glow( $id, $image );
	$element->setAttribute( 'data-tfbz-lit', $rgb ? 'server' : 'client' );
	if ( $rgb ) {
		$style = rtrim( $element->getAttribute( 'style' ) ?? '', ';' );
		$element->setAttribute( 'style', ( $style ? $style . ';' : '' ) . '--card-glow: ' . $rgb );
	}
}

function tfbz_home_build_image( Dom\HTMLDocument $document, array $image, bool $priority = false ): Dom\Element {
	$element = $document->createElement( 'img' );
	$element->setAttribute( 'src', $image['url'] );
	$element->setAttribute( 'alt', '' );
	$element->setAttribute( 'width', (string) $image['width'] );
	$element->setAttribute( 'height', (string) $image['height'] );
	$element->setAttribute( 'decoding', 'async' );
	$element->setAttribute( 'loading', $priority ? 'eager' : 'lazy' );
	$element->setAttribute( 'data-poster-fallback', 'server' );
	$element->setAttribute( 'data-tfbz-original', '' );
	if ( $priority ) {
		$element->setAttribute( 'fetchpriority', 'high' );
	}

	return $element;
}

function tfbz_home_depth_art( Dom\HTMLDocument $document, Dom\Element $frame, array $image, string $title, string $badge ): void {
	$clip = $document->createElement( 'span' );
	$clip->classList->add( 'tfbz-art-clip' );
	$poster = tfbz_home_build_image( $document, $image );
	if ( tfbz_home_separate_shelves() && ( $candidates = tfbz_home_poster_candidates( $image ) ) ) {
		$srcset = array();
		foreach ( $candidates as $width => $url ) {
			$srcset[] = "$url {$width}w";
		}
		$scale = max( 1, 1.5 * $image['width'] / $image['height'] );
		$poster->setAttribute( 'src', reset( $candidates ) );
		$poster->setAttribute( 'srcset', implode( ', ', $srcset ) );
		$poster->setAttribute( 'sizes', sprintf(
			'(max-width: 767px) calc((100vw - 72px) * %.5F), (max-width: 1199px) calc((100vw - 152px) * %.5F), (max-width: 1599px) calc((min(100vw, 1560px) - 224px) * %.5F), %.1Fpx',
			$scale / 2.14, $scale / 4.25, $scale / 5.35, $scale * 1284 / 6.1
		) );
		$poster->setAttribute( 'data-tfbz-fallback-src', $image['url'] );
	}
	$clip->append( $poster );
	$frame->replaceChildren( $clip );
	$frame->classList->remove( 'tfbz-listing-text-art' );
	$frame->classList->add( 'tfbz-depth-art' );
	$overlay = $document->createElement( 'span' );
	$overlay->classList->add( 'tfbz-art-overlay' );
	$overlay->setAttribute( 'aria-hidden', 'true' );
	if ( $badge ) {
		$pill = $document->createElement( 'span' );
		$pill->classList->add( 'tfbz-art-pill' );
		$pill->textContent = $badge;
		$overlay->append( $pill );
	}
	if ( $image['backdrop'] ) {
		$caption = $document->createElement( 'span' );
		$caption->classList->add( 'tfbz-art-title' );
		$caption->textContent = $title;
		$overlay->append( $caption );
	}
	$glass = $document->createElement( 'span' );
	$glass->classList->add( 'tfbz-art-glass' );
	$glass->setAttribute( 'aria-hidden', 'true' );
	$frame->append( $overlay, $glass );
}

function tfbz_home_render_card( Dom\HTMLDocument $document, Dom\Element $card ): void {
	$frame = $card->querySelector( '.dh-f' );
	if ( ! $frame ) {
		$card->remove();
		return;
	}
	$post = tfbz_home_movie( $card );
	$id = $post->ID ?? 0;
	$old = $frame->querySelector( 'img' );
	$label = strtolower( $frame->querySelector( '.dh-art-label' )?->textContent ?? '' );
	$asset = str_contains( $label, 'cast photo' ) ? '' : ( $old?->getAttribute( 'src' ) ?? '' );
	$image = tfbz_home_select_image( $id, $asset );
	if ( ! $image ) {
		$card->remove();
		return;
	}
	$caption = $card->querySelector( '.dh-cap' );
	$title = trim( $caption?->firstChild?->textContent ?? $post->post_title ?? '' );
	$badge = $caption?->querySelector( 'small' ) ? '' : trim( $frame->querySelector( '.dh-tag' )?->textContent ?? '' );
	$card->classList->add( 'tfbz-poster-card' );
	if ( $post ) {
		$card->setAttribute( 'data-tfbz-movie', $post->post_name );
	}
	if ( 'a' === $frame->localName && ! $frame->hasAttribute( 'aria-label' ) ) {
		$frame->setAttribute( 'aria-label', $title );
	}
	tfbz_home_set_glow( $card, $id, $image );
	tfbz_home_depth_art( $document, $frame, $image, $title, $badge );
}

function tfbz_home_render_hero( Dom\HTMLDocument $document ): void {
	$carousel = $document->querySelector( '.dh-carw' );
	if ( ! $carousel ) {
		return;
	}
	$dots = iterator_to_array( $document->querySelectorAll( '.dh-dots button' ) );
	$index = 0;
	foreach ( $carousel->querySelectorAll( '.dh-hero' ) as $position => $slide ) {
		$frame = $slide->querySelector( '.dh-imax-art' );
		$existing = $frame?->querySelector( 'img' )?->getAttribute( 'src' ) ?? '';
		$id = tfbz_home_movie( $slide )->ID ?? 0;
		$portrait = tfbz_home_select_image( $id, $existing, 'medium_large' );
		$backdrop = $slide->getAttribute( 'data-backdrop-url' ) ?: $existing;
		$wide = tfbz_home_select_image( $id, $backdrop, 'large', true );
		if ( ! $frame || ! ( $portrait || $wide ) ) {
			$slide->remove();
			if ( isset( $dots[ $position ] ) ) {
				$dots[ $position ]->remove();
			}
			continue;
		}
		$image = $portrait ?? $wide;
		if ( ! $wide && ! $image['backdrop'] ) {
			$slide->setAttribute( 'data-tfbz-hero-portrait', '' );
		}
		tfbz_home_set_glow( $slide, $id, $image );
		$picture = $document->createElement( 'picture' );
		$picture->classList->add( 'tfbz-hero-picture' );
		if ( $wide && $wide['url'] !== $image['url'] ) {
			$source = $document->createElement( 'source' );
			$source->setAttribute( 'media', '(min-width: 768px)' );
			$source->setAttribute( 'srcset', $wide['url'] );
			$picture->append( $source );
		}
		$element = tfbz_home_build_image( $document, $image, 0 === $index );
		if ( 0 === $index && tfbz_home_separate_shelves() ) {
			$preload = array( 'href' => $image['url'], 'as' => 'image', 'fetchpriority' => 'high' );
			add_filter( 'wp_preload_resources', static function ( array $resources ) use ( $preload, $wide ): array {
				if ( $wide && $wide['url'] !== $preload['href'] ) {
					$resources[] = array_merge( $preload, array( 'href' => $wide['url'], 'media' => '(min-width: 768px)' ) );
					$preload['media'] = '(width < 768px)';
				}
				$resources[] = $preload;
				return $resources;
			} );
		}
		$picture->append( $element );
		$frame->removeAttribute( 'style' );
		$frame->replaceChildren( $picture );
		if ( isset( $dots[ $position ] ) ) {
			$dots[ $position ]->removeAttribute( 'aria-current' );
			if ( 0 === $index ) {
				$dots[ $position ]->setAttribute( 'aria-current', 'true' );
			}
		}
		++$index;
	}
	if ( 0 === $index ) {
		$carousel->remove();
		$document->querySelector( '.dh-carousel-tools' )?->remove();
	} elseif ( 1 === $index ) {
		$carousel->classList->add( 'tfbz-single-slide' );
	}
}

function tfbz_home_render_html( string $html ): string {
	if ( ! tfbz_home_is_front() ) {
		return $html;
	}
	// The existing presentation script mirrors dates and ratings into another element.
	$html = str_replace(
		'const value = score || dateText;',
		"const value = card.hasAttribute('data-tfbz-lit') ? '' : (score || dateText);",
		$html
	);
	// Keep failed slides out of autoplay and button navigation.
	$html = str_replace(
		'const next = (index + slides.length) % slides.length;',
		"let next = (index + slides.length) % slides.length;\n" .
		"    if (slides.every(slide => slide.hasAttribute('data-tfbz-art-failed'))) return;\n" .
		"    while (slides[next].hasAttribute('data-tfbz-art-failed')) {\n" .
		"      next = (next + (index < current ? -1 : 1) + slides.length) % slides.length;\n" .
		"    }",
		$html
	);
	if ( tfbz_home_separate_shelves() ) {
		// The authored scripts still handle controls, but the template owns order and labels.
		$html = str_replace(
			"for (const card of home.querySelectorAll('.dh-collection-card')) {",
			"for (const card of home.querySelectorAll('.dh-collection-card')) {\n      if (home.hasAttribute('data-tfbz-refined')) continue;",
			$html
		);
		$html = str_replace(
			"home.querySelectorAll('.tfbz-shelf-actions a')",
			"home.querySelectorAll('.tfbz-shelf-actions a:not(.tfbz-section-link)')",
			$html
		);
		// Leave the validated poster as the only image on cinema cards.
		$html = str_replace(
			"  if (artwork?.isConnected && card.parentElement.classList.contains('tfbz-release-grid') &&",
			"  if (!root.hasAttribute('data-tfbz-refined') && artwork?.isConnected && card.parentElement.classList.contains('tfbz-release-grid') &&",
			$html
		);
		$html = str_replace(
			'  if(artwork&&!artwork.dataset.posterFallback){',
			"  if(artwork&&!artwork.dataset.posterFallback&&!(root.hasAttribute('data-tfbz-refined')&&card.parentElement.classList.contains('tfbz-release-grid'))){",
			$html
		);
		$html = str_replace(
			array( 'function addWatchlistButton(card, entry) {', "'Check showtimes ↗'" ),
			array(
				"function addWatchlistButton(card, entry) {\n  if (root.hasAttribute('data-tfbz-refined') && card.closest('.tfbz-release-grid')) return;",
				"'Check showtimes ›'",
			),
			$html
		);
		if ( str_contains( $html, 'id="tfbz-homepage-polish-js"' ) ) {
			$html = str_replace(
				array(
					'    header.append(subtitle);',
					'    header.after(filters);',
					"    subtitle.textContent = 'Currently playing · Latest releases first';",
				),
				array(
					"    if (!home.hasAttribute('data-tfbz-refined')) header.append(subtitle);",
					"    (cinema.querySelector('.tfbz-cinema-toolbar') || header).after(filters);",
					"    if (!home.hasAttribute('data-tfbz-refined')) subtitle.textContent = 'Currently playing · Latest releases first';",
				),
				$html
			);
			$html = str_replace(
				array( 'if (collections) {', 'if (collections && collectionShelf && years && stars) {', '} else if (stars || collections) {', '} else home.append(stories);' ),
				array( 'if (!home.hasAttribute("data-tfbz-refined") && collections) {',
					'if (!home.hasAttribute("data-tfbz-refined") && collections && collectionShelf && years && stars) {',
					'} else if (!home.hasAttribute("data-tfbz-refined") && (stars || collections)) {',
					'} else if (!home.hasAttribute("data-tfbz-refined")) home.append(stories);' ),
				$html
			);

			$html = str_replace(
				"else {const label=document.createElement('span');label.className='dh-f tfbz-listing-text-art';label.textContent=show.querySelector('h3').textContent;art.append(label);}",
				'else { continue; }',
				$html
			);
			$html = str_replace(
				'          if (show.dataset.cinemaTrailer) {',
				"          if (!home.hasAttribute('data-tfbz-refined') && show.dataset.cinemaTrailer) {",
				$html
			);
			$recent = <<<'JS'
      if (!result.length) {
        const today = Date.parse(key);
        const since = today - 29 * 86400000;
        for (const card of existing) {
          const released = releaseDate(card);
          if (released < since || released > today || !card.querySelector('img[src]')) continue;
          if (card.hasAttribute('data-tfbz-art-failed')) continue;
          card.hidden = false;
          result.push(card);
        }
      }
JS;
			$html = str_replace( '      releases.replaceChildren(...result);', $recent . "\n      releases.replaceChildren(...result);", $html );
		}
		if ( str_contains( $html, 'id="tfbz-home-ux-review-js"' ) ) {
			$html = str_replace(
				array( "if(cinema&&cinemaRow){", 'function providerLabel(a){', "    hint('dh-s2','Landmark blockbusters and modern favourites');" ),
				array( "if(cinema&&cinemaRow&&!cinema.closest('section').querySelector('.tfbz-city-control')){",
					"function providerLabel(a){if(a.classList.contains('tfbz-home-platform'))return;", '' ),
				$html
			);
		}
		if ( str_contains( $html, 'id="dh-v9-js"' ) ) {
			$html = str_replace(
				array( "if(acts.querySelector('.dh-hwl'))return;", "var b=document.createElement('button');b.type='button';b.className='dh-hwl';" ),
				array( "if(acts.querySelector('.dh-hwl[data-tfbz-bound]'))return;",
					"var b=acts.querySelector('.dh-hwl')||document.createElement('button');b.type='button';b.className='dh-hwl';b.dataset.tfbzBound='';" ),
				$html
			);
		}
		$html = str_replace(
			'if (nativeHeader) nativeHeader.before(header);',
			"if (nativeHeader && !header.closest('.tfbz-home-primary')) nativeHeader.before(header);",
			$html
		);
		if ( str_contains( $html, 'id="tfbz-home-hero-backdrops"' ) ) {
			$html = preg_replace( '~<script id="tfbz-home-hero-backdrops">.*?</script>~s', '', $html ) ?? $html;
		}
	}
	if ( tfbz_home_separate_shelves() && str_contains( $html, 'id="tfbzdh-car"' ) ) {
		$from = strpos( $html, '  let slideAnimations = [];' );
		$to = strpos( $html, '  function markSlide()', $from ?: 0 );
		if ( false !== $from && false !== $to && $to > $from ) {
			$motion = <<<'JS'
  function go(index) {
    if (slides.every(slide => slide.hasAttribute('data-tfbz-art-failed'))) return;
    const direction = index < current ? -1 : 1;
    let next = (index + slides.length) % slides.length;
    while (slides[next].hasAttribute('data-tfbz-art-failed')) {
      next = (next + direction + slides.length) % slides.length;
    }
    if (next === current) return;
    if (slides[current].contains(document.activeElement)) track.focus({ preventScroll: true });
    const rail = track.getBoundingClientRect();
    const slide = slides[next].getBoundingClientRect();
    const left = track.scrollLeft + slide.left + slide.width / 2 - rail.left - rail.width / 2;
    track.scrollTo({ left, behavior: reducedMotion.matches ? 'instant' : 'smooth' });
  }

JS;
			$html = substr( $html, 0, $from ) . $motion . substr( $html, $to );
		}
		$html = str_replace( 'if (document.hidden || touching || hero.querySelector', 'if (document.hidden || touching || hero.getBoundingClientRect().bottom < 0 || hero.querySelector', $html );
	}

	if ( str_contains( $html, 'id="dh-v3-js"' ) ) {
		$start = strpos( $html, "if(panels.length===3&&mywl){" );
		$end = strpos( $html, '/* 4. Compact critic meter' );
		if ( false !== $start && false !== $end && $end > $start ) {
			$bindings = <<<'JS'
if (panels.length === 3 && mywl && (tabsWrap = $('#dh-tabs', root))) {
  panels.push(mywl);
  chipsEl = $('.dh-chips', tabsWrap);
  sortSel = $('select', chipsEl);
  platRow = $('.dh-plat', tabsWrap);
  countEl = $('.dh-count', tabsWrap);
  sortSel.addEventListener('change', () => { sortActive(); applyFilters(); });
  const tabs = $$('[role=tab]', tabsWrap);
  tabs.forEach((tab, index) => {
    tab.addEventListener('click', () => select(index));
    tab.addEventListener('keydown', event => {
      const delta = event.key === 'ArrowRight' ? 1 : event.key === 'ArrowLeft' ? -1 : 0;
      if (!delta && event.key !== 'Home' && event.key !== 'End') return;
      event.preventDefault();
      const next = event.key === 'Home' ? 0 : event.key === 'End' ? 3 : (index + delta + 4) % 4;
      select(next);
      tabs[next].focus();
    });
  });
  $$('[data-dh-tab]', mega || document).forEach(link => link.addEventListener('click', () => select(Number(link.dataset.dhTab))));
  buildPlat();
}
JS;
			$html = substr( $html, 0, $start ) . $bindings . "\n" . substr( $html, $end );
		}
		if ( tfbz_home_separate_shelves() ) {
			$start = strpos( $html, 'if (cinemaShelf && ottShelf && upcomingShelf) {' );
			$end = strpos( $html, '/* 4. Compact critic meter', $start ?: 0 );
			if ( false !== $start && false !== $end ) {
				$html = substr( $html, 0, $start ) . substr( $html, $end );
			}
		}
		$start = strpos( $html, "var img=first&&first.querySelector('img'),posterImg=null;" );
		$end = strpos( $html, "$$('.dh-row.po a.dh-t',root)" );
		if ( false !== $start && false !== $end && $end > $start ) {
			$html = substr( $html, 0, $start ) . "});\n" . substr( $html, $end );
		}
		$html = str_replace(
			array( 'root.insertBefore(mega,root.firstElementChild);', 'if(years&&stars){years.after(stars)}' ),
			'',
			$html
		);
	}
	if ( ! str_contains( $html, '<div id="tfbzdh">' ) ) {
		return $html;
	}
	// Parse the card markup only. The existing inline styles and carousel script keep their place.
	$start = strpos( $html, '<div id="tfbzdh">' );
	$end = strpos( $html, '<script id="tfbzdh-car">', $start );
	if ( false === $end ) {
		return $html;
	}
	$document = tfbz_home_fragment( substr( $html, $start, $end - $start ) );
	$root = $document->getElementById( 'tfbzdh' );
	if ( ! $root ) {
		return $html;
	}
	$root->classList->add( 'tfbz-home-upgrade' );
	// Prime the cache for the first visible artwork ahead of the shelves.
	tfbz_home_render_hero( $document );
	if ( ! tfbz_home_separate_shelves() ) {
		$search = $document->createElement( 'form' );
		$search->setAttribute( 'id', 'dh-msearch' );
		$search->setAttribute( 'role', 'search' );
		$search->setAttribute( 'action', home_url( '/' ) );
		$input = $document->createElement( 'input' );
		$input->setAttribute( 'type', 'search' );
		$input->setAttribute( 'name', 's' );
		$input->setAttribute( 'placeholder', 'Search Telugu films, stars, news' );
		$input->setAttribute( 'aria-label', 'Search TFIBuzzZone' );
		$search->append( $input );
		$anchor = $root->querySelector( '.dh-carousel-tools' );
		if ( $anchor ) {
			$anchor->after( $search );
		} else {
			$root->prepend( $search );
		}
	}
	foreach ( $root->querySelectorAll( '.dh-row' ) as $shelf ) {
		$shelf->classList->add( 'tfbz-poster-shelf' );
		foreach ( iterator_to_array( $shelf->childNodes ) as $card ) {
			if ( $card instanceof Dom\Element ) {
				tfbz_home_render_card( $document, $card );
			}
		}
	}
	foreach ( $root->querySelectorAll( '.dh-n, .dh-pscore' ) as $rank ) {
		$rank->remove();
	}
	foreach ( $root->querySelectorAll( '.dh-brands > a' ) as $collection ) {
		$art = $collection->querySelector( 'img[src]' );
		$image = tfbz_home_image( $art?->getAttribute( 'src' ) ?? '', 'medium_large' );
		if ( ! $image ) {
			$collection->remove();
			continue;
		}
		if ( tfbz_home_separate_shelves() ) {
			$art->setAttribute( 'src', $image['url'] );
			$art->setAttribute( 'data-tfbz-original', '' );
			$art->removeAttribute( 'srcset' );
		}
	}
	return substr( $html, 0, $start ) . tfbz_home_fragment_html( $document ) . substr( $html, $end );
}

function tfbz_home_render_stories( string $html, array $block ): string {
	if ( ! tfbz_home_is_front() || 73 !== ( $block['attrs']['queryId'] ?? 0 ) || ! str_contains( $html, 'wp-block-post-template' ) ) {
		return $html;
	}
	$document = tfbz_home_fragment( $html );
	$grid = $document->querySelector( '.wp-block-post-template' );
	if ( ! $grid ) {
		return $html;
	}
	$grid->classList->add( 'tfbz-home-stories' );
	$grid->setAttribute( 'id', 'tfbz-home-story-grid' );
	foreach ( iterator_to_array( $grid->childNodes ) as $card ) {
		if ( ! $card instanceof Dom\Element ) {
			continue;
		}
		preg_match( '~(?:^|\s)post-(\d+)(?:\s|$)~', $card->getAttribute( 'class' ) ?? '', $match );
		$id = (int) ( $match[1] ?? 0 );
		$figure = $card->querySelector( '.wp-block-post-featured-image' );
		$image = $id ? tfbz_home_select_image( $id, $figure?->querySelector( 'img' )?->getAttribute( 'src' ) ?? '' ) : null;
		if ( ! $image ) {
			$card->remove();
			continue;
		}
		$link = $card->querySelector( '.wp-block-post-title a' );
		$existing_figure = (bool) $figure;
		$figure ??= $document->createElement( 'figure' );
		$figure->classList->add( 'wp-block-post-featured-image', 'tfbz-story-art' );
		$art = tfbz_home_build_image( $document, $image );
		if ( $link ) {
			$anchor = $document->createElement( 'a' );
			$anchor->setAttribute( 'href', $link->getAttribute( 'href' ) );
			$anchor->setAttribute( 'aria-label', $link->textContent );
			$anchor->append( $art );
			$art = $anchor;
		}
		$figure->replaceChildren( $art );
		if ( $image['backdrop'] && ! $existing_figure ) {
			$figure->classList->add( 'tfbz-story-backdrop' );
		}
		$card->prepend( $figure );
		tfbz_home_set_glow( $card, $id, $image );
	}
	return $grid->firstElementChild ? tfbz_home_fragment_html( $document ) : '';
}
