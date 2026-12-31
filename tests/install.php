<?php define('WP_INSTALLING',true);$_SERVER['HTTP_HOST']='127.0.0.1:8090';require $argv[1].'/wp-load.php';require ABSPATH.'wp-admin/includes/upgrade.php';
$r=wp_install('Test','boss','t@example.test',true,'',getenv('ABF_LOCAL_PASS'));echo 'installed ',$r['user_id'],' ',get_bloginfo('version'),"\n";
