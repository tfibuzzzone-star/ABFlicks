<?php
/**
 * VR Classics Vault: catalog table and REST API. Mirrors vault-api.js, so the same app runs on both.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const TBZ_VAULT_SCHEMA = '1';

function tbz_vault_table() {
	global $wpdb;
	return $wpdb->prefix . 'tbz_vault_movies';
}

function tbz_vault_install() {
	if ( TBZ_VAULT_SCHEMA === get_option( 'tbz_vault_schema' ) ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . tbz_vault_table() . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		slug varchar(100) NOT NULL,
		title varchar(255) NOT NULL,
		release_year smallint(5) unsigned NOT NULL,
		director varchar(255) DEFAULT NULL,
		cast_members text NOT NULL,
		genre varchar(50) NOT NULL,
		synopsis text NOT NULL,
		duration_sec int(10) unsigned DEFAULT NULL,
		width int(10) unsigned DEFAULT NULL,
		height int(10) unsigned DEFAULT NULL,
		license_type varchar(20) NOT NULL,
		license_url text NOT NULL,
		attribution_name varchar(255) DEFAULT NULL,
		source_identifier varchar(190) NOT NULL,
		source_url text NOT NULL,
		hls_stream_url text,
		mp4_fallback_url text,
		poster_url text,
		vr_environment_theme varchar(50) NOT NULL,
		is_verified_global tinyint(1) NOT NULL DEFAULT 0,
		rights_note text NOT NULL,
		status varchar(20) NOT NULL DEFAULT 'pending_review',
		created_at datetime NOT NULL,
		updated_at datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY slug (slug),
		UNIQUE KEY source_identifier (source_identifier),
		KEY status_year (status,release_year)
	) " . $wpdb->get_charset_collate() . ';' );
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( tbz_vault_table() ) ) ) ) {
		update_option( 'tbz_vault_schema', TBZ_VAULT_SCHEMA );
	}
}
// Plugin updates do not run the activation hook, so check on load. The option is autoloaded.
add_action( 'init', 'tbz_vault_install' );

function tbz_vault_themes() {
	static $themes = null;
	if ( null === $themes ) {
		$themes = json_decode( file_get_contents( __DIR__ . '/vault-themes.json' ), true );
	}
	return $themes;
}

// Films awaiting review, or without uploaded files, are never public.
function tbz_vault_playable() {
	return "status = 'approved' AND mp4_fallback_url IS NOT NULL AND mp4_fallback_url <> ''";
}

function tbz_vault_find( $slug ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . tbz_vault_table() . ' WHERE slug = %s AND ' . tbz_vault_playable(), $slug ) );
}

function tbz_vault_page_exists( $path ) {
	if ( preg_match( '#^/vault/?$#', $path ) ) {
		return true;
	}
	return preg_match( '#^/vault/watch/([a-z0-9-]+)/?$#', $path, $match ) && null !== tbz_vault_find( $match[1] );
}

function tbz_vault_license( $movie ) {
	if ( 'publicdomain' === $movie->license_type ) {
		return 'Public domain';
	}
	if ( 'cc0' === $movie->license_type ) {
		return 'CC0 1.0';
	}
	return 'CC BY' . ( preg_match( '#/by/([\d.]+)#', $movie->license_url, $match ) ? ' ' . $match[1] : '' );
}

function tbz_vault_aspect( $movie ) {
	return $movie->width && $movie->height ? round( $movie->width / $movie->height, 4 ) : 1.3333;
}

function tbz_vault_attribution( $movie ) {
	$credit = $movie->attribution_name ? ' by ' . $movie->attribution_name : '';
	$rights = 'publicdomain' === $movie->license_type ? 'Identified as public domain'
		: ( 'cc0' === $movie->license_type ? 'Dedicated to the public domain under ' : 'Licensed under ' ) . tbz_vault_license( $movie );
	return "“{$movie->title}” ({$movie->release_year}){$credit}. {$rights} ({$movie->license_url}). " .
		"Source: {$movie->source_url}. Changes: re-encoded for streaming; poster resized.";
}

function tbz_vault_card( $movie ) {
	return array(
		'slug'                 => $movie->slug,
		'title'                => $movie->title,
		'release_year'         => (int) $movie->release_year,
		'director'             => $movie->director,
		'cast'                 => json_decode( $movie->cast_members, true ) ?: array(),
		'genre'                => $movie->genre,
		'synopsis'             => $movie->synopsis,
		'duration_sec'         => $movie->duration_sec ? (int) $movie->duration_sec : null,
		'license_type'         => $movie->license_type,
		'license_label'        => tbz_vault_license( $movie ),
		'is_verified_global'   => (bool) (int) $movie->is_verified_global,
		'poster_url'           => $movie->poster_url,
		'hls_stream_url'       => $movie->hls_stream_url,
		'mp4_fallback_url'     => $movie->mp4_fallback_url,
		'aspect_ratio'         => tbz_vault_aspect( $movie ),
		'vr_environment_theme' => $movie->vr_environment_theme,
	);
}

function tbz_vault_public( $data ) {
	$response = rest_ensure_response( $data );
	$response->header( 'Cache-Control', 'public, max-age=60' );
	$response->header( 'Access-Control-Allow-Origin', '*' );
	return $response;
}

/** Applies the shared filters and returns one page of films, or a WP_Error for a bad query. */
function tbz_vault_select( WP_REST_Request $request, $default_limit, $maximum ) {
	global $wpdb;
	$where  = array( tbz_vault_playable() );
	$values = array();
	$bad    = function ( $message ) {
		return new WP_Error( 'tbz_vault_query', $message, array( 'status' => 400 ) );
	};
	$text   = function ( $name ) use ( $request ) {
		$value = $request->get_param( $name );
		return is_string( $value ) ? trim( $value ) : '';
	};

	$search = mb_substr( $text( 'search' ), 0, 100 );
	if ( '' !== $search ) {
		$like    = '%' . $wpdb->esc_like( $search ) . '%';
		$where[] = '(title LIKE %s OR director LIKE %s OR cast_members LIKE %s)';
		array_push( $values, $like, $like, $like );
	}
	if ( '' !== $text( 'genre' ) ) {
		$where[]  = 'LOWER(genre) = %s';
		$values[] = strtolower( $text( 'genre' ) );
	}
	if ( '' !== $text( 'decade' ) ) {
		if ( ! preg_match( '/^(\d{3}0)s?$/', $text( 'decade' ), $match ) ) {
			return $bad( 'decade must look like 1920 or 1920s.' );
		}
		$where[] = 'release_year BETWEEN %d AND %d';
		array_push( $values, (int) $match[1], (int) $match[1] + 9 );
	}
	if ( '' !== $text( 'theme' ) ) {
		if ( ! isset( tbz_vault_themes()[ $text( 'theme' ) ] ) ) {
			return $bad( 'Unknown theme.' );
		}
		$where[]  = 'vr_environment_theme = %s';
		$values[] = $text( 'theme' );
	}
	if ( 'true' === $text( 'verified_only' ) ) {
		$where[] = 'is_verified_global = 1';
	}
	$numbers = array( 'page' => 1, 'limit' => $default_limit );
	foreach ( $numbers as $name => $fallback ) {
		if ( '' !== $text( $name ) ) {
			if ( ! preg_match( '/^\d{1,9}$/', $text( $name ) ) || (int) $text( $name ) < 1 ) {
				return $bad( $name . ' must be a positive whole number.' );
			}
			$numbers[ $name ] = (int) $text( $name );
		}
	}
	$page  = min( $numbers['page'], 100000 );
	$limit = min( $numbers['limit'], $maximum );

	$from  = ' FROM ' . tbz_vault_table() . ' WHERE ' . implode( ' AND ', $where );
	$count = 'SELECT COUNT(*)' . $from;
	$total = (int) $wpdb->get_var( $values ? $wpdb->prepare( $count, $values ) : $count );
	$rows  = $wpdb->get_results( $wpdb->prepare(
		'SELECT *' . $from . ' ORDER BY release_year, title, id LIMIT %d OFFSET %d',
		array_merge( $values, array( $limit, ( $page - 1 ) * $limit ) )
	) );
	return array(
		'movies'     => $rows,
		'pagination' => array( 'page' => $page, 'limit' => $limit, 'total' => $total, 'pages' => (int) ceil( $total / $limit ) ),
	);
}

function tbz_vault_movies( WP_REST_Request $request ) {
	global $wpdb;
	$found = tbz_vault_select( $request, 24, 100 );
	if ( is_wp_error( $found ) ) {
		return $found;
	}
	$facet = function ( $column ) use ( $wpdb ) {
		return $wpdb->get_col( "SELECT DISTINCT $column FROM " . tbz_vault_table() . ' WHERE ' . tbz_vault_playable() . " ORDER BY $column" );
	};
	$decades = array_map( function ( $year ) {
		return (int) floor( $year / 10 ) * 10;
	}, $facet( 'release_year' ) );
	return tbz_vault_public( array(
		'movies'     => array_map( 'tbz_vault_card', $found['movies'] ),
		'pagination' => $found['pagination'],
		'facets'     => array(
			'genres'  => $facet( 'genre' ),
			'decades' => array_values( array_unique( $decades ) ),
			'themes'  => $facet( 'vr_environment_theme' ),
		),
	) );
}

function tbz_vault_movie( WP_REST_Request $request ) {
	$movie = tbz_vault_find( $request['slug'] );
	if ( ! $movie ) {
		return new WP_Error( 'tbz_vault_missing', 'Not found.', array( 'status' => 404 ) );
	}
	$themes = array();
	foreach ( tbz_vault_themes() as $id => $theme ) {
		$themes[] = array_merge( array( 'id' => $id ), $theme, array( 'recommended' => $id === $movie->vr_environment_theme ) );
	}
	return tbz_vault_public( array_merge( tbz_vault_card( $movie ), array(
		'width'                => (int) $movie->width,
		'height'               => (int) $movie->height,
		'source_url'           => $movie->source_url,
		'license_url'          => $movie->license_url,
		'attribution'          => tbz_vault_attribution( $movie ),
		'attribution_required' => 'cc-by' === $movie->license_type,
		'themes'               => $themes,
	) ) );
}

function tbz_vault_feed( WP_REST_Request $request ) {
	$found = tbz_vault_select( $request, 100, 500 );
	if ( is_wp_error( $found ) ) {
		return $found;
	}
	$items = array_map( function ( $movie ) {
		$item = array(
			'id'       => $movie->slug,
			'title'    => $movie->title,
			'year'     => (int) $movie->release_year,
			'duration' => $movie->duration_sec ? (int) $movie->duration_sec : null,
			'hls'      => $movie->hls_stream_url,
			'mp4'      => $movie->mp4_fallback_url,
			'poster'   => $movie->poster_url,
			'aspect'   => tbz_vault_aspect( $movie ),
			'theme'    => $movie->vr_environment_theme,
		);
		// CC BY films must be credited wherever they play, including native apps.
		return 'cc-by' === $movie->license_type ? $item + array( 'credit' => tbz_vault_attribution( $movie ) ) : $item;
	}, $found['movies'] );
	return tbz_vault_public( array(
		'version' => 1, 'page' => $found['pagination']['page'], 'pages' => $found['pagination']['pages'], 'items' => $items,
	) );
}

// --- Used by the ingestion worker, signed in as an administrator ---

function tbz_vault_admin() {
	return current_user_can( 'manage_options' );
}

function tbz_vault_records() {
	global $wpdb;
	$response = rest_ensure_response( $wpdb->get_results( 'SELECT * FROM ' . tbz_vault_table() . ' ORDER BY created_at, id' ) );
	$response->header( 'Cache-Control', 'private, no-store' );
	return $response;
}

function tbz_vault_save( WP_REST_Request $request ) {
	global $wpdb;
	$input = $request->get_json_params();
	$fail  = function ( $message ) {
		return new WP_Error( 'tbz_vault_record', $message, array( 'status' => 400 ) );
	};
	$text  = array( 'title', 'director', 'cast_members', 'genre', 'synopsis', 'license_type', 'attribution_name', 'source_identifier',
		'vr_environment_theme', 'rights_note', 'status' );
	$urls  = array( 'license_url', 'source_url', 'hls_stream_url', 'mp4_fallback_url', 'poster_url' );
	$whole = array( 'release_year', 'duration_sec', 'width', 'height', 'is_verified_global' );
	$row   = array();
	foreach ( is_array( $input ) ? $input : array() as $name => $value ) {
		if ( null === $value && in_array( $name, array_merge( $text, $urls, $whole ), true ) ) {
			$row[ $name ] = null;
		} elseif ( in_array( $name, $whole, true ) ) {
			$row[ $name ] = max( 0, (int) $value );
		} elseif ( in_array( $name, $urls, true ) && is_string( $value ) ) {
			$row[ $name ] = esc_url_raw( $value, array( 'https', 'http' ) );
		} elseif ( in_array( $name, $text, true ) && is_string( $value ) ) {
			$row[ $name ] = 'cast_members' === $name ? $value : sanitize_textarea_field( $value );
		}
	}
	if ( isset( $row['status'] ) && ! in_array( $row['status'], array( 'pending_review', 'approved', 'rejected' ), true ) ) {
		return $fail( 'Unknown status.' );
	}
	if ( isset( $row['license_type'] ) && ! in_array( $row['license_type'], array( 'publicdomain', 'cc0', 'cc-by' ), true ) ) {
		return $fail( 'Unknown license.' );
	}
	if ( isset( $row['vr_environment_theme'] ) && ! isset( tbz_vault_themes()[ $row['vr_environment_theme'] ] ) ) {
		return $fail( 'Unknown theme.' );
	}
	if ( isset( $row['cast_members'] ) ) {
		$cast = json_decode( $row['cast_members'], true );
		if ( ! is_array( $cast ) ) {
			return $fail( 'cast_members must be a JSON list.' );
		}
		$row['cast_members'] = wp_json_encode( array_map( 'sanitize_text_field', array_filter( $cast, 'is_string' ) ), JSON_UNESCAPED_UNICODE );
	}
	$slug              = $request['slug'];
	$row['updated_at'] = gmdate( 'Y-m-d H:i:s' );
	$exists            = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . tbz_vault_table() . ' WHERE slug = %s', $slug ) );
	if ( $exists ) {
		$saved = $wpdb->update( tbz_vault_table(), $row, array( 'slug' => $slug ) );
	} else {
		foreach ( array( 'title', 'release_year', 'genre', 'license_type', 'license_url', 'source_identifier', 'source_url', 'vr_environment_theme' ) as $name ) {
			if ( empty( $row[ $name ] ) ) {
				return $fail( $name . ' is required.' );
			}
		}
		$row  += array( 'slug' => $slug, 'cast_members' => '[]', 'synopsis' => '', 'rights_note' => '', 'created_at' => $row['updated_at'] );
		$saved = $wpdb->insert( tbz_vault_table(), $row );
	}
	return false === $saved ? new WP_Error( 'tbz_vault_save', 'The film could not be saved.', array( 'status' => 500 ) )
		: rest_ensure_response( array( 'saved' => true ) );
}

function tbz_vault_routes() {
	$slug = '(?P<slug>[a-z0-9-]{1,100})';
	register_rest_route( 'tbz-ott/v1', '/vault/movies', array(
		'methods' => 'GET', 'callback' => 'tbz_vault_movies', 'permission_callback' => '__return_true',
	) );
	register_rest_route( 'tbz-ott/v1', '/vault/movies/' . $slug, array(
		'methods' => 'GET', 'callback' => 'tbz_vault_movie', 'permission_callback' => '__return_true',
	) );
	register_rest_route( 'tbz-ott/v1', '/vault/vr-feed', array(
		'methods' => 'GET', 'callback' => 'tbz_vault_feed', 'permission_callback' => '__return_true',
	) );
	register_rest_route( 'tbz-ott/v1', '/vault/records', array(
		'methods' => 'GET', 'callback' => 'tbz_vault_records', 'permission_callback' => 'tbz_vault_admin',
	) );
	register_rest_route( 'tbz-ott/v1', '/vault/records/' . $slug, array(
		'methods' => 'PUT', 'callback' => 'tbz_vault_save', 'permission_callback' => 'tbz_vault_admin',
	) );
}
add_action( 'rest_api_init', 'tbz_vault_routes' );
