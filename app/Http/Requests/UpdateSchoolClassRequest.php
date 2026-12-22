<?php

namespace App\Http\Requests;

use App\Models\SchoolClass;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSchoolClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var SchoolClass $schoolClass */
        $schoolClass = $this->route('schoolClass');

        return [
            'name' => ['required', 'string', 'max:50', Rule::unique('school_classes', 'name')->ignore($schoolClass->id)],
            'grade_level' => ['required', 'integer', 'min:1', 'max:12'],
            'homeroom_teacher_id' => ['required', 'integer', 'exists:teachers,id'],
            'teacher_ids' => ['nullable', 'array'],
            'teacher_ids.*' => ['integer', 'distinct', 'exists:teachers,id'],
        ];
    }
}
