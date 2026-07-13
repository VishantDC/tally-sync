@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="bg-white rounded-xl shadow-md p-6 sm:p-8 mb-8">
        <h1 class="text-2xl sm:text-3xl font-bold text-gray-800">Dashboard</h1>
        <p class="mt-2 text-gray-500">Students, fee receipts, and Tally push/pull sync.</p>
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="bg-white rounded-xl shadow p-5">
            <p class="text-sm text-gray-500">Total Students</p>
            <p class="text-2xl font-bold text-gray-800 mt-1">{{ $studentsCount }}</p>
        </div>
        <div class="bg-white rounded-xl shadow p-5">
            <p class="text-sm text-gray-500">Active Students</p>
            <p class="text-2xl font-bold text-green-600 mt-1">{{ $activeStudentsCount }}</p>
        </div>
        <div class="bg-white rounded-xl shadow p-5">
            <p class="text-sm text-gray-500">Fees Collected</p>
            <p class="text-2xl font-bold text-blue-600 mt-1">₹{{ number_format($totalCollected, 2) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow p-5">
            <p class="text-sm text-gray-500">Pending Balance</p>
            <p class="text-2xl font-bold text-orange-600 mt-1">₹{{ number_format($pendingBalance, 2) }}</p>
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-8 mb-8">
        <div class="bg-white rounded-xl shadow p-6">
            <h2 class="text-xl font-semibold text-gray-800 mb-5">Connect to Tally</h2>
            <form action="{{ route('tally.connect') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tally URL</label>
                    <input type="text" name="tally_url" value="{{ old('tally_url', $tallyUrl) }}"
                           class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Company Name</label>
                    <input type="text" name="company_name" value="{{ old('company_name', session('tally_company_name', '')) }}"
                           placeholder="Exact company name open in Tally"
                           class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none">
                    <p class="mt-2 text-xs text-gray-500">Used for both push and pull. Required if Tally does not return the company list.</p>
                </div>
                <button class="bg-blue-600 hover:bg-blue-700 text-white font-medium px-6 py-3 rounded-lg transition">
                    Connect
                </button>
            </form>

            @if(session('tally_company_name'))
                <p class="mt-4 text-sm text-green-700">
                    Active company: <strong>{{ session('tally_company_name') }}</strong>
                </p>
            @elseif(session('tally_url'))
                <p class="mt-4 text-sm text-amber-700">
                    Gateway connected, but no active company yet. Enter the company name above and connect again.
                </p>
            @endif

            @if(!empty($companies))
                <div class="mt-8 border-t pt-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Companies</h3>
                    <div class="space-y-3">
                        @foreach($companies as $company)
                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-gray-200 bg-gray-50 px-4 py-3">
                                <p class="font-medium text-gray-800">{{ $company['company_name'] }}</p>
                                <form action="{{ route('tally.select-company') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="company_name" value="{{ $company['company_name'] }}">
                                    <button class="rounded-lg bg-green-600 px-3 py-2 text-sm font-medium text-white hover:bg-green-700">
                                        Use
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="bg-white rounded-xl shadow p-6">
            <h2 class="text-xl font-semibold text-gray-800 mb-5">Pull from Tally</h2>
            <p class="text-sm text-gray-500 mb-5">
                Uses the same active company as push.
                @if(session('tally_company_name'))
                    Currently: <strong class="text-gray-700">{{ session('tally_company_name') }}</strong>.
                @endif
                Pulls Sundry Debtors ledgers into Students and Receipt vouchers into Fee Receipts.
            </p>

            <div class="grid sm:grid-cols-3 gap-3 mb-6 text-sm">
                <a href="{{ route('students.index') }}" class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 hover:bg-gray-100">
                    <p class="text-gray-500">Students</p>
                    <p class="text-xl font-bold text-gray-800">{{ $studentsCount }}</p>
                </a>
                <a href="{{ route('fee-receipts.index') }}" class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 hover:bg-gray-100">
                    <p class="text-gray-500">Fee Receipts</p>
                    <p class="text-xl font-bold text-gray-800">{{ $feeReceiptsCount }}</p>
                </a>
                <a href="{{ route('tally.history') }}" class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 hover:bg-gray-100">
                    <p class="text-gray-500">History</p>
                    <p class="text-xl font-bold text-gray-800">{{ $historyCount }}</p>
                </a>
            </div>

            <form action="{{ route('tally.pull') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">From Date</label>
                        <input type="date" name="from_date" value="{{ $pullFromDate }}"
                               class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">To Date</label>
                        <input type="date" name="to_date" value="{{ $pullToDate }}"
                               class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none">
                    </div>
                </div>
                <button class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-6 py-3 rounded-lg transition disabled:opacity-50 disabled:cursor-not-allowed"
                        @disabled(!session('tally_company_name'))>
                    Pull Data from Tally
                </button>
            </form>

            @unless(session('tally_company_name'))
                <p class="mt-4 text-sm text-amber-700">
                    @if(session('tally_url'))
                        Enter the company name in Connect (same company used for push), then try again.
                    @else
                        Connect to Tally first.
                    @endif
                </p>
            @endunless
        </div>
    </div>

    <div class="bg-white rounded-xl shadow p-6 mb-8">
        <h2 class="text-xl font-semibold text-gray-800 mb-5">Recent Students</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-left text-gray-600">
                    <tr>
                        <th class="px-4 py-3">Name</th>
                        <th class="px-4 py-3">Course</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentStudents as $student)
                        <tr class="border-t hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <a href="{{ route('students.show', $student) }}" class="text-blue-600 hover:underline">
                                    {{ $student->name }}
                                </a>
                            </td>
                            <td class="px-4 py-3">{{ $student->course }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-1 rounded-full text-xs {{ $student->status === 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                                    {{ ucfirst($student->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-6 text-center text-gray-500">No students yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow overflow-hidden">
        <div class="px-6 py-5 border-b">
            <h2 class="text-xl font-semibold text-gray-800">Recent Fee Receipts</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-left text-gray-600">
                    <tr>
                        <th class="px-6 py-4">Receipt #</th>
                        <th class="px-6 py-4">Student</th>
                        <th class="px-6 py-4">Amount</th>
                        <th class="px-6 py-4">Date</th>
                        <th class="px-6 py-4">Tally</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentReceipts as $receipt)
                        <tr class="border-t hover:bg-gray-50">
                            <td class="px-6 py-4">{{ $receipt->receipt_number }}</td>
                            <td class="px-6 py-4">{{ $receipt->student->name }}</td>
                            <td class="px-6 py-4">₹{{ number_format($receipt->amount_paid, 2) }}</td>
                            <td class="px-6 py-4">{{ $receipt->receipt_date->format('d M Y') }}</td>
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
