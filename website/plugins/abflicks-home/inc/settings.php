<?php
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_options_page( 'ABFlicks Home', 'ABFlicks Home', 'manage_options', 'abflicks-home', 'abflicks_home_settings_page' );
} );

add_action( 'admin_init', function () {
	register_setting( 'abflicks_home', 'abflicks_home_cinemas', array( 'type' => 'string', 'sanitize_callback' => 'abflicks_home_clean_lines' ) );
	foreach ( array( 'abflicks_home_live', 'abflicks_home_welcome', 'abflicks_home_effects' ) as $abflicks_o ) {
		register_setting( 'abflicks_home', $abflicks_o, array( 'type' => 'string', 'sanitize_callback' => function ( $v ) {
			return 'yes' === $v ? 'yes' : 'no';
		} ) );
	}
} );

function abflicks_home_clean_lines( $text ) {
	$out = array();
	foreach ( preg_split( '/\R/', (string) $text ) as $line ) {
		$c = array_pad( array_map( 'trim', explode( '|', $line ) ), 5, '' );
		if ( '' === implode( '', $c ) ) {
			continue;
		}
		$out[] = rtrim( implode( ' | ', array( sanitize_text_field( $c[0] ), sanitize_text_field( $c[1] ), sanitize_text_field( $c[2] ), esc_url_raw( $c[3] ), esc_url_raw( $c[4] ) ) ), ' |' );
	}
	return implode( "\n", $out );
}

function abflicks_home_settings_page() {
	require_once ABFLICKS_HOME_DIR . 'inc/data.php';
	$text = get_option( 'abflicks_home_cinemas', require ABFLICKS_HOME_DIR . 'inc/defaults.php' );
	$bad  = array();
	foreach ( preg_split( '/\R/', $text ) as $line ) {
		$c = array_pad( array_map( 'trim', explode( '|', $line ) ), 5, '' );
		if ( '' !== $c[0] && ( ! abflicks_home_is_date( $c[1] ) || ( '' !== $c[2] && ( ! abflicks_home_is_date( $c[2] ) || $c[2] < $c[1] ) ) ) ) {
			$bad[] = $c[0];
		}
	}
	?>
	<div class="wrap"><h1>ABFlicks Home</h1>
	<p>Your previous homepage and film pages are still saved. Untick the box below, or turn this plugin off, to bring them back.</p>
	<p><a class="button button-primary" href="<?php echo esc_url( abflicks_home_preview_url() ); ?>">Open the preview</a></p>
	<?php if ( $bad ) : ?><div class="notice notice-warning inline"><p>Check the dates for: <?php echo esc_html( implode( ', ', $bad ) ); ?>. Use year-month-day, with the last day after the first.</p></div><?php endif; ?>
	<form method="post" action="options.php"><?php settings_fields( 'abflicks_home' ); ?>
	<p><label><input type="checkbox" name="abflicks_home_live" value="yes"<?php checked( get_option( 'abflicks_home_live', 'yes' ), 'yes' ); ?>> Show the new homepage and film pages to everyone</label><br>Visitors can take about 5 minutes to see a change here.</p>
	<p><label><input type="checkbox" name="abflicks_home_welcome" value="yes"<?php checked( get_option( 'abflicks_home_welcome', 'yes' ), 'yes' ); ?>> Show the welcome screen once to each new visitor</label></p>
	<p><label><input type="checkbox" name="abflicks_home_effects" value="yes"<?php checked( get_option( 'abflicks_home_effects', 'yes' ), 'yes' ); ?>> Show depth, light, film grain and poster glow on the homepage</label></p>
	<h2><label for="abflicks_home_cinemas">In cinemas</label></h2>
	<p>One film per line: <code>Title | first day | last day | ticket link | poster link</code><br>Dates look like 2026-12-25. Leave the last day blank to show a film for four weeks. Leave the poster blank to use the one from the film's record. Saved changes show on the page within about a minute.</p>
	<textarea id="abflicks_home_cinemas" name="abflicks_home_cinemas" rows="14" class="large-text code" wrap="off"><?php echo esc_textarea( $text ); ?></textarea>
	<?php submit_button( 'Save' ); ?></form></div>
	<?php
}
