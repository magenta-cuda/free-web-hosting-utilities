<?php
require_once(__DIR__ . '/../wp-load.php');
if (!current_user_can('upload_files')) {
    die('You are not allowed to create files. You must be logged in as an administrator to run this tool.');
}
if (!array_key_exists('file', $_GET) || !array_key_exists('contents', $_GET)) {
    die('You must specify the "file" and "contents".');
}
$file = $_GET['file'];
$contents = $_GET['contents'];
$file = __DIR__ . '/' . $file;
$result = file_put_contents($file, $contents);
?>
<html>
<body>
<pre>
<?php
echo "file_put_contents('{$file}', '{$contents}') = ";
print_r($result);
echo "\n";
echo "file_get_contents('{$file}') = ";
print_r(file_get_contents($file));
echo "\n";
?>
</pre>
</body>
</html>
