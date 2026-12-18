<?php
// Raise when what a cached() call returns changes shape, so old files are not read.
const CACHE_FORMAT = 2;

/**
 * Keeps what is the same for every visitor (prices, platforms, calculators) in temporary files, so busy times
 * don't work it out again for each page view. Everything is dropped when services or prices change
 * (services_version), and is rebuilt the next time someone needs it.
 */
function cached(string $key, callable $make) {
    static $here = [];
    $dir = cache_dir();
    $file = $dir . '/' . preg_replace('~[^a-z0-9_-]~i', '_', $key) . '.cache';
    if (array_key_exists($file, $here)) return $here[$file];
    $raw = @file_get_contents($file);
    if ($raw !== false) {
        $value = @unserialize($raw, ['allowed_classes' => false]);
        if ($value !== false || $raw === serialize(false)) return $here[$file] = $value;
    }
    $value = $make();
    if (is_dir($dir) || @mkdir($dir, 0700, true)) {
        $tmp = $file . '.' . bin2hex(random_bytes(4));
        if (@file_put_contents($tmp, serialize($value)) !== false) @rename($tmp, $file) || @unlink($tmp);
    }
    return $here[$file] = $value;
}

function cache_dir(): string {
    static $dir = null;
    if ($dir !== null) return $dir;
    $base = rtrim(sys_get_temp_dir(), '/\\') . '/boostpanel-cache-' . substr(md5(__DIR__), 0, 8);
    $dir = $base . '/' . CACHE_FORMAT . '-' . services_version();
    if (!is_dir($dir)) { // a new version: clear out the old ones
        foreach (glob($base . '/*', GLOB_ONLYDIR) ?: [] as $old) {
            if ($old === $dir) continue;
            foreach (glob($old . '/*') ?: [] as $f) @unlink($f);
            @rmdir($old);
        }
    }
    return $dir;
}
