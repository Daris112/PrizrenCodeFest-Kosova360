<?php

namespace App\Http\Controllers;

use App\Models\PoliceReport;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PoliceAdminDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->role === 'police_admin' && $user->municipality !== null, 403);

        $reports = PoliceReport::query()
            ->where('report_type', PoliceReport::REPORT_TYPE_POLICE)
            ->notInvalidated()
            ->forMunicipality($user->municipality);

        $stats = [
            'total' => (clone $reports)->count(),
            'pending' => (clone $reports)->whereIn('status', [PoliceReport::STATUS_SUBMITTED, PoliceReport::STATUS_RECEIVED])->count(),
            'under_review' => (clone $reports)->where('status', PoliceReport::STATUS_UNDER_REVIEW)->count(),
            'information_requested' => (clone $reports)->where('status', PoliceReport::STATUS_INFORMATION_REQUESTED)->count(),
            'resolved' => (clone $reports)->where('status', PoliceReport::STATUS_CLOSED)->count(),
        ];

        return view('police.admin.dashboard', [
            'municipality' => $user->municipality,
            'stats' => $stats,
            'categoryCounts' => (clone $reports)->selectRaw('category, COUNT(*) AS total')
                ->groupBy('category')->orderByDesc('total')->get(),
            'statusCounts' => (clone $reports)->selectRaw('status, COUNT(*) AS total')
                ->groupBy('status')->orderByDesc('total')->get(),
            'recentReports' => (clone $reports)->with(['updates' => fn ($query) => $query->latest()->limit(1)])
                ->latest('updated_at')->limit(8)->get(),
        ]);
    }
}
