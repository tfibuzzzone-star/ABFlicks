<?php
/**
 * Fills an empty WordPress with the records saved in website/.
 * Run by rebuild.sh:  wp eval-file rebuild/import-site.php <website folder> <new address>
 * Keeps the original record numbers, because templates and pages point at them.
 * Safe to run again: records that are already there are updated, not doubled.
 */
defined( 'ABSPATH' ) || exit( 1 );
list( $dir, $site ) = $args;
$dir = rtrim( $dir, '/' );
ini_set( 'memory_limit', '1G' );
set_time_limit( 0 );
if ( 'local' !== wp_get_environment_type() && 'yes' !== getenv( 'IMPORT_ANYWAY' ) ) {
	WP_CLI::error( 'This only runs on a test copy. On a new, EMPTY server set IMPORT_ANYWAY=yes. Never use it on a site with content: the first run clears posts and pages.' );
}
wp_set_current_user( get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0] );
kses_remove_filters(); // The saved pages are the site's own and contain scripts and styles.
wp_suspend_cache_addition( true );
wp_defer_term_counting( true );
add_filter( 'wp_revisions_to_keep', '__return_zero' );
add_filter( 'pre_wp_mail', '__return_false' );
global $wpdb;

$read = function ( $file ) use ( $dir ) {
	$d = json_decode( file_get_contents( "$dir/$file" ), true );
	if ( null === $d ) {
		WP_CLI::error( "Could not read $file" );
	}
	return $d;
};
// Pictures stay on the live site unless the uploads folder is restored; see docs/12-LIFT-AND-SHIFT.md.
$local = function ( $text ) use ( $site ) {
	return preg_replace( '#https://(?:www\.)?(?:tfibuzzzone|abflicks)\.com(?!/wp-content/uploads/)#', $site, (string) $text );
};
$put = function ( array $post ) use ( $wpdb ) {
	$id = (int) $post['ID'];
	if ( ! get_post( $id ) ) {
		$post['import_id'] = $id;
		unset( $post['ID'] );
	} elseif ( get_post_type( $id ) !== $post['post_type'] ) {
		$wpdb->delete( $wpdb->posts, array( 'ID' => $id ) ); // WordPress's own sample page or a plugin's starter record.
		clean_post_cache( $id );
		$post['import_id'] = $id;
		unset( $post['ID'] );
	}
	$done = wp_insert_post( wp_slash( $post ), true );
	if ( is_wp_error( $done ) || $done !== $id ) {
		WP_CLI::warning( "Record $id: " . ( is_wp_error( $done ) ? $done->get_error_message() : "got number $done" ) );
	}
	return is_wp_error( $done ) ? 0 : $done;
};

// Jobs that react to each saved record would run thousands of times here.
foreach ( array( 'save_post', 'save_post_tfbz_movie', 'save_post_tfbz_person', 'save_post_tfbz_critic_review', 'save_post_tfbz_bo_report', 'transition_post_status', 'wp_after_insert_post' ) as $hook ) {
	remove_all_actions( $hook );
}

// On the first run, clear the sample records that WordPress and some plugins make when they start.
// Without this a saved film would get a second address such as rrr-2022-2.
if ( ! get_option( 'abflicks_rebuild_filled' ) ) {
	$samples = get_posts( array( 'post_type' => array( 'post', 'page', 'attachment', 'tfbz_movie', 'tfbz_person', 'tfbz_bo_report', 'tfbz_critic_review' ), 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) );
	if ( count( $samples ) > 400 ) {
		WP_CLI::error( 'This site already holds real content, so nothing was changed.' );
	}
	foreach ( $samples as $id ) {
		wp_delete_post( $id, true );
	}
	update_option( 'abflicks_rebuild_filled', gmdate( 'c' ), false );
}

// 1. Groupings
$tax = array( 'film_languages' => 'tfbz_film_language', 'film_genres' => 'tfbz_film_genre', 'film_years' => 'tfbz_film_year', 'film_actors' => 'tfbz_film_actor', 'film_directors' => 'tfbz_film_director', 'categories' => 'category', 'tags' => 'post_tag' );
$map = array();
foreach ( $read( 'catalog/groupings.json' ) as $t ) {
	$name = $tax[ $t['kind'] ];
	$have = get_term_by( 'slug', $t['slug'], $name );
	$made = $have ? array( 'term_id' => $have->term_id ) : wp_insert_term( $t['name'], $name, array( 'slug' => $t['slug'] ) );
	if ( is_wp_error( $made ) ) {
		WP_CLI::warning( "$name {$t['slug']}: " . $made->get_error_message() );
		continue;
	}
	$map[ $name ][ $t['id'] ] = (int) $made['term_id'];
}
WP_CLI::log( '   groupings     ' . array_sum( array_map( 'count', $map ) ) );

// 2. Picture records. They point at the picture's present web address.
$pics = array();
foreach ( $read( 'catalog/pictures.json' ) as $p ) {
	$pics[ $p['id'] ] = $p;
}
$used = array();
$picture = function ( $id ) use ( &$pics, &$used, $put ) {
	if ( ! $id || isset( $used[ $id ] ) || ! isset( $pics[ $id ] ) ) {
		return isset( $used[ $id ] );
	}
	$p = $pics[ $id ];
	$put( array( 'ID' => $id, 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_title' => $p['slug'], 'post_name' => $p['slug'], 'post_mime_type' => $p['mime_type'], 'guid' => $p['source_url'] ) );
	update_post_meta( $id, '_wp_attached_file', preg_replace( '#^.*?/wp-content/uploads/#', '', $p['source_url'] ) );
	update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( $p['alt_text'] ) );
	return $used[ $id ] = true;
};

// 3. Films, people, critic reviews, box office
$kinds = array( 'people' => 'tfbz_person', 'movies' => 'tfbz_movie', 'critic-reviews' => 'tfbz_critic_review', 'boxoffice-reports' => 'tfbz_bo_report' );
foreach ( $kinds as $file => $type ) {
	$n = 0;
	foreach ( $read( "catalog/$file.json" ) as $r ) {
		$id = $put( array( 'ID' => $r['id'], 'post_type' => $type, 'post_status' => 'publish', 'post_name' => $r['slug'], 'post_title' => $r['title'], 'post_date' => str_replace( 'T', ' ', $r['date'] ), 'post_excerpt' => $r['story'] ?? '', 'post_content' => isset( $r['story'] ) ? "<!-- wp:paragraph -->\n<p>" . esc_html( $r['story'] ) . "</p>\n<!-- /wp:paragraph -->" : '' ) );
		if ( ! $id ) {
			continue;
		}
		$meta = $r['meta'] ?? array();
		if ( ! empty( $r['template'] ) ) {
			$meta['_wp_page_template'] = $r['template'];
		}
		// Extra fields go back under the names the central catalog plugin reads.
		foreach ( $r['extra'] ?? array() as $k => $v ) {
			if ( 'tmdb_id' === $k ) {
				$k = '_tfbz_tmdb_' . ( $r['extra']['media_type'] ?? 'movie' ) . '_id';
			} elseif ( 'tmdb_person_id' === $k ) {
				$k = '_tfbz_tmdb_person_id';
			} elseif ( str_ends_with( $k, '_attachment_id' ) && ! $picture( $v ) ) {
				continue;
			}
			$meta[ $k ] = $v;
		}
		foreach ( $meta as $k => $v ) {
			update_post_meta( $id, $k, wp_slash( is_string( $v ) ? $local( $v ) : $v ) );
		}
		if ( ! empty( $r['featured_media'] ) && $picture( $r['featured_media'] ) ) {
			update_post_meta( $id, '_thumbnail_id', $r['featured_media'] );
		}
		foreach ( $r['terms'] ?? array() as $kind => $ids ) {
			wp_set_object_terms( $id, array_values( array_intersect_key( $map[ $tax[ $kind ] ], array_flip( $ids ) ) ), $tax[ $kind ] );
		}
		if ( 0 === ++$n % 500 ) {
			$wpdb->flush();
			wp_cache_flush_runtime();
		}
	}
	WP_CLI::log( sprintf( '   %-13s %d', $file, $n ) );
}

// Streaming facts, in the form the central catalog plugin saves them.
$n = 0;
foreach ( $read( 'catalog/streaming.json' ) as $r ) {
	if ( 'tfbz_movie' === get_post_type( $r['id'] ) ) {
		update_post_meta( $r['id'], '_tfbz_ott_in', array( 'ott_platforms' => $r['ott_platforms'], 'ott_release_date' => $r['ott_release_date'], 'ott_original' => $r['ott_original'] ) );
		$n++;
	}
}
WP_CLI::log( "   streaming     $n" );

// 4. Stories
$n = 0;
foreach ( $read( 'catalog/posts.json' ) as $r ) {
	$raw = glob( "$dir/content/posts/{$r['id']}-*.html" ); // The editable copy where one was saved, else the finished page.
	$id  = $put( array( 'ID' => $r['id'], 'post_type' => 'post', 'post_status' => 'publish', 'post_name' => $r['slug'], 'post_title' => $r['title'], 'post_date' => str_replace( 'T', ' ', $r['date'] ), 'post_excerpt' => $r['excerpt'], 'post_content' => $local( $raw ? file_get_contents( $raw[0] ) : $r['content'] ) ) );
	foreach ( array( 'categories' => 'category', 'tags' => 'post_tag' ) as $kind => $name ) {
		wp_set_object_terms( $id, array_values( array_intersect_key( $map[ $name ] ?? array(), array_flip( $r[ $kind ] ?? array() ) ) ), $name );
	}
	if ( ! empty( $r['featured_media'] ) && $picture( $r['featured_media'] ) ) {
		update_post_meta( $id, '_thumbnail_id', $r['featured_media'] );
	}
	$n++;
}
WP_CLI::log( "   stories       $n" );

// 5. Reusable parts, pages, templates, site styles
$n = 0;
foreach ( $read( 'design/synced-patterns.json' ) as $r ) {
	$f = "$dir/design/synced-patterns/{$r['id']}.html";
	if ( is_file( $f ) ) {
		$put( array( 'ID' => $r['id'], 'post_type' => 'wp_block', 'post_status' => 'publish', 'post_title' => $r['title'], 'post_content' => $local( file_get_contents( $f ) ) ) );
		$n++;
	}
}
WP_CLI::log( "   shared parts  $n" );
$n    = 0;
$tpl  = array_column( $read( 'catalog/pages.json' ), null, 'id' );
$list = array_filter( $read( 'content/index.json' ), function ( $x ) {
	return 'page' === $x['type'];
} );
usort( $list, function ( $a, $b ) {
	return ( $a['parent'] ?? 0 ) <=> ( $b['parent'] ?? 0 );
} );
foreach ( $list as $r ) {
	$id = $put( array( 'ID' => $r['id'], 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $r['slug'], 'post_title' => $r['title'], 'post_parent' => (int) $r['parent'], 'post_excerpt' => $r['excerpt'], 'post_content' => $local( file_get_contents( "$dir/content/{$r['file']}" ) ) ) );
	if ( ! empty( $tpl[ $id ]['template'] ) ) {
		update_post_meta( $id, '_wp_page_template', $tpl[ $id ]['template'] );
	}
	$n++;
}
WP_CLI::log( "   pages         $n" );

$theme = get_stylesheet();
$n     = 0;
foreach ( array( 'templates' => 'wp_template', 'template-parts' => 'wp_template_part' ) as $folder => $type ) {
	foreach ( $read( "design/$folder.json" ) as $r ) {
		$f = "$dir/design/$folder/{$r['slug']}.html";
		if ( 'custom' !== $r['source'] || ! is_file( $f ) ) {
			continue;
		}
		$old = get_posts( array( 'post_type' => $type, 'name' => $r['slug'], 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'tax_query' => array( array( 'taxonomy' => 'wp_theme', 'field' => 'name', 'terms' => $theme ) ) ) );
		$id  = wp_insert_post( wp_slash( array( 'ID' => $old[0] ?? 0, 'post_type' => $type, 'post_status' => 'publish', 'post_name' => $r['slug'], 'post_title' => $r['title'], 'post_excerpt' => $r['description'] ?? '', 'post_content' => $local( file_get_contents( $f ) ) ) ) );
		wp_set_object_terms( $id, $theme, 'wp_theme' );
		if ( 'wp_template_part' === $type ) {
			wp_set_object_terms( $id, $r['area'], 'wp_template_part_area' );
		}
		$n++;
	}
}
WP_CLI::log( "   templates     $n" );

$g      = $read( 'design/global-styles.json' );
$styles = array( 'version' => 3, 'isGlobalStylesUserThemeJSON' => true, 'settings' => $g['settings'], 'styles' => $g['styles'] );
$gid    = WP_Theme_JSON_Resolver::get_user_global_styles_post_id();
wp_update_post( wp_slash( array( 'ID' => $gid, 'post_content' => wp_json_encode( $styles ) ) ) );
if ( is_file( "$dir/design/custom.css" ) ) {
	wp_update_custom_css_post( $local( file_get_contents( "$dir/design/custom.css" ) ) );
}

// 6. Front page, story page, general settings
if ( ! is_dir( WP_CONTENT_DIR . '/uploads/2026/11' ) ) {
	// No picture files here, so show the ones on the live site. After copying the uploads folder in: wp option delete upload_url_path
	update_option( 'upload_url_path', 'https://abflicks.com/wp-content/uploads' );
}
$s = $read( 'config/site-settings.json' );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $s['reading']['page_on_front'] );
update_option( 'page_for_posts', $s['reading']['page_for_posts'] );
update_option( 'posts_per_page', $s['reading']['posts_per_page'] );
update_option( 'blogdescription', $s['general']['blogdescription'] );
wp_defer_term_counting( false );
foreach ( $tax as $name ) {
	wp_update_term_count_now( get_terms( array( 'taxonomy' => $name, 'hide_empty' => false, 'fields' => 'tt_ids' ) ), $name );
}
WP_CLI::success( 'The site is filled.' );
