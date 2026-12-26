<?php

namespace App\Services;

use App\Models\Site;

class OwnershipVerifier
{
    public const FILE = '/.well-known/security-audit.txt';

    public function verify(Site $site): bool
    {
        return $this->dns($site) || $this->file($site);
    }

    protected function dns(Site $site): bool
    {
        $records = @dns_get_record(parse_url($site->url, PHP_URL_HOST), DNS_TXT) ?: [];

        return in_array("security-audit={$site->verification_token}", array_column($records, 'txt'), true);
    }

    public static function isPublic(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE) !== false
            && (int) explode('.', $ip)[0] < 224;
    }

    // IPv4 only. No redirects. The checked IP is pinned so DNS cannot change under us.
    protected function file(Site $site): bool
    {
        $host = parse_url($site->url, PHP_URL_HOST);
        $ips = gethostbynamel($host) ?: [];
        if (!$ips || count(array_filter($ips, [self::class, 'isPublic'])) !== count($ips)) {
            return false;
        }

        $body = '';
        $curl = curl_init($site->url . self::FILE);
        curl_setopt_array($curl, [
            CURLOPT_RESOLVE => ["$host:443:{$ips[0]}"],
            CURLOPT_PROXY => '',
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_WRITEFUNCTION => function ($c, $chunk) use (&$body) {
                $body .= $chunk;
                return strlen($body) > 1024 ? 0 : strlen($chunk);
            },
        ]);
        $ok = curl_exec($curl) && curl_getinfo($curl, CURLINFO_RESPONSE_CODE) === 200;

        return $ok && hash_equals($site->verification_token, trim($body));
    }
}
