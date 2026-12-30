#!/usr/bin/env -S php -d xdebug.start_with_request=yes
<?php
#
# diff-hashes.php unserializes and compares the output of two runs of get-hashes.php
#
#     php get-hashes.php some-dir1 serialize > some-dir1.hash
#     php get-hashes.php some-dir2 serialize > some-dir2.hash
#     php diff-hashes.php marker=mark-file some-dir1.hash some-dir2.hash | egrep 'IDN|DIF|DNE'
#     php diff-hashes.php marker=mark-file some-dir1.hash some-dir2.hash | egrep '^#'
#
# Where the mark-file is a file that uniquely exists in both some-dir1 and some-dir2.
# The mark-file is used to determine the root directory in some-dir1 and some-dir2.
# The root directory in some-dir1 is called the base directory and the root directory in some-dir2 is called the work directory.
# IDN means the hashes are equal, DIF means the hashes are different, DNE means the corresponding work file does not exists.
# New work files are not reported. You can get these by running diff-hashes.php again with the hash files switched.
#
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

if (substr_compare($argv[1],'marker=', 0, 7) === 0) {
    $marker = substr($argv[1], 7);
    $base_data = $argv[2];
    $work_data = $argv[3];
} else if ($argc === 5) {
    $base_data = $argv[1];
    $base_dir = $argv[2];
    $work_data = $argv[3];
    $work_dir = $argv[4];
} else {
    die('Invalid arguments');
}
echo __DIR__ . "/{$base_data}\n";
echo __DIR__ . "/{$work_data}\n";
$base = unserialize(file_get_contents(__DIR__ . "/{$base_data}"));
$work = unserialize(file_get_contents(__DIR__ . "/{$work_data}"));
# print_r($base);
if ($marker) {
    foreach (['base', 'work'] as $y) {
        $z = "{$y}_off";
        $$z = array_find(array_keys($$y), function ($v, $k) use ($marker) { return strpos($v, $marker) !== false; });
        $x = "{$y}_dirs";
        $$x = array_reverse(explode('/', trim(substr($$z, 0, strpos($$z, $marker)), '/')));
    }
    for ($i = 0, $l = min(count($base_dirs), count($work_dirs)); $i < $l; $i++) {
        if ($base_dirs[$i] !== $work_dirs[$i]) {
            break;
        }
    }
    foreach (['base', 'work'] as $x) {
        $w = "{$x}_dirs";
        $y = "{$x}_prefix";
        $z = "{$x}_off";
        $$y = '/' . implode('/', array_slice(array_reverse($$w), 0, count($$w) - $i)) . '/';
        $$z = strlen($$y);
        echo "{$y} = {$$y}\n";
    }
} else {
    echo array_keys($base)[0] . "\n";
    echo array_keys($work)[0] . "\n";
    $base_off = strpos(array_keys($base)[0], $base_dir) + strlen($base_dir);
    $work_off = strpos(array_keys($work)[0], $work_dir) + strlen($work_dir);
    $work_prefix = substr(array_keys($work)[0], 0, $work_off);
    echo "work_prefix = {$work_prefix}\n";
}
foreach ($base as $path => $hash) {
    $file = substr($path, $base_off);
    echo "    base: {$path} => {$base[$path]}\n";
    $work_file = "{$work_prefix}{$file}";
    echo "    work: {$work_file} => ";
    if (!isset($work[$work_file])) {
        echo "does not exists\n";
        $code = '#DNE';
        $status = "work file does not exists";
    } else if ($work[$work_file] !== $hash) {
        echo "{$work[$work_file]}\n";
        $code = '#DIF';
        $status = "work file is different";
    } else {
        echo "{$work[$work_file]}\n";
        $code = ' IDN';
        $status = "work file is identical";
    }
    echo "{$code}: {$file} => {$status}\n";
}
