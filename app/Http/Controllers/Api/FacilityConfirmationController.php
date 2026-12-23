<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreFacilityConfirmationRequest;
use App\Http\Resources\FacilityConfirmationResource;
use App\Services\FacilityConfirmationService;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class FacilityConfirmationController extends Controller
{
    public function __construct(private readonly FacilityConfirmationService $confirmations) {}

    public function community(int $id): JsonResponse
    {
        try {
            $community = $this->confirmations->getCommunity($id);

            return response()->json([
                'success' => true,
                'message' => 'Berhasil mengambil data komunitas fasilitas.',
                'data' => $community,
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => null,
            ], 404);
        }
    }

    public function store(StoreFacilityConfirmationRequest $request): JsonResponse
    {
        try {
            $result = $this->confirmations->submit($request->user()->id, $request->validated());

            return response()->json([
                'success' => true,
                'message' => $result['created']
                    ? 'Konfirmasi komunitas berhasil dikirim.'
                    : ($result['accepted'] ? 'Konfirmasi komunitas berhasil diperbarui.' : 'Konfirmasi komunitas sudah sinkron.'),
                'data' => [
                    'confirmation' => new FacilityConfirmationResource($result['confirmation']),
                    'accepted' => $result['accepted'],
                    'idempotent' => $result['idempotent'],
                ],
            ], $result['created'] ? 201 : 200);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => null,
            ], 422);
        }
    }
}
