<?php
# This script can be used to test if the your web host allows you to read files using file_get_contents().
# But, its most useful feature is to read the psuedo error log file 'err-log.php'. See the README.md.
#
#        https://your.web.site/wp-content/file_get_contents.php?err_log=1
#

require_once(__DIR__ . '/../wp-load.php');
if (!current_user_can('upload_files')) {
    die('You are not allowed to access files. You must be logged in as an administrator to run this tool.');
}
if (!array_key_exists('err_log', $_GET) && !array_key_exists('file', $_GET)) {
    die('You must specify the "file".');
}
if ($err_log = array_key_exists('err_log', $_GET)) {
    $file = 'err-log.php';
} else {
    $file = $_GET['file'];
}
$file = __DIR__ . '/' . $file;
?>
<html>
<body>
<pre>
<?php
if ($err_log) {
    $buffer = file_get_contents($file);
    echo htmlspecialchars(substr($buffer, strpos($buffer, "\n") + 1));
} else {
    echo "file_get_contents('{$file}') =\n";
    echo htmlspecialchars(file_get_contents($file));
    echo "\n";
}
?>
</pre>
</body>
</html>
