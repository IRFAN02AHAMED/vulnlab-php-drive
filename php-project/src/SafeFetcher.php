<?php

namespace MiniDrive;

use GuzzleHttp\Client;
use GuzzleHttp\Psr7\LimitStream;

class SafeFetcher
{
    const MAX_BYTES = 5242880;

    public static function fetch($url)
    {
        $parts = parse_url($url);
        $host = trim($parts['host'] ?? '', '[]');
        $port = $parts['port'] ?? (($parts['scheme'] ?? '') === 'https' ? 443 : 80);
        if (!in_array($parts['scheme'] ?? '', ['http', 'https'], true) || $host === '' || !in_array($port, [80, 443], true)) {
            throw new \InvalidArgumentException('URL not allowed');
        }
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : self::resolve($host);
        if (!$ips || array_filter($ips, [self::class, 'isPrivate'])) {
            throw new \InvalidArgumentException('URL not allowed');
        }

        $options = [
            'verify' => true,
            'timeout' => 10,
            'connect_timeout' => 5,
            'allow_redirects' => false,
            'stream' => true,
            'on_headers' => function ($response) {
                if ((int) $response->getHeaderLine('Content-Length') > self::MAX_BYTES) {
                    throw new \RuntimeException('Response too large');
                }
            },
        ];
        if ($ips[0] !== $host) {
            $options['curl'] = [CURLOPT_RESOLVE => ["$host:$port:$ips[0]"]];
        }
        $body = (new Client())->get($url, $options)->getBody();
        $content = (new LimitStream($body, self::MAX_BYTES + 1))->getContents();
        if (strlen($content) > self::MAX_BYTES) {
            throw new \RuntimeException('Response too large');
        }
        return $content;
    }

    private static function resolve($host)
    {
        $records = @dns_get_record($host, DNS_A | DNS_AAAA) ?: [];
        return array_map(function ($r) {
            return $r['ip'] ?? $r['ipv6'];
        }, $records);
    }

    private static function isPrivate($ip)
    {
        return !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)
            || preg_match('/^(100\.(6[4-9]|[7-9]\d|1[01]\d|12[0-7])\.|::ffff:)/i', $ip);
    }
}
