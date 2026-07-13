<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <title>@yield('title', 'Student Management')</title>
</head>
<body class="min-h-screen bg-gray-100">
    <nav class="bg-white shadow-sm border-b border-gray-200">
        <div class="max-w-6xl mx-auto px-4 sm:px-6">
            <div class="flex flex-wrap items-center justify-between gap-4 py-4">
                <a href="{{ route('dashboard') }}" class="text-lg font-bold text-gray-800">
                    Student Management
                </a>
                <div class="flex flex-wrap gap-2 sm:gap-4">
                    <a href="{{ route('dashboard') }}"
                       class="px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-100' }}">
                        Dashboard
                    </a>
                    <a href="{{ route('students.index') }}"
                       class="px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('students.*') ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-100' }}">
                        Students
                    </a>
                    <a href="{{ route('fee-receipts.index') }}"
                       class="px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('fee-receipts.*') ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-100' }}">
                        Fee Receipts
                    </a>
                    <a href="{{ route('tally.history') }}"
                       class="px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('tally.history*') || request()->routeIs('tally.ledgers') || request()->routeIs('tally.vouchers') ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-100' }}">
                        Tally Sync
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <main class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
        @if(session('status'))
            <div class="mb-6 rounded-lg border border-green-200 bg-green-50 px-5 py-4 text-green-700">
                {{ session('status') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-5 py-4 text-red-700">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
