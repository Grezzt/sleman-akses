<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Services\PhotoUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MediaController extends Controller
{
  public function __construct(private readonly PhotoUploadService $photos) {}

  public function index(Request $request): JsonResponse
  {
    $user = Auth::user();

    $items = Report::query()
      ->where('user_id', $user->id)
      ->whereNotNull('photo_url')
      ->orderBy('created_at', 'desc')
      ->get(['id as report_id', 'photo_url', 'timestamp']);

    return response()->json([
      'success' => true,
      'message' => 'Daftar foto berhasil diambil.',
      'data' => $items,
    ]);
  }

  public function upload(Request $request): JsonResponse
  {
    $validated = $request->validate([
      'photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
    ]);

    try {
      $url = $this->photos->upload($validated['photo'], (int) Auth::id());
    } catch (\RuntimeException $e) {
      return response()->json([
        'success' => false,
        'message' => 'Gagal mengunggah foto laporan.',
        'errors' => null,
      ], 500);
    }

    return response()->json([
      'success' => true,
      'message' => 'Foto berhasil diunggah.',
      'data' => [
        'photo_url' => $url,
      ],
    ], 201);
  }

  public function destroy(int $id): JsonResponse
  {
    $user = Auth::user();

    $report = Report::where('id', $id)->where('user_id', $user->id)->first();

    if (!$report) {
      return response()->json([
        'success' => false,
        'message' => 'Laporan tidak ditemukan.',
      ], 404);
    }

    if (empty($report->photo_url)) {
      return response()->json([
        'success' => false,
        'message' => 'Foto tidak ditemukan pada laporan ini.',
      ], 400);
    }

    $photoUrls = array_values(array_filter(
      array_map('trim', explode(',', (string) $report->photo_url)),
      fn (string $url) => $url !== ''
    ));

    foreach ($photoUrls as $photoUrl) {
      $this->photos->delete($photoUrl);
    }

    $report->photo_url = null;
    $report->save();

    return response()->json([
      'success' => true,
      'message' => 'Foto berhasil dihapus dari Cloudinary dan laporan diperbarui.',
    ]);
  }
}
