<?php
if (!array_key_exists('user', $_GET) || !array_key_exists('pass', $_GET) || !array_key_exists('secret', $_GET)) {
    die("parameters 'user', 'pass' and 'secret' are required.");
}

# Minimal security: user must know the secret. You can use "php -r 'echo md5("hello", false);'" to compute $secret.
$secret = '5d41402abc4b2a76b9719d911017c592';
if (md5($_GET['secret']) !== $secret) {
    die("'{$_GET['secret']}' is an incorrect secret.");
}

require_once(__DIR__ . '/../wp-load.php');
global $wpdb;
$user = $_GET['user'];
$pass = $_GET['pass'];
echo "\$user = '{$user}',    \$pass = '{$pass}'.\n";
$query = $wpdb->prepare("SELECT ID FROM $wpdb->users WHERE user_login = %s", $user);
echo "query = {$query}\n";
$ids = $wpdb->get_col($query);
if (count($ids) === 1) {
    $id = $ids[0];
    echo "Setting password of user {$id} to '{$pass}'.\n";
    wp_set_password($pass, $id);
}
