<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Models\User;
use App\Models\Validation;
use App\Services\FacilityConfirmationService;
use App\Services\FacilityFeedbackService;
use App\Services\MapLocationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
  public function __construct(
    private readonly MapLocationService $mapService,
    private readonly FacilityConfirmationService $confirmations,
    private readonly FacilityFeedbackService $feedbacks
  ) {}

  public function index(Request $request): View
  {
    $totalReports = Report::count();
    $pendingCount = Validation::where('approval_status', 'pending')->count();
    $approvedCount = Validation::where('approval_status', 'approved')->count();
    $rejectedCount = Validation::where('approval_status', 'rejected')->count();
    $totalUsers = User::where('role', 'user')->count();

    $chartData = $this->getMonthlyReportData();
    $recentLocations = $this->mapService->getPublished()->take(5);
    $recentReports = Validation::with(['report.user', 'report.details.category'])->latest()->take(5)->get();

    $mapPoints = $this->mapService->getPublished()->map(function ($location) {
      $report = $location->validation?->report;
      $primaryCategory = $report?->details->first()?->category;
      $primaryNameStr = strtolower($primaryCategory?->facility_name ?? '');
      $primaryIconFile = 'parkir-difabel.svg';
      if (\Illuminate\Support\Str::contains($primaryNameStr, 'parkir')) {
          $primaryIconFile = 'parkir-difabel.svg';
      } elseif (\Illuminate\Support\Str::contains($primaryNameStr, ['toilet', 'kamar mandi'])) {
          $primaryIconFile = 'toilet-difabel.svg';
      } elseif (\Illuminate\Support\Str::contains($primaryNameStr, ['ramp', 'landai', 'kursi roda'])) {
          $primaryIconFile = 'ramp.svg';
      } elseif (\Illuminate\Support\Str::contains($primaryNameStr, ['lift', 'elevator'])) {
          $primaryIconFile = 'lift.svg';
      } elseif (!empty($primaryCategory->icon_marker) && \Illuminate\Support\Str::endsWith($primaryCategory->icon_marker, '.svg')) {
          $primaryIconFile = $primaryCategory->icon_marker;
      }

      return [
        'id' => $location->id,
        'lat' => (float) $location->latitude,
        'lng' => (float) $location->longitude,
        'label' => $report?->user?->full_name ?? 'Lokasi Publik',
        'icon_url' => asset($primaryIconFile),
        'status' => $location->status,
      ];
    })->values();

    return view('admin.dashboard.index', [
      'totalReports' => $totalReports,
      'pendingCount' => $pendingCount,
      'approvedCount' => $approvedCount,
      'rejectedCount' => $rejectedCount,
      'totalUsers' => $totalUsers,
      'chartData' => $chartData,
      'recentLocations' => $recentLocations,
      'recentReports' => $recentReports,
      'mapPoints' => $mapPoints,
      'pendingFeedbackCount' => $this->feedbacks->pendingCount(),
      'recommendedLocations' => $this->confirmations->getRecommendations(),
      'adminNotifications' => $request->user()?->notifications()->latest()->take(5)->get() ?? collect(),
      'unreadAdminNotifications' => $request->user()?->unreadNotifications()->count() ?? 0,
    ]);
  }

  private function getMonthlyReportData(): array
  {
    $start = Carbon::now()->startOfMonth()->subMonths(11);
    $end = Carbon::now()->endOfMonth();

    $rawData = Report::query()
      ->whereBetween('created_at', [$start, $end])
      ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month, COUNT(*) as total')
      ->groupBy('month')
      ->orderBy('month')
      ->pluck('total', 'month');

    $labels = [];
    $values = [];
    $cursor = $start->copy();

    while ($cursor <= $end) {
      $key = $cursor->format('Y-m');
      $labels[] = $cursor->format('M Y');
      $values[] = (int) ($rawData[$key] ?? 0);
      $cursor->addMonth();
    }

    return [
      'labels' => $labels,
      'values' => $values,
    ];
  }
}
