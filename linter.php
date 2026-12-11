<?php
if (!isset($_GET['return_url'])) {
    die();
}

# is_ssl() is from wp-includes/load.php

function is_ssl() {
  if ( isset( $_SERVER['HTTPS'] ) ) {
    if ( 'on' === strtolower( $_SERVER['HTTPS'] ) ) {
      return true;
    }

    if ( '1' === (string) $_SERVER['HTTPS'] ) {
      return true;
    }
  } elseif ( isset( $_SERVER['SERVER_PORT'] ) && ( '443' === (string) $_SERVER['SERVER_PORT'] ) ) {
    return true;
  }

  return false;
}

$return_url = $_GET['return_url'];
$my_url = (is_ssl() ? 'https://' : 'http://') . $_SERVER['SERVER_NAME'] . ':' . $_SERVER['SERVER_PORT'] . $_SERVER['REQUEST_URI'];
$the_script = __DIR__ . '/lint_in.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mc-cmd'])) {
    error_log("\$_POST['mc-cmd'] = \n" . $_POST['mc-cmd'] . "\n");
    file_put_contents($the_script, "<?php\n" . str_replace(['\\\'', '\"', "\r\n", '\\\\'], ['\'', '"', "\n", '\\'], $_POST['mc-cmd']));
} else {
    file_put_contents($the_script, "<?php\necho \"Hello World\\n\";");
}
$lint_command = __DIR__ . "/phpstan.phar analyse --level=1 --no-progress {$the_script}";
$lint_buffer = '';
if (file_exists($the_script)) {
    ob_start();
    passthru($lint_command);
    $lint_buffer = ob_get_clean();
}
?>
<div>Enter WordPress PHP code in the box below:</div>
<form id="mc-form" action="place-holder" method="post" enctype="application/x-www-form-urlencoded">
    <textarea name="mc-cmd" cols=120 rows=8><?php echo substr(file_get_contents($the_script), 6); ?></textarea>
    <div style="padding:8px 0px 0px 0px;">
        <button id="mc-submit" type="submit"></button>
        <button onclick="document.getElementById('mc-form').action='<?php echo $my_url; ?>';document.getElementById('mc-submit').click();">
            Lint
        </button>
        <button onclick="document.getElementById('mc-form').action='<?php echo $return_url; ?>';document.getElementById('mc-submit').click();">
            Upload and Run
        </button>
    </div>
</form>
<div>Linter returns:</div>
<textarea name="mc-cmd" cols=120 rows=8 readonly><?php echo "{$lint_command}\n\n{$lint_buffer}"; ?></textarea>
<?php

