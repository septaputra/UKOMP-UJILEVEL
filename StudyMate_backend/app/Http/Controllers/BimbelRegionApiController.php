<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;

class BimbelRegionApiController extends Controller
{
    public function provinces(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => config('indonesian_regions.provinces'),
        ]);
    }

    public function regencies(string $provinceCode): JsonResponse
    {
        $provinceCodes = array_column(config('indonesian_regions.provinces'), 'code');
        if (!in_array($provinceCode, $provinceCodes, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Kode provinsi tidak dikenal.',
            ], 404);
        }

        $response = Http::acceptJson()
            ->timeout(10)
            ->get('https://wilayah.id/api/regencies/'.$provinceCode.'.json');

        if (!$response->successful() || !is_array($response->json('data'))) {
            return response()->json([
                'success' => false,
                'message' => 'Daftar kota/kabupaten tidak dapat dimuat.',
            ], 502);
        }

        $regencies = collect($response->json('data'))
            ->filter(fn ($regency) => is_array($regency) && isset($regency['code'], $regency['name']))
            ->map(fn (array $regency) => [
                'code' => $regency['code'],
                'name' => $regency['name'],
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => $regencies,
        ]);
    }
}
