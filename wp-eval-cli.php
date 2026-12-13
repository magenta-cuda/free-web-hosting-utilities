<?php
# This is an alternative to wp-eval.php. Unfortunately, using wp-eval.php was very frustrating.
# wp-eval.php uses both FTP and curl. FTP on a "Free Web Hosting Area" website is extremely slow.
# Furthermore, both FTP and curl needs to be configured for the specific web host. It takes a lot
# of time and effort to configure FTP and curl.
#
# wp-eval-cli.php/wp-eval-srv.php only uses HTTP and requires no configuration. Just upload these
# files to your wp-content directory on your server. Logged in and run:
#
#     https:your-web-host/wp-content/wp-eval-cli.php
#
# The file mc-cmd.php is the same as in wp-eval.php. Edit this file and use this web page to
# upload and run this file.

require_once(__DIR__ . '/../wp-load.php');
if (!current_user_can('upload_files')) {
    die('You are not allowed to upload files. You must be logged in as an administrator to run this tool.');
}
$my_url = (is_ssl() ? 'https://' : 'http://') . $_SERVER['SERVER_NAME'] . $_SERVER['REQUEST_URI'];
?>
<html>
<body>
Edit the file 'mc-cmd.php' then Upload and Run it.
<form action="<?php echo $my_url; ?>" method="post" enctype="multipart/form-data" style="padding: 10px 0px 0px 0px;">
    <div><input type="file" name="mc-cmd.php"><button type="submit">Upload New Script from your Local Disk to the Server and Run It</button></div>
</form>
<?php
$the_script = __DIR__ . "/mc-cmd.php";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_FILES['mc-cmd_php'])) {
        unlink($the_script);
        if (strlen($_FILES['mc-cmd_php']['tmp_name']) === 0) {
            echo '<div style="color:red;font-size:24px;font-weight:bold;">ERROR: No file selected</div>';
        } else if (strpos(file_get_contents($_FILES['mc-cmd_php']['tmp_name']), "!current_user_can('update_core')") === false) {
            echo <<< EOD
<div style="color:red;font-size:24px;font-weight:bold;">
    ERROR:You are trying to upload a PHP file that is apparently missing the security preamble, this is not allowed.
</div>
EOD;
        } else {
            rename($_FILES['mc-cmd_php']['tmp_name'], $the_script);
        }
    } else if (isset($_POST['mc-cmd'])) {
        # error_log("\$_POST['mc-cmd'] = \n" . $_POST['mc-cmd'] . "\n");
        # file_put_contents($the_script, $_POST['mc-cmd']);
        file_put_contents($the_script, str_replace(['\\\'', '\"', "\r\n", '\\\\'], ['\'', '"', "\n", '\\'], $_POST['mc-cmd']));
    }
}
if (file_exists($the_script)) {
?>
    <form action="<?php echo $my_url; ?>" method="post" enctype="application/x-www-form-urlencoded">
        <textarea name="mc-cmd" cols=120 rows=24><?php echo file_get_contents(__DIR__ . "/mc-cmd.php"); ?></textarea>
        <div style="padding:8px 0px 0px 0px;"><button type="submit">Upload your Edits to the Server and Run the Script on the Server</button></div>
    </form>
<?php
/*
    $buffer = file_get_contents($the_script);
    $from = strpos($buffer, "####\n") + 5;
    $to = strpos($buffer, "\n####", $from) + 1;
    echo '<pre>';
    echo "The PHP code is:\n#############################################################################\n\n";
    echo substr($buffer, $from, $to - $from);
    echo "\n#############################################################################\n\n";
    echo '</pre>';
*/
    ob_start();
    include $the_script;
    $buffer = ob_get_clean();;
    $buffer = str_replace("mc-cmd loaded.\n\n", '', $buffer);
    $base64 = base64_encode(str_replace("mc-cmd loaded.\n\n", '', $buffer));
    $base64_the_script = base64_encode(file_get_contents($the_script));
?>
    <div>The result is:</div>
    <textarea name="mc-cmd" cols=120 rows=24 readonly><?php echo $buffer; ?></textarea>
    <div style="padding:10px 0px 0px 0px;">
        <a href="data:text;base64,<?php echo $base64; ?>" download="wp-eval.out"><button>Download Result</button></a>
        This is useful when the result is a serialized PHP entity.
        Then <code>&lt;?php $entity = unserialize(file_get_contents('wp-eval.out')); ?&gt;</code>
    </div>
    <div style="padding:10px 0px 0px 0px;">
        <a href="data:text;base64,<?php echo $base64_the_script; ?>" download="mc-cmd.php"><button>Download Current Script</button></a>
        After edits the script on the server will be different from the script on your local disk. You can download the script on the server.
    </div>
<?php
}
?>
</body>
</html>
