<?php
# This is an alternative to wp-eval.php. Unfortunately, using wp-eval.php was very frustrating.
# wp-eval.php uses both FTP and curl. FTP on a "Free Web Hosting Area" website is extremely slow.
# Furthermore, both FTP and curl needs to be configured for the specific web host. It takes a lot
# of time and effort to configure FTP and curl.
#
# wp-eval-cli2.php only uses HTTP and requires no configuration. Just upload wp-eval-cli2.php and
# mc-cmd2.php to your wp-content directory on your server. Logged in and run:
#
#     https:your-web-host/wp-content/wp-eval-cli2.php
#
# This script loads the file mc-cmd2.php which musts exists in the same directory.

require_once(__DIR__ . '/../wp-load.php');
if (!current_user_can('upload_files')) {
    die('You are not allowed to upload files. You must be logged in as an administrator to run this tool.');
}
?>
<html><body>
<?php
$template = __DIR__ . "/mc-cmd2.php";
$the_script = __DIR__ . "/mc-cmd-xxx.php";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mc-cmd'])) {
    error_log("\$_POST['mc-cmd'] = \n" . $_POST['mc-cmd'] . "\n");
    # file_put_contents($the_script, $_POST['mc-cmd']);
    $the_code = str_replace(['\\\'', '\"', "\r\n", '\\\\'], ['\'', '"', "\n", '\\'], $_POST['mc-cmd']);
    if ($the_code[strlen($the_code) - 1] !== "\n") {
        $the_code .= "\n";
    }
    $buffer = file_get_contents($template);
    $from = strpos($buffer, "####\n") + 5;
    $to = strpos($buffer, "\n####", $from) + 1;
    file_put_contents($the_script, substr_replace($buffer, $the_code, $from, $to - $from));
}
$buffer = '';
if (file_exists($the_script)) {
    $buffer = file_get_contents($the_script);
    $from = strpos($buffer, "####\n") + 5;
    $to = strpos($buffer, "\n####", $from) + 1;
    $buffer = substr($buffer, $from, $to - $from);
}
?>
<form action="/wp-content/wp-eval-cli2.php" method="post" enctype="application/x-www-form-urlencoded">
    <textarea name="mc-cmd" cols=120 rows=24><?php echo $buffer; ?></textarea>
    <div style="padding:8px 0px 0px 0px;"><button type="submit">Upload and Run</button></div>
</form>
<?php
if (file_exists($the_script)) {
    echo '<pre>';
    echo "The PHP code is:\n#############################################################################\n\n";
    echo $buffer;
    echo "\nThe result is:\n#############################################################################\n";
    ob_start();
    include $the_script;
    $buffer = ob_get_clean();;
    echo $buffer;
    echo "\n#############################################################################\n\n";
    echo '</pre>';
    $base64 = base64_encode(str_replace("mc-cmd loaded.\n\n", '', $buffer));
?>
    <a href="data:text;base64,<?php echo $base64; ?>" download="wp-eval.out"><button>Download Result</button></a>
    This is useful when the result is a serialized PHP entity.
    Then <code>&lt;?php $entity = unserialize(file_get_contents('wp-eval.out')); ?&gt;</code>
    <br />
    <a href="<?php echo WP_CONTENT_URL; ?>/wp-eval-cli.php"><button>Back to wp-eval-cli.php</button></a>
<?php
}
?>
</body></html>
