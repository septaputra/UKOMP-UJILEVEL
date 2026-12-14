<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\BannerClickActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class BannerApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $position = strtolower(trim((string) $request->query('position', '')));
        $query = Banner::query()
            ->where('status', 'published')
            ->orderBy('display_order')
            ->orderBy('id');

        if ($position === 'home' || $position === 'home_hero') {
            $query->where('position', 'Home Hero');
        } elseif ($position === 'popup') {
            $query->where('position', 'Popup');
        } else {
            $query->whereIn('position', ['Home Hero', 'Popup']);
        }

        $banners = $query->get()->map(function (Banner $banner): array {
            $image = $banner->image_path;
            if (is_string($image) && str_starts_with($image, 'banners/')) {
                $image = url('/storage/'.$image);
            } elseif (is_string($image) && str_starts_with($image, '/storage/')) {
                $image = url($image);
            }

            return [
                'id' => $banner->id,
                'title' => $banner->title,
                'image_url' => $image,
                'position' => $banner->position === 'Popup' ? 'popup' : 'home',
                'status' => 'published',
                'display_order' => $banner->display_order,
                'target_type' => $banner->target_type ?: 'none',
                'target_id' => $banner->target_id,
                'target_url' => $banner->target_url,
            ];
        });

        return response()->json([
            'success' => true,
            'banners' => $banners,
        ]);
    }

    public function recordClick(Request $request): JsonResponse
    {
        $rawPayload = json_decode((string) file_get_contents('php://input'), true);
        $payload = is_array($rawPayload) ? $rawPayload : [];
        $bannerId = (int) ($payload['banner_id'] ?? $request->json('banner_id') ?? $request->input('banner_id'));
        $rawUserId = $payload['user_id'] ?? $request->json('user_id') ?? $request->input('user_id');
        $userId = $rawUserId !== null && $rawUserId !== '' ? (int) $rawUserId : null;
        if ($bannerId < 1 || !Banner::whereKey($bannerId)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Banner tidak ditemukan.',
            ], 422);
        }
        if ($userId !== null && $userId < 1) {
            $userId = null;
        }
        if ($userId === null) {
            return response()->json(['success' => true, 'recorded' => false]);
        }

        BannerClickActivity::create([
            'banner_id' => $bannerId,
            'user_id' => $userId,
            'clicked_at' => Carbon::now(),
        ]);

        return response()->json(['success' => true]);
    }
}
