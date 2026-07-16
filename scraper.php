<?php

require_once __DIR__ . '/db.php';
use GuzzleHttp\Client;

/**
 * Scrape metadata from a URL.
 */
function scrape_link_metadata(string $url): array
{
    $domain = scraper_extract_domain($url);
    $title = scraper_fetch_title($url, $domain);
    $favicon = "https://www.google.com/s2/favicons?domain={$domain}&sz=64";
    
    return [
        'title' => $title,
        'domain' => $domain,
        'favicon' => $favicon,
    ];
}

/**
 * Extract domain from URL.
 */
if (!function_exists('scraper_extract_domain')) {
    function scraper_extract_domain(string $url): string
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (!$host) {
            return 'unknown.com';
        }
        return preg_replace('/^www\./', '', $host);
    }
}

/**
 * Fetch HTML page title with 3s timeout.
 */
if (!function_exists('scraper_fetch_title')) {
    function scraper_fetch_title(string $url, string $fallback): string
    {
        try {
            $client = new Client([
                'timeout' => 3,
                'headers' => [
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                ]
            ]);
            $response = $client->get($url);

            if ($response->getStatusCode() === 200) {
                $html = (string)$response->getBody();
                if (preg_match('/<title>(.*?)<\/title>/is', $html, $matches)) {
                    $title = trim(html_entity_decode($matches[1], ENT_QUOTES, 'UTF-8'));
                    return strlen($title) > 100 ? substr($title, 0, 97) . '...' : $title;
                }
            }
        } catch (\Exception $e) {
            log_message('warning', 'Fetch title failed: ' . $e->getMessage());
        }

        $name = explode('.', $fallback)[0];
        return ucwords(str_replace(['-', '_'], ' ', $name));
    }
}
