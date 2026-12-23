<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MapLocationResource;
use App\Services\MapLocationService;
use Illuminate\Http\JsonResponse;

class MapController extends Controller
{
  public function __construct(private readonly MapLocationService $maps) {}

  public function index(): JsonResponse
  {
    $locations = $this->maps->getPublished();

    return response()->json([
      'success' => true,
      'message' => 'Berhasil mengambil data peta.',
      'data' => MapLocationResource::collection($locations),
    ]);
  }

  public function show(int $id): JsonResponse
  {
    try {
      $location = $this->maps->getDetail($id);

      if ($location->status === 'inactive') {
        return response()->json([
          'success' => false,
          'message' => 'Lokasi tidak ditemukan.',
          'errors' => null,
        ], 404);
      }

      return response()->json([
        'success' => true,
        'message' => 'Berhasil mengambil detail lokasi.',
        'data' => new MapLocationResource($location),
      ]);
    } catch (\Throwable) {
      return response()->json([
        'success' => false,
        'message' => 'Lokasi tidak ditemukan.',
        'errors' => null,
      ], 404);
    }
  }
}
