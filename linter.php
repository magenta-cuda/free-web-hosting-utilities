<?php
# linter.php accepts PHP code as $_POST['mc-cmd'] text data from wp-eval-cli2.php, saves this to a file lint_in.php, runs phpstan or 'php -l'
# on lint_in.php. After the PHP code passes the lint test wp-eval-cli2.php can be called again with the cleaned PHP code using the query
# parameter 'return_url'. linter.php should be run as a HTTP server on your local machine, e.g., 'php -S localhost:8888'.

if (!isset($_GET['return_url'])) {
    die('linter.php must be called from wp-eval-cli2.php');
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
$my_url = (is_ssl() ? 'https://' : 'http://') . $_SERVER['SERVER_NAME'] . ':' . $_SERVER['SERVER_PORT']
              . str_replace(['&stan=1', '&php=1'], '', $_SERVER['REQUEST_URI']);
$stan = isset($_GET['stan']);
$php = isset($_GET['php']);
$the_script = __DIR__ . '/lint_in.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mc-cmd'])) {
    error_log("\$_POST['mc-cmd'] = \n" . $_POST['mc-cmd'] . "\n");
    file_put_contents($the_script, "<?php\n" . str_replace(['\\\'', '\"', "\r\n", '\\\\'], ['\'', '"', "\n", '\\'], $_POST['mc-cmd']));
} else {
    file_put_contents($the_script, "<?php\necho \"Hello World\\n\";");
}
$lint_command = $stan ? __DIR__ . "/phpstan.phar analyse --level=1 --no-progress {$the_script} 2>&1" : "php -l {$the_script}";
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
        <button id="mc-submit" type="submit" style="display:none;"></button>
        <button onclick="document.getElementById('mc-form').action='<?php echo "{$my_url}&stan=1"; ?>';document.getElementById('mc-submit').click();">
            Lint using phpstan
        </button>
        <button onclick="document.getElementById('mc-form').action='<?php echo "{$my_url}&php=1"; ?>';document.getElementById('mc-submit').click();">
            Lint using php -l
        </button>
        <button onclick="document.getElementById('mc-form').action='<?php echo $return_url; ?>';document.getElementById('mc-submit').click();">
            Upload and Run
        </button>
    </div>
</form>
<div>Linter returns:</div>
<textarea name="mc-cmd" cols=120 rows=24 readonly><?php echo "{$lint_command}\n\n{$lint_buffer}"; ?></textarea>
<?php

