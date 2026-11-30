<?php

# No security because this script must be able to run on a partially installed website and should be removed after installation is completed.
# Intended for use when installing or updating Free Web Hosting Area websites after uploading files by ftp because copying will set the owner of
# the copied files to the server instead of the ftp user so the server will have write access to all the copied files.

if (!isset($_GET['src']) || !isset($_GET['dst'])) {
    die('src or dst not set');
}

$src = $_GET['src'];
$dst = $_GET['dst'];
$rm = isset($_GET['rm']);
$count = 0;

function do_files(string $src, string $dst, int &$count, bool $rm = false) : void {
    if (!is_dir($src)) {
        if (copy($src, $dst . '/' . basename($src)) === false) {
            die("copy('{$src}','{$dst}/" . basename($src) . '\') failed.');
        }
        ++$count;
        if ($rm) {
            unlink($src);
        }
        return;
    }
    $next_dst = $dst . '/' . basename($src);
    mkdir($next_dst);
    foreach (scandir($src) as $file) {
        if ($file === '.' || $file === '..') {
            continue;
        }
        do_files($src . '/' . $file, $next_dst, $count, $rm);
    }
    if ($rm) {
        rmdir($src);
    }
}

$source = __DIR__ . '/' . $src;
$target = __DIR__ . '/' . $dst;

foreach ([$source, $target] as $dir) {
    if (!file_exists($dir)) {
        die("{$dir} does not exists.");
    }
    if (!is_dir($dir)) {
        die("{$dir} is not a directory.");
    }
}

do_files($source, $target, $count, $rm);

die("{$count} files copies");

