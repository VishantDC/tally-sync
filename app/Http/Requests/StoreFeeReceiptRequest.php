<?php

namespace App\Http\Requests;

use App\Models\Student;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFeeReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'exists:students,id'],
            'receipt_number' => ['required', 'string', 'max:100', 'unique:fee_receipts,receipt_number'],
            'receipt_date' => ['required', 'date'],
            'amount_paid' => ['required', 'numeric', 'min:0.01'],
            'payment_mode' => ['required', Rule::in(['cash', 'bank'])],
            'remarks' => ['nullable', 'string'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $student = Student::find($this->input('student_id'));
            if ($student && (float) $this->input('amount_paid') > $student->balanceDue()) {
                $validator->errors()->add('amount_paid', 'Amount cannot exceed outstanding balance of ₹'.number_format($student->balanceDue(), 2));
            }
        });
    }
}
