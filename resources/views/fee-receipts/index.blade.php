@extends('layouts.app')

@section('title', 'Fee Receipts')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Fee Receipts</h1>
        <a href="{{ route('fee-receipts.create') }}"
           class="bg-blue-600 hover:bg-blue-700 text-white font-medium px-5 py-2.5 rounded-lg transition">
            New Receipt
        </a>
    </div>

    <div class="bg-white rounded-xl shadow overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-left text-gray-600">
                    <tr>
                        <th class="px-6 py-4">Receipt #</th>
                        <th class="px-6 py-4">Student</th>
                        <th class="px-6 py-4">Date</th>
                        <th class="px-6 py-4">Amount</th>
                        <th class="px-6 py-4">Mode</th>
                        <th class="px-6 py-4">Tally</th>
                        <th class="px-6 py-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($receipts as $receipt)
                        <tr class="border-t hover:bg-gray-50">
                            <td class="px-6 py-4 font-medium">{{ $receipt->receipt_number }}</td>
                            <td class="px-6 py-4">{{ $receipt->student->name }}</td>
                            <td class="px-6 py-4">{{ $receipt->receipt_date->format('d M Y') }}</td>
                            <td class="px-6 py-4">₹{{ number_format($receipt->amount_paid, 2) }}</td>
                            <td class="px-6 py-4">{{ ucfirst($receipt->payment_mode) }}</td>
                            <td class="px-6 py-4">
                                @if($receipt->tally_synced_at)
                                    <span class="bg-green-100 text-green-700 px-2 py-1 rounded-full text-xs">Synced</span>
                                @else
                                    <span class="bg-yellow-100 text-yellow-700 px-2 py-1 rounded-full text-xs" title="{{ $receipt->tally_sync_error }}">Pending</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex gap-2">
                                    <a href="{{ route('fee-receipts.show', $receipt) }}" class="text-blue-600 hover:underline">View</a>
                                    <form action="{{ route('fee-receipts.destroy', $receipt) }}" method="POST"
                                          onsubmit="return confirm('Delete this receipt?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-gray-500">No receipts found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($receipts->hasPages())
            <div class="px-6 py-4 border-t">{{ $receipts->links() }}</div>
        @endif
    </div>
@endsection
