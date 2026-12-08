#!/usr/bin/env php
<?php
#
# wp-eval.php
# wp-eval.php - - - output=curl.out
#
# This will edit, lint, upload and run the file 'mc-cmd.php'.
# This includes (or loads) the files: 'mc-cmd.php', 'wp-eval-conf.php' and 'curl.cmd' which must be found in the same directory.
#
#    mc-cmd.php       - contains a template that you can fill with the PHP code that you want to run on the HTTP server.
#    wp-eval-conf.php - contains the FTP credentials.
#    curl.cmd         - contains the curl command to run mc-cmd.php on the HTTP server. See fix-curl-cmd.php
#
# Since 'php -l' is not very specific wp-eval.php will optionally run 'phpstan.phar analyse'. Answer 'n' if have not installed
# phpstan or prefer to skip this time consuming step. This script assumes phpstan is installed in the same directory. Adjust
# $phpstan if this is not the case.
#
# Since, it would be dangerous for anybody to be able to execute mc-cmd.php. mc-cmd.php checks that the user is logged in with
# administrative privileges. This means curl commands must send the HTTP cookies for the current WordPress session.
# Firefox can give you the curl command for a web page on your site. fix-curl-cmd.php can patch this curl command to load
# mc-cmd.php instead. See fix-curl-cmd.php.
#
# In practice wp-eval.php turns out to be less than ideal. Both FTP and curl runs slowly on "Free Web Hosting Area" servers.
# Further, there is the hassle of providing the credentials for FTP and the cookies for curl. I wrote wp-eval-cli.php and
# wp-eval-srv.php which uses only HTTP in the browser as a replacement that is faster and avoids the hassle of providing
# FTP credentials and HTTP cookies. It is not as capable because curl can send its output directly into a file, e.g. the PHP
# code could return a serialized PHP object or a serialized PHP array which you can unserialize back into a PHP object or PHP
# array (using the 'output=curl.out' option).

# $editor = 'geany';
# $editor = 'vim';
$editor = 'nano';

$phpstan = './phpstan.phar';

$host = '';
$dir = '/wp-content/';
$ftp_host = '';
$user = '';
$pass = '';
$ftp_dir = '/wp-content/';
$user_agent = 'Mozilla/5.0 (X11; Linux x86_64; rv:140.0) Gecko/20100101 Firefox/140.0';

include './wp-eval-conf.php';

if ($argc >= 4) {
    $host = $argv[1] !== '-' ? $argv[1] : $host;
    $user = $argv[2] !== '-' ? $argv[2] : $user;
    $pass = $argv[3] !== '-' ? $argv[3] : $pass;
    if ($argc >= 5) {
        for ($i = 4; $i < $argc; $i++) {
            if (($j = strpos($argv[$i], '=')) !== false) {
                $var = substr($argv[$i], 0, $j);
                $val = substr($argv[$i], $j + 1);
                echo "{$var} = {$val}\n";
                $$var = $val;
            }
        }
    }
}

while (true) {
    $cmd = "{$editor} mc-cmd.php";
    echo "\$ {$cmd}\n";
    passthru($cmd, $ret);
    $cmd = 'php -l mc-cmd.php';
    echo "\$ {$cmd}\n";
    system($cmd, $ret);
    if (!$ret) {
        break;
    }
    echo "'{$cmd}' failed, Run phpstan for a more detailed error report? (y or n) > ";
    if (is_string($ans = fgets(STDIN)) && strtolower(substr(trim($ans), 0, 1))  === 'n') {
        continue;
    }
    $cmd = "{$phpstan} analyze --level=8 mc-cmd.php";
    echo "\$ {$cmd}\n";
    system($cmd, $ret);
    if (!$ret) {
        break;
    }
    echo "Ignore errors and continue? No will open {$editor} again. (y or n) > ";
    if (is_string($ans = fgets(STDIN)) && strtolower(substr(trim($ans), 0, 1))  === 'y') {
        break;
    }
}

echo "Starting FTP session to upload 'mc-cmd.php...\n";
if ($ftp_host === '') {
    if (substr_compare($host, 'https://', 0) === 0) {
        $ftp_host = substr($host, 8);
    } else if (substr_compare($host, 'http://', 0) === 0) {
        $ftp_host = substr($host, 7);
    }
}
if (!($conn = ftp_connect($ftp_host))) {
    die("ftp_connect('{$ftp_host}') failed.\n");
}
if (!ftp_login($conn, $user, $pass)) {
    die("ftp_login() failed.\n");
}
ftp_pasv($conn, true);
echo 'ftp_pwd(): ' . ftp_pwd($conn) . "\n";
$list = ftp_nlist($conn, $ftp_dir);
# print_r($list);
if ($list === false || !in_array("{$ftp_dir}plugins", $list)) {
    die("\$ftp_dir = '{$ftp_dir}' either does not exists or is the wrong directory as it does not contain a 'plugins' entry.");
}
$remote = $ftp_dir . 'mc-cmd.php';
echo "ftp_delete(, '{$remote}') = ";
print_r(ftp_delete($conn, $remote));
echo "\n";
$path = __DIR__ . '/mc-cmd.php';
echo "ftp: \"{$path}\" -> \"{$remote}\"\n";
if (ftp_put($conn, $remote, $path, FTP_ASCII) === false) {
    die("ftp_put(, {$remote}, {$path},) failed.");
}
# print_r(ftp_nlist($conn, $ftp_dir));
ftp_close($conn);

$url = "{$host}{$dir}mc-cmd.php";
$curl_ret = false;
if (function_exists('curl_init')) {
    $curl = curl_init($url);
    # Currently, the following will always fail since 'mc-cmd.php' verifies that the user has admin access.
    # However, it can work if you edit 'mc-cmd.php' and remove the logged in verification.
    curl_setopt($curl, CURLOPT_USERAGENT, $user_agent);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    if (($buffer = curl_exec($curl)) !== false) {
        if (strpos($buffer, 'mc-cmd loaded') !== false) {
            echo $buffer;
            die();
        }
    }
} else {
    echo "curl_init() does not exists, using passthru('curl ...') instead.\n";
}
$using_curl_cmd_from_file = false;
while (true) {
    # See 'fix-curl-cmd.php' for instructions on how to build 'curl.cmd'.
    if (file_exists($file = __DIR__ . '/curl.cmd')) {
        $cmd = file_get_contents($file);
        $using_curl_cmd_from_file = true;
    } else {
        # Currently, the following will always fail since 'mc-cmd.php' verifies that the user has admin access, i.e., cookies are required.
        # However, it can work if you edit 'mc-cmd.php' and remove the logged in verification.
        $accept = 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8';    /* */
        $accept_language = 'en-US,en;q=0.5';
        $accept_encoding = 'gzip, deflate, br, zstd';
        $cmd = "curl -L -b /dev/null {$url} --compressed"
                   . " -H 'User-Agent: {$user_agent}' -H 'Accept: {$accept}' -H 'Accept-Language: {$accept_language}'"
                   . " -H 'Accept-Encoding: {$accept_encoding}' -H 'Upgrade-Insecure-Requests: 1'";
    }
    if (is_string($output)) {
        if ($output[0] !== '/') {
            $output = __DIR__ . "/{$output}";
        }
        $cmd = str_replace('--compressed', "--compressed --output {$output}", $cmd);
        echo "curl output redirected to'{$output}\n";
    }
    # echo "{$cmd}\n";
    ob_start();
    passthru($cmd, $curl_ret);
    $buffer = ob_get_clean();
    if ($curl_ret === 0 && (!isset($output) && strpos($buffer, 'mc-cmd loaded') !== false)
            || (isset($output) && strpos(file_get_contents($output), 'mc-cmd loaded') !== false)) {
        if (!isset($output)) {
            echo $buffer;
        } else {
            file_put_contents($output, str_replace("mc-cmd loaded.\n\n", '', file_get_contents($output)));
        }
        die("\ndone\n");
    }
    if ($using_curl_cmd_from_file) {
        echo "curl() using '{$file}' failed. The cookies in file '{$file}' may be stale. Update and try again? (y or n) >";
        if (fgets(STDIN)[0] !== 'y') {
            break;
        }
    } else {
        break;
    }
}

# if curl fails then run mc-cmd.php using firefox.
# For idealogical reasons I refuse to use chrome or its derivatves but of course this will work with chrome or its descendants.
echo 'curl(\'' . substr($cmd, 0, 64) . "...') failed, redirecting to firefox.\n";

system("firefox {$url}?html=1");
