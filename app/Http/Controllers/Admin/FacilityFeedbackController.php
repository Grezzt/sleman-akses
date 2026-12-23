<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\FacilityFeedbackService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class FacilityFeedbackController extends Controller
{
    public function __construct(private readonly FacilityFeedbackService $feedbacks) {}

    public function index(Request $request): View
    {
        $filters = [
            'status' => $request->query('status', ''),
            'category' => $request->query('category', ''),
            'map_location_id' => $request->query('map_location_id', ''),
        ];

        return view('admin.facility_feedbacks.index', [
            'feedbacks' => $this->feedbacks->getForAdmin($filters, 15)->withQueryString(),
            'categories' => $this->feedbacks->getCategories(),
            'filters' => $filters,
            'pendingCount' => $this->feedbacks->pendingCount(),
        ]);
    }

    public function show(int $id): View
    {
        $feedback = $this->feedbacks->findForAdmin($id);

        return view('admin.facility_feedbacks.show', [
            'feedback' => $feedback,
            'categories' => $this->feedbacks->getCategories(),
        ]);
    }

    public function approve(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'evaluation_note' => ['nullable', 'string', 'max:1000'],
            'deactivate' => ['nullable', 'boolean'],
            'use_feedback_photo' => ['nullable', 'boolean'],
            'inactive_reason' => ['nullable', 'string', 'max:500'],
            'place_name' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'facility_type' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $feedback = $this->feedbacks->findForAdmin($id);
            $this->feedbacks->approve($feedback, $request->user(), $validated);

            return redirect()
                ->route('admin.facility-feedbacks.show', $id)
                ->with('success', 'Pengaduan disetujui dan tindak lanjut diterapkan.');
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function reject(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'evaluation_note' => ['required', 'string', 'max:1000'],
        ], [
            'evaluation_note.required' => 'Catatan evaluasi wajib diisi untuk menolak pengaduan.',
        ]);

        try {
            $feedback = $this->feedbacks->findForAdmin($id);
            $this->feedbacks->reject($feedback, $request->user(), $validated['evaluation_note']);

            return redirect()
                ->route('admin.facility-feedbacks.show', $id)
                ->with('success', 'Pengaduan ditolak dengan catatan evaluasi.');
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }
}
