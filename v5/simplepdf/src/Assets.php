<?php
namespace CodePug\SimplePDF;

/** Resolve bounded raster images through WordPress, never through Dompdf's network client. */
final class Assets
{
    public static function embed(string $html): string
    {
        $cache = [];
        $bytes = 0;
        $resolve = static function (string $url) use (&$cache, &$bytes): string {
            $url = html_entity_decode(trim($url), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (strpos($url, 'data:image/') === 0) return $url;
            if (isset($cache[$url])) return $cache[$url];
            if (count($cache) >= 20 || $bytes >= 10 * 1024 * 1024) return '';
            $cache[$url] = '';
            if (strpos($url, '//') === 0) $url = 'https:' . $url;
            elseif (strpos($url, '/') === 0) $url = home_url($url);
            if (!preg_match('~^https?://~i', $url)) return '';
            $uploads = wp_upload_dir();
            $content = false;
            // Same-site uploads also work on private intranets, without an HTTP loopback.
            if (strpos($url, trailingslashit($uploads['baseurl'])) === 0) {
                $path = realpath($uploads['basedir'] . '/' . rawurldecode(substr(explode('?', $url, 2)[0], strlen(trailingslashit($uploads['baseurl'])))));
                $root = realpath($uploads['basedir']);
                if ($path && $root && strpos($path, $root . DIRECTORY_SEPARATOR) === 0 && is_file($path) && filesize($path) <= 3 * 1024 * 1024) $content = file_get_contents($path);
            } else {
                $response = wp_safe_remote_get($url, ['timeout'=>5, 'redirection'=>3, 'limit_response_size'=>3 * 1024 * 1024]);
                if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) $content = wp_remote_retrieve_body($response);
            }
            if (!is_string($content) || $content === '') return '';
            $image = @getimagesizefromstring($content);
            if (!$image || !in_array($image['mime'] ?? '', ['image/png','image/jpeg','image/gif'], true) || $image[0] * $image[1] > 16000000) return '';
            $bytes += strlen($content);
            return $cache[$url] = 'data:' . $image['mime'] . ';base64,' . base64_encode($content);
        };
        $html = preg_replace_callback('~(<img\b[^>]*\bsrc\s*=\s*)(["\'])(.*?)\2~is', static fn($m) => $m[1] . $m[2] . esc_attr($resolve($m[3])) . $m[2], $html);
        return preg_replace_callback('~url\(\s*(["\']?)(.*?)\1\s*\)~is', static fn($m) => 'url("' . $resolve($m[2]) . '")', $html);
    }
}
