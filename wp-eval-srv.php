<?php
require_once(__DIR__ . '/../wp-load.php');
if (!current_user_can('upload_files')) {
    die('You are not allowed to upload files. You must be logged in as an administrator to run this tool.');
}
?>
<html><body><pre>
<?php
# echo "upload request =\n";
# print_r($_FILES);
# echo "\n";
$uploaded = __DIR__ . '/uploaded.php';
rename($_FILES['mc-cmd_php']['tmp_name'], $uploaded);
$buffer = file_get_contents($uploaded);
$from = strpos($buffer, "####\n") + 5;
$to = strpos($buffer, "\n####", $from) + 1;
echo "The PHP code is:\n#############################################################################\n\n";
echo substr($buffer, $from, $to - $from);
echo "\nThe result is:\n#############################################################################\n";
ob_start();
include $uploaded;
$buffer = ob_get_clean();;
echo $buffer;
echo "\n#############################################################################\n\n";
$base64 = base64_encode(str_replace("mc-cmd loaded.\n\n", '', $buffer));
?>
</pre>
<a href="data:text;base64,<?php echo $base64; ?>" download="wp-eval.out"><button>Download Result</button></a>
This is useful when the result is a serialized PHP entity. Then <code>&lt;?php $entity = unserialize(file_get_contents('wp-eval.out')); ?&gt;</code>
<br />
<a href="<?php echo WP_CONTENT_URL; ?>/wp-eval-cli.php"><button>Back to wp-eval-cli.php</button></a>
</body></html>
