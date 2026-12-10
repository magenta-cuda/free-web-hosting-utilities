<?php
require_once(__DIR__ . '/../wp-load.php');
if (!current_user_can('update_core')) {
    echo "mc-cmd loaded.\n\n";
    die('You are not allowed to execute mc-cmd.php. You must be logged in as an administrator to do this.');
}
if (array_key_exists('html', $_GET)) {
    echo '<html><body><pre>';
}
echo "mc-cmd loaded.\n\n";
try {
    # Enter you PHP code here:
    # print_r(explode(',', ini_get('disable_functions')));
    # print_r(get_option('active_plugins'));
    # You can execute SQL commands:
    global $wpdb;
####################################################################################################
    print_r($wpdb->get_results("SELECT * FROM {$wpdb->options} WHERE option_name  = 'active_plugins'"));
    # You can return a serialized representation of a PHP entity. See output option of wp-eval.php.
    # echo serialize($wpdb->get_results("SELECT * FROM {$wpdb->options} WHERE option_name  = 'active_plugins'"));
####################################################################################################
} catch (Exception $e) {
    echo 'Caught exception: ', $e->getMessage(), "\n";
}
if (array_key_exists('html', $_GET)) {
    echo '</pre></body></html>';
}

