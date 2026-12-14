<?php

namespace App\Http\Controllers;

use App\Models\Bimbel;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BimbelApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $bimbels = Bimbel::query()
            ->with('educationLevels')
            ->where('status', 'published')
            ->orderByRaw('display_order IS NULL')
            ->orderBy('display_order')
            ->orderBy('id')
            ->paginate((int) ($validated['per_page'] ?? 15));

        return $this->paginatedResponse($bimbels, function (Bimbel $item) use ($request): array {
            return [
                'id' => $item->id,
                'name' => $item->name,
                'category' => $item->category,
                'description' => $item->description,
                'logo_url' => $this->absoluteImageUrl($item->logo_path, $request),
                'poster_url' => $this->absoluteImageUrl($item->poster_path, $request),
                'province' => $item->province,
                'city' => $item->city,
                'address' => $item->address,
                'phone' => $item->phone,
                'email' => $item->email,
                'website_url' => $item->website_url,
                'google_maps_url' => $item->google_maps_url,
                'minimum_price' => $item->minimum_price,
                'maximum_price' => $item->maximum_price,
                'education_levels' => $item->educationLevels
                    ->pluck('education_level')
                    ->values(),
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

    private function absoluteImageUrl(?string $imagePath, Request $request): ?string
    {
        if ($imagePath === null || trim($imagePath) === '') {
            return null;
        }

        $imagePath = trim($imagePath);
        if (str_starts_with($imagePath, '//')) {
            return $request->getScheme().':'.$imagePath;
        }

        if (preg_match('/^https?:\\/\\//i', $imagePath) === 1) {
            $host = strtolower((string) parse_url($imagePath, PHP_URL_HOST));
            if (!in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
                return $imagePath;
            }

            $imagePath = parse_url($imagePath, PHP_URL_PATH) ?: '';
            if (str_starts_with($imagePath, '/images/')) {
                return $request->getSchemeAndHttpHost().$imagePath;
            }
        }

        $path = '/'.ltrim($imagePath, '/');
        if (!str_starts_with($path, '/storage/')) {
            $path = '/storage/'.ltrim($path, '/');
        }

        return $request->getSchemeAndHttpHost().$path;
    }
}
