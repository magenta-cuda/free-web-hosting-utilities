<?php

# get-hashes.php can also be used to search for 'some-string' in the PHP files (ends with .php) of directory 'some-dir'
# if the directory is not absolute it is relative to the parent directory of get-hashes.php
#
# php get-hashes.php some-dir search=some-string
# php get-hashes.php some-dir
# php get-hashes.php some-dir excludes=xxx,yyy
# php get-hashes.php some-dir includes=xxx,yyy
# php get-hashes.php some-dir serialize
#
# http://your.host.com/wp-content/get-hashes.php?dir=some-dir&search=some-string
# http://your.host.com/wp-content/get-hashes.php?dir=some-dir
# http://your.host.com/wp-content/get-hashes.php?dir=some-dir&excludes=xxx,yyy
# http://your.host.com/wp-content/get-hashes.php?dir=some-dir&serialize=1

if ($is_http_request = array_key_exists('REQUEST_URI', $_SERVER)) {
    require_once(__DIR__ . '/../wp-load.php');
    if (!current_user_can('upload_files')) {
        die('You are not allowed to read files. You must be logged in as an administrator to run this tool.');
    }
}

# array_find() does not exists for PHP < 8.4.0
if (!function_exists('array_find')) {
    /**
     * @param array<mixed, mixed> $array
     */
    function array_find(array $array, callable $callback) : mixed {
        foreach ($array as $k => $v) {
            if (call_user_func($callback, $v, $k)) {
                return $v;
            }
        }
        return null;
    }
}

$hashes = [];
$level = 0;
$found = [];

$dir = '';
$excludes = [];
$includes = [];
$search = false;
$limit = 8;
$serialize = false;
if ($is_http_request) {
    if (!isset($_GET['dir'])) {
        die('Query parameter "dir" not found.');
    }
    $dir = $_GET['dir'];
    $excludes = (isset($_GET['excludes'])) ? explode(',', $_GET['excludes']) : [];
    $includes = (isset($_GET['includes'])) ? explode(',', $_GET['includes']) : [];
    $search = (isset($_GET['search'])) ? $_GET['search'] : false;
    $limit = (isset($_GET['level'])) ? intval($_GET['level']) : 8;
    $serialize = isset($_GET['serialize']);
} else {
    if ($argc === 1) {
        die('Directory not specified.');
    }
    $dir = $argv[1];
    $excludes = (($v = array_find($argv, function(string $v, $k) {return substr_compare($v, 'excludes=', 0, 9) === 0;})) !== null)
            ? explode(',', substr($v, 9)) : [];
    $includes = (($v = array_find($argv, function(string $v, $k) {return substr_compare($v, 'includes=', 0, 9) === 0;})) !== null)
            ? explode(',', substr($v, 9)) : [];
    $search = (($v = array_find($argv, function(string $v, $k) {return substr_compare($v, 'search=', 0, 7) === 0;})) !== null)
            ? substr($v, 7) : false;
    $limit = (($v = array_find($argv, function(string $v, $k) {return substr_compare($v, 'level=', 0, 6) === 0;})) !== null)
            ? intval(substr($v, 6)) : 8;
    $serialize = in_array('serialize', $argv);
}
$dir = ($dir[0] !== '/') ? __DIR__ . "/{$dir}" : $dir;
if (!file_exists($dir) || !is_dir($dir)) {
    die("\"{$dir}\" does not exists.");
}

function do_files(string $dir) : void {
    global $level, $limit, $excludes;
    if (array_find($excludes, function(string $v, $k) use($dir) {return strpos($dir, $v) !== false;}) !== null) {
        return;
    }
    if (!is_dir($dir)) {
        do_file($dir);
        return;
    }
    if ($level ===  $limit) {
        return;
    }
    ++$level;
    foreach (scandir($dir) as $file) {
        if ($file === '.' || $file === '..') {
            continue;
        }
        do_files($dir . '/' . $file);
    }
    --$level;
}

function do_file(string $file) : void {
    global $includes, $search, $hashes, $found;
    if (count($includes) > 0 && array_find($includes, function(string $v, $k) use($file) {return strpos($file, $v) !== false;}) === null) {
        return;
    }
    if ($search) {
        if (strlen($file) > 4 && substr_compare($file, '.php', -4) === 0) {
            $offset = 0;
            do {
                if (($offset = strpos(($buffer = file_get_contents($file)), $search, $offset)) !== false) {
                    if (($count = preg_match_all("#$#m", substr($buffer, 0, $offset))) !== false) {
                        $found[] = "{$file}:{$count}";
                    }
                    $offset += strlen($search);
                }
            } while ($offset !== false);
        }
    } else {
        $hashes[$file] = hash_file('xxh3', $file);
    }
}

do_files($dir);
ksort($hashes);

if ($serialize) {
  	echo serialize($hashes);
  	die();
}
if ($is_http_request) {
?>
<html>
<body>
<pre>
<?php
}
if ($search) {
    if ($is_http_request) {
        echo 'Searching for "' . htmlspecialchars($search) . "\" found =\n";
    } else {
        echo "Searching for \"{$search}\" found =\n";
    }
    print_r($found);
} else {
    print_r($hashes);
}
if ($is_http_request) {
?>
</pre>
</body>
</html>
<?php
}
