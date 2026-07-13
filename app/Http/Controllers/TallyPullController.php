<?php

namespace App\Http\Controllers;

use App\Exceptions\TallyException;
use App\Models\TallySyncHistory;
use App\Services\TallyPullService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TallyPullController extends Controller
{
    public function __construct(private TallyPullService $tally) {}

    public function pull(Request $request)
    {
        $data = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);

        try {
            $from = isset($data['from_date']) ? Carbon::parse($data['from_date'])->startOfDay() : null;
            $to = isset($data['to_date']) ? Carbon::parse($data['to_date'])->endOfDay() : null;
            $result = $this->tally->pullData($from, $to);

            return redirect()
                ->route('dashboard')
                ->with(
                    'status',
                    "Pulled {$result['students']['saved']} student(s) and {$result['receipts']['saved']} fee receipt(s) from Tally ({$result['receipts']['from']} to {$result['receipts']['to']})."
                );
        } catch (TallyException $e) {
            return back()->withErrors(['tally_pull' => $e->getMessage()]);
        }
    }

    public function history(Request $request)
    {
        $histories = TallySyncHistory::query()
            ->when($request->filled('direction'), fn ($q) => $q->where('direction', $request->string('direction')))
            ->when($request->filled('operation'), fn ($q) => $q->where('operation', 'like', '%'.$request->string('operation').'%'))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('tally.history', compact('histories'));
    }

    public function showHistory(TallySyncHistory $history)
    {
        return view('tally.history-show', compact('history'));
    }
}
