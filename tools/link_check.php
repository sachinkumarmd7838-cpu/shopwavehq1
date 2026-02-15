<?php
declare(strict_types=1);

// Simple link checker: scans PHP files for href/src attributes and reports missing local files
$root = dirname(__DIR__);
$patterns = [];

$rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
$files = [];
foreach ($rii as $f) {
    if ($f->isDir()) continue;
    $p = $f->getPathname();
    if (preg_match('/\\.php$/i', $p)) {
        $files[] = $p;
    }
}

$missing = [];

foreach ($files as $file) {
    $content = file_get_contents($file);
    if ($content === false) continue;

    // find href/src attributes
    if (preg_match_all('/(?:href|src)\s*=\s*(?:"([^"]+)"|\'([^\']+)\')/i', $content, $m, PREG_SET_ORDER)) {
        foreach ($m as $match) {
            $link = $match[1] !== '' ? $match[1] : ($match[2] ?? '');
            if ($link === null) {
                continue;
            }
            $link = trim($link);
            if ($link === '') continue;
            // skip external or special links
            if (preg_match('#^(https?:)?//#i', $link)) continue;
            if (preg_match('#^(mailto:|tel:|javascript:|#)#i', $link)) continue;

            // skip dynamic PHP-generated attributes (concatenation, echo, url_for(), PHP tags)
            if (preg_match('/<\?|\?=|\\.\s*e\(|url_for\(|<\?php|\$[A-Za-z_]/', $link)) {
                continue;
            }

            // strip query and fragment
            $clean = preg_replace('/[?#].*$/', '', $link);
            if ($clean === '') continue;

            // resolve path
            if (strpos($clean, '/') === 0) {
                // absolute to project root
                $target = $root . $clean;
            } else {
                $dir = dirname($file);
                $target = realpath($dir . DIRECTORY_SEPARATOR . $clean) ?: ($dir . DIRECTORY_SEPARATOR . $clean);
            }

            // normalize
            $target = str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $target);

            if (!file_exists($target)) {
                $missing[$file][] = $link;
            }
        }
    }
}

if (empty($missing)) {
    echo "No missing local links found.\n";
    exit(0);
}

echo "Missing local links report:\n\n";
foreach ($missing as $src => $links) {
    echo "In: " . substr($src, strlen($root) + 1) . "\n";
    foreach ($links as $l) {
        echo "  - " . $l . "\n";
    }
    echo "\n";
}

echo "Done.\n";
