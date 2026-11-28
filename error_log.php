<?php
if (!array_key_exists('raw', $_GET)) {
?>
<html>
<body>
<pre>
<?php
}
$ini_err_log = ini_get('error_log');
echo "ini_get('error_log') = ";
print_r($ini_err_log);
echo "\n";
if (array_key_exists('set', $_GET)) {
    require_once(__DIR__ . '/../wp-load.php');
    if (!current_user_can('upload_files')) {
        die('You are not allowed to set the error_log configuration option. You must be logged in as an administrator to run this tool.');
    }
    $err_log = __DIR__ . '/php-err.log';
    echo "Trying to set the 'error_log' configuration option to '{$err_log}'.\n";
    ini_set('error_log', $err_log);
    $ini_err_log = ini_get('error_log');
    echo "ini_get('error_log') = ";
    print_r($ini_err_log);
    echo "\n";
    if ($ini_err_log !== $err_log) {
        echo "ini_set('error_log', '{$err_log}') failed.\n";
    }
}
echo "file_exists('{$ini_err_log}') = ";
$err_log_exists = file_exists($ini_err_log);
print_r($err_log_exists);
echo "\n"; 
if ($err_log_exists) {
    if (array_key_exists('clr', $_GET)) {
        file_put_contents($ini_err_log, '');
    }
    if (array_key_exists('tst', $_GET)) {
        error_log('Hello');
    }
    echo "file_get_contents('{$ini_err_log}') = \n";
    $contents = file_get_contents($ini_err_log);
    if (strlen($contents) > 16384) {
        $contents = '...' . substr($contents, -16384);
    }
    echo $contents;
}
if (!array_key_exists('raw', $_GET)) {
?>
</pre>
</body>
</html>
<?php
}
