<?php

namespace plugins;

/**
 * Fetches remote resources requested by templates or API callers.
 *
 * Replaces raw file_get_contents($url) calls, which accepted file://,
 * php://, phar:// and internal network addresses (SSRF / local file read).
 *
 * - only http and https
 * - host must resolve to public addresses only (set FETCH_ALLOW_PRIVATE=true
 *   in .env for installs that must call intranet services)
 * - the resolved IP is pinned for the connection (no DNS rebinding)
 * - redirects are not followed, size and time are capped
 *
 * Returns the body as a string, or false on any failure (same contract as
 * file_get_contents so callers keep their existing error handling).
 *
 * @package plugins
 */
class SafeFetch
{

    const MAX_BYTES = 20971520; // 20 MB
    const TIMEOUT = 20;

    /**
     * Boolean feature flag from .env ($_SERVER via Dotenv) or the process environment.
     * @param string $name
     * @return bool
     */
    public static function EnvFlag($name)
    {
        if (isset($_SERVER[$name])) {
            $value = $_SERVER[$name];
        } else if (isset($_ENV[$name])) {
            $value = $_ENV[$name];
        } else {
            $value = getenv($name);
        }
        return $value !== false && filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @param mixed $url
     * @return string|false
     */
    public static function Get($url)
    {
        if (!is_string($url) || $url === '') {
            return false;
        }

        $parts = parse_url($url);
        if ($parts === false || !isset($parts['scheme'], $parts['host'])) {
            return false;
        }
        $scheme = strtolower($parts['scheme']);
        if ($scheme !== 'http' && $scheme !== 'https') {
            return false;
        }
        $host = trim($parts['host'], '[]');
        $port = isset($parts['port']) ? (int)$parts['port'] : ($scheme === 'https' ? 443 : 80);

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips = [$host];
        } else {
            $ips = gethostbynamel($host);
            if ($ips === false || count($ips) === 0) {
                return false;
            }
        }

        if (!self::EnvFlag('FETCH_ALLOW_PRIVATE')) {
            foreach ($ips as $ip) {
                if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return false;
                }
            }
        }

        $pin = strpos($ips[0], ':') !== false ? '[' . $ips[0] . ']' : $ips[0];

        $ch = curl_init();
        $body = '';
        $tooLarge = false;
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RESOLVE => [sprintf('%s:%d:%s', $host, $port, $pin)],
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => self::TIMEOUT,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'anywhere-fetch',
            CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$body, &$tooLarge) {
                if (strlen($body) + strlen($chunk) > self::MAX_BYTES) {
                    $tooLarge = true;
                    return 0; // abort transfer
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        $ok = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($ok === false || $tooLarge || $status < 200 || $status >= 300) {
            return false;
        }
        return $body;
    }

}
