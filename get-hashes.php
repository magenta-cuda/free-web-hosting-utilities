<?php

# php get-hashes.php some-dir
# php get-hashes.php some-dir serialize
# php get-hashes.php some-dir search=some-string

$hashes = [];
$level = 0;
$found = [];
$is_http_request = array_key_exists('REQUEST_URI', $_SERVER);

if ($is_http_request) {
    if (!isset($_GET['dir'])) {
        die('Query parameter "dir" not found.');
    }
} else {
    if ($argc === 1) {
        die('Directory not specified.');
    }
}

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

$search = ($is_http_request && isset($_GET['search'])) ? $_GET['search']
            : ((!$is_http_request && ($v = array_find($argv, function(string $v, $k) {return substr_compare($v, 'search=', 0, 7) === 0;})))
                ? substr($v, 7) : false);

$limit = ($is_http_request && isset($_GET['level'])) ? intval($_GET['level'])
            : ((!$is_http_request && ($v = array_find($argv, function(string $v, $k) {return substr_compare($v, 'level=', 0, 6) === 0;})))
                ? intval(substr($v, 6)) : 8);

function do_files(string $dir) : void {
    global $level, $limit;
    if (!is_dir($dir)) {
        do_file($dir);
        return;
    }
    if (++$level > $limit) {
        return;
    }
    foreach (scandir($dir) as $file) {
        if ($file === '.' || $file === '..') {
            continue;
        }
        do_files($dir . '/' . $file);
    }
    --$level;
}

function do_file(string $file) : void {
    global $search, $hashes, $found;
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

do_files(__DIR__ . '/' . ($is_http_request ? $_GET['dir'] : $argv[1]));
ksort($hashes);

if (($is_http_request && isset($_GET['serialize'])) || (!$is_http_request && in_array('serialize', $argv))) {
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
