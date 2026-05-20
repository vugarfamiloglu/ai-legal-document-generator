<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        // Every query is auto-scoped to the signed-in user's company.
        $stats = [
            'total' => Document::count(),
            'ready' => Document::where('status', Document::STATUS_GENERATED)->count(),
            'drafts' => Document::whereIn('status', [
                Document::STATUS_DRAFT,
                Document::STATUS_GENERATING,
            ])->count(),
            'failed' => Document::where('status', Document::STATUS_FAILED)->count(),
        ];

        $recent = Document::with('user')->latest()->limit(6)->get();

        return view('dashboard', [
            'stats' => $stats,
            'recent' => $recent,
        ]);
    }
}
