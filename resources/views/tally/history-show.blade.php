@extends('layouts.app')

@section('title', 'Tally Sync Detail')

@section('content')
    <div class="bg-white rounded-xl shadow-md p-6 sm:p-8 mb-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">{{ $history->operation }}</h1>
                <p class="mt-2 text-gray-500">{{ $history->created_at?->format('d M Y H:i:s') }}</p>
            </div>
            <a href="{{ route('tally.history') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Back</a>
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-6 mb-6">
        <div class="bg-white rounded-xl shadow p-6 space-y-3 text-sm">
            <p><span class="text-gray-500">Direction:</span> {{ strtoupper($history->direction) }}</p>
            <p><span class="text-gray-500">Company:</span> {{ $history->company_name ?: '—' }}</p>
            <p><span class="text-gray-500">URL:</span> {{ $history->tally_url ?: '—' }}</p>
            <p><span class="text-gray-500">Status:</span> {{ $history->status ?: '—' }}</p>
            <p><span class="text-gray-500">Created / Altered / Errors:</span>
                {{ $history->created_count }} / {{ $history->altered_count }} / {{ $history->errors_count }}
            </p>
            <p><span class="text-gray-500">Result:</span>
                @if($history->success)
                    <span class="text-green-700 font-medium">Success</span>
                @else
                    <span class="text-red-700 font-medium">Failed</span>
                @endif
            </p>
            @if($history->error_message)
                <p class="text-red-700"><span class="text-gray-500">Error:</span> {{ $history->error_message }}</p>
            @endif
            @if(!empty($history->meta))
                <pre class="mt-2 rounded-lg bg-gray-50 p-3 text-xs overflow-x-auto">{{ json_encode($history->meta, JSON_PRETTY_PRINT) }}</pre>
            @endif
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl shadow overflow-hidden">
            <div class="px-5 py-4 border-b font-semibold text-gray-800">Request XML</div>
            <pre class="p-4 text-xs overflow-x-auto max-h-[32rem] bg-gray-50">{{ $history->request_xml ?: '—' }}</pre>
        </div>
        <div class="bg-white rounded-xl shadow overflow-hidden">
            <div class="px-5 py-4 border-b font-semibold text-gray-800">Response</div>
            <pre class="p-4 text-xs overflow-x-auto max-h-[32rem] bg-gray-50">{{ $history->response_raw ?: '—' }}</pre>
        </div>
    </div>
@endsection
