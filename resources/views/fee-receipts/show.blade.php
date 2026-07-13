@extends('layouts.app')

@section('title', 'Receipt '.$feeReceipt->receipt_number)

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Receipt {{ $feeReceipt->receipt_number }}</h1>
    </div>

    <div class="bg-white rounded-xl shadow p-6 max-w-2xl">
        <dl class="space-y-4 text-sm">
            <div class="flex justify-between border-b pb-3">
                <dt class="text-gray-500">Student</dt>
                <dd class="font-medium">
                    <a href="{{ route('students.show', $feeReceipt->student) }}" class="text-blue-600 hover:underline">
                        {{ $feeReceipt->student->name }}
                    </a>
                </dd>
            </div>
            <div class="flex justify-between border-b pb-3">
                <dt class="text-gray-500">Receipt Date</dt>
                <dd>{{ $feeReceipt->receipt_date->format('d M Y') }}</dd>
            </div>
            <div class="flex justify-between border-b pb-3">
                <dt class="text-gray-500">Amount Paid</dt>
                <dd class="font-bold text-green-600">₹{{ number_format($feeReceipt->amount_paid, 2) }}</dd>
            </div>
            <div class="flex justify-between border-b pb-3">
                <dt class="text-gray-500">Payment Mode</dt>
                <dd>{{ ucfirst($feeReceipt->payment_mode) }} ({{ $feeReceipt->payment_ledger }})</dd>
            </div>
            @if($feeReceipt->remarks)
                <div class="flex justify-between border-b pb-3">
                    <dt class="text-gray-500">Remarks</dt>
                    <dd>{{ $feeReceipt->remarks }}</dd>
                </div>
            @endif
            <div class="flex justify-between border-b pb-3">
                <dt class="text-gray-500">Tally Status</dt>
                <dd>
                    @if($feeReceipt->tally_synced_at)
                        <span class="text-green-600">Synced {{ $feeReceipt->tally_synced_at->format('d M Y H:i') }}</span>
                    @else
                        <span class="text-yellow-600">{{ $feeReceipt->tally_sync_error ?? 'Not synced' }}</span>
                    @endif
                </dd>
            </div>
        </dl>

        <div class="mt-6">
            <a href="{{ route('fee-receipts.index') }}" class="text-blue-600 hover:underline">← Back to receipts</a>
        </div>
    </div>
@endsection
