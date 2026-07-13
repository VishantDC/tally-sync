<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-800">{{ $isEdit ? 'Edit Student' : 'Add Student' }}</h1>
</div>

<div class="bg-white rounded-xl shadow p-6">
    <form action="{{ $isEdit ? route('students.update', $student) : route('students.store') }}" method="POST">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="grid md:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Student Name</label>
                <input type="text" name="name" value="{{ old('name', $student->name ?? '') }}" required
                       class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Admission No</label>
                <input type="text" name="admission_no" value="{{ old('admission_no', $student->admission_no ?? '') }}" required
                       class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Mobile Number</label>
                <input type="text" name="mobile" value="{{ old('mobile', $student->mobile ?? '') }}" required
                       class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Parent Name</label>
                <input type="text" name="parent_name" value="{{ old('parent_name', $student->parent_name ?? '') }}" required
                       class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Course</label>
                <input type="text" name="course" value="{{ old('course', $student->course ?? '') }}" required
                       class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Batch</label>
                <input type="text" name="batch" value="{{ old('batch', $student->batch ?? '') }}" required
                       class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Total Fees</label>
                <input type="number" name="total_fees" step="0.01" value="{{ old('total_fees', $student->total_fees ?? '') }}" required
                       class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Admission Date</label>
                <input type="date" name="admission_date" value="{{ old('admission_date', isset($student) ? $student->admission_date->format('Y-m-d') : '') }}" required
                       class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                <select name="status" required
                        class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none">
                    <option value="active" {{ old('status', $student->status ?? 'active') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ old('status', $student->status ?? '') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
        </div>

        <div class="mt-5">
            <label class="block text-sm font-medium text-gray-700 mb-2">Address</label>
            <textarea name="address" rows="3" required
                      class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none">{{ old('address', $student->address ?? '') }}</textarea>
        </div>

        <div class="mt-6 flex gap-3">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-medium px-6 py-3 rounded-lg transition">
                {{ $isEdit ? 'Update Student' : 'Save Student' }}
            </button>
            <a href="{{ route('students.index') }}" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-medium px-6 py-3 rounded-lg transition">
                Cancel
            </a>
        </div>
    </form>
</div>
