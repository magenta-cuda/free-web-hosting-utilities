<?php
# This script can be used to test if the your web host allows you to create files using file_put_contents() or using fopen() and fwrite().
# But, its most useful feature is to reset the psuedo error log file 'err-log.php'. See the README.md.
#
#        https://your.web.site/wp-content/file_put_contents.php?clr_err_log=1
#

require_once(__DIR__ . '/../wp-load.php');
if (!current_user_can('upload_files')) {
    die('You are not allowed to create files. You must be logged in as an administrator to run this tool.');
}
if (!array_key_exists('clr_err_log', $_GET) && (!array_key_exists('file', $_GET) || !array_key_exists('contents', $_GET))) {
    die('You must specify the "file" and "contents".');
}
if (array_key_exists('clr_err_log', $_GET)) {
    $file = 'err-log.php';
    $contents = '<?php die("Illegal access"); ?>' . "\n";
} else {
    $file = $_GET['file'];
    $contents = $_GET['contents'];
}
$file = __DIR__ . '/' . $file;
if (array_key_exists('fwrite', $_GET)) {
    # put_contents from WP_Filesystem_Direct
    function put_contents( $file, $contents, $mode = false ) {
      $fp = @fopen( $file, 'wb' );

      if ( ! $fp ) {
        return false;
      }

      mbstring_binary_safe_encoding();

      $data_length = strlen( $contents );

      $bytes_written = fwrite( $fp, $contents );

      reset_mbstring_encoding();

      fclose( $fp );

      if ( $data_length !== $bytes_written ) {
        return false;
      }

      chmod( $file, $mode );

      return true;
    }
    $result = put_contents($file, $contents, 0644);
} else {
    $result = file_put_contents($file, $contents);
}
?>
<html>
<body>
<pre>
<?php
echo (array_key_exists('fwrite', $_GET) ? '$wp_filesystem->put_contents(' : 'file_put_contents(') . "'{$file}', '"
    . htmlspecialchars($contents) ."') = ";
print_r($result);
echo "\n";
echo "file_get_contents('{$file}') = ";
echo htmlspecialchars(file_get_contents($file));
echo "\n";
?>
</pre>
</body>
</html>
