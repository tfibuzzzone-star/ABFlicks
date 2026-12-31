<?php
defined( 'ABSPATH' ) || exit;

function tfbz_title_watch_link( string $key, string $url ): string {
	$provider = tfbz_discovery_platforms()[ $key ] ?? null;
	$parts = wp_parse_url( $url );
	if ( ! $provider || ! is_array( $parts ) || 'https' !== ( $parts['scheme'] ?? '' ) ||
		isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['port'] ) ) {
		return '';
	}
	$host = strtolower( $parts['host'] ?? '' );
	$path = trim( $parts['path'] ?? '', '/' );
	if ( ! $path || in_array( $path, array( 'in', 'home', 'browse', 'login', 'subscribe' ), true ) ) {
		return '';
	}
	foreach ( $provider[2] as $domain ) {
		if ( $host === $domain || substr( $host, -strlen( '.' . $domain ) ) === '.' . $domain ) {
			return $url;
		}
	}
	return '';
}

function tfbz_title_watch_fallback( int $id, array $availability ): string {
	$external = tfbz_catalog_external_id( $id );
	if ( ! $external ) {
		return '';
	}
	return 'https://www.themoviedb.org/' . $availability['media_type'] . '/' . $external . '/watch?locale=IN';
}

function tfbz_title_hub_credits( int $id ): array {
	$credits = json_decode( (string) get_post_meta( $id, 'tfbz_credits', true ), true );
	$rows = array();
	foreach ( is_array( $credits ) ? $credits : array() as $credit ) {
		$person = (int) ( $credit['person_id'] ?? 0 );
		$role = sanitize_text_field( $credit['role'] ?? '' );
		if ( $person && $role && 'tfbz_person' === get_post_type( $person ) && 'publish' === get_post_status( $person ) ) {
			$rows[ $person . ':' . $role ] = array( 'name' => get_the_title( $person ), 'role' => $role, 'link' => get_permalink( $person ) );
		}
	}
	return $rows;
}

function tfbz_title_hub_trailer( int $id ): string {
	$video = (string) get_post_meta( $id, '_tfbz_official_tmdb_trailer', true );
	if ( preg_match( '/^[A-Za-z0-9_-]{11}$/D', $video ) ) {
		return $video;
	}
	$url = (string) get_post_meta( $id, 'tfbz_trailer_url', true );
	return $url && function_exists( 'tfbz_dossier_cleared' ) && function_exists( 'tfbz_dossier_youtube_id' ) &&
		tfbz_dossier_cleared( $id, 'official_trailer', $url ) ? tfbz_dossier_youtube_id( $url ) : '';
}

function tfbz_title_has_status_panel( int $id ): bool {
	$observation = get_post_meta( $id, tfbz_ott_storage_key(), true );
	return $id && ! post_password_required( $id ) && ( tfbz_release_listing_date( $id ) ||
		( is_array( $observation ) && ! empty( $observation['checked_on'] ) ) );
}

function tfbz_title_watch_section( int $id, array $ott ): void {
	$watchable = $ott['ott_platforms'] && ( ! $ott['ott_release_date'] || $ott['ott_release_date'] <= tfbz_discovery_day() );
	$provider_info = tfbz_discovery_platforms();
	$provider_links = (array) get_post_meta( $id, 'ott_links', true );
	$fallback = tfbz_title_watch_fallback( $id, $ott );
	$observation = get_post_meta( $id, tfbz_ott_storage_key(), true );
	$checked = is_array( $observation ) ? tfbz_ott_date( (string) ( $observation['checked_on'] ?? '' ) ) : '';
	$release = tfbz_release_listing_date( $id );
	$source = (string) get_post_meta( $id, 'tfbz_source_url', true );
	$booking = preg_match( '~^https://(?:www\.district\.in|in\.bookmyshow\.com)/movies/[^?#]+~i', $source ) ? $source : '';
	?>
	<section aria-labelledby="tbz-title-watch" data-tfbz-watch="1.3.5">
			<h2 id="tbz-title-watch">Where to Watch</h2>
			<?php if ( $release ) : ?>
				<p><?php echo $release > tfbz_discovery_day() ? 'Scheduled theatrical release' : 'Theatrical release'; ?> <time datetime="<?php echo esc_attr( $release ); ?>"><?php echo esc_html( wp_date( 'j F Y', strtotime( $release . ' 12:00:00 UTC' ) ) ); ?></time>.</p>
				<?php if ( $booking ) : ?><p><a href="<?php echo esc_url( $booking ); ?>">Check title listings</a></p><?php endif; ?>
			<?php endif; ?>
			<?php if ( $watchable ) : ?>
				<div class="tbz-hub-nav">
				<?php foreach ( $ott['ott_platforms'] as $key ) :
					if ( empty( $provider_info[ $key ] ) ) { continue; }
					list( $name, $mark ) = $provider_info[ $key ];
					$direct = tfbz_title_watch_link( $key, (string) ( $provider_links[ $key ] ?? '' ) );
					if ( ! $direct ) { $name .= ' availability'; }
					?>
					<?php if ( $direct || $fallback ) : ?>
						<a href="<?php echo esc_url( $direct ?: $fallback ); ?>"><span class="tbz-hub-icon" aria-hidden="true"><?php echo esc_html( $mark ); ?></span> <?php echo esc_html( $name ); ?></a>
					<?php else : ?>
						<span><span class="tbz-hub-icon" aria-hidden="true"><?php echo esc_html( $mark ); ?></span> <?php echo esc_html( $name ); ?></span>
					<?php endif; ?>
				<?php endforeach; ?>
				</div>
			<?php elseif ( $ott['ott_release_date'] > tfbz_discovery_day() ) : ?>
				<p>Scheduled for streaming on <?php echo esc_html( $ott['ott_release_date'] ); ?>.</p>
			<?php elseif ( $checked ) : ?>
				<p>TMDB listed no supported streaming provider in India on <?php echo esc_html( $checked ); ?>.</p>
			<?php elseif ( $release ) : ?>
				<p>No Indian streaming release confirmed.</p>
			<?php else : ?>
				<p>Streaming availability in India is awaiting confirmation.</p>
			<?php endif; ?>
		</section>
	<?php
}

function tfbz_title_hub_html( int $id ): string {
	$ott = tfbz_ott_record( $id );
	$show = 'tv' === $ott['media_type'];
	$reviews = tfbz_discovery_review_rows( array( $id ) )[ $id ] ?? array();
	$ratings = tfbz_discovery_ratings( $id, $reviews );
	$genres = get_the_terms( $id, 'tfbz_film_genre' );
	$credits = tfbz_title_hub_credits( $id );
	$trailer = tfbz_title_hub_trailer( $id );
	$synopsis = (string) get_post_meta( $id, 'tfbz_tmdb_synopsis', true );
	$facts = array(
		'Language' => implode( ', ', tfbz_discovery_languages( $id ) ),
		$show ? 'Episode runtime' : 'Runtime' => (int) get_post_meta( $id, 'tfbz_runtime', true ),
		'Seasons' => $show ? (int) get_post_meta( $id, 'tfbz_season_count', true ) : 0,
		$show ? 'First aired' : 'Release date' => tfbz_ott_date( (string) get_post_meta( $id, 'tfbz_release_date', true ) ),
		'OTT date' => $ott['ott_release_date'],
	);
	foreach ( array( 'Runtime', 'Episode runtime' ) as $label ) {
		if ( ! empty( $facts[ $label ] ) ) {
			$facts[ $label ] .= ' min';
		}
	}
	ob_start();
	?>
	<div class="tbz-detail">
		<nav class="tbz-hub-nav" aria-label="Title format and genres">
			<a href="<?php echo esc_url( add_query_arg( 'view', $show ? 'tv' : 'movie', home_url( '/ratings/' ) ) ); ?>"><?php echo $show ? 'Web Series' : 'Movie'; ?></a>
			<?php foreach ( is_array( $genres ) ? $genres : array() as $genre ) : ?>
				<a href="<?php echo esc_url( tfbz_discovery_genre_url( $genre ) ); ?>"><?php echo esc_html( $genre->name ); ?></a>
			<?php endforeach; ?>
			<details class="tbz-genres"><summary>Browse by Genre</summary><div><?php tfbz_discovery_genre_links(); ?></div></details>
		</nav>
		<?php tfbz_title_watch_section( $id, $ott ); ?>
		<section aria-labelledby="tbz-title-ratings">
			<h2 id="tbz-title-ratings">Critic &amp; Fan Ratings</h2>
			<dl>
				<dt>Critic Score</dt><dd><?php echo null === $ratings['critic'] ? 'Pending' : esc_html( $ratings['critic'] . ' / 5' ); ?></dd>
				<dt>Fan Score</dt><dd><?php echo null === $ratings['fan'] ? 'Pending' : esc_html( $ratings['fan'] . ' / 5 · ' . $ratings['fan_votes'] . ' eligible votes' ); ?></dd>
				<?php if ( null !== $ratings['community'] ) : ?>
					<dt>TMDB Audience</dt><dd><?php echo esc_html( $ratings['community'] . ' / 5' ); ?>
						<?php if ( $ratings['community_votes'] ) { echo esc_html( ' · ' . $ratings['community_votes'] . ' TMDB votes' ); } ?></dd>
				<?php endif; ?>
			</dl>
			<?php if ( $reviews ) : ?>
				<ul><?php foreach ( $reviews as $review ) : ?>
					<li><a href="<?php echo esc_url( $review['source'] ); ?>"><?php echo esc_html( $review['label'] ); ?></a> · <?php echo esc_html( $review['score'] . ' / 5' ); ?></li>
				<?php endforeach; ?></ul>
			<?php elseif ( shortcode_exists( 'tfbz_live_critics' ) ) : ?>
				<details><summary>Review breakdown</summary><?php echo do_shortcode( '[tfbz_live_critics movie="' . $id . '"]' ); ?></details>
			<?php endif; ?>
		</section>
		<section aria-labelledby="tbz-title-details">
			<h2 id="tbz-title-details">Title details</h2>
			<?php if ( $synopsis ) : ?><p><?php echo esc_html( $synopsis ); ?></p><?php endif; ?>
			<dl><?php foreach ( array_filter( $facts ) as $name => $value ) : ?>
				<dt><?php echo esc_html( $name ); ?></dt><dd><?php echo esc_html( $value ); ?></dd>
			<?php endforeach; ?></dl>
			<?php if ( $trailer ) : ?><iframe src="<?php echo esc_url( 'https://www.youtube-nocookie.com/embed/' . $trailer ); ?>" title="Official trailer" loading="lazy" allowfullscreen></iframe><?php endif; ?>
		</section>
		<?php if ( $credits ) : ?>
			<section aria-labelledby="tbz-title-credits">
				<h2 id="tbz-title-credits">Cast &amp; Crew</h2>
				<ul><?php foreach ( $credits as $credit ) : ?>
					<li><a href="<?php echo esc_url( $credit['link'] ); ?>"><?php echo esc_html( $credit['name'] ); ?></a> · <?php echo esc_html( $credit['role'] ); ?></li>
				<?php endforeach; ?></ul>
			</section>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}

add_filter( 'render_block_core/post-content', static function ( $html, $block, $instance ) {
	$id = (int) ( $instance->context['postId'] ?? 0 );
	if ( is_singular( 'tfbz_movie' ) && $id && $id === (int) get_queried_object_id() && ! post_password_required( $id ) ) {
		$html .= tfbz_title_hub_html( $id );
	}
	return $html;
}, 15, 3 );

/** Production dossiers can render a Group instead of post-content. */
add_filter( 'render_block_core/group', static function ( $html, $block ) {
	if ( ! is_singular( 'tfbz_movie' ) || false !== strpos( $html, 'class="tbz-detail"' ) ) {
		return $html;
	}
	$attrs = $block['attrs'] ?? array();
	$classes = preg_split( '/\s+/', $attrs['className'] ?? '' );
	$watch_slot = 'dz-watch' === ( $attrs['anchor'] ?? '' ) && in_array( 'dz-watch', $classes, true );
	$main = 'main' === ( $attrs['tagName'] ?? '' ) && in_array( 'dz-film', $classes, true );
	if ( ! $watch_slot && ! $main ) {
		return $html;
	}
	$id = (int) get_queried_object_id();
	if ( ! $id || post_password_required( $id ) ) {
		return $html;
	}
	if ( $watch_slot ) {
		return '<div id="dz-watch" class="wp-block-group dz-watch">' . tfbz_title_hub_html( $id ) . '</div>';
	}
	$end = strrpos( $html, '</main>' );
	return false === $end ? $html : substr_replace( $html, tfbz_title_hub_html( $id ), $end, 0 );
}, 15, 2 );


/** Print the canonical panel even for dossiers that render their own content outside block filters. */
add_action( 'wp_footer', static function () {
	if ( ! is_singular( 'tfbz_movie' ) ) {
		return;
	}
	$id = (int) get_queried_object_id();
	if ( ! tfbz_title_has_status_panel( $id ) ) {
		return;
	}
	echo '<template id="tfbz-title-watch-template"><div class="tbz-detail">';
	tfbz_title_watch_section( $id, tfbz_ott_record( $id ) );
	echo '</div></template>';
}, 5 );
