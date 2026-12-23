<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ModerationService;
use Illuminate\View\View;

class ModerationController extends Controller
{
    public function __construct(private readonly ModerationService $moderation) {}

    public function index(): View
    {
        return view('admin.moderation.index', [
            'overview' => $this->moderation->getModerationOverview(),
        ]);
    }
}
