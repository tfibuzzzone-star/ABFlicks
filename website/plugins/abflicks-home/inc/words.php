<?php
// Small pieces shared by the homepage and film pages.
defined( 'ABSPATH' ) || exit;

// Countdown on India time: "Today", "Tomorrow", then the number of days.
function abflicks_days( $days ) {
	$days = (int) $days;
	return $days < 2 ? '<span class="days wo">' . ( $days ? 'Tomorrow' : 'Today' ) . '</span>' : '<span class="days">' . $days . '<em>days to go</em></span>';
}

function abflicks_foot( $home ) {
	echo '<div class="fl">';
	foreach ( array( 'news-wire' => 'News Wire', 'reviews' => 'Reviews', 'about' => 'About', 'contact' => 'Contact', 'editorial-standards' => 'Editorial standards', 'copyright-takedown' => 'Copyright and takedown', 'privacy-policy' => 'Privacy', 'terms-of-use' => 'Terms', 'cookie-policy' => 'Cookies', 'advertising-affiliate-disclosure' => 'Ad disclosure' ) as $k => $t ) {
		echo '<a href="' . esc_url( "$home$k/" ) . '">' . esc_html( $t ) . '</a>';
	}
	echo '</div><div class="so"><a href="https://x.com/TFIBUZZZONE">X</a><a href="https://instagram.com/TFIBUZZZONE">Instagram</a></div>';
}
