@extends('layouts.app')

@section('title', $student->name)

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <h1 class="text-2xl font-bold text-gray-800">{{ $student->name }}</h1>
        <div class="flex gap-2">
            <a href="{{ route('students.edit', $student) }}"
               class="bg-blue-600 hover:bg-blue-700 text-white font-medium px-5 py-2.5 rounded-lg transition">Edit</a>
            <a href="{{ route('fee-receipts.create', ['student_id' => $student->id]) }}"
               class="bg-green-600 hover:bg-green-700 text-white font-medium px-5 py-2.5 rounded-lg transition">Add Receipt</a>
        </div>
    </div>

    <div class="grid md:grid-cols-2 gap-6 mb-8">
        <div class="bg-white rounded-xl shadow p-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-4">Student Details</h2>
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between"><dt class="text-gray-500">Admission No</dt><dd class="font-medium">{{ $student->admission_no }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Mobile</dt><dd>{{ $student->mobile }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Parent</dt><dd>{{ $student->parent_name }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Course</dt><dd>{{ $student->course }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Batch</dt><dd>{{ $student->batch }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Admission Date</dt><dd>{{ $student->admission_date->format('d M Y') }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Status</dt><dd>{{ ucfirst($student->status) }}</dd></div>
                <div><dt class="text-gray-500 mb-1">Address</dt><dd>{{ $student->address }}</dd></div>
            </dl>
        </div>

        <div class="bg-white rounded-xl shadow p-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-4">Fee Summary</h2>
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between"><dt class="text-gray-500">Total Fees</dt><dd class="font-medium">₹{{ number_format($student->total_fees, 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Paid</dt><dd class="text-green-600">₹{{ number_format($student->totalPaid(), 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Balance Due</dt><dd class="text-orange-600 font-bold">₹{{ number_format($student->balanceDue(), 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Tally Ledger</dt><dd>{{ $student->tallySync?->ledger_name ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Tally Sync</dt>
                    <dd>
                        @if($student->tallySync?->synced_at)
                            <span class="text-green-600">Synced {{ $student->tallySync->synced_at->diffForHumans() }}</span>
                        @else
                            <span class="text-yellow-600">{{ $student->tallySync?->sync_error ?? 'Not synced' }}</span>
                        @endif
                    </dd>
                </div>
            </dl>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow overflow-hidden">
        <div class="px-6 py-5 border-b">
            <h2 class="text-lg font-semibold text-gray-800">Fee Receipts</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-left text-gray-600">
                    <tr>
                        <th class="px-6 py-4">Receipt #</th>
                        <th class="px-6 py-4">Date</th>
                        <th class="px-6 py-4">Amount</th>
                        <th class="px-6 py-4">Mode</th>
                        <th class="px-6 py-4">Tally</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($student->feeReceipts as $receipt)
                        <tr class="border-t hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <a href="{{ route('fee-receipts.show', $receipt) }}" class="text-blue-600 hover:underline">
                                    {{ $receipt->receipt_number }}
                                </a>
                            </td>
                            <td class="px-6 py-4">{{ $receipt->receipt_date->format('d M Y') }}</td>
                            <td class="px-6 py-4">₹{{ number_format($receipt->amount_paid, 2) }}</td>
                            <td class="px-6 py-4">{{ ucfirst($receipt->payment_mode) }}</td>
                            <td class="px-6 py-4">
                                @if($receipt->tally_synced_at)
                                    <span class="bg-green-100 text-green-700 px-2 py-1 rounded-full text-xs">Synced</span>
                                @else
                                    <span class="bg-yellow-100 text-yellow-700 px-2 py-1 rounded-full text-xs">Pending</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-8 text-center text-gray-500">No receipts yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
