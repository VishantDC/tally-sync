<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'admission_no' => ['required', 'string', 'max:100', Rule::unique('students', 'admission_no')->ignore($this->student)],
            'mobile' => ['required', 'string', 'max:15'],
            'parent_name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string'],
            'course' => ['required', 'string', 'max:255'],
            'batch' => ['required', 'string', 'max:255'],
            'total_fees' => ['required', 'numeric', 'min:0'],
            'admission_date' => ['required', 'date'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }
}
