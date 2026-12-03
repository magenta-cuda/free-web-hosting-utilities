#!/usr/bin/env php
<?php
# This will patch the curl command for any page on your WordPress website to load and run mc-cmd.php.
# You can obtain the curl command with cookies for a page on your website by using Firefox's
# "`Tools -> Browser Tools -> Web Developer Tools -> Network -> Copy Value -> Copy as cURL`".
# Save this value to a file and run fix-curl-cmd.php on that file to patch it to run mc-cmd.php.
# The first argument should the file with the saved curl command from firefox. The patched command is
# written to stdout which should be directed to a file named curl.cmd. $host and $command may need to
# be adjusted.

# $host = '.com';
$host = '.org';
# $command = '/wp-content/mc-cmd.php';
$command = '/wp/wp-content/mc-cmd.php';

if (isset($argv[2])) {
    $command = $argv[2];
}
$buffer = file_get_contents($argv[1]);
# $buffer = preg_replace('#-H#', "\\\n-H", $buffer);
$buffer = preg_replace('#' . str_replace('.', '\.', $host) . '/[^\']+\'#', "{$host}{$command}' --compressed", $buffer);
echo $buffer;
