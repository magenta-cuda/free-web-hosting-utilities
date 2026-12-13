<?php
#
# This is quick hack to avoid using FTP when you want to only upload a single file to your WordPress server
# and you are already logged in as an administrator.
#
require_once(__DIR__ . '/../wp-load.php');
if (!current_user_can('upload_files')) {
    die('You are not allowed to upload files. You must be logged in as an administrator to run this tool.');
}
$my_url = (is_ssl() ? 'https://' : 'http://') . $_SERVER['SERVER_NAME'] . $_SERVER['REQUEST_URI'];
print_r($_POST);
?>
<div style="border: 2px solid black;padding:8px;margin:8px;">
<div>Upload Action</div>
<form action="<?php echo $my_url; ?>" method="post" enctype="multipart/form-data" style="padding: 0px 0px 0px 0px;">
    <div><input type="text" name="mc-cmd" value="upload" style="display:none;"></div>
    <div style="padding:8px 0px 0px 0px;"><input type="file" name="mc-cmd.php"></div>
    <div style="padding:4px 8px 0px 0px;">directory on server: <input type="text" name="mc-to-dir"></div>
    <div style="padding:8px 0px 0px 0px;"><button type="submit">Upload the selected file to the directory on server</button></div>
</form>
<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['mc-cmd_php'])) {
    if (strlen($tmp = $_FILES['mc-cmd_php']['tmp_name']) === 0) {
        echo '<div style="color:red;font-size:24px;font-weight:bold;">ERROR: No file selected</div>';
    } else if (!isset($_POST['mc-to-dir']) || (strlen($to = $_POST['mc-to-dir']) === 0)) {
        echo '<div style="color:red;font-size:24px;font-weight:bold;">ERROR: To directory not specified</div>';
    } else {
        if ($to[0] === '.') {
            $to = __DIR__ . '/';
        } else if ($to[0] !== '/') {
            $to = __DIR__ . "/{$to}";
        }
        if ($to[strlen($to) - 1] !== '/') {;
            $to .= '/';
        }
        if (!file_exists($to) || !is_dir($to)) {
            echo "<div style=\"color:red;font-size:24px;font-weight:bold;\">ERROR: To directory \"{$to}\"does not exists</div>";
        } else {
            $to .= $_FILES['mc-cmd_php']['name'];
            rename($tmp, $to);
            echo "<div style=\"color:green;font-size:24px;font-weight:bold;\">File uploaded to \"{$to}\"</div>";
        }
    }
} 
?>
</div>
<div style="border:2px solid black;padding:8px;margin:8px;">
<div>Other Actions</div>
<form action="<?php echo $my_url; ?>" method="post" enctype="multipart/form-data" style="padding: 0px 0px 0px 0px;">
    <div>Action: <select name="mc-op">
        <option value="none">Please Select an Action</option>
        <option value="mkdir">Make Directory</option>
        <option value="unlink">Delete File or Directory</option>
        <option value="scandir">List Files in Directory</option>
    </select></div>
    <div style="padding:4px 8px 0px 0px;">Directory or File on server: <input type="text" name="mc-file"></div>
    <div style="padding:8px 0px 0px 0px;"><button type="submit">Do Action</div>
</form>
<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mc-op']) && isset($_POST['mc-file'])) {
    $file_or_dir = $_POST['mc-file'];
    if ($file_or_dir[0] !== '/') {
        $file_or_dir = __DIR__ . "/{$file_or_dir}";
    }
    switch ($_POST['mc-op']) {
    case 'mkdir':
        if (mkdir($file_or_dir, 0755, true)) {
            echo "<div style=\"color:green;font-size:24px;font-weight:bold;\">mkdir(\"{$file_or_dir}\") done.</div>";
        } else {
            echo "<div style=\"color:red;font-size:24px;font-weight:bold;\">mkdir(\"{$file_or_dir}\") failed.</div>";
        }
        break;
    case 'unlink':
        if (unlink($file_or_dir)) {
            echo "<div style=\"color:green;font-size:24px;font-weight:bold;\">unlink(\"{$file_or_dir}\") done.</div>";
        } else {
            echo "<div style=\"color:red;font-size:24px;font-weight:bold;\">unlink(\"{$file_or_dir}\") failed.</div>";
        }
        break;
    case 'scandir':
        echo implode(', ', scandir($file_or_dir));
        break;
    }
}
?>
</div>

