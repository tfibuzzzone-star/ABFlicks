<?php
defined( 'ABSPATH' ) || exit;

function tfbz_newsroom_promo_kind( string $text ): string {
	$patterns = array(
		'event' => '/\b(?:pre[ -]?release event|pre[ -]?release(?![ -]+(?:teaser|trailer))|success meet|press meet|interview|launch event)\b/iu',
		'song' => '/\b(?:lyrical|lyric video|songs?|music video|jukebox)\b/iu',
		'glimpse' => '/\bglimpse\b/iu',
		'teaser' => '/\bteaser\b/iu',
		'trailer' => '/\btrailer\b/iu',
		'poster' => '/\b(?:first look|poster)\b/iu',
		'release-update' => '/\b(?:ott|release date|release)\b/iu',
		'update' => '/\b(?:promo|announcement|update)\b/iu',
	);
	foreach ( $patterns as $kind => $pattern ) {
		if ( preg_match( $pattern, $text ) ) {
			return $kind;
		}
	}
	return '';
}

function tfbz_newsroom_intent( string $kind ): string {
	return array(
		'teaser' => 'footage', 'trailer' => 'footage', 'glimpse' => 'footage',
		'song' => 'music', 'poster' => 'release', 'release' => 'release',
		'release-update' => 'release', 'event' => 'event',
	)[ $kind ] ?? 'update';
}

function tfbz_newsroom_kind_label( string $kind ): string {
	return array(
		'teaser' => 'teaser', 'trailer' => 'trailer', 'glimpse' => 'glimpse',
		'song' => 'music video', 'poster' => 'first-look reveal',
		'release' => 'theatrical release announcement', 'release-date' => 'theatrical release announcement',
		'release-update' => 'release update', 'event' => 'video from the event or interview',
	)[ $kind ] ?? 'new video';
}

function tfbz_newsroom_context( array $brief ): array {
	if ( ! function_exists( 'tfbz_catalog_tmdb_details' ) ) {
		return array();
	}
	$id = (int) ( $brief['tmdb_id'] ?? 0 );
	if ( ! $id && function_exists( 'tfbz_catalog_find' ) ) {
		$local = tfbz_catalog_find( $brief['media_type'], 0, $brief['title'], (int) ( $brief['year'] ?? 0 ) );
		$id = is_int( $local ) && $local > 0 ? (int) tfbz_catalog_value( $local, 'tmdb_id' ) : 0;
	}
	if ( ! $id ) {
		$match = tfbz_catalog_tmdb_find( $brief['media_type'], $brief['title'], (int) ( $brief['year'] ?? 0 ) );
		$id = is_int( $match ) ? $match : 0;
	}
	if ( $id < 1 ) {
		return array();
	}
	$detail = tfbz_catalog_tmdb_details( $brief['media_type'], $id );
	if ( ! is_array( $detail ) || 'te' !== ( $detail['original_language'] ?? '' ) ) {
		return array();
	}
	$names = array_intersect_key( $detail, array_flip( array( 'title', 'original_title', 'name', 'original_name' ) ) );
	if ( ! in_array( tfbz_editorial_fold( $brief['title'] ), array_map( 'tfbz_editorial_fold', $names ), true ) ) {
		return array();
	}
	$cast = array_slice( array_unique( array_filter( array_map( 'sanitize_text_field', array_column( $detail['credits']['cast'] ?? array(), 'name' ) ) ) ), 0, 4 );
	$crew = array();
	foreach ( $detail['credits']['crew'] ?? array() as $credit ) {
		$role = $credit['job'] ?? '';
		$name = sanitize_text_field( $credit['name'] ?? '' );
		if ( $name && in_array( $role, array( 'Director', 'Screenplay', 'Original Music Composer', 'Director of Photography' ), true ) && ! isset( $crew[ $role ] ) ) {
			$crew[ $role ] = $name;
		}
	}
	$date = tfbz_template_date( $detail['release_date'] ?? $detail['first_air_date'] ?? '' );
	$synopsis = sanitize_text_field( $detail['overview'] ?? '' );
	$facts = array_filter( array_merge(
		array( 'Cast' => implode( ', ', $cast ), 'Catalog release date' => $date ),
		$crew,
		array( 'Synopsis' => $synopsis )
	) );
	return count( $facts ) >= 2 ? array( 'id' => $id, 'facts' => $facts ) : array();
}

function tfbz_newsroom_context_html( array $context ): string {
	if ( ! $context ) {
		return '';
	}
	$html = '<h2>Film and series details</h2><ul>';
	foreach ( $context['facts'] as $label => $value ) {
		$html .= '<li><strong>' . esc_html( $label ) . '</strong> — ' . esc_html( $value ) . '</li>';
	}
	return $html . '</ul>';
}

function tfbz_newsroom_smart_modules(): array {
	return array(
		'footage' => array(
			'headlines' => array(
				'%1$s gets a new %2$s', '%3$s shares the %1$s %2$s', 'Watch the %1$s %2$s',
				'New footage from %1$s', '%1$s returns with a %2$s', 'The %1$s %2$s is here',
				'%3$s posts new %1$s footage', '%1$s in focus as %2$s arrives',
			),
			'openings' => array(
				'%3$s has released a %2$s for %1$s.',
				'There is fresh footage from %1$s. %3$s posted the %2$s on its official channel.',
				'%1$s is back in view with a %2$s from %3$s.',
				'%3$s has put the latest look at %1$s online, sharing the %2$s through its studio channel.',
				'A %2$s for %1$s went live on the %3$s channel.',
				'The latest look at %1$s has arrived in a %2$s shared by %3$s.',
				'%3$s turned the spotlight back to %1$s with a %2$s.',
				'The %1$s campaign has a new clip. %3$s published the %2$s on YouTube.',
			),
			'heading' => 'Behind the footage',
		),
		'music' => array(
			'headlines' => array(
				'%1$s shares a new %2$s', '%3$s posts a %1$s music video', 'Watch the new %1$s %2$s',
				'Music takes the spotlight in %1$s', '%1$s music video goes online',
				'%3$s puts %1$s music in focus', '%1$s rollout continues with music', 'A new music release from %1$s',
			),
			'openings' => array(
				'%3$s has released a new %2$s for %1$s.',
				'Music is the focus of the latest %1$s upload. %3$s has posted the %2$s online.',
				'A %2$s for %1$s is up on the %3$s channel.',
				'%3$s has added a %2$s to the rollout for %1$s.',
				'%1$s is back on the studio channel with a %2$s shared by %3$s.',
				'The %1$s campaign turns to music in a %2$s published by %3$s.',
				'%3$s put music front and center in its latest video for %1$s.',
				'%1$s audiences can now watch a %2$s from %3$s on YouTube.',
			),
			'heading' => 'Music and film credits',
		),
		'release' => array(
			'headlines' => array(
				'%1$s has a new %2$s', '%3$s shares a %1$s %2$s', '%1$s rollout gets a %2$s',
				'What %3$s revealed about %1$s', '%1$s gets an update from %3$s',
				'See the latest %1$s reveal', '%3$s puts %1$s back in focus', 'A new detail in the %1$s rollout',
			),
			'openings' => array(
				'%3$s posted a %2$s for %1$s.',
				'The campaign for %1$s has a new development. %3$s has shared a %2$s.',
				'%1$s is the subject of a %2$s now on the %3$s channel.',
				'%3$s brought %1$s back into focus with its latest %2$s.',
				'A %2$s for %1$s went online through the studio channel run by %3$s.',
				'%3$s has issued a %2$s as the %1$s rollout continues.',
				'The latest %2$s from %3$s puts the spotlight on %1$s.',
				'%1$s has another update in its official rollout, with %3$s posting a %2$s.',
			),
			'heading' => 'Release and production details',
		),
		'event' => array(
			'headlines' => array(
				'%1$s gets new event coverage', '%3$s posts a %1$s video', 'Watch the latest %1$s event video',
				'%1$s in focus in new footage', '%3$s shares %1$s event footage',
				'The latest %1$s appearance', 'New event footage for %1$s', 'See the %1$s coverage from %3$s',
			),
			'openings' => array(
				'%3$s has posted a %2$s connected to %1$s.',
				'There is new footage from the rollout for %1$s. %3$s has shared a %2$s.',
				'A %2$s for %1$s is available on the %3$s channel.',
				'%3$s added a %2$s to its official coverage of %1$s.',
				'%1$s is the focus of a %2$s that %3$s made available on YouTube.',
				'%3$s took the %1$s rollout online with a %2$s.',
				'The studio’s latest footage for %1$s comes in a %2$s shared by %3$s.',
				'The %1$s rollout continues on the %3$s channel, this time with a %2$s.',
			),
			'heading' => 'The project behind the appearance',
		),
		'update' => array(
			'headlines' => array(
				'%1$s gets an official update', '%3$s shares more from %1$s', 'New video puts %1$s in focus',
				'Watch the latest %1$s update', '%3$s posts a fresh look at %1$s',
				'%1$s returns to the studio channel', 'See the new %1$s studio upload', 'An update on %1$s from %3$s',
			),
			'openings' => array(
				'%3$s has shared a %2$s linked to %1$s.',
				'%1$s has a fresh update. %3$s posted the video to its official channel.',
				'A %2$s for %1$s is now up from %3$s.',
				'%3$s has added a %2$s to its coverage of %1$s.',
				'%1$s is back on the %3$s channel with a %2$s.',
				'The latest %2$s from %3$s turns attention to %1$s.',
				'%3$s put %1$s back in the spotlight with an official upload.',
				'There is a new item in the %1$s rollout. The video comes from %3$s.',
			),
			'heading' => 'What is known about the project',
		),
	);
}

function tfbz_newsroom_context_paragraph( array $facts, int $angle ): string {
	$credits = array_filter( array(
		empty( $facts['Director'] ) ? '' : $facts['Director'] . ' is credited as director',
		empty( $facts['Cast'] ) ? '' : 'the cast includes ' . $facts['Cast'],
		empty( $facts['Screenplay'] ) ? '' : $facts['Screenplay'] . ' is credited for the screenplay',
		empty( $facts['Original Music Composer'] ) ? '' : $facts['Original Music Composer'] . ' composed the original music',
		empty( $facts['Director of Photography'] ) ? '' : $facts['Director of Photography'] . ' is credited for cinematography',
	) );
	$credits = $credits ? implode( '. ', array_map( 'ucfirst', $credits ) ) . '.' : '';
	$date = empty( $facts['Catalog release date'] ) ? '' : 'The catalog lists ' . $facts['Catalog release date'] . ' as the release date.';
	$story = empty( $facts['Synopsis'] ) ? '' : 'The catalog synopsis describes the story this way. “' . $facts['Synopsis'] . '”';
	$orders = array(
		array( $credits, $story, $date ), array( $story, $credits, $date ),
		array( $date, $credits, $story ), array( $credits, $date, $story ),
		array( $story, $date, $credits ), array( $date, $story, $credits ),
	);
	$headings = array( 'The people behind it', 'The story and its setting', 'How the project is listed',
		'The team and the release', 'The story in the catalog', 'The release and the team' );
	$pieces = array_filter( $orders[ $angle ] );
	if ( ! $pieces ) {
		return '';
	}
	return '<h2>' . esc_html( $headings[ $angle ] ) . '</h2>'
		. ( $angle % 2 ? '<p>' . implode( '</p><p>', array_map( 'esc_html', $pieces ) ) . '</p>'
			: '<p>' . esc_html( implode( ' ', $pieces ) ) . '</p>' );
}

function tfbz_newsroom_smart_story( array $brief, array $event, array $context = array() ) {
	$kind = $event['kind'];
	$title = $brief['title'];
	$label = tfbz_newsroom_kind_label( $kind );
	$studio = $event['studio'];
	$updated = tfbz_template_date( $event['upload_date'] );
	$release = 'release' === $kind ? tfbz_template_date( $event['date'] ) : '';
	$intent = tfbz_newsroom_intent( $kind );
	$modules = tfbz_newsroom_smart_modules()[ $intent ];
	$previous = get_option( 'tfbz_newsroom_last_angle', array() );
	$angle = array( 'intent' => $intent, 'headline' => random_int( 0, 7 ), 'opening' => random_int( 0, 7 ),
		'context' => random_int( 0, 5 ), 'layout' => random_int( 0, 1 ) );
	if ( ( $previous['intent'] ?? '' ) === $intent && ( $previous['opening'] ?? -1 ) === $angle['opening'] ) {
		$angle['opening'] = ( $angle['opening'] + 1 ) % 8;
	}
	$headline = sprintf( $modules['headlines'][ $angle['headline'] ], $title, $label, $studio );
	$intro = sprintf( $modules['openings'][ $angle['opening'] ], $title, $label, $studio );
	if ( ! empty( $event['song_title'] ) ) {
		$song = $event['song_title'];
		$song_headlines = array( '%1$s video released for %2$s', 'Watch %1$s from %2$s', '%2$s releases the video for %1$s', '%1$s gets a video release from %2$s' );
		$song_leads = array(
			'%3$s has released the video for “%1$s” from %2$s.',
			'“%1$s” from %2$s is now on the %3$s channel.',
			'The music video for “%1$s” from %2$s has gone live on %3$s’s YouTube channel.',
			'%3$s shared “%1$s,” a music video from %2$s.',
		);
		$headline = sprintf( $song_headlines[ $angle['headline'] % 4 ], $song, $title );
		$intro = sprintf( $song_leads[ $angle['opening'] % 4 ], $song, $title, $studio );
	}
	$details = 'The video went online on ' . $updated . '.';
	if ( empty( $event['song_title'] ) ) {
		$details = 'The studio posted the video on ' . $updated . ' under the title “' . $event['upload_title'] . '”.';
	}
	if ( ! empty( $event['working_title'] ) ) {
		$details .= ' The project is identified here by the name used in the studio upload.';
	}
	$body = '<p>' . esc_html( $intro ) . '</p>';
	if ( $release ) {
		$body .= '<p>' . esc_html( 'The studio gives ' . $release . ' as the theatrical release date.' ) . '</p>';
	}
	$body .= '<h2>' . esc_html( $modules['heading'] ) . '</h2><p>' . esc_html( $details ) . '</p>';
	$facts_heading = ! empty( $event['person_subject'] ) ? 'Quick Video Facts' : 'Quick Movie Facts';
	$facts = '<h2>' . esc_html( $facts_heading ) . '</h2><ul class="tfbz-newsroom-quick-facts"><li><strong>Studio</strong> '
		. esc_html( $studio ) . '</li><li><strong>Video format</strong> ' . esc_html( ucfirst( $label ) )
		. '</li><li><strong>Posted</strong> ' . esc_html( $updated ) . '</li></ul>';
	$context_html = tfbz_newsroom_context_paragraph( $context['facts'] ?? array(), $angle['context'] );
	$credits_html = empty( $event['credit_prose'] ) ? '' : '<p>' . esc_html( $event['credit_prose'] ) . '</p>';
	$body .= $angle['layout'] ? $facts . $context_html . $credits_html : $credits_html . $context_html . $facts;

	$article = array(
		'status' => 'PUBLISH',
		'headline' => tfbz_template_headline( $headline, '' ),
		'subheadline' => 'The official studio upload is available to watch below alongside the confirmed details about the project.',
		'tmdb_search_query' => $title, 'media_type' => $brief['media_type'], 'category' => $brief['category'],
		'is_second_hand' => false, 'sources' => $brief['sources'], 'article_body_html' => $body,
	);
	$validation = $brief;
	if ( $context ) {
		$validation['evidence'] .= ' ' . implode( ' ', $context['facts'] );
	}
	$parsed = tfbz_editorial_parse( wp_json_encode( $article ), $validation, true );
	return is_wp_error( $parsed ) ? $parsed : $parsed + array( 'angle' => $angle );
}
