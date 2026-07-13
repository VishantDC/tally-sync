@extends('layouts.app')

@section('title', 'New Fee Receipt')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800">New Fee Receipt</h1>
    </div>

    <div class="bg-white rounded-xl shadow p-6">
        <form action="{{ route('fee-receipts.store') }}" method="POST">
            @csrf

            <div class="grid md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Student</label>
                    <select name="student_id" required id="student_id"
                            class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none">
                        <option value="">Select Student</option>
                        @foreach($students as $student)
                            <option value="{{ $student->id }}"
                                    data-balance="{{ $student->balanceDue() }}"
                                    {{ (string) old('student_id', request('student_id')) === (string) $student->id ? 'selected' : '' }}>
                                {{ $student->name }} (Balance: ₹{{ number_format($student->balanceDue(), 2) }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Receipt Number</label>
                    <input type="text" name="receipt_number" value="{{ old('receipt_number') }}" required
                           class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Receipt Date</label>
                    <input type="date" name="receipt_date" value="{{ old('receipt_date', date('Y-m-d')) }}" required
                           class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Amount Paid</label>
                    <input type="number" name="amount_paid" step="0.01" value="{{ old('amount_paid') }}" required
                           class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none">
                    <p id="balance-hint" class="text-xs text-gray-500 mt-1"></p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Payment Mode</label>
                    <select name="payment_mode" required
                            class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none">
                        <option value="cash" {{ old('payment_mode') === 'cash' ? 'selected' : '' }}>Cash</option>
                        <option value="bank" {{ old('payment_mode') === 'bank' ? 'selected' : '' }}>Bank</option>
                    </select>
                </div>
            </div>

            <div class="mt-5">
                <label class="block text-sm font-medium text-gray-700 mb-2">Remarks</label>
                <textarea name="remarks" rows="2"
                          class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none">{{ old('remarks') }}</textarea>
            </div>

            <div class="mt-6 flex gap-3">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-medium px-6 py-3 rounded-lg transition">
                    Save Receipt
                </button>
                <a href="{{ route('fee-receipts.index') }}" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-medium px-6 py-3 rounded-lg transition">
                    Cancel
                </a>
            </div>
        </form>
    </div>

    <script>
        const select = document.getElementById('student_id');
        const hint = document.getElementById('balance-hint');
        function updateHint() {
            const opt = select.options[select.selectedIndex];
            hint.textContent = opt.dataset.balance ? 'Outstanding balance: ₹' + parseFloat(opt.dataset.balance).toFixed(2) : '';
        }
        select.addEventListener('change', updateHint);
        updateHint();
    </script>
@endsection
