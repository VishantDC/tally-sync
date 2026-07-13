<?php

namespace App\Http\Controllers;

use App\Exceptions\TallyException;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Models\Student;
use App\Services\TallyPushService;
use Illuminate\Support\Facades\Log;

class StudentController extends Controller
{
    public function index()
    {
        $students = Student::query()->with('tallySync')->latest()->paginate(15);

        return view('students.index', compact('students'));
    }

    public function create()
    {
        return view('students.create');
    }

    public function store(StoreStudentRequest $request, TallyPushService $tally)
    {
        $student = Student::create($request->validated());
        $tallyMessage = $this->syncToTally($tally, $student, true);

        return redirect()
            ->route('students.index')
            ->with('status', 'Student created successfully.'.$tallyMessage);
    }

    public function show(Student $student)
    {
        $student->load(['feeReceipts', 'tallySync']);

        return view('students.show', compact('student'));
    }

    public function edit(Student $student)
    {
        return view('students.edit', compact('student'));
    }

    public function update(UpdateStudentRequest $request, Student $student, TallyPushService $tally)
    {
        $student->update($request->validated());
        $tallyMessage = $this->syncToTally($tally, $student, false);

        return redirect()
            ->route('students.index')
            ->with('status', 'Student updated successfully.'.$tallyMessage);
    }

    public function destroy(Student $student)
    {
        $student->delete();

        return redirect()
            ->route('students.index')
            ->with('status', 'Student deleted successfully.');
    }

    private function syncToTally(TallyPushService $tally, Student $student, bool $isNew): string
    {
        $student->tallySync()->firstOrCreate(
            ['student_id' => $student->id],
            ['ledger_name' => $student->name]
        );
        $student->load('tallySync');

        try {
            $result = $tally->syncStudentLedger($student, $isNew);
            Log::info('Tally sync result', [
                'history_id' => $result['history_id'] ?? null,
                'created' => $result['created'] ?? null,
                'altered' => $result['altered'] ?? null,
            ]);
            $student->tallySync->update([
                'ledger_name' => $student->name,
                'synced_at' => now(),
                'sync_error' => null,
            ]);

            return ' Ledger synced to Tally.';
        } catch (TallyException $e) {
            $student->tallySync->update(['sync_error' => $e->getMessage()]);

            return ' Warning: Tally sync failed — '.$e->getMessage();
        }
    }
}
