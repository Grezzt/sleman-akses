<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\FacilityConfirmationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class CommunityController extends Controller
{
    public function __construct(private readonly FacilityConfirmationService $confirmations) {}

    public function index(Request $request): View
    {
        $filters = [
            'status' => $request->query('status', ''),
            'visibility' => $request->query('visibility', ''),
        ];

        return view('admin.community.index', [
            'recommendations' => $this->confirmations->getRecommendations(),
            'confirmations' => $this->confirmations->getAdminList($filters, 15)->withQueryString(),
            'filters' => $filters,
            'threshold' => $this->confirmations->threshold(),
        ]);
    }

    public function toggleVisibility(Request $request, int $id): RedirectResponse
    {
        try {
            $confirmation = $this->confirmations->toggleVisibility($id, $request->user());

            return back()->with('success', $confirmation->is_visible
                ? 'Komentar komunitas ditampilkan kembali.'
                : 'Komentar komunitas disembunyikan dari publik.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function markNotificationsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'Notifikasi admin ditandai sudah dibaca.');
    }
}
