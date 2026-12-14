<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class YouTubeMetadataService
{
    public const DEFAULT_THUMBNAIL = '/images/video-default.svg';

    public function fetch(string $url): array
    {
        $normalized = $this->normalizeUrl($url);
        $videoId = $this->videoId($normalized);
        $deadline = microtime(true) + 12.0;
        $title = $this->fetchOembedTitle($normalized, $deadline);
        if ($title === null) {
            $title = $this->fetchPageTitle($normalized, $deadline);
        }
        if ($title === null) {
            throw new RuntimeException('Gagal mengambil judul YouTube. Silakan coba lagi.');
        }

        return [
            'youtube_url' => $normalized,
            'youtube_video_id' => $videoId,
            'youtube_title' => $title,
            'thumbnail_url' => 'https://i.ytimg.com/vi/' . $videoId . '/maxresdefault.jpg',
        ];
    }

    public function fetchTitle(string $url): ?string
    {
        $normalized = $this->normalizeUrl($url);
        $deadline = microtime(true) + 12.0;
        $title = $this->fetchOembedTitle($normalized, $deadline);
        if ($title === null) {
            $title = $this->fetchPageTitle($normalized, $deadline);
        }
        return $title;
    }

    private function fetchOembedTitle(string $url, float $deadline): ?string
    {
        $timeout = $this->remainingTimeout($deadline);
        if ($timeout === null) {
            return null;
        }
        try {
            $response = Http::withHeaders([
                    'Accept' => 'application/json',
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124 Safari/537.36',
                ])
                ->connectTimeout(min(3.0, $timeout))
                ->timeout(min(4.0, $timeout))
                ->get('https://www.youtube.com/oembed', ['url' => $url, 'format' => 'json']);
        } catch (\Throwable $exception) {
            Log::warning('YouTube oEmbed request failure', [
                'url' => $url,
                'http_status' => null,
                'failure' => $exception->getMessage(),
            ]);
            $response = null;
        }

        $title = $response !== null && $response->successful() ? $response->json('title') : null;
        if ($response === null && (!is_string($title) || trim($title) === '')) {
            $remaining = $this->remainingTimeout($deadline);
            if ($remaining !== null) {
                $oembedUrl = 'https://www.youtube.com/oembed?' . http_build_query(['url' => $url, 'format' => 'json']);
                $curlResult = PHP_OS_FAMILY === 'Windows'
                    ? $this->fetchWithNativeCurl($oembedUrl, min(8.0, $remaining))
                    : null;
                $remaining = $this->remainingTimeout($deadline);
                if ($curlResult === null && $remaining !== null) {
                    $curlResult = $this->fetchWithCurl($oembedUrl, $remaining);
                }
                $decoded = $curlResult !== null ? json_decode($curlResult['body'], true) : null;
                $title = is_array($decoded) ? ($decoded['title'] ?? null) : null;
            }
        }
        $title = is_string($title) && trim($title) !== '' ? trim($title) : null;
        Log::info('YouTube oEmbed result', [
            'url' => $url,
            'http_status' => $response !== null ? $response->status() : null,
            'title_found' => $title !== null,
        ]);
        return $title;
    }

    private function fetchPageTitle(string $url, float $deadline): ?string
    {
        $timeout = $this->remainingTimeout($deadline);
        if ($timeout === null) {
            return null;
        }
        try {
            $response = Http::withHeaders([
                    'Accept' => 'text/html',
                    'Accept-Language' => 'en-US,en;q=0.8',
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124 Safari/537.36',
                ])
                ->connectTimeout(min(3.0, $timeout))
                ->timeout(min(4.0, $timeout))
                ->get($url);
        } catch (ConnectionException $exception) {
            Log::warning('YouTube page metadata request failure', [
                'url' => $url,
                'failure' => $exception->getMessage(),
            ]);
            $response = null;
        }

        if ($response === null || !$response->successful()) {
            $remaining = $this->remainingTimeout($deadline);
            $curlResult = $remaining !== null ? $this->fetchWithCurl($url, $remaining) : null;
            $remaining = $this->remainingTimeout($deadline);
            if ($curlResult === null && $remaining !== null) {
                $curlResult = $this->fetchWithNativeCurl($url, $remaining);
            }
            if ($curlResult === null || $curlResult['status'] < 200 || $curlResult['status'] >= 300) {
                return null;
            }
            $html = substr($curlResult['body'], 0, 2 * 1024 * 1024);
        } else {
            $html = substr($response->body(), 0, 2 * 1024 * 1024);
        }

        if ($html === '') {
            return null;
        }
        $metadata = [];
        preg_match_all('/<meta\b[^>]*>/i', $html, $tags);
        foreach ($tags[0] as $tag) {
            $key = $this->htmlAttribute($tag, 'property') ?? $this->htmlAttribute($tag, 'name');
            $content = $this->htmlAttribute($tag, 'content');
            if ($key !== null && $content !== null) {
                $metadata[strtolower($key)] = $content;
            }
        }

        $jsonLdTitle = $this->extractJsonLdTitle($html);
        $title = $metadata['og:title'] ?? $metadata['twitter:title'] ?? $jsonLdTitle;
        if (!is_string($title) || trim($title) === '') {
            preg_match('/<title\b[^>]*>(.*?)<\/title>/is', $html, $match);
            $title = $match[1] ?? null;
        }

        $title = is_string($title)
            ? trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($title), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?: '')
            : null;

        return $title !== '' ? $title : null;
    }

    private function fetchWithCurl(string $url, float $remaining): ?array
    {
        if (!function_exists('curl_init')) {
            return null;
        }

        $body = '';
        $handle = curl_init($url);
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_CONNECTTIMEOUT_MS => min(2500, max(1, (int) ceil($remaining * 1000))),
            CURLOPT_TIMEOUT_MS => min(3000, max(1, (int) floor($remaining * 1000))),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124 Safari/537.36',
            CURLOPT_HTTPHEADER => ['Accept: application/json,text/html', 'Accept-Language: en-US,en;q=0.8'],
            CURLOPT_WRITEFUNCTION => function ($curlHandle, $chunk) use (&$body) {
                if (strlen($body) + strlen($chunk) > 2 * 1024 * 1024) {
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        $caBundle = config('services.news_metadata.ca_bundle');
        if (is_string($caBundle) && $caBundle !== '' && is_file($caBundle)) {
            curl_setopt($handle, CURLOPT_CAINFO, $caBundle);
        }

        $result = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $error = curl_error($handle);
        $errorCode = curl_errno($handle);
        curl_close($handle);

        Log::info('YouTube cURL metadata fallback result', [
            'url' => $url,
            'http_status' => $status,
            'body_length' => strlen($body),
            'curl_error' => $error,
            'curl_error_code' => $errorCode,
        ]);

        return $result === false || $status === 0 ? null : ['status' => $status, 'body' => $body];
    }

    private function fetchWithNativeCurl(string $url, float $remaining): ?array
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return null;
        }

        $binary = 'C:\\Windows\\System32\\curl.exe';
        if (!is_file($binary)) {
            $binary = 'curl.exe';
        }
        $command = [
            $binary,
            '--silent',
            '--show-error',
            '--location',
            '--max-redirs', '3',
            '--connect-timeout', '3',
            '--max-time', (string) max(1, (int) ceil(min(8.0, $remaining))),
            '--user-agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124 Safari/537.36',
            '--header', 'Accept: application/json,text/html',
            '--header', 'Accept-Language: en-US,en;q=0.8',
            '--write-out', "\n__HTTP_STATUS__:%{http_code}",
            '--url', $url,
        ];
        $pipes = [];
        $process = proc_open($command, [
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes, null, null, ['bypass_shell' => true]);
        if (!is_resource($process)) {
            return null;
        }

        $body = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
        preg_match('/\n__HTTP_STATUS__:(\d{3})\s*$/', (string) $body, $statusMatch);
        $status = isset($statusMatch[1]) ? (int) $statusMatch[1] : 0;
        $body = preg_replace('/\n__HTTP_STATUS__:\d{3}\s*$/', '', (string) $body) ?? '';

        Log::info('YouTube native Windows cURL fallback result', [
            'url' => $url,
            'http_status' => $status,
            'body_length' => strlen($body),
            'exit_code' => $exitCode,
            'error' => trim($error),
        ]);

        if ($exitCode !== 0 || $status === 0 || strlen($body) > 2 * 1024 * 1024) {
            return null;
        }

        return ['status' => $status, 'body' => $body];
    }

    private function extractJsonLdTitle(string $html): ?string
    {
        preg_match_all('/<script\b[^>]*type\s*=\s*(["\'])application\/ld\+json\1[^>]*>(.*?)<\/script>/is', $html, $matches);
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
                $candidate = $node['name'] ?? $node['headline'] ?? null;
                if (is_string($candidate) && trim($candidate) !== '') {
                    return trim($candidate);
                }
            }
        }

        return null;
    }

    private function remainingTimeout(float $deadline): ?float
    {
        $remaining = $deadline - microtime(true);
        return $remaining > 0 ? min(10.0, $remaining) : null;
    }

    private function htmlAttribute(string $tag, string $attribute): ?string
    {
        $pattern = '/\b' . preg_quote($attribute, '/') . '\s*=\s*(["\'])(.*?)\1/is';
        return preg_match($pattern, $tag, $match) === 1 ? html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8') : null;
    }

    public function normalizeUrl(string $url): string
    {
        $parts = parse_url(trim($url));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $allowed = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com', 'youtu.be', 'www.youtu.be'];
        if (!in_array($host, $allowed, true) || ($parts['scheme'] ?? '') !== 'https') {
            throw new RuntimeException('URL harus berupa URL HTTPS YouTube yang valid.');
        }

        $id = $this->videoIdFromParts($parts, $host);
        if ($id === null) {
            throw new RuntimeException('Format URL YouTube tidak didukung.');
        }

        return 'https://www.youtube.com/watch?v=' . $id;
    }

    public function videoId(string $url): string
    {
        $parts = parse_url($url);
        $id = $this->videoIdFromParts($parts ?: [], strtolower((string) ($parts['host'] ?? '')));
        if ($id === null) {
            throw new RuntimeException('Video ID YouTube tidak valid.');
        }
        return $id;
    }

    private function videoIdFromParts(array $parts, string $host): ?string
    {
        parse_str($parts['query'] ?? '', $query);
        $segments = array_values(array_filter(explode('/', trim($parts['path'] ?? '', '/'))));
        if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
            $id = $segments[0] ?? null;
        } elseif (($segments[0] ?? null) === 'watch') {
            $id = $query['v'] ?? null;
        } elseif (in_array($segments[0] ?? null, ['embed', 'shorts', 'live'], true)) {
            $id = $segments[1] ?? null;
        } else {
            $id = null;
        }
        return is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/', $id) === 1 ? $id : null;
    }
}
