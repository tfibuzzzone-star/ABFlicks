<?php
/**
 * Kalki-style detail view for TMDB backfill movies.
 */

defined( 'ABSPATH' ) || exit;

final class TFBZ_TMDB_Movie_Detail {
	const OPTION = 'tfbz_tmdb_detail_rollout_year';

	private static function current_movie(): int {
		if ( ! is_singular( 'tfbz_movie' ) ) {
			return 0;
		}
		$id = get_queried_object_id();
		if ( (int) get_post_meta( $id, TFBZ_TMDB_Backfill::ID_META, true ) < 1 || get_page_template_slug( $id ) ) {
			return 0;
		}
		$date = (string) get_post_meta( $id, 'tfbz_release_date', true );
		$release = DateTimeImmutable::createFromFormat( '!Y-m-d', $date );
		if ( ! $release || $release->format( 'Y-m-d' ) !== $date ) {
			return 0;
		}
		$year = (int) $release->format( 'Y' );
		$minimum = (int) get_option( self::OPTION, 2027 );
		$preview = isset( $_GET['tfbz_detail_preview'] ) && current_user_can( 'edit_post', $id );
		return ( $preview || ( $year >= $minimum && $year <= 2026 ) ) ? $id : 0;
	}

	public static function styles(): void {
		if ( self::current_movie() ) {
			wp_enqueue_style( 'tfbz-tmdb-film-detail', plugins_url( 'movie-detail.css', __FILE__ ), array(), '0.1.4' );
		}
	}

	public static function controls(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( isset( $_POST['save_detail_rollout'] ) ) {
			check_admin_referer( 'tfbz-movie-detail-rollout' );
			$chosen = (int) ( $_POST['detail_year'] ?? 0 );
			if ( $chosen >= 2015 && $chosen <= 2027 ) {
				update_option( self::OPTION, $chosen, false );
				echo '<p role="status" class="tfbz-detail-result">Movie detail rollout saved through ' . esc_html( (string) $chosen ) . '.</p>';
			}
		}
		$minimum = (int) get_option( self::OPTION, 2027 );
		echo '<h2>Kalki-style movie detail rollout</h2><p>Enable the shared detail layout from 2026 through the selected year on imported film pages.</p>';
		echo '<form method="post">';
		wp_nonce_field( 'tfbz-movie-detail-rollout' );
		echo '<label>Enable through <select name="detail_year"><option value="2027"' . selected( $minimum, 2027, false ) . '>Off</option>';
		for ( $year = 2026; $year >= 2015; --$year ) {
			echo '<option value="' . esc_attr( (string) $year ) . '"' . selected( $minimum, $year, false ) . '>' . esc_html( (string) $year ) . '</option>';
		}
		echo '</select></label> ';
		submit_button( 'Save movie detail rollout', 'secondary', 'save_detail_rollout', false );
		echo '</form>';
	}

	public static function render( string $html, array $block ): string {
		if ( 'main' !== ( $block['attrs']['tagName'] ?? '' ) || ! in_array( 'dz-film', explode( ' ', $block['attrs']['className'] ?? '' ), true ) ) {
			return $html;
		}
		$id = self::current_movie();
		if ( ! $id ) {
			return $html;
		}
		$title = get_the_title( $id );
		$date = (string) get_post_meta( $id, 'tfbz_release_date', true );
		$year = substr( $date, 0, 4 );
		$display_title = preg_replace( '/\\s*\\(' . $year . '\\)\\s*$/', '', $title );
		$release = DateTimeImmutable::createFromFormat( '!Y-m-d', $date );
		$language = (string) get_post_meta( $id, 'tfbz_original_language', true );
		$runtime = (int) get_post_meta( $id, 'tfbz_runtime', true );
		$certificate = (string) get_post_meta( $id, 'tfbz_age_rating', true );
		$trailer = (string) get_post_meta( $id, 'tfbz_trailer_url', true );
		$streaming = (string) get_post_meta( $id, 'tfbz_ott_status', true );
		$tmdb = 'https://www.themoviedb.org/movie/' . (int) get_post_meta( $id, TFBZ_TMDB_Backfill::ID_META, true );
		$about = home_url( '/about/#tmdb-attribution' );
		$year_url = get_term_link( $year, 'tfbz_film_year' );
		$poster = get_the_post_thumbnail( $id, 'large', array( 'class' => 'tfbz-detail-art', 'alt' => $display_title . ' poster' ) );
		$genres = get_the_terms( $id, 'tfbz_film_genre' );
		$genre_names = is_array( $genres ) ? wp_list_pluck( $genres, 'name' ) : array();

		ob_start();
		?>
		<main id="wp--skip-link--target" class="tfbz-detail">
			<header class="tfbz-detail-hero">
				<div class="tfbz-detail-shell">
					<nav class="tfbz-detail-breadcrumb" aria-label="Movie breadcrumb"><a href="<?php echo esc_url( home_url( '/movies/' ) ); ?>">Movies</a><span aria-hidden="true">/</span><?php if ( ! is_wp_error( $year_url ) ) : ?><a href="<?php echo esc_url( $year_url ); ?>"><?php echo esc_html( $year ); ?></a><?php else : ?><span><?php echo esc_html( $year ); ?></span><?php endif; ?></nav>
					<div class="tfbz-detail-intro<?php echo $poster ? ' has-art' : ''; ?>">
						<?php echo $poster; // WordPress-generated attachment markup. ?>
						<div>
							<h1><?php echo esc_html( $display_title ); ?></h1>
							<ul class="tfbz-detail-meta">
								<li><time datetime="<?php echo esc_attr( $date ); ?>"><?php echo esc_html( $release->format( 'j F Y' ) ); ?></time></li>
								<?php if ( $language ) : ?><li><?php echo esc_html( $language ); ?></li><?php endif; ?>
								<?php if ( $runtime > 0 ) : ?><li><?php echo esc_html( $runtime . ' min' ); ?></li><?php endif; ?>
								<?php if ( $certificate ) : ?><li><?php echo esc_html( $certificate ); ?></li><?php endif; ?>
							</ul>
							<div class="tfbz-detail-actions">
								<?php if ( esc_url( $trailer, array( 'http', 'https' ) ) ) : ?><a class="tfbz-detail-button" href="<?php echo esc_url( $trailer ); ?>">Watch trailer</a><?php endif; ?>
								<a class="tfbz-detail-button" href="#where-to-watch">Where to watch</a>
								<a class="tfbz-detail-button" href="<?php echo esc_url( $tmdb ); ?>">View on TMDB</a>
							</div>
						</div>
					</div>
				</div>
			</header>
			<div class="tfbz-detail-shell tfbz-detail-body">
				<nav class="tfbz-detail-sections" aria-label="Film sections"><a href="#overview">Overview</a><a href="#cast">Cast &amp; crew</a><a href="#where-to-watch">Where to watch</a><a href="#sources">Sources</a></nav>
				<div class="tfbz-detail-columns">
					<section class="tfbz-detail-panel" id="overview">
						<h2>Film details</h2>
						<dl>
							<div><dt>Release date listed by TMDB</dt><dd><time datetime="<?php echo esc_attr( $date ); ?>"><?php echo esc_html( $release->format( 'j F Y' ) ); ?></time></dd></div>
							<?php if ( $language ) : ?><div><dt>Original language</dt><dd><?php echo esc_html( $language ); ?></dd></div><?php endif; ?>
							<?php if ( $genre_names ) : ?><div><dt>Genres</dt><dd><?php echo esc_html( implode( ', ', $genre_names ) ); ?></dd></div><?php endif; ?>
							<?php if ( $runtime > 0 ) : ?><div><dt>Runtime</dt><dd><?php echo esc_html( $runtime . ' min' ); ?></dd></div><?php endif; ?>
						</dl>
						<?php
						$content = get_post_field( 'post_content', $id );
						$attribution = '<!-- wp:paragraph --><p>Film data provided by <a href="' . esc_url( $tmdb ) . '">TMDB</a>.</p><!-- /wp:paragraph -->';
						$content = trim( str_replace( $attribution, '', $content ) );
						if ( $content ) {
							echo '<div class="tfbz-detail-description">' . apply_filters( 'the_content', $content ) . '</div>';
						}
						?>
					</section>
					<section class="tfbz-detail-panel" id="where-to-watch">
						<h2>Where to watch</h2>
						<p><?php echo $streaming ? esc_html( $streaming ) : 'Streaming availability has not been confirmed.'; ?></p>
					</section>
					<section class="tfbz-detail-panel" id="cast">
						<h2>Cast &amp; crew</h2>
						<?php
						$actors = get_the_term_list( $id, 'tfbz_film_actor', '', ', ' );
						$directors = get_the_term_list( $id, 'tfbz_film_director', '', ', ' );
						if ( $directors && ! is_wp_error( $directors ) ) :
							?><p><strong>Directors</strong> <?php echo wp_kses_post( $directors ); ?></p><?php
						endif;
						if ( $actors && ! is_wp_error( $actors ) ) :
							?><p><strong>Cast</strong> <?php echo wp_kses_post( $actors ); ?></p><?php
						endif;
						if ( ( ! $actors || is_wp_error( $actors ) ) && ( ! $directors || is_wp_error( $directors ) ) ) :
							?><p>Verified credits are pending.</p><?php
						endif;
						?>
					</section>
					<section class="tfbz-detail-panel" id="sources">
						<h2>Sources</h2>
						<p><a href="<?php echo esc_url( $tmdb ); ?>">View film source on TMDB</a></p>
						<p><a href="<?php echo esc_url( $about ); ?>">TMDB attribution</a></p>
					</section>
				</div>
			</div>
		</main>
		<?php
		return (string) ob_get_clean();
	}
}

add_action( 'wp_enqueue_scripts', array( TFBZ_TMDB_Movie_Detail::class, 'styles' ) );
add_filter( 'render_block_core/group', array( TFBZ_TMDB_Movie_Detail::class, 'render' ), 20, 2 );
