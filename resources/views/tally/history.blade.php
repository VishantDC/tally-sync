@extends('layouts.app')

@section('title', 'Tally Sync History')

@section('content')
    <div class="bg-white rounded-xl shadow-md p-6 sm:p-8 mb-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-gray-800">Tally Sync History</h1>
                <p class="mt-2 text-gray-500">All push and pull request/response logs.</p>
            </div>
            <a href="{{ route('dashboard') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Back</a>
        </div>
    </div>

    <form method="GET" class="bg-white rounded-xl shadow p-4 mb-6 flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-xs text-gray-500 mb-1">Direction</label>
            <select name="direction" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
                <option value="">All</option>
                <option value="push" @selected(request('direction') === 'push')>Push</option>
                <option value="pull" @selected(request('direction') === 'pull')>Pull</option>
            </select>
        </div>
        <div>
            <label class="block text-xs text-gray-500 mb-1">Operation</label>
            <input type="text" name="operation" value="{{ request('operation') }}" placeholder="e.g. LEDGER"
                   class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
        </div>
        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filter</button>
    </form>

    <div class="bg-white rounded-xl shadow overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-left text-gray-600">
                    <tr>
                        <th class="px-4 py-3">When</th>
                        <th class="px-4 py-3">Direction</th>
                        <th class="px-4 py-3">Operation</th>
                        <th class="px-4 py-3">Company</th>
                        <th class="px-4 py-3">Result</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($histories as $item)
                        <tr class="border-t hover:bg-gray-50">
                            <td class="px-4 py-3 whitespace-nowrap">{{ $item->created_at?->format('d M Y H:i') }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-1 rounded-full text-xs {{ $item->direction === 'pull' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700' }}">
                                    {{ strtoupper($item->direction) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">{{ $item->operation }}</td>
                            <td class="px-4 py-3">{{ $item->company_name ?: '—' }}</td>
                            <td class="px-4 py-3">
                                @if($item->success)
                                    <span class="bg-green-100 text-green-700 px-2 py-1 rounded-full text-xs">Success</span>
                                @else
                                    <span class="bg-red-100 text-red-700 px-2 py-1 rounded-full text-xs">Failed</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('tally.history.show', $item) }}" class="text-blue-600 hover:underline">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No sync history yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-4 border-t">{{ $histories->links() }}</div>
    </div>
@endsection
