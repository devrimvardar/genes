<?php
// Bot policy counter. The .htaccess bot rule sends the requests it turns away here; this file counts them and answers
// 403 exactly like the plain rule did. Stored: day (UTC), host, bot name, number of blocked requests. Nothing else:
// no IP address, no user agent text, no URL. Files older than 31 days are deleted automatically.
// Switch it off: put "RewriteRule ^ - [F,L]" back in place of "RewriteRule ^ /botlog.php [L]" in .htaccess.
// Source of truth: webs/shared/botpolicy/botlog.php (copied to every site by apply.py).

$ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
$bots = array('HTTrack', 'Scrapy', 'WebCopier', 'SemrushBot', 'MJ12bot', 'DotBot', 'DataForSeoBot', 'BLEXBot', 'PetalBot', 'Bytespider', 'CCBot');
$hit = '';
foreach ($bots as $bot) {
    if (preg_match('~(?:^|[^a-z0-9])' . preg_quote($bot, '~') . '(?:$|[^a-z0-9])~i', $ua)) {
        $hit = $bot;
        break;
    }
}

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

// Anyone else who opens this address directly gets a plain 404 and is not counted.
if ($hit === '') {
    http_response_code(404);
    echo "Not found\n";
    exit;
}

http_response_code(403);
echo "Forbidden\n";

try {
    $host = strtolower(isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : '');
    $host = preg_replace('~:\d+$~', '', $host);
    if (strpos($host, 'www.') === 0) {
        $host = substr($host, 4);
    }
    if (!preg_match('~^[a-z0-9][a-z0-9.-]{1,78}$~', $host)) {
        $host = 'other';
    }

    $dir = __DIR__ . '/botlog';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $guard = $dir . '/.htaccess';
    if (!is_file($guard)) {
        @file_put_contents($guard, "# Counter files are read over FTP only.\nRequire all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
    }

    $file = $dir . '/blocks-' . gmdate('Y-m-d') . '.json';
    $isNew = !is_file($file);
    $fh = @fopen($file, 'c+');
    if ($fh) {
        if (flock($fh, LOCK_EX)) {
            $raw = stream_get_contents($fh);
            $data = ($raw === '' || $raw === false) ? array() : json_decode($raw, true);
            if (!is_array($data)) {
                $data = array();
            }
            $now = isset($data[$host][$hit]) ? (int) $data[$host][$hit] : 0;
            $data[$host][$hit] = $now + 1;
            ftruncate($fh, 0);
            rewind($fh);
            fwrite($fh, json_encode($data));
            fflush($fh);
            flock($fh, LOCK_UN);
        }
        fclose($fh);
    }

    // Once a day (when the day's file is created): drop counter files older than 31 days.
    if ($isNew) {
        $limit = gmdate('Y-m-d', time() - 31 * 86400);
        foreach ((array) glob($dir . '/blocks-*.json') as $old) {
            if (preg_match('~blocks-(\d{4}-\d{2}-\d{2})\.json$~', $old, $m) && $m[1] < $limit) {
                @unlink($old);
            }
        }
    }
} catch (Exception $e) {
    // Counting must never change the answer: the request is already answered with 403.
}
