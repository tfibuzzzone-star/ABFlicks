<?php // Countdown words. Run: php tests/days.php
define( 'ABSPATH', 'x' ); require 'website/plugins/abflicks-home/inc/words.php'; $bad = 0;
foreach ( array( 0 => 'Today', 1 => 'Tomorrow', 2 => '2days to go', 30 => '30days to go' ) as $d => $w ) { $ok = $w === strip_tags( abflicks_days( $d ) ); $bad |= ! $ok; echo $ok ? 'ok    ' : 'FAIL  ', "$d: $w\n"; }
exit( $bad );
