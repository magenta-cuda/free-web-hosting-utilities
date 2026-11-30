<?php
require_once(__DIR__ . '/../wp-load.php');
if (!current_user_can('upload_files')) {
    die('You are not allowed to access files. You must be logged in as an administrator to run this tool.');
}
if (!array_key_exists('file', $_GET)) {
    die('You must specify the "file".');
}
$file = $_GET['file'];
$file = __DIR__ . '/' . $file;
?>
<html>
<body>
<pre>
<?php
echo "file_get_contents('{$file}') =\n";
echo htmlspecialchars(file_get_contents($file));
echo "\n";
?>
</pre>
</body>
</html>
