<?php

namespace App\Http\Controllers;

use App\Models\FeeReceipt;
use App\Models\Student;
use App\Models\TallySyncHistory;
use App\Services\TallyPullService;

class DashboardController extends Controller
{
    public function index(TallyPullService $tally)
    {
        $totalFees = Student::query()->sum('total_fees');
        $totalCollected = FeeReceipt::query()->sum('amount_paid');
        $range = $tally->financialYearDateRange();

        return view('dashboard.index', [
            'tallyUrl' => $tally->resolveUrl(),
            'companies' => session('tally_companies', []),
            'studentsCount' => Student::query()->count(),
            'activeStudentsCount' => Student::query()->where('status', 'active')->count(),
            'totalCollected' => $totalCollected,
            'pendingBalance' => max(0, $totalFees - $totalCollected),
            'recentReceipts' => FeeReceipt::with('student')->latest()->take(5)->get(),
            'recentStudents' => Student::query()->latest()->take(5)->get(),
            'feeReceiptsCount' => FeeReceipt::query()->count(),
            'historyCount' => TallySyncHistory::query()->count(),
            'pullFromDate' => $range['from']->toDateString(),
            'pullToDate' => $range['to']->toDateString(),
        ]);
    }
}
