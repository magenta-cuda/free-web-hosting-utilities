<?php
# This script can be used to test if the your web host allows you to create files using file_put_contents() or using fopen() and fwrite().
# This script can also be used to test if the your web host allows you to upload files using '<input type="file">'.
# You can read or delete the test files you created (or any other files).
# You can test if unzip is possible by reading the first entry in a ZIP file.
# You can check for the existence of functions or classes.
# You can get the value of a configuration option.
# Input is truncated after MAX_RET_LEN bytes and unprintable characters except linefeeds are replaced by periods '.'.
# It can also be used to reset the psuedo error log file 'err-log.php'. See the README.md.
#
#        https://your.web.site/wp-content/file_put_contents.php?clr_err_log=1

?>
<!DOCTYPE html>
<html><body>
<?php
define('FILE_PERM', 0644);
define('DIR_PERM', 0755);
define('MAX_RET_LEN', 8192);
require_once(__DIR__ . '/../wp-load.php');

$my_url = (is_ssl() ? 'https://' : 'http://') . $_SERVER['SERVER_NAME'] . $_SERVER['REQUEST_URI'];
$my_url = ($off = strpos($my_url, '?')) !== false ? substr($my_url, 0, $off) : $my_url;
$file = '';
$dir = isset($_POST['upload']) ? $_POST['upload'] : '';
$post_file = isset($_POST['file']) ? $_POST['file'] : '';
$contents = isset($_POST['contents']) ? $_POST['contents'] : '';
$path = isset($_POST['$path']) ? $_POST['$path'] : '';
$name = isset($_POST['name']) ? $_POST['name'] : '';
$option = isset($_POST['option']) ? $_POST['option'] : '';
$max_ret_len = isset($_COOKIE['max_ret_len']) ? $_COOKIE['max_ret_len'] : MAX_RET_LEN;

if ($not_logged_in = !current_user_can('upload_files')) {
    echo '<div style="color:red;font-size:24px;font-weight:bold;">ERROR: You are not allowed to create files. You must be logged in as an administrator to run this tool.</div>';
    goto do_html;
}

function fix_dir(string $file_or_dir) : string {
    if (substr_compare($file_or_dir, 'WP_CONTENT_DIR', 0, 14) === 0 && (strlen($file_or_dir) === 14 || $file_or_dir[14] === '/')) {
        $file_or_dir = WP_CONTENT_DIR . substr($file_or_dir, 14);
    } else if (substr_compare($file_or_dir, 'WP_PLUGIN_DIR', 0, 13) === 0 && (strlen($file_or_dir) === 13 || $file_or_dir[13] === '/')) {
        $file_or_dir = WP_PLUGIN_DIR . substr($file_or_dir, 13);
    } else if (substr_compare($file_or_dir, 'ABSPATH', 0, 7) === 0 && (strlen($file_or_dir) === 7 || $file_or_dir[7] === '/')) {
        $file_or_dir = ABSPATH . substr($file_or_dir, 7);
    } else if ($file_or_dir === '.') {
        $file_or_dir = __DIR__;
    } else if ($file_or_dir[0] === '.' && $file_or_dir[1] === '/') {
        $file_or_dir = __DIR__ . substr($file_or_dir, 1);
    } else if ($file_or_dir[0] !== '/') {
        $file_or_dir = __DIR__ . "/{$file_or_dir}";
    }
    return $file_or_dir;
}

function rm_files(string $dir) : mixed {
    if (!is_dir($dir)) {
        return ['operation' => 'unlink', 'return-value' => @unlink($dir), 'file' => $dir];
    }
    foreach (scandir($dir) as $file) {
        if ($file === '.' || $file === '..') {
            continue;
        }
        if (($ret = rm_files($dir . '/' . $file))['return-value'] !== true) {
            return $ret;
        }
    }
    return ['operation' => 'rmdir', 'return-value' => @rmdir($dir), 'directory' => $dir];
}

$result = ['operation' => 'no-op', 'return-value' => -1];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['upload'])) {
    if (strlen($tmp = $_FILES['upload']['tmp_name']) === 0) {
        echo '<div style="color:red;font-size:24px;font-weight:bold;">ERROR: No file selected</div>';
    } else if (!isset($_POST['upload']) || (strlen($file = $dir = $_POST['upload']) === 0)) {
        echo '<div style="color:red;font-size:24px;font-weight:bold;">ERROR: To directory not specified</div>';
    } else if ($not_logged_in) {
    } else {
        $file = fix_dir($file);
        if ($file[strlen($file) - 1] !== '/') {;
            $file .= '/';
        }
        if (!file_exists($file) || !is_dir($file)) {
            echo "<div style=\"color:red;font-size:24px;font-weight:bold;\">ERROR: To directory \"{$file}\"does not exists</div>";
        } else {
            $file .= $_FILES['upload']['name'];
            $result = ['operation' => 'rename', 'return-value' => rename($tmp, $file)];
            if ($result['return-value']) {
                chmod($file, FILE_PERM);
            }
            echo "<div style=\"color:green;font-size:24px;font-weight:bold;\">File uploaded to \"{$file}\"</div>";
        }
    }
    goto do_html;
}

$base64 = false;
if (array_key_exists('read', $_GET) && array_key_exists('path', $_POST)) {
    $path = fix_dir($_POST['path']);
    if (!is_dir($path)) {
        try {
            $result = ['operation' => 'file_get_contents', 'return-value' => ($ret = @file_get_contents($path, false, null, 0, $max_ret_len)),
                       'return-length' => (is_string($ret) ? strlen($ret) : false), 'file' => $path, 'length' => $max_ret_len];
            if (strpos($ret, "\n") !== false) {
                $result['return-value'] = "\n{$ret}";
            }
            if (strlen($ret) === $max_ret_len) {
                $result['return-value'] .= ' ...';
            }
        } catch (Error $e) {
            echo "<div style=\"color:red;font-size:24px;font-weight:bold;\">ERROR: " . $e->getMessage() . "</div>";
        }
        echo '<div style="color:' . ($result['return-value'] !== false ? 'green' : 'red') . ';font-size:24px;font-weight:bold;">'
                . "file_get_contents(\"{$path}\") " . ($result['return-value'] !== false ? 'done' : 'failed') . '.</div>';
        if (array_key_exists('download', $_GET) && $ret !== false) {
            $base64 = base64_encode($ret);
        }
    } else {
        try {
            $result = ['operation' => 'scandir', 'return-value' => (($ret = @scandir($path)) !== false ? print_r($ret, true) : false),
                       'directory' => $path];
        } catch (Error $e) {
            echo "<div style=\"color:red;font-size:24px;font-weight:bold;\">ERROR: " . $e->getMessage() . "</div>";
        }
        echo '<div style="color:' . ($result['return-value'] !== false ? 'green' : 'red') . ';font-size:24px;font-weight:bold;">'
                . "scandir(\"{$path}\") " . ($result['return-value'] !== false ? 'done' : 'failed') . '.</div>';
    }
    goto do_html;
}

if (array_key_exists('unzip', $_GET) && array_key_exists('path', $_POST)) {
    $zipfile = $path = fix_dir($_POST['path']);
    try {
        $result = [];
        array_push($result, ['operation' => 'new ZipArchive', 'return-value' => (is_object($zip = new ZipArchive) ? get_class($zip) : $zip)]);
        array_push($result, ['operation' => 'ZipArchive::open', 'return-value' => ($ret = $zip->open($zipfile)), 'zipfile' => $zipfile]);
        if (array_key_exists('getfromindex', $_GET) && $ret === true) {
            array_push($result, ['operation' => 'ZipArchive::getFromIndex', 'return-value' => ($ret = $zip->getFromIndex(0, $max_ret_len)),
                                 'return-length' => (is_string($ret) ? strlen($ret) : false), 'zipfile' => $zipfile, 'index' => 0,
                                 'len' => $max_ret_len]);
            while (true) {
                if ($ret === false) {
                    break;
                }
                if (!is_string($ret) || strlen($ret) === 0) {
                    array_push($result, ['operation' => 'ZipArchive::statIndex', 'return-value' => "\n" . print_r($zip->statIndex(0), true),
                                         'index' => 0]);
                    break;
                }
                $last = count($result) - 1;
                if (strpos($ret, "\n") !== false) {
                    $result[$last]['return-value'] = "\n{$ret}";
                }
                if (strlen($ret) === $max_ret_len) {
                    $result[$last]['return-value'] .= ' ...';
                }
                break;
            }
        } else if (array_key_exists('extractto', $_GET) && $ret === true) {
            $mask = umask(~(DIR_PERM|FILE_PERM));
            array_push($result, ['operation' => 'ZipArchive::extractTo', 'return-value' => $zip->extractTo($pathto = dirname($zipfile)),
                                 'zipfile' => $zipfile, 'pathto' => $pathto]);
            umask($mask);
        }
        $zip->close();
    } catch (Error $e) {
        echo "<div style=\"color:red;font-size:24px;font-weight:bold;\">ERROR: " . $e->getMessage() . "</div>";
    }
    $last_result = $result[count($result) - 1];
    $success = ($last_result['operation'] === 'ZipArchive::open' && $last_result['return-value'] === true)
                       || ($last_result['operation'] === 'ZipArchive::getFromIndex' && $last_result['return-value'] !== false)
                       || ($last_result['operation'] === 'ZipArchive::statIndex' && $last_result['return-value'] !== false)
                       || ($last_result['operation'] === 'ZipArchive::extractTo' && $last_result['return-value'] === true);
    echo '<div style="color:' . ($success ? 'green' : 'red') . ';font-size:24px;font-weight:bold;">'
            . $last_result['operation'] . ($success ? ' done' : ' failed') . '.</div>';
    goto do_html;
}

if (array_key_exists('delete', $_GET) && array_key_exists('path', $_POST)) {
    $path = fix_dir($_POST['path']);
    try {
        $result = rm_files($path);
    } catch (Error $e) {
        echo "<div style=\"color:red;font-size:24px;font-weight:bold;\">ERROR: " . $e->getMessage() . "</div>";
    }
    echo '<div style="color:' . ($result['return-value'] !== false ? 'green' : 'red') . ';font-size:24px;font-weight:bold;">'
            . "{$result['operation']}(\"{$path}\") " . ($result['return-value'] !== false ? 'done' : 'failed') . '.</div>';
    goto do_html;
}

if (array_key_exists('mkdir', $_GET) && array_key_exists('path', $_POST)) {
    $path = fix_dir($_POST['path']);
    try {
        $result =['operation' => 'mkdir', 'return-value' => @mkdir($path, DIR_PERM, true), 'directory' => $path];
    } catch (Error $e) {
        echo "<div style=\"color:red;font-size:24px;font-weight:bold;\">ERROR: " . $e->getMessage() . "</div>";
    }
    echo '<div style="color:' . ($result['return-value'] !== false ? 'green' : 'red') . ';font-size:24px;font-weight:bold;">'
            . "{$result['operation']}(\"{$path}\") " . ($result['return-value'] !== false ? 'done' : 'failed') . '.</div>';
    goto do_html;
}

if (array_key_exists('exists', $_GET) && array_key_exists('name', $_POST)) {
    $name = $_POST['name'];
    if ($name === 'all-functions') {
        $result = ['operation' => 'get_defined_functions', 'return-value' => get_defined_functions()];
        goto do_html;
    }
    if ($name === 'all-classes') {
        $result = ['operation' => 'get_declared_classes', 'return-value' => get_declared_classes()];
        goto do_html;
    }
    $result = [];
    array_push($result, ['operation' => 'class_exists', 'return-value' => class_exists($name), 'name' => $name],
        ['operation' => 'function_exists', 'return-value' => function_exists($name), 'name' => $name]);
    goto do_html;
}

if (array_key_exists('ini_get', $_GET) && array_key_exists('option', $_POST)) {
    $option = $_POST['option'];
    if ($option === 'all') {
        try {
            $result = ['operation' => 'ini_get_all', 'return-value' => ini_get_all()];
        } catch (Error $e) {
            echo "<div style=\"color:red;font-size:24px;font-weight:bold;\">ERROR: " . $e->getMessage() . "</div>";
        }
        goto do_html;
    }
    $result = ['operation' => 'ini_get', 'return-value' => ini_get($option), 'option' => $option];
    goto do_html;
}

if (($parms_set = (count(array_intersect(($keys = array_keys($parms = array_merge($_GET, $_POST))), ['file', 'contents', 'clr_err_log'])) > 0))
        && (!array_key_exists('clr_err_log', $_GET) && ((!array_key_exists('file', $_GET) && !array_key_exists('file', $_POST))
            || (!array_key_exists('contents', $_GET) && !array_key_exists('contents', $_POST))))) {
    echo '<div style="color:red;font-size:24px;font-weight:bold;">ERROR: You must specify the "file" and "contents".</div>';
}

if ($parms_set) {
    if (array_key_exists('clr_err_log', $_GET)) {
        $file = WP_CONTENT_DIR . '/err-log.php';
        $contents = '<?php die("Illegal access"); ?>' . "\n";
    } else {
        if (strlen($file = $parms['file']) === 0) {
            echo '<div style="color:red;font-size:24px;font-weight:bold;">No file specified</div>';
        } else {
            $file = fix_dir($post_file = $file);
        }
        $contents = $parms['contents'];
    }
}

if (strlen($file) === 0 || $not_logged_in) {
} else if (array_key_exists('fwrite', $_GET)) {
    # put_contents from WP_Filesystem_Direct
    function put_contents(string $file, string $contents, mixed $mode = FILE_PERM) : array {
      $fp = @fopen( $file, 'wb' );

      if ( ! $fp ) {
        echo "<div style=\"color:red;font-size:24px;font-weight:bold;\">fopen({$file}) failed.</div>";
        return ['operation' => 'fopen', 'return-value' => $fp, 'file' => $file];
      }

      mbstring_binary_safe_encoding();

      $data_length = strlen( $contents );
      $bytes_written = fwrite( $fp, $contents );

      reset_mbstring_encoding();

      fclose( $fp );

      if ( $data_length !== $bytes_written ) {
        echo '<div style="color:red;font-size:24px;font-weight:bold;">fwrite() failed.</div>';
        return ['operation' => 'fwrite', 'return-value' => $bytes_written, 'data_length' => $data_length, 'file' => $file];
      }

      chmod( $file, $mode );

      echo '<div style="color:green;font-size:24px;font-weight:bold;">fwrite() done.</div>';
      return ['operation' => 'fwrite', 'return-value' => $bytes_written, 'data_length' => $data_length, 'file' => $file];
    }
    $result = put_contents($file, $contents, FILE_PERM);
} else {
    $result = ['operation' => 'file_put_contents', 'return-value' => file_put_contents($file, $contents), 'file' => $file];
    if ($result['return-value'] !== false) {
        chmod($file, FILE_PERM);
    }
    echo '<div style="color:' . ($result['return-value'] !== false ? 'green' : 'red') . ';font-size:24px;font-weight:bold;">file_put_contents() '
        . ($result['return-value'] !== false ? 'done' : 'failed') . '.</div>';
}
do_html:
?>
<div style="border:2px solid black;padding:8px 24px 8px;margin:8px;">
    <h4>Test file_put_contents() / fopen(),fwrite(),fclose()</h4>
    <form id="mc-form" action="place-holder" method="post" enctype="application/x-www-form-urlencoded">
        <textarea name="contents" cols=120 rows=8><?php echo ($contents !== '' ? $contents : 'Enter contents here'); ?></textarea>
        <div style="padding:8px 0px 0px 0px;">
            File: <input type="text" name="file" value="<?php echo $post_file; ?>">
            <button id="mc-submit" type="submit" style="display: none;"></button>
            <button onclick="document.getElementById('mc-form').action='<?php echo "{$my_url}?file_put_contents=1"; ?>';document.getElementById('mc-submit').click();">
                Test file_put_contents()
            </button>
            <button onclick="document.getElementById('mc-form').action='<?php echo "{$my_url}?fwrite=1"; ?>';document.getElementById('mc-submit').click();">
                Test fopen(), fwrite(), fclose()
            </button>
        </div>
        <div style="font-size:12px;padding-top:6px;">WP_CONTENT_DIR, WP_PLUGIN_DIR and ABSPATH will be replaced by their corresponding paths without the trailing slash. Relative paths are relative to the __DIR__ of this file.</div>
    </form>
</div>
<div style="border:2px solid black;padding:8px 24px 8px;margin:8px;">
    <h4>Test &lt;input type="file"&gt;</h4>
    <form action="<?php echo $my_url; ?>" method="post" enctype="multipart/form-data" style="padding: 0px 0px 0px 0px;">
        <div>
            Select File: <input type="file" name="upload">
            Upload To Directory: <input type="text" name="upload" value="<?php echo $dir; ?>">
            <button type="submit">Upload</button>
        </div>
        <div style="font-size:12px;padding-top:6px;">Free web hosting sites may restrict the types of files that can be uploaded. Try uploading a .zip file.</div>
    </form>
</div>
<div style="border:2px solid black;padding:8px 24px 8px;margin:8px;">
    <h4>Test Delete / Read / MkDir / Unzip File or Directory</h4>
    <form id="mc-form-read" action="<?php echo $my_url; ?>" method="post" enctype="multipart/form-data" style="padding: 0px 0px 0px 0px;">
        <div>
            File or Directory: <input type="text" name="path" value="<?php echo $file !== '' ? $file : $path; ?>" size=120>
        </div>
        <div style="margin-top:8px;padding-left:9em;">
            <button id="mc-submit-read" type="submit" style="display: none;"></button>
            <button onclick="document.getElementById('mc-form-read').action='<?php echo "{$my_url}?delete=1"; ?>';document.getElementById('mc-submit-read').click();">
                Delete
            </button>
            <button onclick="document.getElementById('mc-form-read').action='<?php echo "{$my_url}?read=1"; ?>';document.getElementById('mc-submit-read').click();">
                Read
            </button>
            <button onclick="document.getElementById('mc-form-read').action='<?php echo "{$my_url}?mkdir=1"; ?>';document.getElementById('mc-submit-read').click();">
                MkDir
            </button>
            <button onclick="document.getElementById('mc-form-read').action='<?php echo "{$my_url}?unzip=1&getfromindex=1"; ?>';
                             document.getElementById('mc-submit-read').click();">
                Get First Entry of Zip File
            </button>
            <button onclick="document.getElementById('mc-form-read').action='<?php echo "{$my_url}?unzip=1&extractto=1"; ?>';
                             document.getElementById('mc-submit-read').click();">
                Extract Zip File
            </button>
            <button onclick="document.getElementById('mc-form-read').action='<?php echo "{$my_url}?read=1&download=1"; ?>';
                             document.getElementById('mc-submit-read').click();">
                Download
            </button>
        </div>
    </form>
</div>
<div style="border:2px solid black;padding:8px 24px 8px;margin:8px;">
    <h4>Check if class or function exists</h4>
    <form action="<?php echo $my_url; ?>?exists" method="post" enctype="multipart/form-data" style="padding: 0px 0px 0px 0px;">
        <div>
            Name of Class or Function: <input type="text" name="name" value="<?php echo $name !== '' ? $name : 'ZipArchive'; ?>" size=100>
            <button type="submit">Check Existence</button>
        </div>
        <div style="font-size:12px;padding-top:6px;">Specifing name as 'all-functions' returns the output of get_defined_functions(). Specifying name as 'all-classes' returns the output of get_declared_classes().</div>
    </form>
</div>
<div style="border:2px solid black;padding:8px 24px 8px;margin:8px;">
    <h4>Get the value of a configuration option</h4>
    <form action="<?php echo $my_url; ?>?ini_get" method="post" enctype="multipart/form-data" style="padding: 0px 0px 0px 0px;">
        <div>
            Configuration option: <input type="text" name="option" value="<?php echo $option !== '' ? $option : 'error_log'; ?>" size=100>
            <button type="submit">Get Configuration Option</button>
        </div>
        <div style="font-size:12px;padding-top:6px;">Specifing option as 'all' returns the output of ini_get_all().</div>
    </form>
</div>
<?php
if (!$not_logged_in && (strlen($file) > 0 || (!array_key_exists('operation', $result) || $result['operation'] !== 'no-op'))) {
    if ($base64 !== false) {
        $download = basename(fix_dir($_POST['path']));
        echo <<<EOT
            <div style="padding-top:10px; padding-left:20px;">
                <a href="data:text;base64,{$base64}" download="{$download}">
                    <button style="background-color:lime; font-size:16px; padding:4px 8px;">Download {$download}</button>
                </a>
            </div>
EOT;
    }
    echo '<pre>';
    if (array_key_exists('operation', $result)) {
        $result = [$result];
    }
    ob_start();
    foreach ($result as $x) {
        print_r($x);
    }
#   echo preg_replace('/[^\x20-\x7E]/', '.', htmlspecialchars(str_replace(["Array\n", "(\n", ")\n"], ['', '', "\n"], ob_get_clean())));
    $regex = '/[\x00-\x09]|[\x0B-\x1F]|[\x7F-\xFF]/';
    echo preg_replace($regex, '.', htmlspecialchars(str_replace(["Array\n", "(\n", ")\n"], ['', '', "\n"], ob_get_clean())));
    if (strlen($file) > 0) {
        if (file_exists($file)) {
            echo "\nContents of file \"{$file}\" =\n";
            if (($buffer = @file_get_contents($file, false, null, 0, $max_ret_len)) !== false) {
#               echo preg_replace('/[^\x20-\x7E]/', '.', htmlspecialchars($buffer));
                echo preg_replace($regex, '.', htmlspecialchars($buffer)) . (strlen($buffer) === $max_ret_len ? ' ...' : '');
            } else {
                echo "file_get_contents() failed.\n";
            }
        } else {
            echo "\"{$file}\" does not exists.\n";
        }
    }
    echo "\n</pre>";
}
?>
</body></html>
