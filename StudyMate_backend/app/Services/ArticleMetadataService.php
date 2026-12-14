<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ArticleMetadataService
{
    public const DEFAULT_THUMBNAIL = '/images/news-default.svg';

    public function fetch(string $url): array
    {
        $url = $this->normalizeUrl($url);
        $startedAt = microtime(true);
        $deadline = $startedAt + 12.0;
        $html = '';
        $httpStatus = null;
        $redirectCount = 0;
        $fallbackUsed = false;

        while (true) {
            $remaining = $this->remainingTimeout($deadline);
            if ($remaining === null) {
                throw new RuntimeException('Waktu pengambilan metadata berita habis.');
            }

            $response = null;
            $httpStartedAt = microtime(true);
            try {
                $httpOptions = ['allow_redirects' => false];
                $caBundle = config('services.news_metadata.ca_bundle');
                if (is_string($caBundle) && $caBundle !== '' && is_file($caBundle)) {
                    $httpOptions['verify'] = $caBundle;
                }
                $response = Http::withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
                    'Accept' => 'text/html,application/xhtml+xml',
                    'Accept-Language' => 'id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7',
                ])
                    ->connectTimeout(min(3.0, $remaining))
                    ->timeout(min(8.0, $remaining))
                    ->withOptions($httpOptions)
                    ->get($url);
            } catch (\Throwable $exception) {
                $response = null;
                Log::warning('Article metadata preview HTTP client failure', [
                    'url' => $url,
                    'http_status' => null,
                    'html_received' => false,
                    'og_title_found' => false,
                    'og_image_found' => false,
                    'fallback_used' => true,
                    'failure' => $exception->getMessage(),
                    'duration_ms' => (int) round((microtime(true) - $httpStartedAt) * 1000),
                ]);
            }
            if ($response !== null) {
                $httpStatus = $response->status();
                Log::info('Article metadata preview HTTP client result', [
                    'url' => $url,
                    'http_status' => $httpStatus,
                    'duration_ms' => (int) round((microtime(true) - $httpStartedAt) * 1000),
                    'successful' => $response->successful(),
                ]);
            }

            if ($response !== null && $response->redirect()) {
                $location = trim((string) $response->header('Location'));
                if ($location === '' || $redirectCount >= 5) {
                    Log::warning('Article metadata preview redirect failure', [
                        'url' => $url,
                        'http_status' => $response->status(),
                        'html_received' => false,
                        'fallback_used' => true,
                        'failure' => 'Redirect limit or missing Location',
                    ]);
                    throw new RuntimeException('Artikel tidak dapat diakses.');
                }
                $url = $this->normalizeUrl((string) $this->resolveUrl($location, $url));
                $redirectCount++;
                continue;
            }

            if ($response !== null) {
                $html = $response->body();
            }

            if ($response !== null && $response->successful() && $html !== '') {
                break;
            }

            if (!$fallbackUsed) {
                $remaining = $this->remainingTimeout($deadline);
                if ($remaining !== null) {
                    $fallbackUsed = true;
                    $curlResult = $this->fetchWithCurl($url, $remaining);
                } else {
                    $curlResult = null;
                }
                if ($curlResult !== null) {
                    $httpStatus = $curlResult['status'];
                    $html = $curlResult['body'];
                    if ($curlResult['location'] !== null) {
                        if ($redirectCount >= 5) {
                            throw new RuntimeException('Artikel tidak dapat diakses.');
                        }
                        $url = $this->normalizeUrl((string) $this->resolveUrl($curlResult['location'], $url));
                        $redirectCount++;
                        continue;
                    }
                    if ($httpStatus >= 200 && $httpStatus < 300 && $html !== '') {
                        break;
                    }
                }
            }

            break;
        }

        if ($httpStatus === null || $httpStatus < 200 || $httpStatus >= 300 || $html === '') {
            Log::warning('Article metadata preview HTTP failure', [
                'url' => $url,
                'http_status' => $httpStatus,
                'html_received' => $html !== '',
                'og_title_found' => false,
                'og_image_found' => false,
                'fallback_used' => true,
                'failure' => 'Non-success HTTP status',
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);
            throw new RuntimeException('Artikel tidak dapat diakses.');
        }

        $html = substr($html, 0, 2 * 1024 * 1024);
        $metadata = $this->extractMetadata($html);
        if ($this->isBotChallenge($html, $metadata)) {
            Log::warning('Article metadata preview blocked by source site', [
                'url' => $url,
                'http_status' => $httpStatus,
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'failure' => 'Bot challenge or JavaScript-only response',
            ]);
            throw new RuntimeException('Situs berita memerlukan JavaScript atau memblokir akses otomatis.');
        }
        $sourceUrl = $metadata['image'] ?? null;
        $title = $this->cleanTitle($metadata['title'] ?? '', $metadata['site_name'] ?? null);
        $thumbnailUrl = $this->safeUrl($this->resolveUrl($sourceUrl, $url)) ?? self::DEFAULT_THUMBNAIL;
        $thumbnailFallbackUsed = $thumbnailUrl === self::DEFAULT_THUMBNAIL;

        Log::info('Article metadata preview result', [
            'url' => $url,
            'http_status' => $httpStatus,
            'html_received' => $html !== '',
            'og_title_found' => isset($metadata['title']) && trim((string) $metadata['title']) !== '',
            'og_image_found' => isset($metadata['image']) && trim((string) $metadata['image']) !== '',
            'fallback_used' => $thumbnailFallbackUsed,
            'transport_fallback_used' => $fallbackUsed,
            'failure' => $title === '' ? 'Title metadata not found' : null,
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
        ]);

        return [
            'success' => $title !== '',
            'title' => $title,
            'article_title' => $title,
            'thumbnail_url' => $thumbnailUrl,
            'source_url' => $url,
            'message' => $title === ''
                ? 'Judul asli artikel tidak ditemukan.'
                : ($thumbnailUrl === self::DEFAULT_THUMBNAIL
                    ? 'Metadata berita ditemukan. Thumbnail menggunakan gambar default StudyMate.'
                    : 'Metadata berita berhasil ditemukan.'),
        ];
    }

    public function normalizeUrl(string $url): string
    {
        $url = trim($url);
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (!in_array($scheme, ['http', 'https'], true) || $host === '' || isset($parts['user'])) {
            throw new RuntimeException('URL harus menggunakan HTTP/HTTPS yang aman.');
        }

        if ($this->isUnsafeHost($host)) {
            throw new RuntimeException('URL menuju jaringan internal tidak diizinkan.');
        }

        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        $path = $parts['path'] ?? '/';
        $query = isset($parts['query']) ? '?' . $parts['query'] : '';

        return $scheme . '://' . $host . $port . $path . $query;
    }

    public function safeUrl(?string $url): ?string
    {
        if (!is_string($url) || trim($url) === '') {
            return null;
        }

        try {
            return $this->normalizeUrl($url);
        } catch (RuntimeException) {
            return null;
        }
    }

    private function fetchWithCurl(string $url, float $remaining): ?array
    {
        if (!function_exists('curl_init')) {
            return null;
        }

        $locationHeader = '';
        $bodyLength = 0;
        $bodyLimitExceeded = false;
        $ch = curl_init($url);
        $curlStartedAt = microtime(true);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT_MS => min(3000, max(1, (int) ceil($remaining * 1000))),
            CURLOPT_TIMEOUT_MS => min(10000, max(1, (int) floor($remaining * 1000))),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
            CURLOPT_HTTPHEADER => [
                'Accept: text/html,application/xhtml+xml',
                'Accept-Language: id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7',
            ],
            CURLOPT_HEADERFUNCTION => function ($curlHandle, $headerLine) use (&$locationHeader) {
                if (stripos($headerLine, 'Location:') === 0) {
                    $locationHeader = trim(substr($headerLine, strlen('Location:')));
                }
                return strlen($headerLine);
            },
            CURLOPT_WRITEFUNCTION => function ($curlHandle, $chunk) use (&$body, &$bodyLength, &$bodyLimitExceeded) {
                $bodyLength += strlen($chunk);
                if ($bodyLength > 2 * 1024 * 1024) {
                    $bodyLimitExceeded = true;
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        $body = '';
        $caBundle = config('services.news_metadata.ca_bundle');
        if (is_string($caBundle) && $caBundle !== '' && is_file($caBundle)) {
            curl_setopt($ch, CURLOPT_CAINFO, $caBundle);
        }

        $curlResult = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        $curlErrorCode = curl_errno($ch);
        curl_close($ch);

        Log::info('Article metadata cURL fallback result', [
            'url' => $url,
            'http_status' => $status,
            'html_length' => $bodyLength,
            'curl_error' => $curlError,
            'curl_error_code' => $curlErrorCode,
            'duration_ms' => (int) round((microtime(true) - $curlStartedAt) * 1000),
            'body_limit_exceeded' => $bodyLimitExceeded,
        ]);

        if ($curlResult === false || $bodyLimitExceeded || $status === 0) {
            return null;
        }

        return [
            'status' => $status,
            'body' => $body,
            'location' => $status >= 300 && $status < 400 && $locationHeader !== ''
                ? $locationHeader
                : null,
        ];
    }

    private function remainingTimeout(float $deadline): ?float
    {
        $remaining = $deadline - microtime(true);
        return $remaining > 0 ? $remaining : null;
    }

    private function resolveUrl(?string $url, string $baseUrl): ?string
    {
        if (!is_string($url) || trim($url) === '') {
            return null;
        }

        $url = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if (str_starts_with($url, '//')) {
            $scheme = parse_url($baseUrl, PHP_URL_SCHEME) ?: 'https';
            return $scheme . ':' . $url;
        }

        $parts = parse_url($url);
        if (isset($parts['scheme'])) {
            return $url;
        }

        $base = parse_url($baseUrl);
        $scheme = $base['scheme'] ?? 'https';
        $host = $base['host'] ?? '';
        if ($host === '') {
            return null;
        }
        $authority = $scheme . '://' . $host . (isset($base['port']) ? ':' . $base['port'] : '');

        if (str_starts_with($url, '/')) {
            return $authority . $url;
        }

        $basePath = $base['path'] ?? '/';
        $directory = str_contains($basePath, '/') ? substr($basePath, 0, strrpos($basePath, '/') + 1) : '/';
        return $authority . $directory . $url;
    }

    private function cleanTitle(string $title, ?string $siteName): string
    {
        $title = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($title), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?: '');
        if ($title === '') {
            return '';
        }

        $siteName = trim((string) $siteName);
        if ($siteName !== '' && strcasecmp($title, $siteName) === 0) {
            return '';
        }
        if ($siteName !== '') {
            foreach ([' | ', ' - ', ' :: '] as $separator) {
                $suffix = $separator . $siteName;
                if (str_ends_with($title, $suffix)) {
                    $title = trim(substr($title, 0, -strlen($suffix)));
                    break;
                }
            }
        }

        return trim($title);
    }

    private function isUnsafeHost(string $host): bool
    {
        if ($host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local')) {
            return true;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return !$this->isPublicIp($host);
        }

        $addresses = gethostbynamel($host) ?: [];
        foreach ($addresses as $address) {
            if (!$this->isPublicIp($address)) {
                return true;
            }
        }

        return false;
    }

    private function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }

    private function extractMetadata(string $html): array
    {
        $values = [];
        preg_match_all('/<meta\b[^>]*>/i', $html, $tags);

        foreach ($tags[0] as $tag) {
            $attributes = [];
            preg_match_all('/([a-zA-Z_:][a-zA-Z0-9_:.-]*)\s*=\s*(["\'])(.*?)\2/is', $tag, $attributeMatches, PREG_SET_ORDER);
            foreach ($attributeMatches as $attributeMatch) {
                $attributes[strtolower($attributeMatch[1])] = trim(html_entity_decode($attributeMatch[3], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            }
            $content = $attributes['content'] ?? '';
            $key = $attributes['property'] ?? $attributes['name'] ?? '';
            if ($key === '' || $content === '') {
                continue;
            }
            $values[strtolower($key)] = $content;
        }

        $jsonLd = $this->extractJsonLd($html);
        preg_match('/<title\b[^>]*>(.*?)<\/title>/is', $html, $title);
        preg_match('/<h1\b[^>]*>(.*?)<\/h1>/is', $html, $heading);
        $titleText = isset($title[1]) ? trim(preg_replace('/\s+/u', ' ', strip_tags($title[1])) ?: '') : null;
        $headingText = isset($heading[1]) ? trim(preg_replace('/\s+/u', ' ', strip_tags($heading[1])) ?: '') : null;

        $image = $values['og:image']
            ?? $values['og:image:url']
            ?? $values['og:image:secure_url']
            ?? $jsonLd['image']
            ?? $values['twitter:image']
            ?? $values['twitter:image:src']
            ?? $this->extractArticleImage($html);

        return [
            'title' => $values['og:title']
                ?? $jsonLd['title']
                ?? $values['twitter:title']
                ?? $titleText
                ?? $headingText,
            'description' => $values['og:description'] ?? $values['twitter:description'] ?? $values['description'] ?? null,
            'site_name' => $values['og:site_name'] ?? null,
            'image' => $image,
        ];
    }

    private function extractArticleImage(string $html): ?string
    {
        preg_match_all('/<(article|main)\b[^>]*>(.*?)<\/\1>/is', $html, $containers, PREG_SET_ORDER);
        foreach ($containers as $container) {
            preg_match_all('/<img\b[^>]*>/i', $container[2], $images);
            foreach ($images[0] as $imageTag) {
                $attributes = [];
                preg_match_all('/([a-zA-Z_:][a-zA-Z0-9_:.-]*)\s*=\s*(["\'])(.*?)\2/is', $imageTag, $matches, PREG_SET_ORDER);
                foreach ($matches as $match) {
                    $attributes[strtolower($match[1])] = trim(html_entity_decode($match[3], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                }

                $candidate = $attributes['data-src']
                    ?? $attributes['data-original']
                    ?? $attributes['src']
                    ?? null;
                if ($candidate === null && isset($attributes['srcset'])) {
                    $candidate = trim((string) preg_split('/\s+/', $attributes['srcset'])[0]);
                }
                if (!is_string($candidate) || $candidate === '' || str_starts_with(strtolower($candidate), 'data:')) {
                    continue;
                }

                $hint = strtolower(($attributes['class'] ?? '') . ' ' . ($attributes['id'] ?? '') . ' ' . ($attributes['alt'] ?? ''));
                if (preg_match('/logo|avatar|author|favicon|icon|qr|barcode|advert|banner|sprite|placeholder/', $hint)) {
                    continue;
                }
                return $candidate;
            }
        }

        return null;
    }

    private function isBotChallenge(string $html, array $metadata): bool
    {
        if (($metadata['title'] ?? null) !== null || ($metadata['image'] ?? null) !== null) {
            return false;
        }

        $lowerHtml = strtolower($html);
        return str_contains($lowerHtml, 'noindex, noarchive')
            && (
                str_contains($lowerHtml, 'ajaxload.info')
                || str_contains($lowerHtml, 'document.cookie')
                || str_contains($lowerHtml, 'window.location.href')
            );
    }

    private function extractJsonLd(string $html): array
    {
        preg_match_all('/<script\b[^>]*type\s*=\s*(["\'])application\/ld\+json\1[^>]*>(.*?)<\/script>/is', $html, $matches);
        $title = null;
        $image = null;

        foreach ($matches[2] as $json) {
            $decoded = json_decode(html_entity_decode(trim($json), ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);
            if (!is_array($decoded)) {
                continue;
            }

            $nodes = isset($decoded['@graph']) && is_array($decoded['@graph'])
                ? $decoded['@graph']
                : (array_is_list($decoded) ? $decoded : [$decoded]);

            foreach ($nodes as $node) {
                if (!is_array($node)) {
                    continue;
                }
                $types = (array) ($node['@type'] ?? []);
                $isArticle = $types === [] || (bool) array_intersect(
                    array_map('strtolower', array_map('strval', $types)),
                    ['article', 'newsarticle', 'reportage', 'blogposting']
                );
                if ($title === null && $isArticle) {
                    $candidate = $node['headline'] ?? $node['name'] ?? null;
                    if (is_string($candidate) && trim($candidate) !== '') {
                        $title = trim($candidate);
                    }
                }
                if ($image === null && $isArticle) {
                    $candidate = $node['image'] ?? null;
                    if (is_string($candidate)) {
                        $image = trim($candidate);
                    } elseif (is_array($candidate)) {
                        $candidate = $candidate['url'] ?? ($candidate[0] ?? null);
                        if (is_string($candidate)) {
                            $image = trim($candidate);
                        }
                    }
                }
                if ($title !== null && $image !== null) {
                    return ['title' => $title, 'image' => $image];
                }
            }
        }

        return ['title' => $title, 'image' => $image];
    }
}
