<?php

namespace App\Http\Controllers;

use App\Exceptions\TallyException;
use App\Http\Requests\StoreFeeReceiptRequest;
use App\Models\FeeReceipt;
use App\Models\Student;
use App\Services\TallyPushService;
use Illuminate\Support\Facades\Log;

class FeeReceiptController extends Controller
{
    public function index()
    {
        $receipts = FeeReceipt::with('student')->latest()->paginate(15);

        return view('fee-receipts.index', compact('receipts'));
    }

    public function create()
    {
        $students = Student::query()->where('status', 'active')->orderBy('name', 'asc')->get();
        return view('fee-receipts.create', compact('students'));
    }

    public function store(StoreFeeReceiptRequest $request, TallyPushService $tally)
    {
        $data = $request->validated();
        $data['payment_ledger'] = config("tally.payment_ledgers.{$data['payment_mode']}", 'Cash');

        $receipt = FeeReceipt::create($data);

        try {
            $result = $tally->createReceiptVoucher($receipt);
            Log::info('Receipt voucher sendXml result', [
                'history_id' => $result['history_id'] ?? null,
                'created' => $result['created'] ?? null,
                'altered' => $result['altered'] ?? null,
            ]);
            $receipt->update([
                'tally_synced_at' => now(),
                'tally_sync_error' => null,
            ]);
            $message = 'Fee receipt created and synced to Tally.';
        } catch (TallyException $e) {
            $receipt->update(['tally_sync_error' => $e->getMessage()]);
            $message = 'Fee receipt saved locally. Tally sync failed — '.$e->getMessage();
        }

        return redirect()
            ->route('fee-receipts.index')
            ->with('status', $message);
    }

    public function show(FeeReceipt $feeReceipt)
    {
        $feeReceipt->load('student');

        return view('fee-receipts.show', compact('feeReceipt'));
    }

    public function destroy(FeeReceipt $feeReceipt)
    {
        $feeReceipt->deleteOrFail();

        return redirect()
            ->route('fee-receipts.index')
            ->with('status', 'Fee receipt deleted successfully.');
    }
}
