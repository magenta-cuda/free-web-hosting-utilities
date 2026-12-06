#!/usr/bin/env php
<?php
$host = $argv[1];
$user = $argv[2];
$pass = $argv[3];
if ($argc < 6 || ($argc === 6 && ($argv[4] !== 'raw') && $argv[4] !== 'include')) {
    die(  "    {$argv[0]} host user pass raw 'command'\n"
        . "    {$argv[0]} host user pass local_dir remote_dir file\n"
        . "    {$argv[0]} host user pass local_dir remote_dir file0 file1 ...\n"
        . "    {$argv[0]} host user pass local_dir remote_dir DELE file0 file1 ...\n"
        . "    {$argv[0]} - - - - - file0 file1 ...\n"
        . "    {$argv[0]} host user pass include file\n");
}
if ($argv[1] === '-' && $argv[2] === '-' && $argv[3] === '-') {
    require_once __DIR__ . '/ftp-conf.php';
}
if ($argv[4] === 'include') {
    $include = $argv[5];
} else if ($argv[4] === 'raw') {
    $cmd = strtoupper($argv[5]);
} else {
    if ($argv[4] !== '-') {
        $local_dir = $argv[4];
        if ($local_dir === '.' || $local_dir === './') {
            $local_dir = getcwd() . '/';
        } else if ($local_dir[0] !== '/') {
            $local_dir = getcwd() . '/' . $local_dir;
        }
    }
    if ($argv[5] !== '-') {
        $remote_dir = $argv[5];
        if (substr($remote_dir, -1) !== '/') {
            $remote_dir .= '/';
        }
    }
}

/*
if (isset($local_dir) && isset($remote_dir) && $argc === 7) {
    $content = file_get_contents("{$local_dir}{$argv[6]}");
    if (!is_string($content)) {
        die("file_get_contents('{$local_dir}{$argv[6]}') failed.");
    }
    $target = "ftp://{$user}:{$pass}@{$host}" . ($remote_dir[0] === '/' ? '' : '/') . "{$remote_dir}{$argv[6]}";
    echo "Trying file_put_contents('{$target}', ...)\n";
    flush();
    # This will probably fail on most hosts as file_put_contents() uses FTP active mode requiring the host to accept incoming connections.
    if (file_put_contents($target, $content) !== false) {
        # Success, so we are done.
        die();
    }
    echo "file_put_contents('{$target}', ...) failed, Retry with FTP\n";
}
*/

echo "ftp_connect('{$host}') ...\n";
if (!($conn = ftp_connect($host))) {
    die("ftp_connect('{$host}') failed.\n");
}
echo "ftp_login(..., '{$user}', ...) ...\n";
if (!ftp_login($conn, $user, $pass)) {
    die("ftp_login(..., '{$user}', ...) failed.\n");
}
echo 'ftp_raw($conn, "STAT") = ';
print_r(ftp_raw($conn, 'STAT'));
echo "\n";
echo 'ftp_set_option($conn, FTP_USEPASVADDRESS, false) = ';
print_r(ftp_set_option($conn, FTP_USEPASVADDRESS, false));
echo "\n";
ftp_pasv($conn, true);

function do_cmd(FTP\Connection $conn, string $cmd, string $remote_dir) : mixed {
    echo "${cmd}\n";
    if (strpos($cmd, 'NLST') === 0) {
        print_r($result = ftp_nlist($conn, strlen($cmd) > 5 ? substr($cmd, 5) : $remote_dir));
    } else if (strpos($cmd, 'MLSD') === 0) {
        print_r($result = ftp_mlsd($conn, strlen($cmd) > 5 ? substr($cmd, 5) : $remote_dir));
    } else if (strpos($cmd, 'PWD') === 0) {
        print_r($result = ftp_pwd($conn));
    } else if (strpos($cmd, 'LIST') === 0) {
        print_r($result = ftp_nlist($conn, strlen($cmd) > 5 ? substr($cmd, 5) : $remote_dir));
    } else if (strpos($cmd, 'MKD') === 0) {
        print_r($result = ftp_mkdir($conn, substr($cmd, 4)));
    } else if (strpos($cmd, 'RMD') === 0) {
        print_r($result = ftp_rmdir($conn, substr($cmd, 4)));
    } else {
        print_r($result = ftp_raw($conn, $cmd));
    }
    echo "\n";
    return $result;
}

if (isset($cmd)) {
    do_cmd($conn, $cmd, $remote_dir);
}

/**
 * @param array<int, string> $files
 */
function do_mput(FTP\Connection $conn, string $local_dir, string $remote_dir, array $files) : bool {
    $cmd = 'STOR';
    if (in_array(strtoupper($files[0]), ['DELE'])) {
        $cmd = strtoupper($files[0]);
        array_shift($files);
    }
    foreach ($files as $file) {
        if ($cmd === 'STOR') {
            echo "ftp_put(): \"" . $local_dir . $file . '" -> "' . $remote_dir . $file . '"';
            if (ftp_put($conn, $remote_dir . $file, $local_dir . $file, FTP_ASCII) === false) {
                echo " failed.\n";
                return false;
            }
            echo " done.\n";
        } else if ($cmd === 'DELE') {
            echo "ftp_delete(): '{$remote_dir }{$file}'";
            if (ftp_delete($conn, "{$remote_dir}{$file}") === false) {
                echo " failed.\n";
                return false;
            }
            echo " done.\n";
        }
    }
    return true;
}

if (isset($local_dir) && isset($remote_dir) && $argc >= 7) {
    do_mput($conn, $local_dir, $remote_dir, array_slice($argv, 6));
}

if (isset($include)) {
    require_once __DIR__ . "/{$include}";
}

ftp_close($conn);
die();

