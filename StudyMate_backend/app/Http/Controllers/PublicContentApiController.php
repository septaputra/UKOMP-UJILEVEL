<?php

namespace App\Http\Controllers;

use App\Models\News;
use App\Models\Video;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicContentApiController extends Controller
{
    public function news(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $news = News::query()
            ->where('status', 'published')
            ->orderByDesc('id')
            ->paginate((int) ($validated['per_page'] ?? 15));

        return $this->paginatedResponse($news, function (News $item) use ($request): array {
            return [
                'id' => $item->id,
                'title' => $item->title,
                'summary' => $item->summary,
                'category' => $item->category,
                'thumbnail_url' => $this->absoluteImageUrl($item->thumbnail_url, $request),
                'source_name' => $item->source_name,
                'source_url' => $item->source_url,
            ];
        });
    }

    public function videos(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $videos = Video::query()
            ->with('subject')
            ->where('status', 'published')
            ->orderByRaw('display_order IS NULL')
            ->orderBy('display_order')
            ->orderBy('id')
            ->paginate((int) ($validated['per_page'] ?? 15));

        return $this->paginatedResponse($videos, function (Video $item) use ($request): array {
            return [
                'id' => $item->id,
                'title' => filled($item->youtube_title) ? trim($item->youtube_title) : 'Judul video belum tersedia',
                'internal_title' => $item->title,
                'youtube_title' => $item->youtube_title,
                'youtube_video_id' => $item->youtube_video_id,
                'youtube_url' => $item->youtube_url,
                'education_level' => $item->education_level,
                'subject' => $item->subject?->subject,
                'thumbnail_url' => $this->absoluteImageUrl(
                    $item->custom_thumbnail_path ?: $item->thumbnail_url,
                    $request
                ),
                'availability_status' => $item->availability_status,
            ];
        });
    }

    private function paginatedResponse(LengthAwarePaginator $paginator, callable $transform): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $paginator->getCollection()->map($transform)->values(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    private function absoluteImageUrl(?string $imageUrl, Request $request): ?string
    {
        if ($imageUrl === null || trim($imageUrl) === '') {
            return null;
        }

        $imageUrl = trim($imageUrl);
        if (str_starts_with($imageUrl, '//')) {
            return $request->getScheme().':'.$imageUrl;
        }

        if (preg_match('/^https?:\\/\\//i', $imageUrl) === 1) {
            $host = strtolower((string) parse_url($imageUrl, PHP_URL_HOST));
            if (!in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
                return $imageUrl;
            }

            $imageUrl = parse_url($imageUrl, PHP_URL_PATH) ?: '';
        }

        $path = '/'.ltrim($imageUrl, '/');
        if (!str_starts_with($path, '/storage/')) {
            $path = '/storage/'.ltrim($path, '/');
        }

        return $request->getSchemeAndHttpHost().$path;
    }
}
