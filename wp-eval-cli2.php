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
# This script loads the template file mc-cmd2.php which musts exists in the same directory.
# This script can call linter.php to lint the PHP code using phpstan or 'php -l'. The URL of
# linter.php is specified by $lint_url which is hardcoded below and may need adjusting.

require_once(__DIR__ . '/../wp-load.php');
if (!current_user_can('upload_files')) {
    die('You are not allowed to upload files. You must be logged in as an administrator to run this tool.');
}
?>
<html><body>
<?php
$my_url = (is_ssl() ? 'https://' : 'http://') . $_SERVER['SERVER_NAME'] . $_SERVER['REQUEST_URI'];
$lint_url = 'http://localhost:8888/?return_url=' . $my_url;
$template = __DIR__ . "/mc-cmd2.php";
$the_script = __DIR__ . "/mc-cmd-xxx.php";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['mc-cmd']) || isset($_FILES['mc-cmd_php']))) {
    if (isset($_POST['mc-cmd'])) {
        $the_code = str_replace(['\\\'', '\"', "\r\n", '\\\\'], ['\'', '"', "\n", '\\'], $_POST['mc-cmd']);
    } else if (isset($_FILES['mc-cmd_php'])) {
        if (strlen($_FILES['mc-cmd_php']['tmp_name']) > 0) {
            $the_code = file_get_contents($_FILES['mc-cmd_php']['tmp_name']);
            unlink($_FILES['mc-cmd_php']['tmp_name']);
        } else {
            echo '<div style="color:red;font-size:24px;font-weight:bold;">ERROR: No file selected</div>';
        }
    }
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
    $base64_the_wrapped_script = base64_encode($buffer);
    $from = strpos($buffer, "####\n") + 5;
    $to = strpos($buffer, "\n####", $from) + 1;
    $buffer = substr($buffer, $from, $to - $from);
    $base64_the_script = base64_encode($buffer);
}
?>
<div>Enter WordPress PHP code in the box below:</div>
<form id="mc-form" action="place-holder" method="post" enctype="application/x-www-form-urlencoded">
    <textarea name="mc-cmd" cols=120 rows=8><?php echo $buffer; ?></textarea>
    <div style="padding:8px 0px 0px 0px;">
        <button id="mc-submit" type="submit" style="display: none;"></button>
        <button onclick="document.getElementById('mc-form').action='<?php echo "{$lint_url}&stan=1"; ?>';document.getElementById('mc-submit').click();">
            Lint using phpstan
        </button>
        <button onclick="document.getElementById('mc-form').action='<?php echo "{$lint_url}&php=1"; ?>';document.getElementById('mc-submit').click();">
            Lint using php -l
        </button>
        <button onclick="document.getElementById('mc-form').action='<?php echo $my_url; ?>';document.getElementById('mc-submit').click();">
            Upload and Run
        </button>
    </div>
</form>
<form action="/wp-content/wp-eval-cli2.php" method="post" enctype="multipart/form-data" style="padding: 0px 0px 0px 0px;">
    <div><input type="file" name="mc-cmd.php"><button type="submit">Browse to and Load Input from File on your Local Disk</button></div>
</form>
<?php
if (file_exists($the_script)) {
    ob_start();
    include $the_script;
    $buffer = ob_get_clean();;
    $base64 = base64_encode(str_replace("mc-cmd loaded.\n\n", '', $buffer));
?>
    <div>The result is:</div>
    <textarea name="mc-cmd" cols=120 rows=24 readonly><?php echo $buffer; ?></textarea>
    <div style="padding: 10px 0px 0px 0px;">
        <a href="data:text;base64,<?php echo $base64; ?>" download="wp-eval.out"><button>Download Result</button></a>
        This is useful when the result is a serialized PHP entity.
        Then <code>&lt;?php $entity = unserialize(file_get_contents('wp-eval.out')); ?&gt;</code>
    </div>
    <div style="padding:10px 0px 0px 0px;">
        <a href="data:text;base64,<?php echo $base64_the_script; ?>" download="mc-cmd.php"><button>Download the PHP code</button></a>
        Save the PHP code to a local file on your disk.
    </div>
    <div style="padding:10px 0px 0px 0px;">
        <a href="data:text;base64,<?php echo $base64_the_wrapped_script; ?>" download="mc-wrapped-cmd.php"><button>Download executable code</button></a>
        The PHP code is not directly executable. It needs to be embedded in a wrapper. The wrapper loads WordPress and verifies the user is logged in.
    </div>
<?php
}
?>
</body></html>
