@extends('layouts.app')

@section('title', 'Students')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Students</h1>
        <a href="{{ route('students.create') }}"
           class="bg-blue-600 hover:bg-blue-700 text-white font-medium px-5 py-2.5 rounded-lg transition">
            Add Student
        </a>
    </div>

    <div class="bg-white rounded-xl shadow overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-left text-gray-600">
                    <tr>
                        <th class="px-6 py-4">Admission No</th>
                        <th class="px-6 py-4">Name</th>
                        <th class="px-6 py-4">Course</th>
                        <th class="px-6 py-4">Batch</th>
                        <th class="px-6 py-4">Total Fees</th>
                        <th class="px-6 py-4">Balance</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4">Tally</th>
                        <th class="px-6 py-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($students as $student)
                        <tr class="border-t hover:bg-gray-50">
                            <td class="px-6 py-4">{{ $student->admission_no }}</td>
                            <td class="px-6 py-4 font-medium">{{ $student->name }}</td>
                            <td class="px-6 py-4">{{ $student->course }}</td>
                            <td class="px-6 py-4">{{ $student->batch }}</td>
                            <td class="px-6 py-4">₹{{ number_format($student->total_fees, 2) }}</td>
                            <td class="px-6 py-4">₹{{ number_format($student->balanceDue(), 2) }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 rounded-full text-xs {{ $student->status === 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                                    {{ ucfirst($student->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                @if($student->tallySync?->synced_at)
                                    <span class="bg-green-100 text-green-700 px-2 py-1 rounded-full text-xs">Synced</span>
                                @else
                                    <span class="bg-yellow-100 text-yellow-700 px-2 py-1 rounded-full text-xs" title="{{ $student->tallySync?->sync_error }}">Pending</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-wrap gap-2">
                                    <a href="{{ route('students.show', $student) }}" class="text-blue-600 hover:underline">View</a>
                                    <a href="{{ route('students.edit', $student) }}" class="text-gray-600 hover:underline">Edit</a>
                                    <form action="{{ route('students.destroy', $student) }}" method="POST"
                                          onsubmit="return confirm('Delete this student?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-8 text-center text-gray-500">No students found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($students->hasPages())
            <div class="px-6 py-4 border-t">{{ $students->links() }}</div>
        @endif
    </div>
@endsection
