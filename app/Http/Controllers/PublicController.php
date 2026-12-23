<?php

namespace App\Http\Controllers;

use App\Models\FacilityCategory;
use App\Models\Report;
use App\Services\CategoryService;
use App\Services\MapLocationService;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function __construct(
        private readonly CategoryService $categoryService,
        private readonly MapLocationService $mapLocationService
    ) {}

    public function landing(): View
    {
        $categories = $this->categoryService->getAll();
        
        $stats = [
            'locations' => $this->mapLocationService->getPublished()->count(),
            'categories' => FacilityCategory::count(),
            'reports' => Report::count(),
        ];

        $latestArticles = \App\Models\Article::query()
            ->where('status', \App\Models\Article::STATUS_PUBLISHED)
            ->where('is_published', true)
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        return view('public.landing', compact('categories', 'stats', 'latestArticles'));
    }

    public function about(): View
    {
        return view('public.about');
    }

    public function privacy(): View
    {
        return view('public.privacy');
    }

    public function terms(): View
    {
        return view('public.terms');
    }

    public function download(): View
    {
        $apkPath = $this->apkPath();

        return view('public.download', [
            'apkAvailable' => is_file($apkPath),
            'apkSizeMb' => is_file($apkPath) ? round(filesize($apkPath) / 1048576, 1) : null,
        ]);
    }

    public function downloadApk(): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $apkPath = $this->apkPath();

        abort_if(!is_file($apkPath), 404, 'Berkas APK belum tersedia.');

        return response()->download($apkPath, 'sleman-akses.apk', [
            'Content-Type' => 'application/vnd.android.package-archive',
        ]);
    }

    private function apkPath(): string
    {
        return storage_path('app/public/downloads/sleman-akses.apk');
    }
}
