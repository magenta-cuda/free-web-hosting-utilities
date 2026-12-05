#!/usr/bin/env php
<?php
$host = $argv[1];
$user = $argv[2];
$pass = $argv[3];
if ($argc < 6 || ($argc === 6 && $argv[4] !== 'raw')) {
    die("    {$argv[0]} host user pass raw 'command'\n"
        . "    {$argv[0]} host user pass local_dir remote_dir file\n"
        . "    {$argv[0]} host user pass local_dir remote_dir file0 file1 ...\n");
}
if ($argv[4] === 'raw') {
    $cmd = $argv[5];
} else {
    $local_dir = $argv[4];
    if ($local_dir === '.' || $local_dir === './') {
        $local_dir = getcwd() . '/';
    } else if ($local_dir[0] !== '/') {
        $local_dir = getcwd() . '/' . $local_dir;
    }
    $remote_dir = $argv[5];
    if (substr($remote_dir, -1) !== '/') {
        $remote_dir .= '/';
    }
}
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
if (!($conn = ftp_connect($host))) {
    die('ftp_connect() failed.');
}
if (!ftp_login($conn, $user, $pass)) {
    die('ftp_login() failed.');
}
ftp_pasv($conn, true);
if (isset($cmd)) {
    print_r(ftp_set_option($conn, FTP_USEPASVADDRESS, false));
    print_r(ftp_pasv($conn, true));
    print_r(ftp_raw($conn, 'STAT'));
    echo "${cmd}\n";
    if (strpos($cmd, 'NLST') === 0) {
        print_r(ftp_nlist($conn, substr($cmd, 5)));
    } else if (strpos($cmd, 'MLSD') === 0) {
        print_r(ftp_mlsd($conn, substr($cmd, 5)));
    } else if (strpos($cmd, 'PWD') === 0) {
        print_r(ftp_pwd($conn));
    } else if (strpos($cmd, 'LIST') === 0) {
        print_r(ftp_nlist($conn, substr($cmd, 5)));
    } else if (strpos($cmd, 'MKD') === 0) {
        print_r(ftp_mkdir($conn, substr($cmd, 4)));
    } else {
        print_r(ftp_raw($conn, $cmd));
    }
    echo "\n";
    ftp_close($conn);
    die();
}
if (isset($local_dir) && isset($remote_dir) && $argc >= 7) {
    for ($i = 6; $i < $argc; $i++) {
        echo "\nftp_put(): \"" . $local_dir . $argv[$i] . '" -> "' . $remote_dir . $argv[$i] . "\"\n";
        if (ftp_put($conn, $remote_dir . $argv[$i], $local_dir . $argv[$i], FTP_ASCII) === false) {
            die('ftp_put() failed.');
        }
    }
}
ftp_close($conn);
