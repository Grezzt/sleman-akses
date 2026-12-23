<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreFacilityFeedbackRequest;
use App\Http\Resources\FacilityFeedbackResource;
use App\Services\FacilityFeedbackService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class FacilityFeedbackController extends Controller
{
    public function __construct(private readonly FacilityFeedbackService $feedbacks) {}

    public function categories(): JsonResponse
    {
        $categories = $this->feedbacks->getCategories()->map(fn ($category) => [
            'id' => $category->id,
            'code' => $category->code,
            'label' => $category->label,
            'action_type' => $category->action_type,
            'sort_order' => $category->sort_order,
        ])->values();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil kategori pengaduan.',
            'data' => $categories,
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->query('per_page', 10);
        $paginator = $this->feedbacks->getByUser($request->user()->id, max(1, min($perPage, 50)));

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil riwayat pengaduan.',
            'data' => [
                'feedbacks' => FacilityFeedbackResource::collection(collect($paginator->items())),
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                ],
            ],
        ]);
    }

    public function store(StoreFacilityFeedbackRequest $request): JsonResponse
    {
        try {
            $feedback = $this->feedbacks->submit($request->user()->id, $request->validated());
            $created = $feedback->wasRecentlyCreated;

            $feedback->loadMissing(['mapLocation', 'user', 'admin']);

            return response()->json([
                'success' => true,
                'message' => $created
                    ? 'Pengaduan perubahan fasilitas berhasil dikirim.'
                    : 'Pengaduan sudah terdaftar sebelumnya (idempoten).',
                'data' => new FacilityFeedbackResource($feedback),
            ], $created ? 201 : 200);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => null,
            ], 422);
        }
    }
}
